<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use ScrapyardIO\Installer\Enums\CudaToolkitVersion;
use ScrapyardIO\Installer\Enums\GlfwVersion;
use ScrapyardIO\Installer\Enums\NativeLibrary;
use ScrapyardIO\Installer\Enums\Sdl3Version;
use Symfony\Component\Process\ExecutableFinder;

class NativeDependencyInstaller
{
    /**
     * @param  callable(string, string): void|null  $outputCallback
     */
    public function __construct(
        private ProcessRunner $processes = new ProcessRunner,
        private ?ExecutableFinder $executableFinder = null,
        private string $osFamily = PHP_OS_FAMILY,
        private $outputCallback = null,
        private ?CudaToolkitDetector $cudaToolkit = null,
    ) {
        $this->executableFinder ??= new ExecutableFinder;
        $this->cudaToolkit ??= new CudaToolkitDetector($this->osFamily);
    }

    public function ensure(NativeLibrary $library): void
    {
        match ($library) {
            NativeLibrary::OPEN_GL => $this->ensureOpenGl(),
            NativeLibrary::GLFW => $this->ensureGlfw(),
            NativeLibrary::SDL3 => $this->ensureSdl3(),
            NativeLibrary::VULKAN => $this->ensureVulkan(),
            NativeLibrary::CUDA_TOOLKIT => throw new RuntimeException(
                'NVIDIA CUDA Toolkit is detect-only. Install it yourself from https://developer.nvidia.com/cuda-downloads (Toolkit >= '
                .CudaToolkitVersion::MINIMUM->value
                .'); the ScrapyardIO installer never installs it.',
            ),
        };
    }

    public function isPresent(NativeLibrary $library): bool
    {
        return match ($library) {
            NativeLibrary::OPEN_GL => $this->openGlIsPresent(),
            NativeLibrary::GLFW => $this->glfwMeetsMinimum(),
            NativeLibrary::SDL3 => $this->sdl3MeetsMinimum(),
            NativeLibrary::VULKAN => $this->vulkanIsPresent(),
            NativeLibrary::CUDA_TOOLKIT => $this->cudaToolkit->isAvailable(),
        };
    }

    protected function ensureOpenGl(): void
    {
        $this->write('Checking for OpenGL...');

        if ($this->openGlIsPresent()) {
            $this->writeLine('<info>OpenGL already available.</info>');

            return;
        }

        if ($this->osFamily === 'Darwin') {
            $this->writeLine('OpenGL.framework not found. Attempting to install Xcode Command Line Tools...');
            $this->runOrFail(
                ['xcode-select', '--install'],
                'OpenGL.framework was not found. Install Xcode Command Line Tools, then retry.',
            );

            throw new RuntimeException(
                'Xcode Command Line Tools install was started. Finish that install, then re-run the ScrapyardIO installer.'
            );
        }

        if ($this->osFamily === 'Linux') {
            $this->writeLine('OpenGL development libraries not found. Installing...');
            $this->installLinuxPackages(['libgl1-mesa-dev', 'libegl1-mesa-dev']);

            if (! $this->openGlIsPresent()) {
                throw new RuntimeException('OpenGL development libraries are still missing after install.');
            }

            $this->writeLine('<info>OpenGL libraries installed.</info>');

            return;
        }

        throw new RuntimeException(sprintf(
            'Automatic OpenGL installation is not supported on [%s]. Install OpenGL manually, then retry.',
            $this->osFamily,
        ));
    }

    protected function ensureGlfw(): void
    {
        $minimum = GlfwVersion::MINIMUM->value;
        $this->writeLine(sprintf('Checking for GLFW >= %s...', $minimum));

        $installed = $this->pkgConfigModversion('glfw3');

        if (! is_null($installed) && version_compare($installed, $minimum, '>=')) {
            $this->writeLine(sprintf('<info>GLFW %s already available.</info>', $installed));

            return;
        }

        if (! is_null($installed)) {
            $this->writeLine(sprintf(
                '<comment>GLFW %s is installed but php-io-extensions/glfw requires >= %s.</comment>',
                $installed,
                $minimum,
            ));
        } else {
            $this->writeLine('GLFW not found. Installing for this platform...');
        }

        $this->installGlfw();

        $installed = $this->pkgConfigModversion('glfw3');

        if (is_null($installed)) {
            throw new RuntimeException('GLFW was installed but is still not visible to pkg-config.');
        }

        if (version_compare($installed, $minimum, '<')) {
            throw new RuntimeException(sprintf(
                'GLFW %s is still below the required minimum %s after install.',
                $installed,
                $minimum,
            ));
        }

        $this->writeLine(sprintf('<info>GLFW %s ready.</info>', $installed));
    }

