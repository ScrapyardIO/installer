---
type: CoreType
title: Node orchestration
description: Installer workflows use projectsaturnstudios/pocketflow-php Flow with a shared actions log (plan then execute).
resource: src/Workflows/NewApplication/
tags: [core, pocketflow, workflow]
generated: { by: cursor-agent/grok-4.5, at: "2026-08-09T22:40:00Z" }
verified: { by: null, at: null }
status: draft
sources:
  - id: flow
    resource: src/Workflows/NewApplication/NewApplicationFlow.php
    title: NewApplicationFlow
  - id: pocketflow
    resource: vendor/projectsaturnstudios/pocketflow-php
    title: pocketflow-php dependency
---

# Dependency

Installer requires `projectsaturnstudios/pocketflow-php` (^0.2). Local checkouts may use a Composer **path** repository until Packagist has 0.2.0.[^pocketflow]

Deep PocketFlow semantics live in that package’s `.okf` — do not duplicate them here.

# New application graph

```
ResolveDirectoryNode
  → DetectOsNode                    # OS family + CpuArchitecture
  → EnsureDarwinHostToolsNode       # Darwin only: Homebrew → Herd/Zephir or PIE
  → EnsureLinuxHostToolsNode        # Linux only: build deps → PIE
  → PromptIntegratedCircuitsNode    # any OS
       ├─ skip → DetectCudaToolkitNode
       └─ configure → SelectGpioImplementationsNode
            → EnsurePosiExtensionNode          # if posix selected
            → SelectPosixGpioProtocolsNode     # if posix selected
            → EnsureFtdiExtensionNode          # if ftdi selected
            → SelectFtdiProtocolNode           # if ftdi selected
            → QueueGpioPackagesNode            # gpio-framework (+ transports)
            → DetectCudaToolkitNode
  → DetectCudaToolkitNode           # detect-only CUDA Toolkit >= 12 → shared cuda_available
  → PromptTubesPackageNode          # Darwin + Linux
       ├─ skip → PlanCreateProjectNode
       └─ configure → PromptTubesProviderNode
            ├─ metal → …          # Darwin only
            ├─ sdl3 → …           # Darwin + Linux
            ├─ open-gl → …        # Darwin + Linux
            ├─ vulkan → …         # Darwin + Linux
            └─ cuda → …           # Linux only when CUDA Toolkit >= 12 detected
                                              ↓
                       PromptTubesAddonsNode
                            ├─ skip → PlanCreateProjectNode
                            └─ configure → SelectTubesAddonsNode
                                         → PlanCreateProjectNode
  → PlanAdditionalPackagesNode
  → PlanConfigureTubesDefaultsNode
  → ExecuteActionsNode
```

# Integrated Circuits / GPIO

Asked on **every** detected OS, **before** CUDA detect and Display Rendering (Tubes):

1. Confirm: will this project use Integrated Circuits (sensors, displays, LEDs, …)?
2. If no → skip GPIO entirely (no `gpio-framework`).
3. If yes → multiselect implementations:
   - **POSIX** — selectable only on **non-Darwin arm64** (Linux SBC userland GPIO; Darwin has no GPIO expose path even on Apple Silicon)
   - **USB to Serial Connection** (`ftdi`) — always selectable
4. Empty selection → queue only `scrapyard-io/gpio-framework:^0.7.0`.
5. POSIX selected → plan `php-io-extensions/posi` (PIE or Herd clone + `install-macos.sh`), then multiselect protocols (default: all): `uart`, `i2c`, `digital-io`, `spi`.
6. FTDI selected → plan `php-io-extensions/ftdi`, then single-choice: `uart` | `uart-mpsse` (UART + SPI/I2C/Digital I/O).

Composer packages (queued into `additional_packages` **before** Tubes packages):

| Path | Packages |
|------|----------|
| IC yes, no impl | `scrapyard-io/gpio-framework:^0.7.0` |
| POSIX + protocols | framework + `microscrap/posix` + `microscrap/{uart,i2c,spi}` and/or `microscrap/gpio` (for `digital-io`) |
| FTDI `uart` | framework + `microscrap/ftdi` |
| FTDI `uart-mpsse` | framework + `microscrap/ftdi` + `microscrap/mpsse` |

When Tubes is also accepted and `gpio-framework` is already on the install plan
(`additional_packages` / require actions / `want_gpio`), `QueueTubesPackagesNode`
**auto-appends** `microscrap/phpdafruit-gfx:^0.7.0` — no prompt (PanelIC soft CPU renderer).

CLI: `--gpio` / `--no-gpio` / `--gpio-impl` / `--gpio-posix-protocols` / `--gpio-ftdi-protocol`.

# Darwin host bootstrap

Before Tubes prompts on macOS:

1. **Homebrew** — if missing, interactive Auto / Manual / No (No aborts). Auto runs the official Homebrew install script.
2. **Laravel Herd** — if `herd` is on PATH, set `uses_herd=true` and **skip PIE**.
3. **If Herd** — require **Zephir**; missing → hard stop (install ZephirPHP or uninstall Herd to use PIE).
4. **If not Herd** — ensure **PIE** with the same Auto / Manual / No prompt. Auto downloads `pie.phar` into `~/.local/bin/pie`.

# Linux host bootstrap

Before Tubes prompts on Linux:

1. **Extension build dependencies** — require `phpize`, `php-config`, `make`, `pkg-config`, `curl`, and a C compiler (`gcc` / `cc` / `clang`). If missing: print apt install guidance, wait for Enter, then abort.
2. **PIE** — same Auto / Manual / No prompt as macOS when missing.

