# Directory Update Log

## 2026-08-06

* **Initialization**: Created OKF v0.2 knowledge bundle for `scrapyard-io/installer` at package root `.okf/`.
* **Creation**: Orientation — [Installer package](orientation/installer.md), [Questionnaire](orientation/questionnaire.md), [Post-create pipeline](orientation/post-create-pipeline.md), [Failure behavior](orientation/failure-behavior.md).
* **Creation**: Core — [NewCommand flow](core/new-command.md), [PieExtensionInstaller](core/pie-extension-installer.md), [NativeDependencyInstaller](core/native-dependency-installer.md), [Windowed display setup](core/windowed-display-setup.md), [GPIO setup](core/gpio-setup.md), [Optional packages setup](core/optional-packages-setup.md), [Process and Composer helpers](core/process-and-composer-helpers.md).
* **Creation**: Conventions — [OKF before code changes](conventions/okf-first.md), [Backed string enums](conventions/backed-string-enums.md).
* **Creation**: Traps — [Do not install PIE via Composer](traps/pie-via-composer.md), [Ubuntu GLFW is too old](traps/ubuntu-glfw-too-old.md), [Mountain Duck is not execution](traps/mountain-duck-not-execution.md), [Non-interactive flags vs prompts](traps/noninteractive-flags.md).
* **Creation**: Playbooks — [Extend an optional stack](playbooks/extend-optional-stack.md).
* **Note**: All new concepts marked `status: draft` pending human verification. Root `AGENTS.md` added; `.gitattributes` updated with `.okf` and `AGENTS.md` `export-ignore`.
* **Validation**: Two independent `output-validator` passes (accuracy + completeness/packaging) both returned **PASS_WITH_GAPS**; no blocking issues. Follow-ups applied: root index links to section indexes; Mountain Duck trap provenance → `AGENTS.md`; GPIO transport documented as ordered Darwin → arm64 → Linux x86.
