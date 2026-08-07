---
type: Orientation
title: Questionnaire
description: Interactive prompts and non-interactive flags resolved before composer create-project.
resource: src/NewCommand.php
tags: [orientation, prompts, flags, cli]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: readme
    resource: README.md
    title: Questionnaire and flag docs
  - id: new-command
    resource: src/NewCommand.php
    title: Option definitions and prompt order
  - id: windowed-prompter
    resource: src/WindowedDisplayPrompter.php
    title: Windowed confirm + SDL3/GLFW select
  - id: gpio-prompter
    resource: src/GpioPrompter.php
    title: GPIO confirm + POSI binding multiselect
  - id: extras-prompter
    resource: src/OptionalPackagesPrompter.php
    title: Extras confirm + package multiselect
---

# When it runs

All questionnaire choices are resolved **before** `composer create-project`.[^new-command]

Order in `NewCommand::execute`:

1. Windowed displays (`WindowedDisplayPrompter`)
2. GPIO (`GpioPrompter`)
3. Additional packages (`OptionalPackagesPrompter`)

# Interactive questions

1. **Windowed Displays?** (default no) → if yes, exactly one of **SDL3** or **GLFW** (default SDL3).[^windowed-prompter]
2. **GPIO?** (default no) → platform picks transport (FTDI or POSI); on POSI, multiselect bindings (all selected by default).[^gpio-prompter]
3. **Additional ScrapyardIO packages?** (default no) → multiselect fonts / waveforms / tubes / lux.[^extras-prompter]

# Non-interactive flags

| Flag | Effect |
|------|--------|
| `--sdl3` / `--glfw` | Force that windowed backend (mutually exclusive) |
| `--no-windowed` | Skip windowed prompts/setup |
| `--gpio` / `--no-gpio` | Force or skip GPIO (mutually exclusive) |
| `--extras=fonts,waveforms,tubes,lux` | Install listed optional packages |
| `--no-extras` | Skip extras prompts/setup |

When the input is non-interactive and no affirmative flag is set, optional stacks are skipped (null / empty).[^readme]

See also [Non-interactive flags vs prompts](../traps/noninteractive-flags.md).

[^readme]: Questionnaire and flag docs
[^new-command]: Option definitions and prompt order
[^windowed-prompter]: Windowed confirm + SDL3/GLFW select
[^gpio-prompter]: GPIO confirm + POSI binding multiselect
[^extras-prompter]: Extras confirm + package multiselect
