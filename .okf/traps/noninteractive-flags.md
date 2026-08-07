---
type: Trap
title: Non-interactive flags vs prompts
description: Without interactive TTY, omitted optional stacks are skipped — flags are required to opt in.
resource: src/WindowedDisplayPrompter.php
tags: [trap, cli, noninteractive, flags]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: windowed
    resource: src/WindowedDisplayPrompter.php
    title: --no-windowed / non-interactive → null backend
  - id: gpio
    resource: src/GpioPrompter.php
    title: Non-interactive without --gpio → null
  - id: extras
    resource: src/OptionalPackagesPrompter.php
    title: Non-interactive without --extras → []
  - id: new-command
    resource: src/NewCommand.php
    title: Mutual exclusion of conflicting flags
---

# Symptom

CI / scripted `scrapyard-io new app` finishes with a bare skeleton — no SDL3/GLFW, no GPIO, no extras — even though “the README says those are options.”

# Cause

Prompters short-circuit when input is non-interactive:[^windowed][^gpio][^extras]

| Stack | Opt-in without TTY |
|-------|--------------------|
| Windowed | `--sdl3` or `--glfw` |
| GPIO | `--gpio` |
| Extras | `--extras=…` |

`--no-windowed`, `--no-gpio`, and `--no-extras` explicitly skip. Conflicting pairs (`--sdl3`+`--glfw`, `--gpio`+`--no-gpio`) fail fast.[^new-command]

# PIE nuance

Even with windowed/GPIO flags, installing PIE itself still requires interactivity (or a preinstalled `pie` on PATH). Non-interactive without `pie` throws with the curl install command.

# Do

- Pass explicit flags in smoke tests and automation
- Use the README smoke pattern: `--no-windowed --no-gpio --no-extras` when you only want the skeleton

[^windowed]: --no-windowed / non-interactive → null backend
[^gpio]: Non-interactive without --gpio → null
[^extras]: Non-interactive without --extras → []
[^new-command]: Mutual exclusion of conflicting flags
