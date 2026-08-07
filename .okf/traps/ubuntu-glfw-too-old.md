---
type: Trap
title: Ubuntu GLFW is too old
description: Ubuntu 24.04 apt libglfw3-dev is 3.3.10; php-io-extensions/glfw needs GLFW >= 3.4.0.
resource: src/NativeDependencyInstaller.php
tags: [trap, glfw, ubuntu, apt]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: native
    resource: src/NativeDependencyInstaller.php
    title: apt then source-build fallback
  - id: glfw-version
    resource: src/Enums/GlfwVersion.php
    title: MINIMUM = 3.4.0
  - id: readme
    resource: README.md
    title: Documents Ubuntu 24.04 3.3.10 case
---

# Symptom

On Ubuntu 24.04, `apt install libglfw3-dev` “succeeds” but PIE / `php-io-extensions/glfw` still fails or pkg-config reports `3.3.10`.

# Cause

`GlfwVersion::MINIMUM` is `3.4.0`.[^glfw-version] Distro packages can be older; Ubuntu 24.04 ships **3.3.10**.[^readme]

# Correct behavior (already in installer)

`NativeDependencyInstaller`:[^native]

1. Try apt / brew
2. Re-check `pkg-config --modversion glfw3`
3. If still `< 3.4.0`, build GLFW **3.4** from source and install under `/usr/local`
4. Prefer `/usr/local/lib/pkgconfig` in `PKG_CONFIG_PATH` so 3.4 wins over apt 3.3.x

# Do not

- Treat “apt installed libglfw3-dev” as sufficient without a version check
- Point agents at apt-only GLFW on Ubuntu 24.04
- Forget `ldconfig` after a Linux source install (installer runs it)

See [NativeDependencyInstaller](../core/native-dependency-installer.md).

[^native]: apt then source-build fallback
[^glfw-version]: MINIMUM = 3.4.0
[^readme]: Documents Ubuntu 24.04 3.3.10 case
