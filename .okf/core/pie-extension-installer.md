---
type: CoreType
title: PieExtensionInstaller
description: Ensures php-io-extensions via PIE; installs PIE from the official PHAR curl flow when missing.
resource: src/PieExtensionInstaller.php
tags: [core, pie, php-extensions]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: pie
    resource: src/PieExtensionInstaller.php
    title: PIE resolve + install implementation
  - id: readme
    resource: README.md
    title: Documents PIE prompts for windowed/GPIO stacks
---

# Role

`PieExtensionInstaller` loads a PHP extension if needed, otherwise runs `pie install <package>` with `--auto-install-system-dependencies` and `--auto-install-build-tools`.[^pie]

Entry points:

- `ensureBackend(WindowedDisplayBackend, …)` — SDL3/GLFW extension + PIE package from the enum
- `ensure(extensionName, piePackage, …)` — GPIO transports (`ftdi` / `posi`) and any direct caller

# Installing PIE itself

If `pie` is not on `PATH` and the session is interactive (or the caller confirms), PIE is installed with a **shell one-liner**, not Composer:[^pie]

1. `curl -fL` download `pie.phar` from `php/pie` latest release
2. `gh attestation verify --owner php /tmp/pie.phar` **only when `gh` is present**
3. If `gh` is missing → CLI comment: skipping attestation verification
4. `sudo mkdir -p /usr/local/bin` when the directory does not exist
5. `sudo mv` PHAR to `/usr/local/bin/pie` and `chmod +x`

Non-interactive without `pie` on PATH → throw with the install command text.

# After PIE install

If the extension is still not `extension_loaded` in the current PHP process, emit a comment that the shell/PHP runtime may need a restart — do not hard-fail solely on that check.

# Trap

See [Do not install PIE via Composer](../traps/pie-via-composer.md).

[^pie]: PIE resolve + install implementation
[^readme]: Documents PIE prompts for windowed/GPIO stacks
