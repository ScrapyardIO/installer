---
type: TrapType
title: Linux SDL3 apt too old or missing
description: apt libsdl3-dev is often missing (Jammy/JetPack) or too old (Trixie 3.2.x); php-io-extensions/sdl3 needs >= 3.4.0.
resource: src/NativeDependencyInstaller.php
tags: [trap, linux, sdl3]
generated: { by: cursor-agent/grok-4.5, at: "2026-08-10T17:40:00Z" }
verified: { by: null, at: null }
status: draft
sources:
  - id: native
    resource: src/NativeDependencyInstaller.php
    title: NativeDependencyInstaller ensureSdl3
  - id: enum
    resource: src/Enums/Sdl3Version.php
    title: Sdl3Version::MINIMUM
---

# Symptom

0.6 installer ran `apt-get install libsdl3-dev` and accepted any `pkg-config sdl3`. PIE/`php-io-extensions/sdl3` then failed to build against SDL3 **3.2.x**, or apt had **no** `libsdl3-dev` (Ubuntu 22.04 / JetPack).

# Fix in 0.7

1. Detect with `pkg-config --exists sdl3` + `--modversion` >= [`Sdl3Version::MINIMUM`](../src/Enums/Sdl3Version.php) (**3.4.0**).
2. Try apt `libsdl3-dev` (soft fail if missing).
3. If missing or too old → cmake-build `libsdl-org/SDL` branch `release-3.4.x` into `/usr/local`, `ldconfig`, prepend `PKG_CONFIG_PATH`.
4. CMake flags proven on Jetson: `-DSDL_X11_XTEST=OFF -DSDL_WAYLAND=OFF` plus X11 dev packages (not `libxtst-dev`).

Do not confuse with SDL2 packages.
