<?php defined('SP_ROOT') || exit;
$v->extend('layouts/base', ['title' => $title ?? '', 'active' => $active ?? '', 'styles' => $styles ?? [], 'scripts' => $scripts ?? []]);
echo $v->content();
