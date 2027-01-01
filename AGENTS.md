# Instructions for agents

SwiftlyS2 Panel is a PHP 8.3 web panel for CS2 servers that run SwiftlyS2. It has no build step and no runtime
dependencies. Each feature is a module in `modules/`, working on the database tables of a SwiftlyS2 plugin.

## Use the skills

`skills/` holds step-by-step instructions for the common jobs. **Before you start one of these, read its `SKILL.md` in
full and follow it:**

| Job | Skill |
|---|---|
| Add a module, above all a custom one for somebody's own plugin | [`skills/add-module/SKILL.md`](skills/add-module/SKILL.md) |
| Ship a module with the panel: commit it under `modules/` in this repository | [`skills/bundle-module/SKILL.md`](skills/bundle-module/SKILL.md) |

If a skill is wrong or lacks a step, correct it in the same change. [`skills/README.md`](skills/README.md) says how to add one.

## Always

- A module never needs a change to the panel's own files. If yours seems to, look for a hook in
  [`docs/MODULES.md`](docs/MODULES.md) first.
- Never create or alter a plugin's table, and never guess its columns: read them from the plugin's source or a real database.
- Escape what you print with `$e()`, pass values to SQL as parameters, and ask `Presence` before writing a player's data.
- Keep credentials out of the repository. `config/`, `storage/` and `uploads/` are ignored by git for that reason.
- Check with `composer analyse` and `composer test` (PHP 8.3 or newer, and `composer install` once). If you could not run
  them, say so.
