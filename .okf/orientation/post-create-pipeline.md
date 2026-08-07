---
type: Orientation
title: Post-create pipeline
description: After create-project succeeds, optional stacks run native libs → PIE → composer require → config writes.
resource: src/WindowedDisplaySetup.php
tags: [orientation, pipeline, setup]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: readme
    resource: README.md
    title: Windowed / GPIO / extras setup steps
  - id: windowed-setup
    resource: src/WindowedDisplaySetup.php
    title: Windowed stack order
  - id: gpio-setup
    resource: src/GpioSetup.php
    title: GPIO stack order
  - id: extras-setup
    resource: src/OptionalPackagesSetup.php
    title: Optional Composer requires
  - id: new-command
    resource: src/NewCommand.php
    title: Post-create call order
---

# Outer order (`NewCommand`)

After a successful create-project:[^new-command]

1. Windowed setup (if a backend was chosen)
2. GPIO setup (if GPIO was chosen)
3. Optional packages setup (if any extras were chosen)
4. Offer welcome sketch (`workshop sketch welcome`) when interactive

# Inner order (per stack)

Each hardware-facing stack follows the same dependency ladder:[^windowed-setup][^gpio-setup]

1. **Native libraries** — `NativeDependencyInstaller` (SDL3 / GLFW+OpenGL / libftdi1 as needed)
2. **PIE PHP extensions** — `PieExtensionInstaller` (`php-io-extensions/*`)
3. **Composer require** — `ComposerPackageInstaller` (microscrap / display / gpio-framework / extras)
4. **Config writes** — windowed only: `DisplaysConfigWriter` → `config/displays.php`

Extras skip native/PIE/config and only run composer require.[^extras-setup]

# Why this order

Native libs must exist before PIE builds extensions against them. Extensions and Composer packages must exist before config points `displays.main` at a driver. See [Windowed display setup](../core/windowed-display-setup.md) and [GPIO setup](../core/gpio-setup.md).

[^readme]: Windowed / GPIO / extras setup steps
[^windowed-setup]: Windowed stack order
[^gpio-setup]: GPIO stack order
[^extras-setup]: Optional Composer requires
[^new-command]: Post-create call order
