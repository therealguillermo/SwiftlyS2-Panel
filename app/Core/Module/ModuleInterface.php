<?php

declare(strict_types=1);

namespace App\Core\Module;

use App\Core\Container;
use App\Core\Http\Router;

defined('SP_ROOT') || exit;

/**
 * A module's entry class, Modules\<Id>\Module. It is built without arguments, and only once the module is enabled:
 * the panel lists a module from its module.json, before any of its PHP runs.
 */
interface ModuleInterface
{
    /** Repositories and services. Do not query here: this runs on every request. */
    public function register(Container $c): void;

    /** Pages, fragments and JSON endpoints. */
    public function routes(Router $r): void;

    /** What the module adds to the menu, the landing page, player pages and roles. See Hooks. */
    public function hooks(Hooks $h): void;

    /** Checks beyond the manifest's tables, which the panel probes itself. Runs without register() while the module is off. */
    public function health(Health $h): void;
}
