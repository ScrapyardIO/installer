---
type: CoreType
title: Process and Composer helpers
description: ProcessRunner, ComposerProjectCreator, and ComposerPackageInstaller shared by NewCommand and setup classes.
resource: src/ProcessRunner.php
tags: [core, process, composer, helpers]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: process
    resource: src/ProcessRunner.php
    title: ProcessRunner
  - id: creator
    resource: src/ComposerProjectCreator.php
    title: ComposerProjectCreator
  - id: require
    resource: src/ComposerPackageInstaller.php
    title: ComposerPackageInstaller
  - id: skeleton
    resource: src/Enums/SkeletonPackage.php
    title: Skeleton package name enum
  - id: composer-missing
    resource: src/Exceptions/ComposerNotFoundException.php
    title: ComposerNotFoundException
---

# ProcessRunner

Thin Symfony Process wrapper used across native/PIE/composer/welcome paths.[^process]

| Method | Behavior |
|--------|----------|
| `run(command, cwd?, callback?)` | Stream output; return exit code (null → 1) |
| `succeeds(command, cwd?)` | `run === 0` |
| `output(command, cwd?)` | Trimmed stdout on success, else `null` |

Injected `processFactory` keeps unit tests free of real subprocesses.

# ComposerProjectCreator

Builds and runs:[^creator][^skeleton]

```text
composer create-project scrapyard-io/scrapyard-io <dir> --remove-vcs --prefer-dist
```

- Missing Composer → `ComposerNotFoundException`[^composer-missing]
- Returns the process exit code (does not throw on Composer failure)

# ComposerPackageInstaller

Runs `composer require … --no-interaction` in the new project directory.[^require]

Used by windowed, GPIO, and extras setup. Empty package lists are no-ops. Non-zero exit → `RuntimeException`.

# Related

- [NewCommand flow](new-command.md)
- [Failure behavior](../orientation/failure-behavior.md)

[^process]: ProcessRunner
[^creator]: ComposerProjectCreator
[^require]: ComposerPackageInstaller
[^skeleton]: Skeleton package name enum
[^composer-missing]: ComposerNotFoundException
