---
type: CoreType
title: Node orchestration
description: Installer workflows use projectsaturnstudios/pocketflow-php Flow with a shared actions log (plan then execute).
resource: src/Workflows/NewApplication/
tags: [core, pocketflow, workflow]
generated: { by: cursor-agent/grok-4.5, at: "2026-08-07T18:25:00Z" }
verified: { by: null, at: null }
status: draft
sources:
  - id: flow
    resource: src/Workflows/NewApplication/NewApplicationFlow.php
    title: NewApplicationFlow
  - id: pocketflow
    resource: vendor/projectsaturnstudios/pocketflow-php
    title: pocketflow-php dependency
---

# Dependency

Installer requires `projectsaturnstudios/pocketflow-php` (^0.2). Local checkouts may use a Composer **path** repository until Packagist has 0.2.0.[^pocketflow]

Deep PocketFlow semantics live in that package’s `.okf` — do not duplicate them here.

# New application graph

```
ResolveDirectoryNode → PlanCreateProjectNode → ExecuteActionsNode
```

Shared bag (typical keys):

| Key | Role |
|-----|------|
| `name` | CLI name/path |
| `directory` | Resolved install path |
| `actions` | Ordered plan (`type`, `package`, `directory`, …) |
| `executed_count` | How many actions ran |

Plan nodes **append** to `actions`; `ExecuteActionsNode` runs the list (currently only `InstallActionType::CREATE_PROJECT`).[^flow]
