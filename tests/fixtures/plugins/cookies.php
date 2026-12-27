<?php

declare(strict_types=1);

// The table of Cookies, table => column => type (see PluginTestCase). SteamId64 is unique only from 1.0.15 on.
return [
    'PlayerCookies' => ['Id' => 'id', 'SteamId64' => 'BIGINT', 'Data' => 'TEXT'],
];