    protected function ensureSdl3(): void
    {
        $minimum = Sdl3Version::MINIMUM->value;
        $this->writeLine(sprintf('Checking for SDL3 (>= %s)...', $minimum));

        if ($this->sdl3MeetsMinimum()) {
            $this->writeLine(sprintf(
                '<info>SDL3 %s already available.</info>',
                $this->pkgConfigModversion('sdl3') ?? 'unknown',
            ));

            return;
        }

        $installed = $this->pkgConfigModversion('sdl3');

        if (! is_null($installed)) {
            $this->writeLine(sprintf(
                '<comment>SDL3 %s is installed but php-io-extensions/sdl3 requires >= %s.</comment>',
                $installed,
                $minimum,
            ));
        } else {
            $this->writeLine('SDL3 not found. Installing for this platform...');
        }

        $this->installSdl3();

        $installed = $this->pkgConfigModversion('sdl3');

        if (is_null($installed)) {
            throw new RuntimeException(
                'SDL3 was installed but is still not visible to pkg-config. Ensure PKG_CONFIG_PATH includes /usr/local/lib/pkgconfig, then retry.'
            );
        }

        if (version_compare($installed, $minimum, '<')) {
            throw new RuntimeException(sprintf(
                'SDL3 %s is still below the required minimum %s after install.',
                $installed,
                $minimum,
            ));
        }

        $this->writeLine(sprintf('<info>SDL3 %s ready.</info>', $installed));
    }

    protected function ensureVulkan(): void
    {
        $this->writeLine('Checking for Vulkan...');

        if ($this->vulkanIsPresent()) {
            $version = $this->pkgConfigModversion('vulkan');
            $this->writeLine(sprintf(
                '<info>Vulkan%s already available.</info>',
                is_null($version) ? '' : ' '.$version,
            ));

            return;
        }

        if ($this->osFamily === 'Darwin') {
            $this->writeLine('Vulkan not found. Installing MoltenVK + Vulkan Loader via Homebrew...');
            $this->installWithBrew(['molten-vk', 'vulkan-loader']);

            if (! $this->vulkanIsPresent()) {
                throw new RuntimeException(
                    'Vulkan was installed via Homebrew but is still not visible to pkg-config. Ensure Homebrew pkgconfig paths are available, then retry.'
                );
            }

            $version = $this->pkgConfigModversion('vulkan');
            $this->writeLine(sprintf(
                '<info>Vulkan%s ready.</info>',
                is_null($version) ? '' : ' '.$version,
            ));

            return;
        }

        if ($this->osFamily === 'Linux') {
            $this->writeLine('Vulkan not found. Installing Vulkan development libraries...');
            $this->installLinuxPackages(['libvulkan-dev', 'vulkan-tools', 'pkg-config']);

            if (! $this->vulkanIsPresent()) {
                throw new RuntimeException(
                    'Vulkan development libraries are still missing after install. Install libvulkan-dev, then retry.'
                );
            }

            $version = $this->pkgConfigModversion('vulkan');
            $this->writeLine(sprintf(
                '<info>Vulkan%s ready.</info>',
                is_null($version) ? '' : ' '.$version,
            ));

            return;
        }

        throw new RuntimeException(sprintf(
            'Automatic Vulkan installation is not supported on [%s]. Install Vulkan manually, then retry.',
            $this->osFamily,
        ));
    }

    protected function openGlIsPresent(): bool
    {
        if ($this->osFamily === 'Darwin') {
            return is_dir('/System/Library/Frameworks/OpenGL.framework');
        }

        if ($this->osFamily === 'Linux') {
            return $this->pkgConfigExists('gl') || $this->pkgConfigExists('opengl');
        }

        return false;
    }

