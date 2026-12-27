<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\Site\{Address, Markup, Pages, Site, UploadException, Uploads};

defined('SP_ROOT') || exit;

/** The home page's words and pictures, the owner's own pages, and their links. */
final class ContentController extends Controller
{
    private const string ICON = '/^[a-z0-9-]{0,48}$/D';
    private const int BODY_LENGTH = 50_000;

    public function show(): Response
    {
        return $this->view('admin/content/index', [
            'site' => $this->c->get(Site::class)->all(),
            'pages' => $this->pages()->all(),
            'links' => $this->pages()->links(),
        ]);
    }

    public function save(Request $request): Response
    {
        $site = $this->c->get(Site::class);
        $uploads = $this->c->get(Uploads::class);
        $before = $site->all();
        $after = [];
        foreach (Site::TEXTS as $key => $length) {
            $after[$key] = mb_substr(trim($request->post($key)), 0, $length);
        }
        if ($after['address'] !== '' && !Address::isAllowed($after['address'])) {
            return $this->refuse('The button needs an address such as https://… or /servers.');
        }
        $new = [];
        try {
            foreach (Site::IMAGES as $key => $side) {
                $file = $request->file($key);
                $after[$key] = $new[] = $file !== null ? $uploads->store($file, $key, $side) : ($request->post("remove_$key") === '1' ? '' : $before[$key]);
            }
        } catch (UploadException $e) {
            array_map($uploads->remove(...), array_diff($new, $before));

            return $this->refuse($e->getMessage());
        }
        $site->save($after);
        array_map($uploads->remove(...), array_diff(array_intersect_key($before, Site::IMAGES), $after));
        $this->audit($request, 'panel.content.update', 'content', 'site', ['before' => array_diff_assoc($before, $after), 'after' => array_diff_assoc($after, $before)]);

        return $this->to('admin.content', flash: 'Saved. Every visitor sees it now.');
    }

    public function page(string $id): Response
    {
        return $this->form($id === 'new' ? null : (int) $id, $id === 'new' ? null : $this->existing((int) $id));
    }

    public function savePage(Request $request, string $id): Response
    {
        $old = $id === 'new' ? null : $this->existing((int) $id);
        $page = [
            'slug' => strtolower(trim($request->post('slug'))),
            'title' => trim($request->post('title')),
            'body' => str_replace("\r\n", "\n", $request->post('body')),
            'icon' => trim($request->post('icon')),
            'menu' => $request->post('menu'),
            'home' => $request->post('home'),
        ];
        $other = $this->pages()->find($page['slug']);
        $wrong = match (true) {
            $page['title'] === '' || mb_strlen($page['title']) > 64 => 'Give the page a title of at most 64 characters.',
            preg_match('/^[a-z0-9][a-z0-9-]{0,47}$/D', $page['slug']) !== 1 => 'The address may use a–z, 0–9 and hyphens.',
            $other !== null && $other['id'] !== ($old['id'] ?? null) => 'Another page already has that address.',
            mb_strlen($page['body']) > self::BODY_LENGTH => 'The text is longer than 50,000 characters.',
            preg_match(self::ICON, $page['icon']) !== 1 => 'The icon is a name from icons.getbootstrap.com, such as book-fill.',
            !in_array($page['menu'], Pages::MENUS, true) || !in_array($page['home'], Pages::SIZES, true) => 'Choose one of the options.',
            default => null,
        };
        if ($wrong !== null) {
            return $this->form($old['id'] ?? null, $page, $wrong);
        }
        $saved = $this->pages()->save($old['id'] ?? null, $page);
        $this->audit($request, $old === null ? 'panel.page.create' : 'panel.page.update', 'page', (string) $saved, ['before' => $old, 'after' => $page]);

        return $this->to('admin.content', flash: "“{$page['title']}” is saved.");
    }

    public function deletePage(Request $request, int $id): Response
    {
        $page = $this->existing($id);
        $this->pages()->delete($id);
        $this->audit($request, 'panel.page.delete', 'page', (string) $id, ['before' => $page]);

        return $this->to('admin.content', flash: "“{$page['title']}” is deleted.");
    }

    public function saveLink(Request $request): Response
    {
        $id = (int) $request->post('id');
        $before = array_column($this->pages()->links(), null, 'id')[$id] ?? null;
        if ($id !== 0 && $before === null) {
            throw HttpException::notFound('There is no such link.');
        }
        if ($request->post('do') === 'delete' && $before !== null) {
            $this->pages()->deleteLink($id);
            $this->audit($request, 'panel.link.delete', 'link', (string) $id, ['before' => $before]);

            return $this->to('admin.content', flash: "The link “{$before['label']}” is deleted.");
        }
        $link = [
            'area' => $request->post('area') === 'footer' ? 'footer' : 'public',
            'label' => trim($request->post('label')),
            'url' => trim($request->post('url')),
            'icon' => trim($request->post('icon')),
            'newTab' => $request->post('new_tab') === '1',
        ];
        $wrong = match (true) {
            $link['label'] === '' || mb_strlen($link['label']) > 64 => 'Give the link a name of at most 64 characters.',
            !Address::isAllowed($link['url']) => 'A link needs an address such as https://discord.gg/… or /servers.',
            preg_match(self::ICON, $link['icon']) !== 1 => 'The icon is a name from icons.getbootstrap.com, such as discord.',
            default => null,
        };
        if ($wrong !== null) {
            return $this->refuse($wrong);
        }
        $saved = $this->pages()->saveLink($before === null ? null : $id, $link);
        $this->audit($request, $before === null ? 'panel.link.create' : 'panel.link.update', 'link', (string) $saved, ['before' => $before, 'after' => $link]);

        return $this->to('admin.content', flash: "The link “{$link['label']}” is saved.");
    }

    /** @param array<string, mixed>|null $page */
    private function form(?int $id, ?array $page, ?string $error = null): Response
    {
        return $this->view('admin/content/page', [
            'id' => $id,
            'page' => $page ?? ['slug' => '', 'title' => '', 'body' => '', 'icon' => '', 'menu' => 'footer', 'home' => ''],
            'error' => $error,
            'preview' => $page === null ? null : $this->c->get(Markup::class)->render((string) $page['body']),
        ], $error === null ? 200 : 422);
    }

    /** @return array{id: int, slug: string, title: string, body: string, icon: string, menu: string, home: string} */
    private function existing(int $id): array
    {
        return $this->pages()->find($id) ?? throw HttpException::notFound('There is no such page.');
    }

    private function refuse(string $why): Response
    {
        return $this->to('admin.content', flash: $why, tone: 'danger');
    }

    private function pages(): Pages
    {
        return $this->c->get(Pages::class);
    }
}
