---
type: CoreType
title: New command
description: scrapyard-io new — PocketFlow plan-then-execute create-project for scrapyard-io/scrapyard-io:^0.7.0 with optional Tubes Metal/SDL3/OpenGL/Vulkan/CUDA extras.
resource: src/Commands/NewApplicationCommand.php
tags: [core, cli, new-command]
generated: { by: cursor-agent/grok-4.5, at: "2026-08-09T22:40:00Z" }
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
4. Run [NewApplicationFlow](node-orchestration.md): detect OS → Darwin **or** Linux host tools → CUDA toolkit detect → Tubes interview (Darwin: all non-CUDA; Linux: OpenGL/Vulkan/SDL3 + CUDA if Toolkit >= 12) → plan actions → execute.
5. `ComposerProjectCreator` runs  
   `composer create-project scrapyard-io/scrapyard-io:^0.7.0 <dir> --remove-vcs --prefer-dist`.[^creator]

# Flags (automation)

| Flag | Effect |
|------|--------|
| `--tubes` | Install Tubes (default provider: Metal on macOS, OpenGL on Linux) |
| `--no-tubes` | Skip Tubes |
| `--tubes-provider=metal\|sdl3\|open-gl\|vulkan\|cuda` | Select provider (OS-gated; `cuda` needs Toolkit >= 12; implies Tubes) |
| `--tubes-addons=autopen,ux` | Select Tubes add-ons (implies add-ons yes; empty list OK) |
| `--no-tubes-addons` | Skip Tubes add-ons questionnaire |

Non-interactive without Tubes flags → skip Tubes. `--tubes` and `--no-tubes` conflict.

# Collaborators

| Collaborator | Responsibility |
|--------------|----------------|
| `NewApplicationFlow` | PocketFlow graph |
| `DarwinHostEnvironment` | Homebrew / Herd / PIE / Zephir detection + Auto Install |
| `LinuxHostEnvironment` | Extension build-deps check + PIE ensure on Linux |
| `HostToolBootstrap` | Shared Auto/Manual/No prompts + PIE phar install |
| `HerdExtensionInstaller` | Clone + `install-macos-herd.sh` when Herd is present |
| `PieExtensionInstaller` | `pie install` when Herd is absent |
| `CudaToolkitDetector` | Detect-only NVIDIA CUDA Toolkit >= 12 (never installs toolkit) |
| `NativeDependencyInstaller` | OpenGL / GLFW / SDL3 / Vulkan natives (Darwin: frameworks/Homebrew/MoltenVK; Linux: apt, with GLFW/SDL3 source fallback when apt missing or &lt; 3.4.0) |
| `ComposerPackageInstaller` | post-skeleton `composer require` |
| `TubesConfigWriter` | app `config/tubes.php` + `WINDOW_DRIVER` for selected provider |
| `ComposerProjectCreator` | create-project process |
| `SkeletonPackage` | package + `^0.7.0` constraint |
| `InstallActionType` | action log type keys |
| `TubesGraphicsProvider` | provider matrix + packages |

[^command]: `NewApplicationCommand` CLI entry
[^creator]: `ComposerProjectCreator` create-project process
