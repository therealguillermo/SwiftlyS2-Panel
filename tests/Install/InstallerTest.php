<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Core\{Config, Installer};
use App\Core\Support\Log;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Support\Texts;

final class InstallerTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/sp-install-' . bin2hex(random_bytes(6));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("$this->folder/*") ?: []);
        rmdir($this->folder);
    }

    /** @param array<string, string|bool> $change */
    private function install(array $change = []): Installer
    {
        $installer = new Installer("$this->folder/config.php", "$this->folder/lock", $this->folder, new Log($this->folder));
        /** @var array{community: string, url: string, owner: string, database: string, plugins: string, rewrite: bool} $form */
        $form = $change + [
            'community' => "Northside's <1v1>",
            'url' => 'https://panel.example.com/',
            'owner' => 'STEAM_0:0:11101',
            'database' => "sqlite://$this->folder/panel.db",
            'plugins' => '',
            'rewrite' => true,
        ];
        $installer->install($form);

        return $installer;
    }

    public function testInstallsOnceAndKeepsThePasswordFileToItself(): void
    {
        self::assertTrue($this->install()->isInstalled());
        $config = Config::load("$this->folder/config.php");
        self::assertSame('https://panel.example.com', $config?->string('app.url'));
        self::assertSame('0600', substr(sprintf('%o', fileperms("$this->folder/config.php")), -4));
        $this->expectExceptionMessage('install.no.twice');
        $this->install();
    }

    public function testSaysWhenPicturesCannotBeStored(): void
    {
        $isOk = function (string $uploads): array {
            $installer = new Installer("$this->folder/config.php", "$this->folder/lock", $uploads, new Log($this->folder));
            $about = array_filter($installer->requirements(), static fn (array $r): bool => ($r['what']->values['folder'] ?? '') === 'uploads/');

            return array_column($about, 'ok');
        };
        self::assertSame([true], $isOk($this->folder));
        self::assertSame([false], $isOk("$this->folder/gone"));
    }

    public function testAMistakeInstallsNothing(): void
    {
        foreach ([
            ['owner' => 'me'],
            ['url' => 'javascript:alert(1)'],
            ['community' => ' '],
            ['database' => 'mysql://u:hunter2@127.0.0.1:1/x'],
            ['plugins' => '{ "connections": { "admins": "sqlite://admins.db" } }'],
            ['plugins' => '{ "connections": {} }'],
        ] as $change) {
            try {
                $this->install($change);
                self::fail((string) json_encode($change));
            } catch (InvalidArgumentException $e) {
                self::assertStringNotContainsString('hunter2', Texts::of($e));
                self::assertFileDoesNotExist("$this->folder/config.php");
            }
        }
    }
}
