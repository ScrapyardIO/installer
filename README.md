# ScrapyardIO Installer

Composer-based installer for new ScrapyardIO applications (`scrapyard-io/installer` 0.7).

## Installation

```bash
composer global require scrapyard-io/installer
```

Ensure Composer's global `bin` directory is on your `PATH`.

## Usage

```bash
scrapyard-io new some-app
```

This plans, then executes:

1. OS host bootstrap (Darwin: Homebrew → Herd/Zephir or PIE; Linux: build deps → PIE — always runs)
2. Optional Tubes/native/extension actions when features need them
3. `composer create-project scrapyard-io/scrapyard-io:^0.7.0 some-app --remove-vcs --prefer-dist`
4. Optional `composer require` for companion packages queued during the interview

### Darwin host tools (before Tubes)

On macOS, after OS detection and **before** the Tubes interview:

1. Ensure **Homebrew** (Auto / Manual / No if missing)
2. Detect **Laravel Herd** (`herd` on PATH)
   - If Herd → require **Zephir** (hard stop if missing) and skip PIE
   - If not Herd → ensure **PIE** (Auto / Manual / No if missing)

### Linux host tools (before Tubes)

On Linux, after OS detection:

1. Require **PHP extension build dependencies** (`phpize`, `php-config`, `make`, `pkg-config`, `curl`, C compiler). If missing → show apt guidance, wait for Enter, exit.
2. Ensure **PIE** (same Auto / Manual / No as macOS)

### Tubes (macOS + Linux)

On macOS and Linux the installer asks whether to install `scrapyard-io/tubes`.

| OS | Selectable providers |
|----|----------------------|
| macOS | Metal, SDL3, OpenGL, Vulkan |
| Linux | OpenGL, Vulkan, SDL3; CUDA only if Toolkit >= 12 detected (Metal never listed) |

`--tubes` defaults to Metal on macOS and OpenGL on Linux.

### Tubes providers (shared graph)

On macOS and Linux the installer asks whether to install the Display Rendering Framework (`scrapyard-io/tubes`), then chooses a provider (OS-gated — see table above).

PHP extensions (`metal`, `sdl3`, `opengl`, `vulkan`, `glfw`, `cuda`) install via:

- **macOS + Herd**: clone `php-io-extensions/*` `0.7.x` into a temp dir and run `install-macos-herd.sh`
- **Otherwise (macOS without Herd, or Linux)**: `pie install php-io-extensions/…`

#### Metal (macOS only)

1. If `ext-metal` is not loaded → install via Herd script or PIE **before** create-project
2. create-project skeleton
3. `composer require scrapyard-io/tubes:^0.7.0 microscrap/metal-gfx:^0.7.0`

#### SDL3 (macOS + Linux)

1. Ensure SDL3 >= 3.4.0 (`pkg-config sdl3`)
   - Darwin: Homebrew `sdl3`, source fallback if too old
   - Linux: try apt `libsdl3-dev`; if missing or &lt; 3.4.0 → cmake build `libsdl-org/SDL` `release-3.4.x` into `/usr/local` (X11 deps, `SDL_X11_XTEST=OFF`, `SDL_WAYLAND=OFF`)
2. If `ext-sdl3` missing → Herd script (macOS Herd) or PIE
3. create-project skeleton
4. `composer require scrapyard-io/tubes:^0.7.0 microscrap/sdl3-gfx:^0.7.0`
5. Write `config/tubes.php` + `WINDOW_DRIVER` so `canvas-window-demo` / MagicAlias default use `sdl3`

#### OpenGL (macOS + Linux)

Each library/extension is its own plan node:

1. Ensure OpenGL (Darwin: `OpenGL.framework` / Xcode CLT; Linux: apt `libgl1-mesa-dev` / related when missing)
2. Ensure GLFW >= 3.4 (Darwin: Homebrew or source; Linux: apt / source fallback)
3. If `ext-opengl` missing → Herd script (macOS Herd) or PIE
4. If `ext-glfw` missing → Herd script (macOS Herd) or PIE
5. create-project skeleton
6. `composer require scrapyard-io/tubes:^0.7.0 microscrap/ogx:^0.7.0`
7. Write `config/tubes.php` + `WINDOW_DRIVER` so `canvas-window-demo` / MagicAlias default use `open-gl`

#### Vulkan (macOS + Linux)

Same GLFW pairing as OpenGL:

1. Ensure Vulkan (Darwin: Homebrew `molten-vk` + `vulkan-loader`; Linux: apt `libvulkan-dev` + `vulkan-tools` when `pkg-config vulkan` is missing)
2. Ensure GLFW >= 3.4
3. If `ext-vulkan` missing → Herd script (macOS Herd) or PIE
4. If `ext-glfw` missing → Herd script (macOS Herd) or PIE
5. create-project skeleton
6. `composer require scrapyard-io/tubes:^0.7.0 microscrap/vulkan-gfx:^0.7.0`
7. Write `config/tubes.php` + `WINDOW_DRIVER` so `canvas-window-demo` / MagicAlias default use `vulkan`

#### CUDA (Linux only, detect-only toolkit)

Shown **only** when NVIDIA CUDA Toolkit **>= 12** is already on the host (`CUDA_HOME` / `/usr/local/cuda` with headers + `libcudart`). The installer never installs the CUDA Toolkit.

1. Ensure GLFW >= 3.4 (cuda-gfx windows need it)
2. If `ext-cuda` missing → PIE `php-io-extensions/cuda`
3. If `ext-glfw` missing → PIE
4. create-project skeleton
5. `composer require scrapyard-io/tubes:^0.7.0 microscrap/cuda-gfx:^0.7.0`
6. Write `config/tubes.php` + `WINDOW_DRIVER=cuda`

Metal / CUDA installs also write those defaults to their driver slug.

Optional Tubes add-ons (only when Tubes is selected), before create-project:

1. Ask whether to add Tubes Framework add-ons
2. If yes → multiselect Extended Font Package (`scrapyard-io/autopen`) and/or UX Components (`scrapyard-io/ux`)
3. Selected packages join the post-skeleton `composer require` list

Automated flags:

```bash
scrapyard-io new some-app --tubes
scrapyard-io new some-app --tubes --tubes-provider=metal
scrapyard-io new some-app --tubes --tubes-provider=sdl3
scrapyard-io new some-app --tubes --tubes-provider=open-gl
scrapyard-io new some-app --tubes --tubes-provider=vulkan
scrapyard-io new some-app --tubes --tubes-provider=cuda
scrapyard-io new some-app --tubes --tubes-addons=autopen,ux
scrapyard-io new some-app --tubes --no-tubes-addons
scrapyard-io new some-app --no-tubes
```

Non-interactive runs without flags skip Tubes.

## Development

```bash
composer install
composer test
```
