<?php

declare(strict_types=1);

namespace Modules\Vipcore;

use App\Core\I18n\Translator;
use App\Core\Support\Cache;

defined('SP_ROOT') || exit;

/** The groups as the landing page and /vip show them. */
final readonly class Tiers
{
    public function __construct(private Groups $groups, private Grants $grants, private Cache $cache, private Translator $texts)
    {
    }

    /** @return list<array{name: string, tone: string, text: string, features: list<string>, members: int}> */
    public function all(): array
    {
        $counts = $this->cache->remember('vipcore.members', 60, $this->grants->counts(...));
        $tiers = [];
        foreach ($this->groups->all() as $key => $group) {
            $tiers[] = [
                'name' => $group['name'],
                'tone' => $this->groups->tone($key),
                'text' => $group['text'],
                'features' => array_map($this->feature(...), $group['features']),
                'members' => (int) ($counts[$key] ?? 0),
            ];
        }

        return $tiers;
    }

    /** vip.antiflash as its module calls it. One this panel does not know is called by its key: vip.my_perk, My perk. */
    private function feature(string $key): string
    {
        $name = strtolower((string) preg_replace('/^vip\./i', '', $key));

        return $this->texts->has("vipcore.feature.$name") ? $this->texts->get("vipcore.feature.$name") : ucfirst(str_replace(['_', '-', '.'], ' ', $name));
    }
}
