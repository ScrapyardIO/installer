# Directory Update Log

## 2026-08-11

* **Update**: When Tubes is accepted and `gpio-framework` is already planned (`want_gpio` / `additional_packages` / require actions), auto-queue `microscrap/phpdafruit-gfx:^0.7.0` via `TubesPanelCompanionPackage` — no interview. Ships in **0.7.2**. Amended [node-orchestration](core/node-orchestration.md), [new-command](core/new-command.md).

## 2026-08-10

* **Update**: POSIX GPIO gate narrowed to **non-Darwin arm64** (Darwin has no userland GPIO expose path). Multiselect omits POSIX on macOS; CLI/shared presets still reject with clear reason.
* **Update**: Integrated Circuits / GPIO interview **before** CUDA detect + Tubes — confirm ICs → multiselect POSIX (arm64) / USB-to-Serial (FTDI) → posi/ftdi extensions → protocol prompts → queue `gpio-framework` (+ microscrap transports) ahead of display packages. CLI `--gpio` / `--no-gpio` / `--gpio-impl` / `--gpio-posix-protocols` / `--gpio-ftdi-protocol`. Installer bumped to **0.7.2**. [New command](core/new-command.md), [Node orchestration](core/node-orchestration.md), canvas + README mermaid.
* **Update**: `NativeLibrary::CUDA_TOOLKIT` (`cuda-toolkit`) catalog entry — `isPresent` via `CudaToolkitDetector`; `ensure()` always throws (never installs). README Native libraries table + note that libs are required as needed per modules/provider; canvas enum list. [CUDA option hidden without Toolkit 12+](traps/cuda-toolkit-detect-only.md).
* **Update**: README — Development section documents `.okf/` purpose (source-only knowledge for humans/agents; `export-ignore`); links index / orientation / core / conventions / traps / log.
* **Update**: README — “Manual install sources” tables (host tools, native libs, php-io-extensions ecosystem overviews, microscrap / tubes companions).
* **Creation (draft)**: [Logic-path canvas](orientation/logic-path-canvas.md) — `docs/canvases/installer-logic-path.canvas.tsx` (`export-ignore`); README mermaid + canvas link for visibility.
* **Creation (draft)**: [Release-channel watcher](core/release-channel-watcher.md) — Packagist check in `Console\Application::doRun`; 24h cache + `If-Modified-Since`; prompt `composer global require scrapyard-io/installer:^{latest} --with-all-dependencies`; re-exec argv. Opt-out: `SCRAPYARD_IO_INSTALLER_NO_UPDATE_CHECK=1`. Trap: `update` cannot widen `^0.6` → `^0.7`; HTTP falls back when php-curl missing.
* **Update**: [Release-channel watcher](core/release-channel-watcher.md) — switched from `composer global update` to `require` after gamingpc `^0.6.1` subset failure.
* **Update**: [Console entrypoint](orientation/console-entrypoint.md) — custom `Console\Application` + watcher before commands.
* **Update**: [Node orchestration](core/node-orchestration.md), [New command](core/new-command.md) — Linux CUDA provider (Metal-style): detect-only Toolkit >= 12 (`CudaToolkitDetector`); hide option when absent; PIE `php-io-extensions/cuda` + `microscrap/cuda-gfx`; GLFW ensured for windows (not CUDA toolkit install).
* **Creation (draft)**: [CUDA option hidden without Toolkit 12+](traps/cuda-toolkit-detect-only.md).
* **Update**: [Node orchestration](core/node-orchestration.md), [New command](core/new-command.md) — Linux SDL3 selectable. Natives: apt `libsdl3-dev` then version gate `Sdl3Version::MINIMUM` (3.4.0); source-build `release-3.4.x` when missing/too old (fixes 0.6 apt-only trap). `isPresent(SDL3)` uses meets-minimum.
* **Creation (draft)**: [Linux SDL3 apt too old or missing](traps/linux-sdl3-apt-too-old.md).
* **Update**: [Node orchestration](core/node-orchestration.md) — `ProcessRunner` can inherit the controlling TTY for PIE / `sudo` so password prompts work on Linux system PHP; apt `sudo` paths use the same flag.
* **Update**: [Node orchestration](core/node-orchestration.md) — Linux Tubes prompt omits Metal entirely (`isListedOn`); SDL3 may still show as unavailable until Linux SDL3 lands.
* **Update**: [Node orchestration](core/node-orchestration.md), [New command](core/new-command.md) — Linux Tubes OpenGL + Vulkan (shared provider graph with Darwin). `supportsTubesPrompt` includes Linux; `TubesGraphicsProvider::isSelectableOn` gates Metal/SDL3 to Darwin. Linux Vulkan apt (`libvulkan-dev`). `--tubes` defaults to OpenGL on Linux.
* **Update**: [Node orchestration](core/node-orchestration.md) — Linux host bootstrap after Darwin node: require extension build deps (`phpize`/`php-config`/`make`/`pkg-config`/`curl` + compiler) with pause-and-abort if missing; then ensure PIE (same Auto/Manual/No as macOS).
* **Code**: `EnsureLinuxHostToolsNode`, `LinuxHostEnvironment`, `LinuxExtensionBuildTool`, shared `HostToolBootstrap` (PIE + ensureTool extracted from Darwin).
* **Update**: [Node orchestration](core/node-orchestration.md), [New command](core/new-command.md) — Darwin host bootstrap before Tubes: Homebrew → detect Laravel Herd (skip PIE; require Zephir) or ensure PIE; extension install switches to clone + `install-macos-herd.sh` when Herd is present.
* **Code**: `EnsureDarwinHostToolsNode`, `DarwinHostEnvironment`, `HerdExtensionInstaller`, `PhpExtensionActionFactory`, `PhpIoExtension`, `HostToolPromptChoice`, `InstallActionType::INSTALL_HERD_EXTENSION`.
* **Update**: [Node orchestration](core/node-orchestration.md), [New command](core/new-command.md) — Darwin Vulkan provider path; ensure Homebrew `molten-vk` + `vulkan-loader`, GLFW >= 3.4, `pie install php-io-extensions/vulkan` + `php-io-extensions/glfw` when missing; post-skeleton `microscrap/vulkan-gfx:^0.7.0` + tubes; `WINDOW_DRIVER=vulkan`.
* **Code**: `EnsureVulkanLibraryNode`, `EnsureVulkanExtensionNode`; `NativeLibrary::VULKAN`; dedicated GLFW node instances for OpenGL vs Vulkan branches; CLI `--tubes-provider=vulkan`.
* **Update**: [Node orchestration](core/node-orchestration.md), [New command](core/new-command.md) — Darwin SDL3 provider path; ensure Homebrew `sdl3` + `pie install php-io-extensions/sdl3` when missing; post-skeleton `microscrap/sdl3-gfx:^0.7.0` + tubes; `WINDOW_DRIVER=sdl3`.
* **Code**: `EnsureSdl3LibraryNode`, `EnsureSdl3ExtensionNode`; `NativeLibrary::SDL3`; `NativeDependencyInstaller::ensureSdl3`; flow branch + CLI `--tubes-provider=sdl3`.

