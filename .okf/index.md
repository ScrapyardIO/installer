---
okf_version: "0.2"
---

# scrapyard-io/installer Knowledge Bundle

Package knowledge for `scrapyard-io/installer` (global Composer CLI, bin `scrapyard-io`).
Read this index first; open only the concepts needed for the task.

**Trust rule:** Prefer `status: stable`. Treat `deprecated` as historical only. New agent-written concepts stay `status: draft` until a human verifies them.
**Placement:** This bundle lives at the **installer package root** only — not under `src/` or `tests/`.
**Links:** Concept cross-links use paths relative to each file.
**Scope:** Concepts describe this installer’s public CLI surface and (as they land) orchestrated setup. Framework, GPIO, display, and native binding details belong in those packages’ own docs / `.okf` bundles.
**Dist note:** `.okf/` and root `AGENTS.md` are `export-ignore` in `.gitattributes` so Composer dist packages do not ship this bundle.

# Orientation

Section index: [orientation/](orientation/index.md)

* [Installer package](orientation/installer.md) - What this package is and is not.
* [Console entrypoint](orientation/console-entrypoint.md) - `bin/scrapyard-io` Symfony Console host.

# Core

Section index: [core/](core/index.md)

* [New command](core/new-command.md) - `scrapyard-io new` create-project ^0.7.0.
* [Node orchestration](core/node-orchestration.md) - PocketFlow plan-then-execute + shared actions log.

# Conventions

Section index: [conventions/](conventions/index.md)

* [Command lifecycle](conventions/command-lifecycle.md) - `configure` / `initialize` / `interact` / `execute` hooks.
