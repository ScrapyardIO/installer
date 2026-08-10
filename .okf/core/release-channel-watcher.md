---
type: Core
title: Release-channel watcher
description: Packagist check at CLI top; prompt composer global require when a newer scrapyard-io/installer exists.
resource: src/ReleaseChannel/PackagistReleaseWatcher.php
tags: [core, cli, packagist, update, release-channel]
generated: { by: cursor-grok-4.5, at: "2026-08-10T19:00:00Z" }
status: draft
sources:
  - id: laravel-installer-check
    resource: https://github.com/laravel/installer
    title: Laravel installer Packagist update prompt pattern
---

# Role

Before any command runs, interactive `scrapyard-io` invocations may check Packagist for a newer `scrapyard-io/installer` and offer `composer global require scrapyard-io/installer:^{latest} --with-all-dependencies`.

Use **`require`** (not `update`) so global `composer.json` constraints can widen (e.g. `^0.6.1` → `^0.7.1`). `composer global update package:^x` cannot rewrite the constraint and fails with “must be a subset”.

# Hook

[`Console\Application::doRun`](../../src/Console/Application.php) calls [`PackagistReleaseWatcher::maybeOfferUpdate`](../../src/ReleaseChannel/PackagistReleaseWatcher.php) first, then `parent::doRun()`.

# Behavior

| Step | Detail |
|------|--------|
| Skip | Non-interactive; `completion`; `SCRAPYARD_IO_INSTALLER_NO_UPDATE_CHECK=1`; `dev-*` / `*-dev` installed versions |
| Cache | Temp files, 24h TTL + `If-Modified-Since` / HTTP 304 |
| Source | `https://repo.packagist.org/p2/scrapyard-io/installer.json` (3s timeout) |
| Version | `Composer\InstalledVersions` when present; else Application version from `bin/scrapyard-io` |
| Prompt | Laravel Prompts `confirm` after yellow WARN |
| Update | `composer global require scrapyard-io/installer:^{latest} --with-all-dependencies --no-interaction` |
| HTTP | Prefer php-curl; fall back to `file_get_contents` streams when `curl` extension is missing |
| Continue | On success: re-exec `scrapyard-io` + original argv, then exit. On decline or update failure: continue current binary |

# Enums

- [`InstallerPackage`](../../src/Enums/InstallerPackage.php) — package name, Packagist URL, cache filenames, opt-out env
- [`InstallerReleaseChannel`](../../src/Enums/InstallerReleaseChannel.php) — cache TTL / HTTP timeout

# Related

- [Console entrypoint](../orientation/console-entrypoint.md)
