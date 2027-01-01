# SwiftlyS2 Panel

Modular, feature-rich web panel for any CS2 project running the [SwiftlyS2](https://swiftlys2.net)
framework, simple to install and set up. I'm making the official SW2 panel website, which can be
hosted on regular web hosting services. It works on the same database tables the plugins use, and
each module adds its own pages and menu entries when it is enabled.

**No need to compile website files, run `nodejs`, `php artisan` or some other bs.**
Simply drop all of the files from the latest release archive onto your host and refresh the page. EZ :sunglasses:

## Live Demo Website (just design mockups): https://sw2panel.shmitz.xyz

> [!WARNING]
> It is still in its infant :baby: stage. Do not expect a fully working website until at least **January 2027** :bangbang:

> [!NOTE]
> This repo and the designs were created only a few hours ago, and I will add more details shortly.<br>
> The core and the modules below are written in PHP; the architecture document and the clickable HTML mockups they follow are here too.

> [!TIP]
> :raised_hands: Any plugin support requests or customizability requests are welcome!

## Supported plugins

Supported by this panel out of the box from day one:

- [Admins](https://github.com/SwiftlyS2-Plugins/Admins)
- [Economy](https://github.com/SwiftlyS2-Plugins/Economy) (tied to ShopCore)
- [ShopCore](https://github.com/SwiftlyS2-Plugins/ShopCore)
- [VIPCore](https://github.com/SwiftlyS2-Plugins/VIPCore)
- [Ranks](https://github.com/SwiftlyS2-Plugins/Ranks)
- [Cookies](https://github.com/SwiftlyS2-Plugins/Cookies) (for user settings)
- [WeaponSkins](https://github.com/samyycX/WeaponSkins) (WS)

## Modules

All eight are built and tested against the tables their plugins create, on MySQL or MariaDB,
PostgreSQL and SQLite. They have also run beside a local CS2 server and those plugins, with simulated players.
[A live run with real players](docs/LIVE-TESTS.md) and [some of the plan](docs/POC.md#22-state-of-the-code) are still to come.

| Module | Plugin tables it uses | Pages |
|---|---|---|
| Servers | Admins (`servers`, `player_sessions`), plus A2S queries | Server browser |
| Admins | Admins | Public bans and comms; staff ban, gag, mute and silence, lift and change lengths, and edit admins, groups and IP ban exclusions |
| Ranks | Ranks, WeaponStats, EloPoints, CustomCombos; Prestige from its config | Leaderboards, rank ladder, player statistics |
| WeaponSkins | WeaponSkins | Skin changer that honours the plugin's item permissions |
| VIPCore | VIPCore | VIP badges and tiers; staff grant, extend and remove |
| Economy | Economy | Balance leaderboards; staff add credits, and take them while the player is offline |
| Online check | None: asks the game servers how many play | None. Without Admins, it lets the shop open while the servers are empty |
| Shop | ShopCore and its modules: item state in Cookies' `PlayerCookies`, credits in Economy, `shopcore_ledger` | Shop with credits, inventory and history; buying and selling while off the servers; staff ledger, credits and catalog |

Enable any of them, in any combination; only the shop needs another one, for its credits. For a plugin
that is not here, [write your own module](docs/MODULES.md): there is a guide and a working example.

## Make it yours

Everything a visitor sees can be changed in the admin area, without touching a file:

- **Content**: logo, pictures, headline and texts, your own pages (rules, a guide) and links (Discord, your store)
- **Theme**: colours, corners and font, with presets
- **Layout**: where the menu is, what is in it and what it is called, and which panels each page shows
- **Servers**: names, game modes to filter by, order, map pictures
- **Shop items**: icons, colours and pictures

The panel is in English. Other languages are written and confirmed by native speakers.
[Another language](docs/POC.md#17-internationalisation) is one file: a translated copy of [`app/lang/en.json`](app/lang/en.json).
Once there is a second one, the owner chooses the site's language and each player can choose their own.

## Keep it running

- **Names and pictures**: paste a free Steam Web API key under **Admin → Settings**. Without one, everything else still works.
- **Background tasks** run by themselves after visits. If your host has cron, **Admin → Settings** shows the line to use instead.
- **Updates**: **Admin → Updates** installs a new release with one click, or upload it over the old one with SFTP. A fork's
  releases update from that fork.

## Contents

| Path | What it is |
|---|---|
| [`docs/POC.md`](docs/POC.md) | Toolset, architecture, file and database structure, module system, each plugin's table contract, roles and permissions, theming and layout, security, install and update, roadmap, open questions |
| [`docs/LIVE-TESTS.md`](docs/LIVE-TESTS.md) | What still has to be tested by a person in the game, as a checklist |
| [`docs/MODULES.md`](docs/MODULES.md) | How to write a module for your own plugin, with [an example](docs/examples/playtime) to start from |
| [`skills/`](skills/README.md) | Step-by-step skills for agents and people: adding a module, and shipping one with the panel |
| [`design/mockups/`](design/mockups/index.html) | Static mockups: landing, servers, punishments, leaderboard, player profile, skin changer, shop, admin dashboard, roles, theme editor, layout editor, admins and groups, shop administration, design system |

## Viewing the mockups

Serve the folder and open `index.html`:

```powershell
cd design/mockups
php -S localhost:8000      # or: python -m http.server 8000
```

The bar at the bottom of each page switches the viewer (guest, a VIP player, a player without VIP,
staff), the colour preset, the menu (top bar, or a side bar on the left or right) and the content
width (centred or full width). The VIP player is on a server and the other player is not, so the
shop shows both its locked and its open state. As staff, the admin dashboard's module switches show
and hide each module's pages and menu entries, and **Admin → Layout** sets the menu position and
content width for everyone and reorders the menu, the landing page's panels and the player page's tabs.

The sample data follows the plugins' real table shapes, units and encodings. Names, IP addresses
(TEST-NET ranges) and figures are made up.

## Bundled assets

| Asset | Licence |
|---|---|
| Bootstrap 5.3.8, Bootstrap Icons 1.13.2 | MIT |
| Barlow Semi Condensed, Noto Sans, Noto Sans Mono | SIL Open Font License 1.1 |
| Item catalog subset in `sample-data.js` | [ByMykel/CSGO-API](https://github.com/ByMykel/CSGO-API), MIT; images load from Steam's CDN |

The panel itself is licensed under the [AGPL-3.0](LICENSE).
