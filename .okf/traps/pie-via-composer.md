---
type: Trap
title: Do not install PIE via Composer
description: PIE must be installed from the official php/pie PHAR curl flow — never composer global require php/pie.
resource: src/PieExtensionInstaller.php
tags: [trap, pie, composer]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: pie
    resource: src/PieExtensionInstaller.php
    title: pieInstallCommand uses curl + optional gh attestation
---

# Symptom

Docs, scripts, or agent suggestions say:

```bash
composer global require php/pie
```

That is **not** how this installer installs or documents PIE.

# Correct path

`PieExtensionInstaller::pieInstallCommand` downloads the official PHAR:[^pie]

```bash
curl -fL --output /tmp/pie.phar https://github.com/php/pie/releases/latest/download/pie.phar \
  && gh attestation verify --owner php /tmp/pie.phar \
  && if [ ! -d /usr/local/bin ]; then sudo mkdir -p /usr/local/bin; fi \
  && sudo mv /tmp/pie.phar /usr/local/bin/pie \
  && sudo chmod +x /usr/local/bin/pie
```

When `gh` is missing, attestation is skipped with a CLI notice — do not invent a Composer fallback.

# Do not

- Replace the PHAR flow with `composer global require`
- Assume `/usr/local/bin` already exists — ensure it before `sudo mv`
- Silently skip attestation without telling the user when `gh` is absent

See [PieExtensionInstaller](../core/pie-extension-installer.md).

[^pie]: pieInstallCommand uses curl + optional gh attestation
