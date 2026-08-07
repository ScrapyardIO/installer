---
type: CoreType
title: New command
description: scrapyard-io new — PocketFlow plan-then-execute create-project for scrapyard-io/scrapyard-io:^0.7.0.
resource: src/Commands/NewApplicationCommand.php
tags: [core, cli, new-command]
generated: { by: cursor-agent/grok-4.5, at: "2026-08-07T18:25:00Z" }
verified: { by: null, at: null }
status: draft
sources:
  - id: command
    resource: src/Commands/NewApplicationCommand.php
    title: NewApplicationCommand
  - id: flow
    resource: src/Workflows/NewApplication/NewApplicationFlow.php
    title: NewApplicationFlow
  - id: creator
    resource: src/ComposerProjectCreator.php
    title: ComposerProjectCreator
---

# Role

`NewApplicationCommand` (`name: new`) creates a ScrapyardIO app via Composer.[^command]

# Flow (0.7 slice)

1. Require `name` argument; resolve install directory (cwd-relative, absolute, or `.`).
2. Refuse existing paths / non-empty `.`.
3. Run [NewApplicationFlow](node-orchestration.md): plan `create_project` into `$shared['actions']`, then execute.
4. `ComposerProjectCreator` runs  
   `composer create-project scrapyard-io/scrapyard-io:^0.7.0 <dir> --remove-vcs --prefer-dist`.[^creator]

No GPIO / windowed / extras prompts in this slice (see installer-0.6.2 for the prior full pipeline).

# Collaborators

| Collaborator | Responsibility |
|--------------|----------------|
| `NewApplicationFlow` | PocketFlow graph |
| `ComposerProjectCreator` | create-project process |
| `SkeletonPackage` | package + `^0.7.0` constraint |
| `InstallActionType` | action log type keys |
