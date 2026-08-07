---
type: CoreType
title: GPIO setup
description: Platform-split GPIO install — FTDI on Darwin/x86 Linux, POSI bindings on arm64.
resource: src/GpioSetup.php
tags: [core, gpio, ftdi, posi]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: setup
    resource: src/GpioSetup.php
    title: GpioSetup pipeline
  - id: platform
    resource: src/PlatformDetector.php
    title: Transport selection by OS/arch
  - id: transport
    resource: src/Enums/GpioTransport.php
    title: FTDI / POSI packages
  - id: bindings
    resource: src/Enums/PosixIoBinding.php
    title: Digital / I2C / SPI / UART packages
  - id: selection
    resource: src/GpioSelection.php
    title: Transport + optional POSI bindings DTO
  - id: readme
    resource: README.md
    title: GPIO platform documentation
---

# Transport selection

`PlatformDetector::gpioTransport()` matches **in this order**:[^platform]

1. **Darwin** (any arch, including Apple Silicon) → FTDI
2. **arm64 / aarch64** (typically Linux SBCs) → POSI
3. **Linux x86** (`x86_64` / `amd64` / …) → FTDI
4. Anything else → unsupported (throws)

Darwin arm64 therefore uses FTDI, not POSI.

# Setup pipeline (`GpioSetup`)

1. If FTDI → `NativeDependencyInstaller::ensureFtdi()` (libftdi1)
2. PIE: `php-io-extensions/ftdi` or `php-io-extensions/posi`
3. Composer require:
   - FTDI: `microscrap/ftdi`, `microscrap/mpsse`, then `scrapyard-io/gpio-framework`
   - POSI: `microscrap/posix`, selected `PosixIoBinding` packages, then `scrapyard-io/gpio-framework`

[^setup][^transport]

# POSI bindings (`PosixIoBinding`)

| Value | Package |
|-------|---------|
| `digital` | `microscrap/gpio` |
| `i2c` | `microscrap/i2c` |
| `spi` | `microscrap/spi` |
| `uart` | `microscrap/uart` |

Interactive POSI: multiselect, all pre-selected. Non-interactive / `--gpio`: install all bindings.[^bindings]

Selection is carried in `GpioSelection` (`transport` + `posixBindings`).[^selection]

# Related

- [Questionnaire](../orientation/questionnaire.md)
- [PieExtensionInstaller](pie-extension-installer.md)
- GPIO package internals belong in `scrapyard-io/gpio-framework`’s own `.okf`, not here.

[^setup]: GpioSetup pipeline
[^platform]: Transport selection by OS/arch
[^transport]: FTDI / POSI packages
[^bindings]: Digital / I2C / SPI / UART packages
[^selection]: Transport + optional POSI bindings DTO
[^readme]: GPIO platform documentation
