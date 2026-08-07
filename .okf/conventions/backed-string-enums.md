---
type: Convention
title: Backed string enums
description: CLI option values and package maps live in string-backed PHP enums with FULLY UPPERCASE cases — not class constants.
resource: src/Enums
tags: [convention, enums, php]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: windowed
    resource: src/Enums/WindowedDisplayBackend.php
    title: WindowedDisplayBackend
  - id: gpio
    resource: src/Enums/GpioTransport.php
    title: GpioTransport
  - id: extras
    resource: src/Enums/OptionalScrapyardPackage.php
    title: OptionalScrapyardPackage
  - id: bindings
    resource: src/Enums/PosixIoBinding.php
    title: PosixIoBinding
  - id: glfw
    resource: src/Enums/GlfwVersion.php
    title: GlfwVersion::MINIMUM
  - id: skeleton
    resource: src/Enums/SkeletonPackage.php
    title: SkeletonPackage
---

# Rule

Installer configuration that looks like “constants” belongs in **string-backed** (or string-valued) PHP enums under `src/Enums/`, with **FULLY UPPERCASE** cases.[^windowed][^gpio][^extras]

Do **not** add class-level `const` maps on setup/prompter classes.

# Current enums

| Enum | Purpose |
|------|---------|
| `WindowedDisplayBackend` | `sdl3` / `glfw` + PIE/Composer/config metadata |
| `GpioTransport` | `ftdi` / `posi` + PIE/Composer metadata |
| `PosixIoBinding` | `digital` / `i2c` / `spi` / `uart` |
| `OptionalScrapyardPackage` | extras flag values → Composer packages |
| `GlfwVersion` | `MINIMUM = '3.4.0'` |
| `SkeletonPackage` | `scrapyard-io/scrapyard-io` |

[^windowed][^gpio][^extras][^bindings][^glfw][^skeleton]

# When extending

New optional stacks should add or extend an enum case (label, composer package, pie package as needed) rather than scattering string literals. See [Extend an optional stack](../playbooks/extend-optional-stack.md).

[^windowed]: WindowedDisplayBackend
[^gpio]: GpioTransport
[^extras]: OptionalScrapyardPackage
[^bindings]: PosixIoBinding
[^glfw]: GlfwVersion::MINIMUM
[^skeleton]: SkeletonPackage