    protected function sdl3MeetsMinimum(): bool
    {
        $installed = $this->pkgConfigModversion('sdl3');

        if (is_null($installed)) {
            return false;
        }

        return version_compare($installed, Sdl3Version::MINIMUM->value, '>=');
    }

    protected function vulkanIsPresent(): bool
    {
        return $this->pkgConfigExists('vulkan');
    }

    protected function glfwMeetsMinimum(): bool
    {
        $installed = $this->pkgConfigModversion('glfw3');

        if (is_null($installed)) {
            return false;
        }

        return version_compare($installed, GlfwVersion::MINIMUM->value, '>=');
    }

    protected function installSdl3(): void
    {
        if ($this->osFamily === 'Darwin') {
            $this->installWithBrew(['sdl3']);

            if ($this->sdl3MeetsMinimum()) {
                return;
            }

            $this->writeLine(sprintf(
                '<comment>Homebrew SDL3 %s is below %s; building from source...</comment>',
                $this->pkgConfigModversion('sdl3') ?? 'unknown',
                Sdl3Version::MINIMUM->value,
            ));
            $this->buildSdl3FromSource();

            return;
        }

        if ($this->osFamily === 'Linux') {
            if (! is_null($this->executableFinder->find('apt-get'))) {
                $this->writeLine('Trying apt package libsdl3-dev...');
                $exitCode = $this->processes->run(
                    ['sudo', 'apt-get', 'install', '-y', '--no-install-recommends', 'pkg-config', 'libsdl3-dev'],
                    null,
                    $this->outputCallback,
                    inheritTty: true,
                );

                if ($exitCode === 0 && $this->sdl3MeetsMinimum()) {
                    return;
                }

                $installed = $this->pkgConfigModversion('sdl3');

                if ($exitCode === 0 && ! is_null($installed)) {
                    $this->writeLine(sprintf(
                        '<comment>apt provided SDL3 %s which is below %s; building from source...</comment>',
                        $installed,
                        Sdl3Version::MINIMUM->value,
                    ));
                } else {
                    $this->writeLine('<comment>libsdl3-dev not available (or too old) via apt; building SDL3 from source...</comment>');
                }
            }

            $this->buildSdl3FromSource();

            return;
        }

        throw new RuntimeException(sprintf(
            'Automatic installation of SDL3 is not supported on [%s].',
            $this->osFamily,
        ));
    }

    protected function buildSdl3FromSource(): void
    {
        $minimum = Sdl3Version::MINIMUM->value;
        $this->writeLine(sprintf('Building SDL3 >= %s from source (release-3.4.x)...', $minimum));

        if ($this->osFamily === 'Linux') {
            // X11 dev headers satisfy cmake's window-backend check (Jetson/KMSDRM included).
            // Skip libxtst-dev — often missing; SDL_X11_XTEST=OFF below.
            $this->installLinuxPackages([
                'build-essential',
                'cmake',
                'git',
                'pkg-config',
                'libx11-dev',
                'libxext-dev',
                'libxrandr-dev',
                'libxcursor-dev',
                'libxfixes-dev',
                'libxi-dev',
                'libxss-dev',
                'libxkbcommon-dev',
            ]);
        } elseif ($this->osFamily === 'Darwin') {
            if (is_null($this->executableFinder->find('cmake'))) {
                $this->installWithBrew(['cmake']);
            }

            if (is_null($this->executableFinder->find('git'))) {
                throw new RuntimeException('git is required to build SDL3 from source.');
            }
        } else {
            throw new RuntimeException(sprintf(
                'Building SDL3 from source is not supported on [%s].',
                $this->osFamily,
            ));
        }

        if (is_null($this->executableFinder->find('cmake'))) {
            throw new RuntimeException('cmake is required to build SDL3 from source.');
        }

        if (is_null($this->executableFinder->find('git'))) {
            throw new RuntimeException('git is required to build SDL3 from source.');
        }

        $tmp = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            .'scrapyard-sdl3-'
            .bin2hex(random_bytes(4));

        try {
            $this->runOrFail(
                [
                    'git',
                    'clone',
                    '--branch',
                    'release-3.4.x',
                    '--depth',
                    '1',
                    'https://github.com/libsdl-org/SDL',
                    $tmp.'/SDL',
                ],
                'Failed to clone SDL3 release-3.4.x source.',
            );

            $this->runOrFail(
                [
                    'cmake',
                    '-S', $tmp.'/SDL',
                    '-B', $tmp.'/SDL/build',
                    '-DCMAKE_BUILD_TYPE=Release',
                    '-DSDL_TEST=OFF',
                    '-DSDL_TESTS=OFF',
                    '-DSDL_X11_XTEST=OFF',
                    '-DSDL_WAYLAND=OFF',
                ],
                'SDL3 cmake configure failed.',
            );

            $this->runOrFail(
                ['cmake', '--build', $tmp.'/SDL/build', '--parallel'],
                'SDL3 build failed.',
            );

            $this->runOrFail(
                ['sudo', 'cmake', '--install', $tmp.'/SDL/build'],
                'SDL3 install failed.',
            );

            if ($this->osFamily === 'Linux') {
                $this->processes->run(['sudo', 'ldconfig'], null, $this->outputCallback, inheritTty: true);
            }
        } finally {
            $this->processes->run(['rm', '-rf', $tmp]);
        }

        $this->exportPkgConfigPath();
    }

