---
type: CoreType
title: Optional packages setup
description: Composer-require path for fonts, waveforms, tubes, and lux extras.
resource: src/OptionalPackagesSetup.php
tags: [core, extras, optional-packages]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: setup
    resource: src/OptionalPackagesSetup.php
    title: OptionalPackagesSetup
  - id: enum
    resource: src/Enums/OptionalScrapyardPackage.php
    title: Extra package map
  - id: prompter
    resource: src/OptionalPackagesPrompter.php
    title: --extras CSV and interactive multiselect
  - id: readme
    resource: README.md
    title: Additional packages list
---

# Role

`OptionalPackagesSetup` only runs Composer requires — no native libs, PIE, or config writes.[^setup]

# Package map (`OptionalScrapyardPackage`)

| Flag value | Composer package | Label focus |
|------------|------------------|-------------|
| `fonts` | `scrapyard-io/autopen` | Fonts |
| `waveforms` | `scrapyard-io/waveforms` | Sensor/actuator abstracts |
| `tubes` | `scrapyard-io/tubes` | Embedded display abstracts |
| `lux` | `scrapyard-io/lux` | RGB LED visualizations |

[^enum][^readme]

# Selection

- `--no-extras` → empty list
- `--extras=fonts,waveforms,…` → CSV parsed case-insensitively; unknown tokens ignored
- Interactive → confirm then multiselect (default none selected)
- Non-interactive without `--extras` → empty list

[^prompter]

# Extending

See [Extend an optional stack](../playbooks/extend-optional-stack.md).

[^setup]: OptionalPackagesSetup
[^enum]: Extra package map
[^prompter]: --extras CSV and interactive multiselect
[^readme]: Additional packages list