Linux Tubes providers today: **OpenGL**, **Vulkan**, and **SDL3** (shared node graph with Darwin; PIE only — no Herd). **Metal** is omitted from the Linux prompt entirely (Darwin-only). **CUDA** is listed only when `CudaToolkitDetector` finds NVIDIA CUDA Toolkit **>= 12** (headers + `libcudart`); the installer never installs the CUDA Toolkit (Metal-style detect-only). Selecting CUDA still ensures GLFW (required by `microscrap/cuda-gfx` windows) + PIE `php-io-extensions/cuda`.

Linux SDL3 natives: try apt `libsdl3-dev`; require `pkg-config sdl3` **>= 3.4.0** (`Sdl3Version::MINIMUM`). If missing or too old (common on Trixie 3.2.x / Jammy with no package), cmake-build `libsdl-org/SDL` `release-3.4.x` into `/usr/local` with Jetson-proven flags (`SDL_X11_XTEST=OFF`, `SDL_WAYLAND=OFF` + X11 dev deps).

# Extension install mode

| `uses_herd` | Action type | Method |
|-------------|-------------|--------|
| `false` | `INSTALL_PIE_EXTENSION` | `pie install php-io-extensions/…` (process inherits TTY so nested `sudo` can prompt) |
| `true` | `INSTALL_HERD_EXTENSION` | `git clone` repo `0.7.x` into a temp dir → bash Herd/macOS install script |

Applies to `metal`, `sdl3`, `opengl`, `vulkan`, `glfw`, `cuda`, `posi`, and `ftdi`. POSI/FTDI Herd path currently runs `install-macos.sh` from the clone (gfx companions use `install-macos-herd.sh`). Linux system PHP installs need an interactive terminal when PIE elevates to write into `extension_dir`.

After Tubes packages are queued, the installer asks about Tubes Framework add-ons (only when Tubes is being installed):

1. Confirm: additional Tubes add-ons?
2. If yes → multiselect `autopen` / `ux` (both, one, or none)
3. Selected packages append to `additional_packages` for post-skeleton `composer require`

CLI: `--tubes-addons=autopen,ux` / `--no-tubes-addons`.

Shared bag (typical keys):

| Key | Role |
|-----|------|
| `name` | CLI name/path |
| `directory` | Resolved install path |
| `os` / `os_family` | Detected `OperatingSystemFamily` |
| `cpu_architecture` | Detected `CpuArchitecture` (POSIX gate with OS) |
| `want_gpio` | CLI/prompt IC decision |
| `gpio_implementations` | Selected `GpioImplementation` list (`posix`, `ftdi`) |
| `gpio_posix_protocols` | Selected `PosixGpioProtocol` list |
| `gpio_ftdi_protocol` | Selected `FtdiProtocolChoice` when FTDI chosen |
| `want_tubes` | CLI/prompt decision (`true`/`false`/`null`) |
| `tubes_provider` | `TubesGraphicsProvider` when Tubes is chosen |
| `want_tubes_addons` | Whether to offer/select Tubes add-ons |
| `tubes_addons` | Selected `TubesAddonPackage` list (`autopen`, `ux`) |
| `linux_host_ready` | Linux: build deps + PIE bootstrap completed |
| `cuda_available` | Linux: CUDA Toolkit >= 12 detected (never installed by installer) |
| `uses_herd` | Darwin: Laravel Herd detected → Herd extension installers instead of PIE |
| `additional_packages` | Composer packages to require **after** create-project (GPIO first, then Tubes) |
| `actions` | Ordered plan (`type`, …) |
| `interactive` | Whether prompts may run |
| `executed_count` | How many actions ran |

# Action order

1. `InstallActionType::ENSURE_NATIVE_LIBRARY` — OpenGL / GLFW / SDL3 / Vulkan C libs when needed.
2. `InstallActionType::INSTALL_PIE_EXTENSION` **or** `INSTALL_HERD_EXTENSION` — PHP extensions when missing (GPIO posi/ftdi first when selected, then Tubes graphics).
3. `InstallActionType::CREATE_PROJECT` — `composer create-project`.
4. `InstallActionType::REQUIRE_COMPOSER_PACKAGES` — from `additional_packages` (GPIO packages precede Tubes packages).
5. `InstallActionType::CONFIGURE_TUBES_DEFAULTS` — publish app `config/tubes.php` + `.env` `WINDOW_DRIVER` so MagicAlias default and `canvas-window-demo` use the selected provider (`metal` / `sdl3` / `open-gl` / `vulkan` / `cuda`).

Provider packages after skeleton:

| Provider | Packages | Default window driver |
|----------|----------|------------------------|
| Metal | `scrapyard-io/tubes:^0.7.0`, `microscrap/metal-gfx:^0.7.0` | `metal` |
| SDL3 | `scrapyard-io/tubes:^0.7.0`, `microscrap/sdl3-gfx:^0.7.0` | `sdl3` |
| OpenGL | `scrapyard-io/tubes:^0.7.0`, `microscrap/ogx:^0.7.0` | `open-gl` |
| Vulkan | `scrapyard-io/tubes:^0.7.0`, `microscrap/vulkan-gfx:^0.7.0` | `vulkan` |
| CUDA | `scrapyard-io/tubes:^0.7.0`, `microscrap/cuda-gfx:^0.7.0` | `cuda` |

Optional Tubes add-ons (after Tubes is queued, before skeleton):

| Add-on | Package |
|--------|---------|
| Extended Font Package | `scrapyard-io/autopen:^0.7.0` |
| UX Components | `scrapyard-io/ux:^0.7.0` |

Tubes interview runs on Darwin and Linux. Provider matrix is OS-aware (`TubesGraphicsProvider::isSelectableOn`).[^flow]

[^pocketflow]: Installer Composer dependency on pocketflow-php
[^flow]: `NewApplicationFlow` graph wiring
