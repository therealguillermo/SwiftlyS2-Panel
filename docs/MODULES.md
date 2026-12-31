# Writing a module

A module gives a plugin its pages in the panel. The panel ships with some; yours works the same way
and needs no change to the panel's own files. You need some PHP and SQL, and nothing to compile.

Start from [`docs/examples/playtime`](examples/playtime), a small module that works: a leaderboard, a
panel on the player page, a staff action, names and an online check. The panel's tests run it.

## Try the example

1. Copy `docs/examples/playtime` to `modules/playtime` on your host.
2. Make its table in the database that your plugins use:

   ```sql
   CREATE TABLE playtime_players (
     steam_id BIGINT PRIMARY KEY, name VARCHAR(64) NOT NULL,
     minutes INTEGER NOT NULL, last_seen BIGINT NOT NULL
   );
   INSERT INTO playtime_players VALUES (76561198000000001, 'Ace', 754, 0);
   ```
3. Open **Admin → Modules** and enable **Playtime**. Then open `/playtime`.

## Make it yours

Choose an id: lowercase letters and digits, such as `duels`. These must agree:

| What | Example |
|---|---|
| Folder | `modules/duels/` |
| `id` in `module.json` | `duels` |
| `entry` in `module.json` | `Modules\\Duels\\Module` |
| Namespace of the classes | `Modules\Duels` |
| Start of every permission | `duels.` |

Start route names, translation keys and CSS classes with the id too, so that they cannot clash.

```
modules/duels/
├── module.json       what it is and needs; read before any of its PHP runs
├── Module.php        what the panel calls
├── src/              your classes: Modules\Duels\Players is src/Players.php
├── views/            templates: duels::index is views/index.php
├── lang/en.json      every text you show; another language is another file beside it.
│                     What it lacks is shown in English
├── public/           served to visitors; public/duels.css is loaded on every page
└── migrations/       only for tables of the panel's own
```

Every PHP file starts with `defined('SP_ROOT') || exit;` after its namespace and imports.

## module.json

