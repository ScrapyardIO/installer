---
type: Orientation
title: Console entrypoint
description: bin/scrapyard-io boots a Symfony Console Application; commands are registered manually on that Application before run().
resource: bin/scrapyard-io
tags: [orientation, cli, symfony-console, bin]
generated: { by: cursor, at: "2026-08-06T19:40:00Z" }
updated: { by: cursor-grok-4.5, at: "2026-08-10T19:00:00Z" }
verified: { by: "human:Angel Gonzalez (projectsaturnstudios)", at: "2026-08-06T19:49:00Z" }
status: stable
sources:
  - id: bin
    resource: bin/scrapyard-io
    title: Application bootstrap
  - id: composer
    resource: composer.json
    title: bin key scrapyard-io
---

# Role

`bin/scrapyard-io` is the only public executable for this package.[^composer][^bin]

# Bootstrap

1. Load Composer autoload from a global install (`../../../autoload.php`) or local checkout (`../vendor/autoload.php`).
2. Construct `ScrapyardIO\Installer\Console\Application` (extends Symfony Console) named **ScrapyardIO Installer**.
3. Register commands on that Application (see below).
4. `$app->run()` — with no arguments, Symfony prints the command list (“starting menu”).

`Console\Application::doRun` runs the [release-channel watcher](../core/release-channel-watcher.md) **before** any command, so Packagist update prompts sit at the very top of interactive invocations.

# Command registration

This package is a **Symfony Console app**, not a full Symfony Framework app. There is **no container auto-discovery** of `#[AsCommand]` classes.

Commands are registered **manually in `bin/scrapyard-io`** (or a small bootstrap helper it calls) before `$app->run()`:

1. Implement a `Symfony\Component\Console\Command\Command` subclass under `src/` (typically with `#[AsCommand(name: '…')]` to set the command name).
2. Add it to the Application:
   - `$app->add(new …Command)` (works across Console versions used here)
   - or `$app->addCommand(new …Command)` when available (Symfony Console 7.1+)
3. It then appears under **Available commands** in the starting menu.

Until custom commands are registered, only Symfony built-ins (`list`, `help`, `completion`) appear.

# Related

- [Installer package](installer.md)
- [Command lifecycle](../conventions/command-lifecycle.md) — `configure` / `initialize` / `interact` / `execute`

[^bin]: Application bootstrap
[^composer]: bin key scrapyard-io
