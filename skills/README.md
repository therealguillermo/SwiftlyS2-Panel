# Skills

Instructions for agents, and for people who would rather follow steps than read the whole guide. Each folder is one job,
and its `SKILL.md` is all you need to open.

| Skill | For |
|---|---|
| [`add-module`](add-module/SKILL.md) | Adding a module, above all a custom one for your own plugin |
| [`bundle-module`](bundle-module/SKILL.md) | Committing a module to this repository, so that it ships with the panel |

With an agent: ask for the job ("add a module for my duel stats plugin"). [`AGENTS.md`](../AGENTS.md) sends it here. If yours
does not read that file, tell it to read the `SKILL.md`.

## Adding a skill

1. Make `skills/<name>/SKILL.md`. It starts with `name` (the folder's) and `description` (what it does and when to use it)
   between `---` lines.
2. Write steps that can be checked, and link to `docs/` instead of repeating it.
3. Add it to the table above and to the one in `AGENTS.md`.
