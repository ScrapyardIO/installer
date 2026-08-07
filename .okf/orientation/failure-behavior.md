---
type: Orientation
title: Failure behavior
description: When the installer aborts, and when a partial skeleton directory may already exist.
resource: README.md
tags: [orientation, errors, exit-codes]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: readme
    resource: README.md
    title: Failure behavior section
  - id: new-command
    resource: src/NewCommand.php
    title: Preflight and post-setup error handling
---

# Preflight (no skeleton written)

| Condition | Behavior |
|-----------|----------|
| Target directory already exists (or `.` is non-empty) | Exit failure; never overwrite |
| `--sdl3` and `--glfw` both set | Exit failure |
| `--gpio` and `--no-gpio` both set | Exit failure |
| Prompt/flag resolution throws | Exit failure before create-project |
| Composer not on `PATH` | `ComposerNotFoundException` → exit failure |

[^new-command]

# During / after create-project

| Condition | Behavior |
|-----------|----------|
| `composer create-project` fails | Preserve Composer’s non-zero exit; stream its output |
| Post-create setup fails (native, PIE, require, config) | Exit non-zero **after** the skeleton has already been created |

[^readme]

# Agent implication

If post-setup fails, the target directory is a real (possibly incomplete) ScrapyardIO project. Do not assume a clean rollback. Tell the user the directory exists and which setup step failed; they may remove it and retry, or finish the stack manually.

[^readme]: Failure behavior section
[^new-command]: Preflight and post-setup error handling