    protected function pkgConfigExists(string $module): bool
    {
        if (is_null($this->executableFinder->find('pkg-config'))) {
            return false;
        }

        $this->exportPkgConfigPath();

        return $this->processes->succeeds(['pkg-config', '--exists', $module]);
    }

    protected function pkgConfigModversion(string $module): ?string
    {
        if (is_null($this->executableFinder->find('pkg-config'))) {
            return null;
        }

        $this->exportPkgConfigPath();

        if (! $this->processes->succeeds(['pkg-config', '--exists', $module])) {
            return null;
        }

        $version = $this->processes->output(['pkg-config', '--modversion', $module]);

        return ($version === '' || is_null($version)) ? null : $version;
    }

    protected function installGlfw(): void
    {
        if ($this->osFamily === 'Darwin') {
            $this->installWithBrew(['glfw']);

            $installed = $this->pkgConfigModversion('glfw3');
            $minimum = GlfwVersion::MINIMUM->value;

            if (! is_null($installed) && version_compare($installed, $minimum, '>=')) {
                return;
            }

            $this->writeLine(sprintf(
                '<comment>Homebrew GLFW %s is below %s; building from source...</comment>',
                $installed ?? 'unknown',
                $minimum,
            ));
            $this->buildGlfwFromSource();

            return;
        }

        if ($this->osFamily === 'Linux') {
            if (! is_null($this->executableFinder->find('apt-get'))) {
                $this->installLinuxPackages(['libglfw3-dev']);

                $installed = $this->pkgConfigModversion('glfw3');
                $minimum = GlfwVersion::MINIMUM->value;

                if (! is_null($installed) && version_compare($installed, $minimum, '>=')) {
                    return;
                }

                $this->writeLine(sprintf(
                    '<comment>apt provided GLFW %s which is below %s; building from source...</comment>',
                    $installed ?? 'unknown',
                    $minimum,
                ));
            }

            $this->buildGlfwFromSource();

            return;
        }

        throw new RuntimeException(sprintf(
            'Automatic installation of GLFW is not supported on [%s].',
            $this->osFamily,
        ));
    }