## 2026-08-09

* **Update**: [Node orchestration](core/node-orchestration.md), [New command](core/new-command.md) — after Tubes packages are queued, confirm + multiselect Tubes add-ons (`scrapyard-io/autopen`, `scrapyard-io/ux`); CLI `--tubes-addons` / `--no-tubes-addons`.
* **Update**: [Node orchestration](core/node-orchestration.md) — after Tubes packages, `PlanConfigureTubesDefaultsNode` / `TubesConfigWriter` sets app `config/tubes.php` + `WINDOW_DRIVER` to the selected provider so `canvas-window-demo` opens the installed stack.
* **Update**: [Node orchestration](core/node-orchestration.md), [New command](core/new-command.md) — OpenGL provider path; per-node OpenGL lib, GLFW lib, `ext-opengl`, `ext-glfw`; post-skeleton `microscrap/ogx:^0.7.0` + tubes; Metal remains selectable.
* **Code**: `EnsureOpenGlLibraryNode`, `EnsureGlfwLibraryNode`, `EnsureOpenGlExtensionNode`, `EnsureGlfwExtensionNode`; `NativeDependencyInstaller`; enums `NativeLibrary`, `GlfwVersion`; provider branch in `NewApplicationFlow`.
* **Update**: [Node orchestration](core/node-orchestration.md), [New command](core/new-command.md) — Darwin Tubes interview; Metal-only provider; PIE before create-project; `additional_packages` require after skeleton; CLI `--tubes` / `--no-tubes` / `--tubes-provider`.
* **Code**: `DetectOsNode`, `PromptTubesPackageNode`, `PromptTubesProviderNode`, `EnsureMetalExtensionNode`, `QueueTubesPackagesNode`, `PlanAdditionalPackagesNode`; `PieExtensionInstaller`, `ComposerPackageInstaller`, `ProcessRunner`; enums `OperatingSystemFamily`, `TubesGraphicsProvider`, `TubesPromptAction`; expanded `InstallActionType`.

## 2026-08-07

* **Creation (draft)**: [New command](core/new-command.md), [Node orchestration](core/node-orchestration.md) — PocketFlow plan-then-execute for `new`; skeleton `scrapyard-io/scrapyard-io:^0.7.0`.
* **Code**: `NewApplicationCommand` + `Workflows/NewApplication/*`; require `projectsaturnstudios/pocketflow-php` ^0.2 (path repo while unpublished); PHPUnit coverage for creator + flow.
* **Update**: Index links Core section.

## 2026-08-06

* **Scaffold**: Fresh orchestration rebuild checkout; preserved published installer lives elsewhere / on Packagist.
* **Creation**: Minimal OKF v0.2 — [Installer package](orientation/installer.md), [Console entrypoint](orientation/console-entrypoint.md).
* **Code**: `bin/scrapyard-io` boots Symfony Console Application (`0.7.0-dev`) so `php bin/scrapyard-io` shows the default command list. No commands registered yet.
* **Note**: Concepts marked `status: draft` pending human verification.
* **Verified (stable)**: Angel verified [Installer package](orientation/installer.md) and [Console entrypoint](orientation/console-entrypoint.md).
* **Update**: [Console entrypoint](orientation/console-entrypoint.md) — document manual `$app->add` / `addCommand` registration (no Framework auto-discovery). Status returned to `draft` pending re-verify.
* **Verified (stable)**: Angel re-verified [Console entrypoint](orientation/console-entrypoint.md) after registration docs.
* **Creation**: [Command lifecycle](conventions/command-lifecycle.md) — Symfony Console hooks (`configure` at construct; `initialize` → `interact` → `execute` at run). Status `draft`.