| Key | Meaning |
|---|---|
| `id`, `name`, `version`, `entry` | Required |
| `description`, `icon` | For **Admin → Modules**. Icons are [Bootstrap Icons](https://icons.getbootstrap.com) names |
| `requires` | `panel` and `php` as `">=0.1"`; `modules` that must be enabled; `services` that some module must provide |
| `provides` | Services this module offers to others, see [Credits](#credits) |
| `plugin` | `name`, and `tables`: each table with the columns you read. The module cannot be enabled while one is missing. With `ledger` and `minVersion`, the table where the plugin lists its migrations and the one you need, an older plugin gives a warning |
| `connections` | Databases by a name of your choice, with the `default` from the server's `database.jsonc`. The owner can pick another in the settings. `plugin.tables` are looked for in the first |
| `permissions` | Key and what it allows. They appear under **Admin → Roles** |
| `settings` | `type` (`string`, `int`, `bool`, `json`), `default`, `label`, `help` and an optional `pattern`. The settings page is made from these; a `json` setting also takes a pasted `.jsonc` file |
| `nav` | Menu entries: `area` (`public` or `admin`), `label` (a translation key), `route`, `icon`, `weight`, `permission` |

`name`, `description`, every `label` and `help`, and what a permission allows are texts, see [Texts](#texts).

## Module.php

| Method | For |
|---|---|
| `register(Container $c)` | Your classes, each built when first asked for |
| `routes(Router $r)` | `$r->get(name, path, handler, permission)` and `$r->post(...)`. Paths take `{name}` or `{name:regex}` |
| `hooks(Hooks $h)` | What you add to other pages, see below |
| `health(Health $h)` | Your own checks: `ok()`, `warn()`, or `fail()`, which keeps the module from being enabled. It also runs while the module is off, so use `$h->settings()` and not the container |

A module that fails is logged in `storage/logs` and left out. The rest of the site stays up.

## Hooks

`$h->on('hook', fn, weight)`: lower weights come first. Return `null` to add nothing.

| Hook | You get | You return |
|---|---|---|
| `landing.widgets`, `admin.dashboard` | — | `Panel` |
| `landing.figures`, `admin.figures` | — | `Figure`, a number with a label and an icon |
| `profile.overview`, `profile.tabs` | SteamID | `Panel` |
| `profile.header` | SteamID | `Raw`, a badge |
| `nav.public`, `nav.admin`, `nav.footer` | — | `NavEntry`, when an entry depends on something; otherwise use `nav` in `module.json` |
| `player.search` | what was typed | list of `[steamId, name]` |
| `player.name` | list of SteamIDs | `steamId => name` for those you know |
| `player.online` | SteamID | `true`, `false`, or `null` when you cannot tell, see [Writing](#writing-to-a-plugins-table) |
| `role.sources` | — | `RoleSource`, so that a role can follow your plugin's groups |
| `game.permissions` | SteamID | the in-game permissions your plugin gives them |
| `game.servers` | — | list of `GameServer`, when your plugin knows the servers, see [Game servers](#game-servers) |
| `changed` | `Change` | nothing, see [When something changes](#when-something-changes) |
| `cron` | — | `Task`, see [Repeating work](#repeating-work) |

A `Panel` has an id that must stay the same between versions (the owner's layout is saved by it), a
translation key, a function that draws it (its heading too), a size, and optionally a permission.

You can offer hooks too. Name one after your id and ask it where others may add something:
`$c->get(Hooks::class)->collect('duels.match', $matchId)` returns what every other module answered, and `[]` when
there is none. Say in your README what it gives and expects. Neither module then needs the other.

## Pages and templates

Extend `App\Controllers\Controller`. It has `view()`, `user()`, `to()` for a redirect with a message,
and `audit()`. `throw HttpException::notFound()` or `::forbidden($permission)` ends a request.
Both the message of `to()` and that of `notFound()` are texts, as below.

Templates are PHP files. These are always there:

| Name | What it does |
|---|---|
| `$e($text)` | Escapes. **Print nothing from a database or a visitor without it** |
| `$t('duels.title')` | The text from `lang/`, escaped |
| `$url('duels.index')`, `$csrf()` | A link to a route; what every `method="post"` form needs: the token, and an id by which a double click counts once |
| `$v->extend('layouts/public', [...])` | The site around the page; `layouts/admin` for staff pages |
| `$v->partial('partials/player', [...])` | A player's picture, name and link. `partials/pager` pages through a list |
| `$fmt`, `$user` | Dates, times and numbers; who is looking: `$user->can('duels.manage')` |

Styles and scripts go in files in `public/`: the browser refuses `style="…"`, `<script>` with code in
it and `onclick`. Take colours from the theme, such as `var(--sp-accent)`, and the owner's theme
applies. The shared classes are in [the design system](../design/mockups/design-system.html).

## Reading and writing tables

`$settings->connection('duels')` gives a connection to MySQL, MariaDB or PostgreSQL, with `all()`,
`one()`, `value()`, `execute()`, `insert()`, `upsert()` and `transaction()`.

- `transaction()` runs its function again after a deadlock, so change nothing else inside it.
- Pass values as parameters: `WHERE steam_id = :id`. Never build SQL from what a visitor sent.
- Use `$db->quote('Name')` for table and column names with capitals or that are SQL words.
- A SteamID is text in PHP. Cast it with `(int)` only for the query.
- Never create or change a plugin's table: that is the plugin's job.
- Let a failed query fail. The panel shows an error page or leaves the panel out; an empty list would
  tell players that they have nothing, and saving over it would make that true.
- On MySQL, text columns made with FluentMigrator's `AsString()` refuse emoji. Take them out of a name,
  or say so to whoever typed one, before you write.
- For data of the panel's own, add `migrations/0001_first.php`. It returns a function that takes a
  `Schema`; every table gets the panel's prefix. Do not edit one that you have released.

### Writing to a plugin's table

Many plugins keep a player in memory while they play and save them later. Written meanwhile, your
change is lost, or is spent twice. Ask first, for the player whose data you write:

```php
$wait = $this->c->get(Presence::class)->reasonToWait($steamId); // null: they are gone, go on
```

The answer comes from every enabled module that knows who is on. **Admins** sees each player.
**Online check** asks the game servers how many play, so it can only tell while all are empty. If your
plugin records who is on, answer `player.online` as the example does, and nobody needs either.

Answer `true` until half a minute after a player left, and `null` when you are not sure. A wrong
`false` lets players spend credits twice. One module saying `true` is enough to wait.

Check the permission in the action as well as in the route, and call `audit()` after a staff change.

## Repeating work

For what should happen without a visitor asking, such as cleaning up or fetching a list:

```php
$h->on('cron', static fn (): Task => new Task('duels.cleanup', 86_400, static fn () => $c->get(Duels::class)->cleanUp()));
```

`App\Core\Schedule\Task` takes an id that starts with yours, the seconds between two runs (60 at least) and the
work. It runs from `cron.php` where the host has cron, and otherwise after a page has been sent. So keep it short: do a
part each time, and leave the rest for the next. It can run later than planned, and never twice at once. If it throws, that is
logged, shown to the owner, and tried again within ten minutes. Never write a player's data in it without asking
[who is online](#writing-to-a-plugins-table).

## When something changes

Every `audit()`, yours too, is told to the modules that listen, once the page has been sent. It is how a module can post
bans to Discord or count what is sold, without the module that did it knowing:

```php
$h->on('changed', static function (Change $change) use ($c): void {
    if ($change->action === 'admins.bans.create') {
        $c->get(Webhook::class)->post($change);
    }
});
```

`App\Core\Module\Change` has the `action`, who did it (`by`, a SteamID), the `targetType` and `targetId`, and `details` that
differ per action. **Admin → Audit log** shows them all; do something on the site and look. Ignore actions and details
that you do not know, because more will come.

- Only what is done on the website is told. For what happens in game, read the plugin's table in a [task](#repeating-work).
- An address that was banned is the `targetId` itself, and other details can be private too. Choose what you pass on.
- Keep it short, and do not count on it: it is told once, and is lost if that fails. For what must arrive, note it in a
  table of your own and send it in a task.
- An update of the panel itself is not told.

## Game servers

`$c->get(GameServers::class)->all()` lists the community's servers, and `find($id)` gives one: `id`, `name`, `address`, `isUp`,
`map`, `players` and `slots`. What is not known is `null`. The Servers module answers with those that the owner shows, under
the GUID that Admins gives each. Without a module that knows any, the list is empty, so your pages must do without.

If your plugin knows the servers, answer the hook `game.servers` with a list of `App\Core\Module\GameServer`. Use named
arguments. When two modules give the same `id`, the first one counts.

## Players' names and pictures

`$v->partial('partials/avatar', ['name' => …, 'steamId' => …])`, and `partials/player`, show a player's Steam picture when
the owner has set a Steam Web API key, and an initial otherwise. You do nothing for it: all pictures of a page are looked
up in one query, and players the panel has not seen are fetched later.

## Credits

The shop does not know Economy. It asks for *a module that provides credits*, so a plugin with credits
of its own can take Economy's place:

1. Write `"provides": ["credits"]` in `module.json`.
2. Implement [`App\Core\Module\Credits`](../app/Core/Module/Credits.php): `balance`, `add`, `take` and
   `takeUpTo`. Amounts are hundredths, so 12.50 is `1250`; `App\Core\Support\Money` converts.
   `modules/economy/src/Wallets.php` shows how to keep two changes at once from losing one.
3. In `register()`: `$c->set(Credits::class, static fn (Container $c) => new MyCredits(...));`

Only one enabled module can provide credits. To spend them in your own module, write
`"requires": { "services": ["credits"] }` and use `$c->get(Credits::class)`.

ShopCore itself always uses Economy in game. Replace it on the website only if your servers sell with
other credits too, or the website and the game will not agree.

## Texts

Wherever the panel takes a text, you can give a key from your `lang/en.json` or the words themselves. Words are
shown as they are in every language; a key can be translated, by you or by whoever adds a file to `lang/`.

```php
return $this->to('duels.index', [], 'duels.saved');                                      // a key
return $this->to('duels.index', [], new Phrase('duels.renamed', ['name' => $name]));     // "duels.renamed": "{name} is saved."
$h->warn('duels.old', ['version' => $version]);                                          // in health()
throw new Refusal('duels.no.length', ['max' => 30]);                                     // in a class of yours
```

`App\Core\I18n\Phrase` is a key with its values, translated when it is shown. A value can be another `Phrase`, or a list,
which is joined with commas. Throw `App\Core\I18n\Refusal` for input that cannot be used, and show the reason with
`Phrase::of($e)`: `$e->getMessage()` holds only the key. In a template, `$t()` takes a key, words or a `Phrase`.

A few texts of the panel are free to use, such as `error.notsteam`. Leave names as the plugin writes them, and logs
in English.

## Keep what others depend on

Once your module is on somebody's site, these are promises: its id, permissions, setting names and what
their defaults mean, route names and addresses, panel ids, translation keys, `audit()` actions, hooks you offer,
and released migrations.
Add to them freely. Rename one and roles, saved settings, layouts or links stop working without an
error; if you must, understand the old name too for a release.

Permissions match as in SwiftlyS2: `duels.*` grants `duels` and everything below it, `*` grants all.
So never use one to mean "only": everyone with `*` passes it.

The panel itself is not 1.0 yet. What this guide describes can still change until then, so say in `requires` which
version you wrote for.

## Before you share it

- Enable it with no other module, and with all of them.
- Look at its pages as a guest, as a player and as staff, and on a phone.
- Say which version of the plugin you tested with.
- A module runs with all the rights of the panel, so only install one from someone you trust.
