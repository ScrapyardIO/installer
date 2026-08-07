---
type: Playbook
title: Extend an optional stack
description: End-to-end checklist for adding a new extras package, windowed backend, or GPIO option to the installer.
tags: [playbook, extras, windowed, gpio]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: extras-enum
    resource: src/Enums/OptionalScrapyardPackage.php
    title: OptionalScrapyardPackage
  - id: extras-prompter
    resource: src/OptionalPackagesPrompter.php
    title: OptionalPackagesPrompter
  - id: extras-setup
    resource: src/OptionalPackagesSetup.php
    title: OptionalPackagesSetup
  - id: windowed-enum
    resource: src/Enums/WindowedDisplayBackend.php
    title: WindowedDisplayBackend
  - id: gpio-enum
    resource: src/Enums/GpioTransport.php
    title: GpioTransport
  - id: new-command
    resource: src/NewCommand.php
    title: CLI options on NewCommand
  - id: readme
    resource: README.md
    title: User-facing flag documentation
  - id: tests
    resource: tests
    title: PHPUnit coverage for prompts/setup
---

# Choose the stack kind

| Kind | Primary enum | Setup class | Needs native/PIE? |
|------|--------------|-------------|-------------------|
| Extras Composer package | `OptionalScrapyardPackage` | `OptionalPackagesSetup` | No |
| Windowed backend | `WindowedDisplayBackend` | `WindowedDisplaySetup` | Yes |
| GPIO transport / binding | `GpioTransport` / `PosixIoBinding` | `GpioSetup` | Usually yes |

Follow [Backed string enums](../conventions/backed-string-enums.md).

# Extras package (most common)

1. Add a **FULLY UPPERCASE** case to `OptionalScrapyardPackage` with `label()` and `composerPackage()`.[^extras-enum]
2. Confirm `promptOptions()` / CSV parsing pick it up via `cases()` / `tryFrom` (usually automatic).[^extras-prompter]
3. No setup class change if `OptionalPackagesSetup` already maps enum → `composer require`.[^extras-setup]
4. Document the flag value in `README.md` (`--extras=…`).[^readme]
5. Add/adjust PHPUnit coverage under `tests/`.[^tests]
6. Update `.okf` concepts ([optional packages](../core/optional-packages-setup.md), questionnaire) + append [`log.md`](../log.md).

# Windowed backend

1. Add `WindowedDisplayBackend` case: `phpExtension()`, `piePackage()`, `composerPackages()`, `mainDisplayKeys()`, `windowedEntrySnippet()`.[^windowed-enum]
2. Wire CLI option on `NewCommand` + mutual exclusion with existing backends.[^new-command]
3. Extend `WindowedDisplayPrompter` select options.
4. Extend `NativeDependencyInstaller` if a new system library is required.
5. Confirm `DisplaysConfigWriter` can write the new snippet.
6. README + tests + `.okf` ([windowed setup](../core/windowed-display-setup.md)).

# GPIO transport or POSI binding

1. Extend `GpioTransport` or `PosixIoBinding` with packages/labels.[^gpio-enum]
2. Update `PlatformDetector` only if the host→transport rule changes.
3. Ensure `GpioSetup` order stays native → PIE → composer require.
4. README + tests + `.okf` ([gpio setup](../core/gpio-setup.md)).

# Verification

- `composer validate --strict`
- `vendor/bin/phpunit`
- Manual or scripted `bin/scrapyard-io new …` with the new flag on a disposable directory

Keep post-create order: native → PIE → composer require → config (see [Post-create pipeline](../orientation/post-create-pipeline.md)).

[^extras-enum]: OptionalScrapyardPackage
[^extras-prompter]: OptionalPackagesPrompter
[^extras-setup]: OptionalPackagesSetup
[^windowed-enum]: WindowedDisplayBackend
[^gpio-enum]: GpioTransport
[^new-command]: CLI options on NewCommand
[^readme]: User-facing flag documentation
[^tests]: PHPUnit coverage for prompts/setup
