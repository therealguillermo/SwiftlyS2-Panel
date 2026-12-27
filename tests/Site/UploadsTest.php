<?php

declare(strict_types=1);

namespace Tests\Site;

use App\Core\Site\{UploadException, Uploads};
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

#[RequiresPhpExtension('gd')]
final class UploadsTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/sp-uploads-' . bin2hex(random_bytes(4));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), [...(glob("$this->folder/*/*") ?: []), ...(glob("$this->folder/*.*") ?: [])]);
        array_map(rmdir(...), [...(glob("$this->folder/*") ?: []), $this->folder]);
    }

    /** @return array{tmp_name: string, error: int, size: int} */
    private function file(string $bytes, int $error = UPLOAD_ERR_OK): array
    {
        file_put_contents($name = "$this->folder/sent.bin", $bytes);

        return ['tmp_name' => $name, 'error' => $error, 'size' => strlen($bytes)];
    }

    private function png(int $width, int $height): string
    {
        ob_start();
        imagepng(imagecreatetruecolor(max(1, $width), max(1, $height)));

        return (string) ob_get_clean();
    }

    public function testAPictureIsDrawnAgainAndMadeSmaller(): void
    {
        $uploads = new Uploads($this->folder);
        $path = $uploads->store($this->file($this->png(400, 200) . '<?php evil();'), 'logo', 100);
        self::assertTrue(Uploads::isOurs($path), $path);
        $file = $this->folder . substr($path, 7);
        self::assertSame([100, 50], array_slice(getimagesize($file) ?: [], 0, 2));
        self::assertStringNotContainsString('evil', (string) file_get_contents($file));
        $uploads->remove($path);
        self::assertFileDoesNotExist($file);
    }

    public function testAnythingElseIsRefused(): void
    {
        foreach (['<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>', '<?php phpinfo();', "GIF89a\x01\0\x01\0", substr($this->png(4, 4), 0, 30), $this->png(4000, 3000)] as $bytes) {
            try {
                (new Uploads($this->folder))->store($this->file($bytes), 'logo', 100);
                self::fail(substr($bytes, 0, 20));
            } catch (UploadException) {
                $this->addToAssertionCount(1);
            }
        }
        self::assertFalse(Uploads::isOurs('uploads/logo/../../config/config.php'));
        $this->expectException(UploadException::class);
        (new Uploads($this->folder))->store($this->file('', UPLOAD_ERR_INI_SIZE), 'logo', 100);
    }
}
