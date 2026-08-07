---
type: CoreType
title: Windowed display setup
description: Post-create SDL3 XOR GLFW stack — native libs, PIE extension, Composer packages, displays.php.
resource: src/WindowedDisplaySetup.php
tags: [core, windowed, sdl3, glfw, displays]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: setup
    resource: src/WindowedDisplaySetup.php
    title: WindowedDisplaySetup pipeline
  - id: backend
    resource: src/Enums/WindowedDisplayBackend.php
    title: Backend packages and display keys
  - id: writer
    resource: src/DisplaysConfigWriter.php
    title: Rewrites config/displays.php
  - id: readme
    resource: README.md
    title: Windowed setup documentation
---

# Role

`WindowedDisplaySetup::setup` runs after create-project when a backend was chosen.[^setup]

Pipeline (fixed order):

1. `NativeDependencyInstaller::ensure($backend)`
2. `PieExtensionInstaller::ensureBackend($backend, …)`
3. `ComposerPackageInstaller::require(…, $backend->composerPackages())`
4. `DisplaysConfigWriter::configure(…)` → rewrite `config/displays.php`

# Backend map (`WindowedDisplayBackend`)

| Backend | PIE package | Composer packages | `displays.main` keys |
|---------|-------------|-------------------|----------------------|
| SDL3 | `php-io-extensions/sdl3` | `microscrap/sdl3`, `microscrap/sdl3-gfx`, `dept-of-scrapyard-robotics/sdl3-display` | driver/renderer `sdl3`, buffer `sdl3` |
| GLFW | `php-io-extensions/glfw` | `microscrap/glfw`, `microscrap/glfw-gfx`, `dept-of-scrapyard-robotics/glfw-display` | driver/renderer `glfw`, buffer `glfw-ogl` |

[^backend]

Exactly one backend — never both (enforced in `NewCommand` and questionnaire).

# Config write

`DisplaysConfigWriter` replaces `config/displays.php` with `main.type = windowed` plus a `windowed.<driver>` entry snippet from the enum.[^writer] Missing `config/displays.php` is a hard failure.

# Related

- [NativeDependencyInstaller](native-dependency-installer.md)
- [PieExtensionInstaller](pie-extension-installer.md)
- [Post-create pipeline](../orientation/post-create-pipeline.md)

[^setup]: WindowedDisplaySetup pipeline
[^backend]: Backend packages and display keys
[^writer]: Rewrites config/displays.php
[^readme]: Windowed setup documentation
