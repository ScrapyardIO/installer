---
type: Trap
title: composer global update cannot widen constraints
description: update with a temporary ^0.7 constraint fails when global composer.json still has ^0.6
tags: [trap, composer, installer, release-channel]
status: draft
generated: { by: cursor-grok-4.5, at: "2026-08-10T19:10:00Z" }
sources:
  - id: gamingpc-0.6-to-0.7
    resource: agent://scrapyard-installer/gamingpc-composer-global-2026-08-10
    title: gamingpc ^0.6.1 subset error
---

# Symptom

```text
The temporary constraint "^0.7.1" for "scrapyard-io/installer" must be a subset
of the constraint in your composer.json (^0.6.1)
Run `composer require scrapyard-io/installer` or `composer require scrapyard-io/installer:^0.7.1`
instead to replace the constraint
```

# Cause

`composer global update package:^x` only resolves within the **existing** `~/.config/composer/composer.json` require. It does not rewrite that constraint.

# Fix

```bash
composer global require "scrapyard-io/installer:^0.7.1" --with-all-dependencies
```

The release-channel watcher uses `require` for the same reason — see [Release-channel watcher](../core/release-channel-watcher.md).
