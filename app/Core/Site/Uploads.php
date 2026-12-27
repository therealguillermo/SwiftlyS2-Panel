<?php

declare(strict_types=1);

namespace App\Core\Site;

use finfo;
use GdImage;
use RuntimeException;

defined('SP_ROOT') || exit;

/** Images in uploads/ (POC §15): recognised by their content, drawn again where GD is there, under a random name. */
final readonly class Uploads
{
    public const string ACCEPT = 'image/png,image/jpeg,image/webp';

    private const array TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    private const int MAX_BYTES = 8 * 1024 * 1024;
    /** Decoded it takes four bytes a pixel, which must fit in a shared host's memory limit. */
    private const int MAX_PIXELS = 9_000_000;

    public function __construct(private string $folder)
    {
    }

    /**
     * @param array{tmp_name: string, error: int, size: int} $file
     * @param int $side the longest the picture needs to be; a larger one is made smaller
     * @return string its path below the panel, "uploads/logo/3f….webp"
     * @throws UploadException saying what is wrong with it
     */
    public function store(array $file, string $kind, int $side): string
    {
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > self::MAX_BYTES) {
            throw new UploadException('The image is too large for this host. Use one below ' . min(8, max(1, (int) ini_get('upload_max_filesize'))) . ' MB.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new UploadException('The image did not arrive. Try again.');
        }
        $type = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $size = isset(self::TYPES[$type]) ? @getimagesize($file['tmp_name']) : false;
        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            throw new UploadException('Use a PNG, JPEG or WebP image.');
        }
        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw new UploadException("The image is $size[0] × $size[1] pixels, which is too many. 3840 × 2160 fits.");
        }
        $drawn = $this->redraw($file['tmp_name'], $side);
        $path = "$kind/" . bin2hex(random_bytes(12)) . '.' . ($drawn === null ? self::TYPES[$type] : 'webp');
        if (!is_dir("$this->folder/$kind") && !@mkdir("$this->folder/$kind", 0755, true) && !is_dir("$this->folder/$kind")) {
            throw new UploadException('uploads/ is not writable. Allow it over SFTP (755).');
        }
        if (@file_put_contents("$this->folder/$path", $drawn ?? (string) file_get_contents($file['tmp_name'])) === false) {
            throw new UploadException('uploads/ is not writable. Allow it over SFTP (755).');
        }
        @chmod("$this->folder/$path", 0644);

        return "uploads/$path";
    }

    public function remove(string $path): void
    {
        if (self::isOurs($path)) {
            @unlink("$this->folder/" . substr($path, 8));
        }
    }

    public static function isOurs(mixed $path): bool
    {
        return is_string($path) && preg_match('#^uploads/[a-z]+/[0-9a-f]{24}\.(?:png|jpg|webp)$#D', $path) === 1;
    }

    /** Redrawn, a file keeps nothing that is not picture: no metadata, no code. Null without GD. */
    private function redraw(string $file, int $side): ?string
    {
        if (!function_exists('imagewebp')) {
            return null;
        }
        $image = @imagecreatefromstring((string) file_get_contents($file));
        if (!$image instanceof GdImage) {
            throw new UploadException('The image is damaged. Save it again and retry.');
        }
        imagepalettetotruecolor($image);
        [$w, $h] = [imagesx($image), imagesy($image)];
        $scale = min(1, $side / max($w, $h));
        $out = imagecreatetruecolor(max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopyresampled($out, $image, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
        ob_start();
        $isDrawn = imagewebp($out, null, 86);
        $bytes = (string) ob_get_clean();

        return $isDrawn && $bytes !== '' ? $bytes : throw new RuntimeException('GD could not write the image.');
    }
}
