---
type: Orientation
title: Installer package
description: scrapyard-io/installer — global Composer CLI that scaffolds and orchestrates ScrapyardIO app setup.
resource: .
tags: [orientation, installer, cli, composer]
generated: { by: cursor, at: "2026-08-06T19:40:00Z" }
verified: { by: "human:Angel Gonzalez (projectsaturnstudios)", at: "2026-08-06T19:45:00Z" }
status: stable
sources:
  - id: composer
    resource: composer.json
    title: Package name, bin, PHP requirements
  - id: bin
    resource: bin/scrapyard-io
    title: Symfony Console entry point
---

# What it is

A **Composer global CLI** (Symfony Console application, not a full Symfony HTTP app) for creating and setting up ScrapyardIO applications:[^composer][^bin]

```bash
composer global require scrapyard-io/installer
scrapyard-io
# or from a checkout:
php bin/scrapyard-io
```

Composer name: `scrapyard-io/installer`. PHP `^8.4|^8.5|^8.6`. Binary: `bin/scrapyard-io`.

Namespace: `ScrapyardIO\Installer\`.

# What it is not

- Not the application skeleton (`scrapyard-io/scrapyard-io`)
- Not the framework runtime (`scrapyard-io/framework`)
- Not a GPIO / display / chip-driver package
- Not a full Symfony Framework (HttpKernel) project

# Related concepts

| Topic | Concept |
|-------|---------|
| Bin bootstrap | [Console entrypoint](console-entrypoint.md) |
| `new` command | [New command](../core/new-command.md) |
| PocketFlow orchestration | [Node orchestration](../core/node-orchestration.md) |

[^composer]: Package name, bin, PHP requirements
[^bin]: Symfony Console entry point