    protected function buildGlfwFromSource(): void
    {
        $minimum = GlfwVersion::MINIMUM->value;
        $this->writeLine(sprintf('Building GLFW %s from source...', $minimum));

        if ($this->osFamily === 'Linux') {
            $this->installLinuxPackages([
                'build-essential',
                'cmake',
                'git',
                'libx11-dev',
                'libxrandr-dev',
                'libxinerama-dev',
                'libxcursor-dev',
                'libxi-dev',
                'libgl1-mesa-dev',
            ]);
        } elseif ($this->osFamily === 'Darwin') {
            if (is_null($this->executableFinder->find('cmake'))) {
                $this->installWithBrew(['cmake']);
            }

            if (is_null($this->executableFinder->find('git'))) {
                throw new RuntimeException('git is required to build GLFW from source.');
            }
        } else {
            throw new RuntimeException(sprintf(
                'Building GLFW from source is not supported on [%s].',
                $this->osFamily,
            ));
        }

        if (is_null($this->executableFinder->find('cmake'))) {
            throw new RuntimeException('cmake is required to build GLFW from source.');
        }

        if (is_null($this->executableFinder->find('git'))) {
            throw new RuntimeException('git is required to build GLFW from source.');
        }

        $tmp = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            .'scrapyard-glfw-'
            .bin2hex(random_bytes(4));

        try {
            $this->runOrFail(
                ['git', 'clone', '--branch', '3.4', '--depth', '1', 'https://github.com/glfw/glfw.git', $tmp.'/glfw'],
                'Failed to clone GLFW 3.4 source.',
            );

            $this->runOrFail(
                [
                    'cmake',
                    '-S', $tmp.'/glfw',
                    '-B', $tmp.'/glfw/build',
                    '-DCMAKE_BUILD_TYPE=Release',
                    '-DBUILD_SHARED_LIBS=ON',
                    '-DGLFW_BUILD_EXAMPLES=OFF',
                    '-DGLFW_BUILD_TESTS=OFF',
                    '-DGLFW_BUILD_DOCS=OFF',
                ],
                'GLFW cmake configure failed.',
            );

            $this->runOrFail(
                ['cmake', '--build', $tmp.'/glfw/build', '--parallel'],
                'GLFW build failed.',
            );

            $this->runOrFail(
                ['sudo', 'cmake', '--install', $tmp.'/glfw/build'],
                'GLFW install failed.',
            );

            if ($this->osFamily === 'Linux') {
                $this->processes->run(['sudo', 'ldconfig']);
            }
        } finally {
            $this->processes->run(['rm', '-rf', $tmp]);
        }

        $this->exportPkgConfigPath();
    }

    /**
     * @param  list<string>  $packages
     */
    protected function installWithBrew(array $packages): void
    {
        if (is_null($this->executableFinder->find('brew'))) {
            throw new RuntimeException(
                'Homebrew is required on macOS. Install it from https://brew.sh/ and retry.'
            );
        }

        if (is_null($this->executableFinder->find('pkg-config'))) {
            $this->writeLine('Installing pkg-config via Homebrew...');
            $this->runOrFail(['brew', 'install', 'pkg-config'], 'Failed to install pkg-config.');
        }

        $this->runOrFail(
            array_merge(['brew', 'install'], $packages),
            sprintf('Failed to install [%s] via Homebrew.', implode(', ', $packages)),
        );
        $this->exportPkgConfigPath();
    }

    /**
     * @param  list<string>  $packages
     */
    protected function installLinuxPackages(array $packages): void
    {
        if (! is_null($this->executableFinder->find('apt-get'))) {
            $this->runOrFail(
                array_merge(['sudo', 'apt-get', 'install', '-y'], $packages),
                sprintf('Failed to install [%s] via apt-get.', implode(', ', $packages)),
            );

            return;
        }

        throw new RuntimeException(sprintf(
            'Unable to install [%s] automatically. Install the packages with your system package manager, then retry.',
            implode(', ', $packages),
        ));
    }

    /**
     * @param  list<string>  $command
     */
    protected function runOrFail(array $command, string $error): void
    {
        $needsPrivilege = ($command[0] ?? null) === 'sudo';
        $exitCode = $this->processes->run(
            $command,
            null,
            $this->outputCallback,
            inheritTty: $needsPrivilege,
        );

        if ($exitCode !== 0) {
            throw new RuntimeException($error);
        }
    }

    protected function exportPkgConfigPath(): void
    {
        foreach (['/usr/local/lib/pkgconfig', '/opt/homebrew/lib/pkgconfig'] as $path) {
            if (! is_dir($path)) {
                continue;
            }

            $current = getenv('PKG_CONFIG_PATH') ?: '';
            $parts = array_values(array_filter(explode(':', $current), static fn (string $part): bool => $part !== ''));
            $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== $path));
            array_unshift($parts, $path);
            putenv('PKG_CONFIG_PATH='.implode(':', $parts));
        }
    }

    protected function write(string $message): void
    {
        if (! is_null($this->outputCallback)) {
            ($this->outputCallback)('out', $message);
        }
    }

    protected function writeLine(string $message): void
    {
        $this->write($message."\n");
    }
}
