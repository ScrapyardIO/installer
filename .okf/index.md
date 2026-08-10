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
* [Release-channel watcher](core/release-channel-watcher.md) - Packagist update prompt at CLI top (`composer global require`).
* [Logic-path canvas](orientation/logic-path-canvas.md) - Interactive Cursor canvas + README mermaid (`docs/canvases/`, export-ignore).

# Conventions

Section index: [conventions/](conventions/index.md)

* [Command lifecycle](conventions/command-lifecycle.md) - `configure` / `initialize` / `interact` / `execute` hooks.

# Traps

* [Linux SDL3 apt too old or missing](traps/linux-sdl3-apt-too-old.md) - Require SDL3 >= 3.4.0; apt then source fallback.
* [CUDA option hidden without Toolkit 12+](traps/cuda-toolkit-detect-only.md) - Detect-only CUDA gate; never install toolkit.
* [composer global update cannot widen](traps/composer-global-update-cannot-widen.md) - Use `require` to move `^0.6` → `^0.7`.
