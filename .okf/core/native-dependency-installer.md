---
type: CoreType
title: NativeDependencyInstaller
description: Installs SDL3, GLFW (>= 3.4), OpenGL, and libftdi1 via Homebrew, apt, or source build.
resource: src/NativeDependencyInstaller.php
tags: [core, native, sdl3, glfw, ftdi]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: native
    resource: src/NativeDependencyInstaller.php
    title: Native dependency installer
  - id: glfw-version
    resource: src/Enums/GlfwVersion.php
    title: GlfwVersion::MINIMUM = 3.4.0
  - id: readme
    resource: README.md
    title: Documents GLFW 3.4 / Ubuntu apt fallback
---

# Role

`NativeDependencyInstaller` ensures system libraries are visible to `pkg-config` before PIE builds extensions.[^native]

| Method | Libraries |
|--------|-----------|
| `ensure(WindowedDisplayBackend)` | SDL3 **or** OpenGL + GLFW |
| `ensureFtdi()` | `libftdi1` |

Platforms: Darwin (Homebrew) and Linux (apt-get). Other OS families throw.

# GLFW minimum

`GlfwVersion::MINIMUM` is `'3.4.0'`.[^glfw-version]

Flow for GLFW:

1. Ensure OpenGL (framework on Darwin; `libgl1-mesa-dev` / `libegl1-mesa-dev` on Linux).
2. Read `pkg-config --modversion glfw3`.
3. If missing or `< 3.4.0`, try package manager (`brew install glfw` / `apt-get install libglfw3-dev`).
4. If still too old, **build GLFW 3.4 from source** (`git clone --branch 3.4`, cmake, `sudo cmake --install`), then `ldconfig` on Linux.

Ubuntu 24.04 apt ships GLFW **3.3.10**, so the source-build path is expected there.[^readme]

# pkg-config path preference

`exportPkgConfigPath()` prepends `/usr/local/lib/pkgconfig` (then Homebrew’s path) so a source-built GLFW 3.4 wins over apt’s 3.3.x.[^native]

# Related traps

- [Ubuntu GLFW is too old](../traps/ubuntu-glfw-too-old.md)

[^native]: Native dependency installer
[^glfw-version]: GlfwVersion::MINIMUM = 3.4.0
[^readme]: Documents GLFW 3.4 / Ubuntu apt fallback
