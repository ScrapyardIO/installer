---
okf_version: "0.2"
---

# scrapyard-io/installer Knowledge Bundle

Package knowledge for `scrapyard-io/installer` (global Composer CLI, bin `scrapyard-io`).
Read this index first; open only the concepts needed for the task.

**Trust rule:** Prefer `status: stable`. Treat `deprecated` as historical only. New agent-written concepts stay `status: draft` until a human verifies them.
**Placement:** This bundle lives at the **installer package root** only — not under `src/` or `tests/`.
**Links:** Concept cross-links use paths relative to each file.
**Scope:** Concepts describe this installer’s public CLI surface, questionnaire, and post-create setup pipeline. Framework, GPIO, display, and native binding details belong in those packages’ own docs / `.okf` bundles.
**Dist note:** `.okf/` and root `AGENTS.md` are `export-ignore` in `.gitattributes` so Composer dist packages do not ship this bundle.

# Orientation

Section index: [orientation/](orientation/index.md)

* [Installer package](orientation/installer.md) - What this package is and is not.
* [Questionnaire](orientation/questionnaire.md) - Prompts and flags before `create-project`.
* [Post-create pipeline](orientation/post-create-pipeline.md) - Ordered setup: native → PIE → composer require → config.
* [Failure behavior](orientation/failure-behavior.md) - Exit codes and when a skeleton may already exist.

# Core

Section index: [core/](core/index.md)

* [NewCommand flow](core/new-command.md) - `scrapyard-io new` orchestration.
* [PieExtensionInstaller](core/pie-extension-installer.md) - Official PIE PHAR install + extension ensure.
* [NativeDependencyInstaller](core/native-dependency-installer.md) - SDL3 / GLFW / FTDI / OpenGL system libs.
* [Windowed display setup](core/windowed-display-setup.md) - SDL3 XOR GLFW stack after create-project.
* [GPIO setup](core/gpio-setup.md) - FTDI vs POSI platform split.
* [Optional packages setup](core/optional-packages-setup.md) - fonts / waveforms / tubes / lux.
* [Process and Composer helpers](core/process-and-composer-helpers.md) - `ProcessRunner`, `ComposerProjectCreator`, `ComposerPackageInstaller`.

# Conventions

Section index: [conventions/](conventions/index.md)

* [OKF before code changes](conventions/okf-first.md) - Read this bundle before changing installer code.
* [Backed string enums](conventions/backed-string-enums.md) - CLI options and package maps live in enums, not class constants.

# Traps

Section index: [traps/](traps/index.md)

* [Do not install PIE via Composer](traps/pie-via-composer.md) - Use the official php/pie PHAR curl flow.
* [Ubuntu GLFW is too old](traps/ubuntu-glfw-too-old.md) - apt `libglfw3-dev` is 3.3.10; need >= 3.4.0.
* [Mountain Duck is not execution](traps/mountain-duck-not-execution.md) - Remote mounts are read/write only; run the installer on the target machine.
* [Non-interactive flags vs prompts](traps/noninteractive-flags.md) - Flags short-circuit prompts; missing flags skip optional stacks.

# Playbooks

Section index: [playbooks/](playbooks/index.md)

* [Extend an optional stack](playbooks/extend-optional-stack.md) - Add a new extras / windowed / GPIO option end-to-end.
