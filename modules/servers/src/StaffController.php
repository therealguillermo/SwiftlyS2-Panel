<?php

declare(strict_types=1);

namespace Modules\Servers;

use App\Controllers\Controller;
use App\Core\Http\{Request, Response};
use App\Core\I18n\Phrase;
use App\Core\Site\{UploadException, Uploads};

defined('SP_ROOT') || exit;

/** How the servers are named, tagged and ordered on the website. */
final class StaffController extends Controller
{
    /** An address of digits only: a name would make every page wait for its lookup. */
    private const string QUERY = '/^(\d{1,3}(\.\d{1,3}){3}(:\d{1,5})?)?$/D';

    public function show(): Response
    {
        $servers = $this->c->get(ServerList::class)->everyone();
        $pictures = $this->meta()->pictures();

        return $this->view('servers::manage', [
            'servers' => $servers,
            'meta' => $this->meta(),
            'modes' => array_values(array_unique(array_filter(array_column($servers, 'mode')))),
            'pictures' => $pictures,
            'maps' => array_values(array_diff(
                array_unique(array_filter(array_map(static fn (Server $s): string => $s->map(), $servers))),
                array_keys($pictures),
            )),
        ]);
    }

    public function save(Request $request): Response
    {
        $known = array_column($this->c->get(ServerList::class)->everyone(), null, 'guid');
        $changes = [];
        foreach ($request->postArray('s') as $guid => $sent) {
            if (!isset($known[$guid]) || !is_array($sent)) {
                continue;
            }
            $text = static fn (string $key): string => is_string($sent[$key] ?? null) ? trim($sent[$key]) : '';
            $after = [
                'name' => mb_substr($text('name'), 0, 96),
                'mode' => mb_substr($text('mode'), 0, 32),
                'order' => max(0, min(999, (int) $text('order'))),
                'hidden' => $text('hidden') === '1',
                'query' => $text('query'),
            ];
            if (!preg_match(self::QUERY, $after['query'])) {
                return $this->to('servers.manage', flash: new Phrase('servers.no.address', ['address' => $after['query']]), tone: 'danger');
            }
            $before = $this->meta()->of((string) $guid);
            if ($before !== $after) {
                $changes[$guid] = ['before' => $before, 'after' => $after];
            }
        }
        foreach ($changes as $guid => $change) {
            $this->meta()->save((string) $guid, $change['after']);
            $this->audit($request, 'servers.update', 'server', (string) $guid, $change);
        }

        return $this->to('servers.manage', flash: 'servers.saved');
    }

    public function picture(Request $request): Response
    {
        $map = strtolower(trim($request->post('map')));
        if (!preg_match('/^[a-z0-9_.-]{1,64}$/D', $map)) {
            return $this->to('servers.manage', flash: 'servers.no.map', tone: 'danger');
        }
        $uploads = $this->c->get(Uploads::class);
        $pictures = $this->meta()->pictures();
        $old = $pictures[$map] ?? '';
        $file = $request->file('picture');
        try {
            $new = $request->post('do') === 'delete' || $file === null ? '' : $uploads->store($file, 'maps', 960);
        } catch (UploadException $e) {
            return $this->to('servers.manage', flash: Phrase::of($e), tone: 'danger');
        }
        if ($new === '' && $request->post('do') !== 'delete') {
            return $this->to('servers.manage', flash: 'servers.no.picture', tone: 'danger');
        }
        $this->meta()->savePictures(array_filter([$map => $new] + $pictures, static fn (string $p): bool => $p !== ''));
        $uploads->remove($old);
        $this->audit($request, $new === '' ? 'servers.map.delete' : 'servers.map.update', 'map', $map, ['before' => $old, 'after' => $new]);

        return $this->to('servers.manage', flash: new Phrase($new === '' ? 'servers.picture.removed' : 'servers.picture.saved', ['map' => $map]));
    }

    private function meta(): ServerMeta
    {
        return $this->c->get(ServerMeta::class);
    }
}
