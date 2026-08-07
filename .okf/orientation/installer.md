---
type: Orientation
title: Installer package
description: scrapyard-io/installer — global Composer CLI that scaffolds ScrapyardIO apps via scrapyard-io new.
resource: .
tags: [orientation, installer, cli, composer]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: readme
    resource: README.md
    title: Package README
  - id: composer
    resource: composer.json
    title: Package name, bin, PHP requirements
  - id: bin
    resource: bin/scrapyard-io
    title: Symfony Console entry point
---

# What it is

A **Composer global CLI** that creates new ScrapyardIO applications:[^readme]

```bash
composer global require scrapyard-io/installer
scrapyard-io new some-app
```

Composer name: `scrapyard-io/installer`. PHP `^8.4|^8.5|^8.6`. Binary: `bin/scrapyard-io` → Symfony Console app registering [`NewCommand`](../core/new-command.md).[^composer][^bin]

Namespace: `ScrapyardIO\Installer\`.

Under the hood, create-project uses skeleton `scrapyard-io/scrapyard-io` with `--remove-vcs --prefer-dist`, then optionally configures windowed displays, GPIO, and extras.

# What it is not

- Not the application skeleton (`scrapyard-io/scrapyard-io`)
- Not the framework runtime (`scrapyard-io/framework`)
- Not a GPIO / display / chip-driver package
- Not a Herd/Valet, database, frontend, or self-update tool (deferred in README)

# Related concepts

| Topic | Concept |
|-------|---------|
| Prompts / flags | [Questionnaire](questionnaire.md) |
| Setup order | [Post-create pipeline](post-create-pipeline.md) |
| Exit / leftover dirs | [Failure behavior](failure-behavior.md) |
| Command entry | [NewCommand flow](../core/new-command.md) |

[^readme]: Package README
[^composer]: Package name, bin, PHP requirements
[^bin]: Symfony Console entry point
