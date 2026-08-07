---
type: CoreType
title: NewCommand flow
description: Symfony Console command scrapyard-io new — questionnaire, create-project, then optional stack setup.
resource: src/NewCommand.php
tags: [core, cli, new-command]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: new-command
    resource: src/NewCommand.php
    title: NewCommand implementation
  - id: bin
    resource: bin/scrapyard-io
    title: Registers NewCommand on the Console Application
---

# Role

`ScrapyardIO\Installer\NewCommand` is the only CLI command (`name: new`).[^bin][^new-command]

# Flow

1. Validate mutually exclusive options (`--sdl3`/`--glfw`, `--gpio`/`--no-gpio`).
2. Resolve install directory from the `name` argument (cwd-relative, absolute, or `.`).
3. `verifyApplicationDoesntExist` — refuse existing paths / non-empty `.`.
4. Questionnaire via prompters (see [Questionnaire](../orientation/questionnaire.md)).
5. `ComposerProjectCreator::create` — skeleton create-project.
6. Post-create: `WindowedDisplaySetup` → `GpioSetup` → `OptionalPackagesSetup`.
7. Interactive offer: `php workshop sketch welcome`.

# Collaborators

| Collaborator | Responsibility |
|--------------|----------------|
| `WindowedDisplayPrompter` / `WindowedDisplaySetup` | Windowed stack |
| `GpioPrompter` / `GpioSetup` | GPIO stack |
| `OptionalPackagesPrompter` / `OptionalPackagesSetup` | Extras |
| `ComposerProjectCreator` | Skeleton create-project |
| `ProcessRunner` | Welcome sketch process |
| `Filesystem` | Path existence checks |

# Related

- [Post-create pipeline](../orientation/post-create-pipeline.md)
- [Failure behavior](../orientation/failure-behavior.md)
- [Process and Composer helpers](process-and-composer-helpers.md)

[^new-command]: NewCommand implementation
[^bin]: Registers NewCommand on the Console Application
