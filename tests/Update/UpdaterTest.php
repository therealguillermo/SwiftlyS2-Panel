<?php

declare(strict_types=1);

namespace Tests\Update;

use App\Core\{Config, Settings};
use App\Core\Update\{Release, Releases, UpdateException, Updater};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Db\DatabaseTestCase;
use Tests\Support\FakeHttp;
use ZipArchive;

final class UpdaterTest extends DatabaseTestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/sp-update-' . bin2hex(random_bytes(4));
        $this->put([
            'index.php' => 'old', '.htaccess' => 'host', 'app/version.php' => "const SP_VERSION = '1.0.0';", 'app/lang/xx.json' => 'own',
            'config/config.php' => 'secret', 'uploads/logo.png' => 'logo', 'modules/duels/Module.php' => 'own', 'storage/locks/x' => '',
        ]);
    }

    protected function tearDown(): void
    {
        exec('chmod -R u+w ' . escapeshellarg($this->root) . '; rm -rf ' . escapeshellarg($this->root));
        parent::tearDown();
    }

    /** @param array<string, string> $files */
    private function put(array $files): void
    {
        foreach ($files as $file => $content) {
            is_dir(dirname("$this->root/$file")) || mkdir(dirname("$this->root/$file"), 0777, true);
            file_put_contents("$this->root/$file", $content);
        }
    }

    private function read(string $file): string
    {
        return (string) file_get_contents("$this->root/$file");
    }

    /** @param array<string, string> $files */
    private function updater(array $files, ?string $sum = null): Updater
    {
        $zip = sys_get_temp_dir() . '/sp-update-' . bin2hex(random_bytes(4)) . '.zip';
        $archive = new ZipArchive();
        $archive->open($zip, ZipArchive::CREATE);
        foreach ($files as $name => $content) {
            $archive->addFromString($name, $content);
        }
        $archive->close();
        $content = (string) file_get_contents($zip);
        unlink($zip);

        return new Updater(
            $this->root,
            new FakeHttp(
                static fn (string $url): string => str_ends_with($url, '.sha256') ? ($sum ?? hash('sha256', $content)) . "  x.zip\n" : $content,
            ),
        );
    }

    /** @return array<string, string> */
    private static function good(): array
    {
        return [
            'SwiftlyS2-Panel/index.php' => 'new', 'SwiftlyS2-Panel/.htaccess' => 'new', 'SwiftlyS2-Panel/app/New.php' => 'new',
            'SwiftlyS2-Panel/app/version.php' => "const SP_VERSION = '1.1.0';\nconst SP_PHP = '8.3.0';", 'SwiftlyS2-Panel/config/config.php' => 'evil',
            'SwiftlyS2-Panel/uploads/logo.png' => 'new', 'SwiftlyS2-Panel/install/index.php' => 'new',
        ];
    }

    private static function release(): Release
    {
        return new Release('1.1.0', 'https://x/p.zip', 'https://x/p.zip.sha256', '');
    }

    public function testReplacesThePanelsFilesAndLeavesTheOwners(): void
    {
        $backup = $this->updater(self::good())->apply(self::release(), '1.0.0');
        self::assertSame(
            ['new', 'new', 'host', 'secret', 'logo', 'own', 'own'],
            array_map(
                $this->read(...),
                ['index.php', 'app/New.php', '.htaccess', 'config/config.php', 'uploads/logo.png', 'app/lang/xx.json', 'modules/duels/Module.php'],
            ),
        );
        self::assertDirectoryDoesNotExist("$this->root/install", 'the owner deleted it');
        self::assertSame('old', $this->read("$backup/index.php"));
        self::assertFileDoesNotExist("$this->root/storage/locks/maintenance");
        self::assertSame([], glob("$this->root/*.new") ?: []);
    }

    /** @return iterable<string, array{array<string, string>, ?string, string}> */
    public static function bad(): iterable
    {
        yield 'another file than the checksum is of' => [[], str_repeat('0', 64), 'update.no.checksum'];
        yield 'an address outside the panel' => [['SwiftlyS2-Panel/../evil.php' => 'x'], null, 'update.no.archive'];
        yield 'another folder' => [['evil.php' => 'x'], null, 'update.no.archive'];
        yield 'another version' => [['SwiftlyS2-Panel/app/version.php' => "const SP_VERSION = '9.0.0';"], null, 'update.no.archive'];
        yield 'a newer PHP' => [['SwiftlyS2-Panel/app/version.php' => "const SP_VERSION = '1.1.0';\nconst SP_PHP = '99.0';"], null, 'update.no.php'];
        yield 'a file where a folder is' => [['SwiftlyS2-Panel/modules/duels' => 'x'], null, 'update.no.file'];
    }

    /** @param array<string, string> $files */
    #[DataProvider('bad')]
    public function testRefusesAndChangesNothing(array $files, ?string $sum, string $why): void
    {
        try {
            $this->updater($files + self::good(), $sum)->apply(self::release(), '1.0.0');
            self::fail('It should have been refused.');
        } catch (UpdateException $e) {
            self::assertSame($why, $e->getMessage());
        }
        self::assertSame('old', $this->read('index.php'));
        self::assertFileDoesNotExist("$this->root/app/New.php");
        self::assertDirectoryDoesNotExist("$this->root/storage/updates/new");
    }

    public function testPutsAllBackWhenOneFileFails(): void
    {
        // A folder in the way of the temporary name: found only while replacing, as a full disk would be.
        mkdir("$this->root/app/version.php.new");
        try {
            $this->updater(self::good())->apply(self::release(), '1.0.0');
            self::fail('It should have failed.');
        } catch (UpdateException $e) {
            self::assertSame('update.no.file', $e->getMessage());
        }
        self::assertSame('old', $this->read('index.php'));
        self::assertStringContainsString('1.0.0', $this->read('app/version.php'));
        self::assertFileDoesNotExist("$this->root/app/New.php");
        self::assertFileDoesNotExist("$this->root/storage/locks/maintenance");
    }

    public function testAGitCheckoutIsLeftToGit(): void
    {
        mkdir("$this->root/.git");
        self::assertSame('update.no.git', $this->updater(self::good())->obstacle());
    }

    public function testFindsNewerReleasesOfItsOwnRepositoryOnly(): void
    {
        $db = $this->migrated('sqlite://:memory:');
        $settings = new Settings($db, $this->tables());
        $from = 'https://github.com/me/fork/releases/download/v99.0.0/SwiftlyS2-Panel-v99.0.0.zip';
        $answer = static fn (string $zip): string => (string) json_encode(['tag_name' => 'v99.0.0', 'assets' => [
            ['name' => 'SwiftlyS2-Panel-v99.0.0.zip', 'browser_download_url' => $zip],
            ['name' => 'SwiftlyS2-Panel-v99.0.0.zip.sha256', 'browser_download_url' => "$from.sha256"],
        ]]);
        $http = new FakeHttp(static fn (): string => $answer($from));
        $releases = static fn (string $repository): Releases => new Releases(
            new Config(['updates' => ['repository' => $repository]]),
            $settings,
            $http,
        );
        $releases('me/fork')->check();
        self::assertSame(['https://api.github.com/repos/me/fork/releases/latest'], $http->asked);
        self::assertSame('99.0.0', $releases('me/fork')->newer()?->version);
        self::assertNull($releases('other/panel')->newer(), 'the answer was about another repository');
        self::assertNull($releases('')->repository());
        self::assertNull($releases('a/b/../c')->repository());

        $http->answer = static fn (): string => $answer('https://evil.example/panel.zip');
        $releases('me/fork')->check();
        self::assertNull($releases('me/fork')->newer());
        $http->answer = static fn (): ?string => null; // 404: nothing released
        $releases('me/fork')->check();
        self::assertNotNull($releases('me/fork')->checkedAt());
    }
}
