<?php

declare(strict_types=1);

namespace App\Core\Update;

use App\Core\Support\HttpClient;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

defined('SP_ROOT') || exit;

/**
 * Puts a release over the installed files, as an upload over SFTP would (POC §16). Everything is downloaded, checked and
 * unpacked first; only then are files replaced, each in one step, and all are put back when one fails. It adds and
 * replaces but never deletes, so modules, languages and other files of the owner's stay.
 */
final readonly class Updater
{
    private const int MOST_BYTES = 100_000_000;

    /** Of the owner's or the host's, whatever a release has there. */
    private const array KEEP = ['config', 'storage', 'uploads', '.git', '.htaccess'];

    public function __construct(private string $root, private HttpClient $http)
    {
    }

    /** @return ?string a translation key for why this host cannot do it; SFTP always works */
    public function obstacle(): ?string
    {
        return match (true) {
            file_exists("$this->root/.git") => 'update.no.git',
            !class_exists(ZipArchive::class) => 'update.no.zip',
            !function_exists('curl_init') => 'update.no.curl',
            !is_writable("$this->root/index.php") || !is_writable($this->root) || !is_writable("$this->root/app") => 'update.no.write',
            default => null,
        };
    }

    /**
     * @throws UpdateException when nothing was changed
     * @return string the folder in storage/ that has the replaced files
     */
    public function apply(Release $release, string $from = SP_VERSION): string
    {
        $obstacle = $this->obstacle();
        if ($obstacle !== null) {
            throw new UpdateException($obstacle);
        }
        $work = "$this->root/storage/updates";
        is_dir($work) || @mkdir($work, 0755, true);
        $lock = @fopen("$this->root/storage/locks/update.lock", 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new UpdateException('update.no.busy');
        }
        try {
            self::remove("$work/new");
            $zip = "$work/release.zip";
            $this->download($release, $zip);
            $files = $this->unpack($zip, "$work/new", $release->version);
            @unlink($zip);
            foreach ($files as $file) {
                if (!$this->canWrite("$this->root/$file")) {
                    throw new UpdateException('update.no.file', ['file' => $file]);
                }
            }
            foreach (glob("$work/before-*", GLOB_ONLYDIR) ?: [] as $old) {
                self::remove($old); // one step back is enough
            }
            $backup = "before-$release->version-from-" . preg_replace('/[^0-9A-Za-z.-]/', '', $from);
            $this->swap($files, "$work/new", "$work/$backup");

            return "storage/updates/$backup";
        } finally {
            self::remove("$work/new");
            @unlink("$work/release.zip");
            fclose($lock);
        }
    }

    private function download(Release $release, string $zip): void
    {
        try {
            $sum = strtolower(substr(trim($this->http->download($release->checksum, "$zip.sha256", 1000)), 0, 64));
            $this->http->download($release->zip, $zip, self::MOST_BYTES);
        } catch (RuntimeException) {
            throw new UpdateException('update.no.download');
        } finally {
            @unlink("$zip.sha256");
        }
        if (!preg_match('/^[0-9a-f]{64}$/D', $sum) || !hash_equals($sum, (string) hash_file('sha256', $zip))) {
            throw new UpdateException('update.no.checksum');
        }
    }

    /** @return list<string> the files to replace or add */
    private function unpack(string $zip, string $folder, string $version): array
    {
        $archive = new ZipArchive();
        if ($archive->open($zip) !== true) {
            throw new UpdateException('update.no.archive');
        }
        $files = [];
        for ($i = 0; $i < $archive->numFiles; $i++) {
            $name = (string) $archive->getNameIndex($i);
            // Nothing may land outside the panel, whatever the archive says.
            if (!preg_match('#^SwiftlyS2-Panel/([^\\\\\x00-\x1f:]*)$#Du', $name, $m) || preg_match('#(^|/)\.\.?(/|$)|//|^/#', $m[1])) {
                throw new UpdateException('update.no.archive');
            }
            if ($m[1] === '' || str_ends_with($m[1], '/') || in_array(explode('/', $m[1])[0], self::KEEP, true)) {
                continue;
            }
            // The owner was told to delete it.
            if (str_starts_with($m[1], 'install/') && !is_dir("$this->root/install")) {
                continue;
            }
            $content = $archive->getFromIndex($i);
            is_dir(dirname("$folder/$m[1]")) || @mkdir(dirname("$folder/$m[1]"), 0755, true);
            if ($content === false || @file_put_contents("$folder/$m[1]", $content) !== strlen($content)) {
                throw new UpdateException('update.no.space');
            }
            $files[] = $m[1];
        }
        $archive->close();
        $code = (string) @file_get_contents("$folder/app/version.php");
        if (!is_file("$folder/index.php") || !str_contains($code, "const SP_VERSION = '$version';")) {
            throw new UpdateException('update.no.archive');
        }
        if (preg_match("/^const SP_PHP = '([\d.]+)';/m", $code, $m) && version_compare(PHP_VERSION, $m[1], '<')) {
            throw new UpdateException('update.no.php', ['version' => $m[1]]);
        }

        return $files;
    }

    /** @param list<string> $files */
    private function swap(array $files, string $new, string $backup): void
    {
        // Copied before the first change, so a full disk stops it while nothing has happened.
        foreach ($files as $file) {
            if (is_file("$this->root/$file") && !self::copy("$this->root/$file", "$backup/$file")) {
                throw new UpdateException('update.no.space');
            }
        }
        $closed = "$this->root/storage/locks/maintenance";
        @touch($closed);
        $done = [];
        try {
            foreach ($files as $file) {
                $done[] = $file;
                if (!self::copy("$new/$file", "$this->root/$file")) {
                    throw new RuntimeException($file);
                }
            }
        } catch (Throwable) {
            foreach ($done as $file) {
                is_file("$backup/$file") ? self::copy("$backup/$file", "$this->root/$file") : @unlink("$this->root/$file");
            }
            throw new UpdateException('update.no.file', ['file' => (string) end($done)]);
        } finally {
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            @unlink($closed);
        }
    }

    /** Whole or not at all: a request never reads half a file. */
    private static function copy(string $from, string $to): bool
    {
        is_dir(dirname($to)) || @mkdir(dirname($to), 0755, true);
        $mode = is_file($to) ? @fileperms($to) : false;
        if (!@copy($from, "$to.new")) {
            @unlink("$to.new");

            return false;
        }
        if ($mode !== false) {
            @chmod("$to.new", $mode & 0777);
        }

        return @rename("$to.new", $to);
    }

    /** The file and the folder it is renamed in; for a new folder, the nearest one there is. */
    private function canWrite(string $file): bool
    {
        if (is_dir($file)) {
            return false;
        }
        $folder = dirname($file);
        while (!file_exists($folder)) {
            $folder = dirname($folder);
        }

        return is_dir($folder) && is_writable($folder) && (!is_file($file) || is_writable($file));
    }

    private static function remove(string $folder): void
    {
        if (!is_dir($folder)) {
            return;
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item) {
            /** @var \SplFileInfo $item */
            $item->isDir() && !$item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($folder);
    }
}
