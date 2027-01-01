---
name: bundle-module
description: Commit a module to the SwiftlyS2 Panel repository so that it ships with the panel. Use when a module under modules/ is to be part of this repository or a fork's releases, or when CombinationsTest or TranslationsTest fails after a module was added.
---

# Ship a module with the panel

First make the module work with [`add-module`](../add-module/SKILL.md). A module that ships follows a few more rules, which the
tests check. Look at `modules/online` for a small one and at `modules/economy` for one with tables.

This also goes for a fork that keeps its own modules in `modules/`, as its tests run on GitHub too. To keep merges from
upstream simple, a module can stay out of the repository instead: an update of the panel leaves modules it does not know alone.

## 1. Move the texts

A module that ships has no `lang/` folder. Move every key to `app/lang/en.json`, one per line beside the other modules' keys,
and to every other file in `app/lang/`. `TranslationsTest` fails on a key that is missing in any of them.

## 2. Add the plugin's tables as a fixture

If the module reads tables, add `tests/fixtures/plugins/<plugin>.php`. It returns `table => column => type`, from the plugin's
real migrations. `id` stands for an auto-increment key and `unique` for a list of columns:

```php
<?php

declare(strict_types=1);

// The tables of Duels 1.0.0, table => column => type (see PluginTestCase).
return [
    'duel_players' => ['Id' => 'id', 'SteamId64' => 'BIGINT', 'Wins' => 'INTEGER', 'unique' => ['SteamId64']],
];
```

## 3. Tell CombinationsTest

In `tests/Modules/CombinationsTest.php`:

- add the id to `MODULES`, in alphabetical order;
- add the fixture to the list in `setUp()`;
- add the connection's name to `connections` there, if it is not `default`.

It opens pages with every possible choice of modules, so each new one doubles how long it takes.

## 4. Write its own test

Add `tests/Modules/<Name>Test.php`, extending `PluginTestCase`. `EconomyTest` is a good example. `pluginModule()` makes the
tables and gives you the module's settings; run each test on every database with `#[DataProvider('databases')]`.

Test what would hurt if it were wrong: units and conversions against the plugin's own code, paging, and for anything that
writes, a player who is on a server and two changes at once.

## 5. Document it

- `README.md`: the lists of supported plugins and of modules, and the number of modules in the text.
- `docs/POC.md` §8: the plugin's tables, and who writes them when.

## 6. Check

```sh
composer install     # once
composer analyse
composer test        # on SQLite
```

To test another database as well, set `SP_TEST_DATABASE=mysql://user:pass@127.0.0.1:3306/panel_test`. Use an empty database made
for tests, never one that a plugin uses. GitHub runs MySQL, MariaDB and PostgreSQL for every pull request.
