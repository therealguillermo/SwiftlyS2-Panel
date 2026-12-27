<?php

declare(strict_types=1);

namespace Modules\WeaponSkins;

use App\Controllers\Controller;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\Translator;
use App\Core\Module\ModuleManager;
use App\Core\Support\{HttpClient, Log};
use RuntimeException;

defined('SP_ROOT') || exit;

/** Admin -> Skins: downloads the item catalog, one list per request so that no request runs into a time limit. */
final class CatalogController extends Controller
{
    public function show(): Response
    {
        $catalog = $this->c->get(Catalog::class);
        $kinds = [];
        foreach (Catalog::KINDS as $kind => $file) {
            $at = $catalog->updatedAt($kind);
            $kinds[$kind] = ['file' => $file, 'at' => $at, 'count' => $at === null ? 0 : $catalog->count($kind)];
        }

        return $this->view('weaponskins::catalog', [
            'kinds' => $kinds,
            'source' => $this->source(),
            'permissions' => $this->c->get(ItemPermissions::class),
        ]);
    }

    /** The page's script asks for JSON and goes through the lists one by one; without it each has its button. */
    public function update(Request $request): Response
    {
        if (!$this->user()->can('weaponskins.catalog')) {
            throw HttpException::forbidden('weaponskins.catalog');
        }
        $kind = $request->post('kind');
        if (!isset(Catalog::KINDS[$kind])) {
            throw HttpException::notFound('The catalog has no such list.');
        }
        $isScript = str_contains($request->header('Accept'), 'application/json');
        try {
            $count = $this->c->get(Catalog::class)->import($kind, $this->c->get(HttpClient::class), $this->source());
        } catch (RuntimeException $e) {
            $this->c->get(Log::class)->error("catalog $kind", $e);

            return $isScript ? Response::json(['error' => $e->getMessage()], 502) : $this->to('weaponskins.catalog', flash: $e->getMessage(), tone: 'danger');
        }
        $this->audit($request, 'weaponskins.catalog.update', 'catalog', $kind, ['items' => $count]);

        return $isScript ? Response::json(['count' => $count]) : $this->to('weaponskins.catalog', flash: $this->c->get(Translator::class)->get('weaponskins.catalog.done', ['count' => $count]));
    }

    private function source(): string
    {
        return $this->c->get(ModuleManager::class)->settings('weaponskins')->string('catalog');
    }
}
