<?php

declare(strict_types=1);

namespace App\Core\Update;

use App\Core\{Config, Settings};
use App\Core\Support\HttpClient;
use RuntimeException;

defined('SP_ROOT') || exit;

/**
 * Newer versions of this panel. Each release says in app/version.php which repository made it, so a fork updates from
 * itself and never turns back into the project it came from. 'updates' => ['repository' => 'owner/name'] in
 * config/config.php names another one, and '' turns this off.
 */
final readonly class Releases
{
    public function __construct(private Config $config, private Settings $settings, private HttpClient $http)
    {
    }

    /** 'owner/name', or null when this copy did not come from a release. */
    public function repository(): ?string
    {
        $name = $this->config->string('updates.repository', SP_REPOSITORY);

        return preg_match('#^[A-Za-z0-9-]+/[A-Za-z0-9._-]+$#D', $name) ? $name : null;
    }

    /** What the last check found, when it is newer than this version. */
    public function newer(): ?Release
    {
        $found = $this->settings->get('update', 'latest');
        if (!is_array($found) || ($found['repository'] ?? null) !== $this->repository()) {
            return null;
        }
        $text = static fn (string $key): string => is_string($found[$key] ?? null) ? $found[$key] : '';
        if ($text('zip') === '' || $text('checksum') === '' || version_compare($text('version'), SP_VERSION, '<=')) {
            return null;
        }

        return new Release($text('version'), $text('zip'), $text('checksum'), $text('page'));
    }

    /** When it last asked, as a Unix time. */
    public function checkedAt(): ?int
    {
        $at = $this->settings->get('update', 'checked_at');

        return is_int($at) ? $at : null;
    }

    /** @throws RuntimeException when GitHub does not answer */
    public function check(): void
    {
        $repository = $this->repository();
        if ($repository === null) {
            return;
        }
        try {
            $answer = json_decode($this->http->fetch("https://api.github.com/repos/$repository/releases/latest"), true);
        } catch (RuntimeException $e) {
            if ($e->getCode() !== 404) {
                throw $e;
            }
            $answer = null; // nothing is released yet
        }
        $this->settings->set('update', 'latest', is_array($answer) ? self::read($repository, $answer) : null);
        $this->settings->set('update', 'checked_at', time());
    }

    /**
     * @param array<array-key, mixed> $release GitHub's answer
     * @return array<string, string>|null null when it lacks the files an update needs
     */
    private static function read(string $repository, array $release): ?array
    {
        $tag = $release['tag_name'] ?? null;
        if (!is_string($tag) || !preg_match('/^v(\d+\.\d+\.\d+)$/D', $tag, $m)) {
            return null;
        }
        $files = [];
        foreach (is_array($release['assets'] ?? null) ? $release['assets'] : [] as $asset) {
            if (is_array($asset) && is_string($asset['name'] ?? null) && is_string($asset['browser_download_url'] ?? null)) {
                $files[$asset['name']] = $asset['browser_download_url'];
            }
        }
        $zip = $files["SwiftlyS2-Panel-v$m[1].zip"] ?? '';
        $checksum = $files["SwiftlyS2-Panel-v$m[1].zip.sha256"] ?? '';
        foreach ([$zip, $checksum] as $address) {
            if (!str_starts_with($address, "https://github.com/$repository/releases/download/")) {
                return null;
            }
        }

        return [
            'repository' => $repository,
            'version' => $m[1],
            'zip' => $zip,
            'checksum' => $checksum,
            'page' => "https://github.com/$repository/releases/tag/$tag",
        ];
    }
}
