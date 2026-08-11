---
type: CoreType
title: New command
description: scrapyard-io new — PocketFlow plan-then-execute create-project for scrapyard-io/scrapyard-io:^0.7.0 with optional GPIO (Integrated Circuits) and Tubes Metal/SDL3/OpenGL/Vulkan/CUDA extras.
resource: src/Commands/NewApplicationCommand.php
tags: [core, cli, new-command, gpio]
generated: { by: cursor-agent/grok-4.5, at: "2026-08-10T21:15:00Z" }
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

`NewApplicationCommand` (`name: new`) creates a ScrapyardIO app via Composer and optional companion setup.[^command]

# Flow (0.7 slice)

1. Require `name` argument; resolve install directory (cwd-relative, absolute, or `.`).
2. Refuse existing paths / non-empty `.`.
3. Seed shared state from CLI flags (`buildSharedState`) — designed to grow with the decision tree.
4. Run [NewApplicationFlow](node-orchestration.md): detect OS + CPU arch → Darwin **or** Linux host tools → **Integrated Circuits / GPIO interview** → CUDA toolkit detect → Tubes interview → plan actions → execute.
5. `ComposerProjectCreator` runs  
   `composer create-project scrapyard-io/scrapyard-io:^0.7.0 <dir> --remove-vcs --prefer-dist`.[^creator]

# Flags (automation)

| Flag | Effect |
|------|--------|
| `--gpio` | Enter Integrated Circuits path (gpio-framework; empty impl → framework only) |
| `--no-gpio` | Skip Integrated Circuits / GPIO |
| `--gpio-impl=posix,ftdi` | Select implementations (`posix` requires non-Darwin arm64) |
| `--gpio-posix-protocols=uart,i2c,digital-io,spi` | POSIX protocol packages (`digital-io` → `microscrap/gpio`) |
| `--gpio-ftdi-protocol=uart\|uart-mpsse` | FTDI mode (`uart` → ftdi; `uart-mpsse` → ftdi + mpsse) |
| `--tubes` | Install Tubes (default provider: Metal on macOS, OpenGL on Linux) |
| `--no-tubes` | Skip Tubes |
| `--tubes-provider=metal\|sdl3\|open-gl\|vulkan\|cuda` | Select provider (OS-gated; `cuda` needs Toolkit >= 12; implies Tubes) |
| `--tubes-addons=autopen,ux` | Select Tubes add-ons (implies add-ons yes; empty list OK) |
| `--no-tubes-addons` | Skip Tubes add-ons questionnaire |

Non-interactive without GPIO/Tubes flags → skip both. `--gpio`/`--no-gpio` and `--tubes`/`--no-tubes` conflict within each pair.

# Collaborators

| Collaborator | Responsibility |
|--------------|----------------|
| `NewApplicationFlow` | PocketFlow graph |
| `DarwinHostEnvironment` | Homebrew / Herd / PIE / Zephir detection + Auto Install |
| `LinuxHostEnvironment` | Extension build-deps check + PIE ensure on Linux |
| `HostToolBootstrap` | Shared Auto/Manual/No prompts + PIE phar install |
| `HerdExtensionInstaller` | Clone + Herd macOS install script when Herd is present |
| `PieExtensionInstaller` | `pie install` when Herd is absent |
| `CudaToolkitDetector` | Detect-only NVIDIA CUDA Toolkit >= 12 (never installs toolkit) |
| `NativeDependencyInstaller` | OpenGL / GLFW / SDL3 / Vulkan natives |
| `ComposerPackageInstaller` | post-skeleton `composer require` |
| `TubesConfigWriter` | app `config/tubes.php` + `WINDOW_DRIVER` for selected provider |
| `ComposerProjectCreator` | create-project process |
| `SkeletonPackage` | package + `^0.7.0` constraint |
| `InstallActionType` | action log type keys |
| `GpioImplementation` / `PosixGpioProtocol` / `FtdiProtocolChoice` | GPIO interview matrix |
| `TubesGraphicsProvider` | provider matrix + packages |
| `TubesPanelCompanionPackage` | auto `phpdafruit-gfx` when Tubes + gpio-framework |

[^command]: `NewApplicationCommand` CLI entry
[^creator]: `ComposerProjectCreator` create-project process
