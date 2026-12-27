<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Http\{HttpException, Response};
use App\Core\Site\{Markup, Pages};

defined('SP_ROOT') || exit;

/** A page the owner wrote, such as the rules. */
final class PageController extends Controller
{
    public function show(string $slug): Response
    {
        $page = $this->c->get(Pages::class)->find($slug) ?? throw HttpException::notFound();

        return $this->view('pages/own', ['page' => $page, 'body' => $this->c->get(Markup::class)->render($page['body'])]);
    }
}
