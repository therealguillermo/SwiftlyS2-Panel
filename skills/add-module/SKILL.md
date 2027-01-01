---
name: add-module
description: Add a module to SwiftlyS2 Panel, above all a custom one for somebody's own SwiftlyS2 plugin. Use when asked to add, create, write or install a panel module, or to show a plugin's data on the website.
---

# Add a module

A module is a folder in `modules/` that gives a plugin its pages. Nothing is registered elsewhere and nothing is compiled.
[`docs/MODULES.md`](../../docs/MODULES.md) is the reference: read it before you write code. This is the order to work in.

**Plugin or module?** A *plugin* is C# and runs on the game server. A *module* is PHP and runs in this panel. They meet only
in the database, so a plugin that stores nothing there has nothing for a module to show.

## 1. Choose the way

| Situation | Do |
|---|---|
| The plugin is in the README's list of supported plugins | Its module exists. Enable it under **Admin → Modules** and stop |
| Somebody gives you a finished module | Read its PHP first, since it runs with all the panel's rights. Copy it to `modules/<id>/`, then go to step 6 |
| A plugin of your own, or one without a module | Steps 2 to 7 |
| It should ship with the panel | Steps 2 to 7, then [`bundle-module`](../bundle-module/SKILL.md) |

## 2. Learn the plugin's tables

Find these out, and note where you read them:

- Every table and column you need, with exact capitals, and its type and unit: seconds or minutes, Unix time or `DATETIME`.
- How a player is identified. Most use SteamID64 in a `BIGINT`.
- Which connection of SwiftlyS2's `configs/database.jsonc` the plugin uses.
- When it writes: at once, every few minutes, or when a player leaves. It decides whether the website may write too.

Look in the plugin's migrations (often `Database/Migrations/`) and its queries, or in a database it has run on. If you have
neither, ask for the source or the output of `SHOW CREATE TABLE`. **Do not invent a schema.**

## 3. Copy the example

Choose an id: lowercase letters and digits, starting with a letter, not `core`. Here it is `duels`.

```sh
cp -r docs/examples/playtime modules/duels
```

Replace the example's names everywhere, in file names too:

| In the example | Yours |
|---|---|
| `playtime` in `module.json`, routes, permissions, views and language keys | `duels` |
| `Modules\Playtime` (namespaces) and `Modules\\Playtime\\Module` (`entry`) | `Modules\Duels` |
| `PlaytimeController`, `public/playtime.css` | `DuelsController`, `public/duels.css` |
| `playtime_players` and its columns | The tables from step 2 |

Then `grep -ri playtime modules/duels` may find only calls to the panel's own `$fmt->playtime()`, which formats seconds.

## 4. Write module.json

- `plugin.tables`: only the columns you read. The module cannot be enabled while one is missing, which is how an owner learns
  that the plugin is absent or too old.
- `connections`: a name of your choice, with the connection from step 2 as its `default`.
- `permissions`: each starts with `duels.`.
- `requires.panel`: the version in `app/version.php`, as `">=0.1"`.
- Leave out `settings`, `permissions` or `nav` that nothing uses.

## 5. Write the code

- **One class in `src/` knows the tables.** Controllers and views call it and hold no SQL.
- `register()`, `routes()` and `hooks()` run on every request: query nothing there, only inside the functions they pass on.
- `health()` also runs while the module is off. Use `$h->settings()`, not the container.
- Let a failed query fail. Do not turn it into an empty list.
- Every text is a key in `lang/en.json`, and every value in a view goes through `$e()` or `$t()`.
- No `style="…"`, `onclick` or inline `<script>`: the browser refuses them. Files go in `public/`.
- **Only if the website writes to the plugin's tables:** check the permission in the action as well as in the route, ask
  `Presence::reasonToWait($steamId)` first, and call `audit()` afterwards. The example's `reset()` does all three.

Use hooks to appear on other pages: `profile.overview` for a player's page, `landing.widgets` for the front page. The list is
in [`docs/MODULES.md`](../../docs/MODULES.md#hooks).

## 6. Try it

1. Open **Admin → Modules**. If your module is refused, the reason is shown there.
2. Enable it, and open its pages as a guest, a player and staff, and on a phone.
3. Look in `storage/logs`: a module that throws is logged and left out while the rest of the site stays up, so a missing page
   is often an error there.
4. Compare some numbers on the page with the table, and with what the game shows.
5. Enable it with no other module, and with all of them.

Use a copy of the database, or a test server, whenever the module writes.

## 7. Check and hand over

Run `composer analyse`, which also covers `modules/`.

`composer test` fails while a custom module lies in `modules/`, and that is no fault in it: `CombinationsTest` expects exactly
the modules that ship, and `TranslationsTest` looks for their texts in `app/lang/en.json`. Keep the module in a folder or
repository of its own and copy it in to run it, or follow [`bundle-module`](../bundle-module/SKILL.md).

Report the plugin version you worked from, where the schema came from, what you tried, and what you could not.

## When it goes wrong

| What you see | Likely cause |
|---|---|
| `"id" is "x", so the folder must be modules/x` | Folder and `id` differ |
| `"entry" must be Modules\<Name>\Module` | `<Name>` is not the id in other capitals, or the backslashes are not doubled in JSON |
| `The permission "x" must start with "duels."` | A name left over from the example |
| It names a missing table or column | The plugin has not run on that database yet, the connection is another one, or the capitals differ |
| A class is not found | `Modules\Duels\Foo` must be `modules/duels/src/Foo.php`. Only `Module.php` lies outside `src/` |
| A page shows `duels.title` instead of words | The key is not in `lang/en.json` |
