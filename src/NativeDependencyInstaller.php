<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use ScrapyardIO\Installer\Enums\GlfwVersion;
use ScrapyardIO\Installer\Enums\WindowedDisplayBackend;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\ExecutableFinder;

class NativeDependencyInstaller
{
    public function __construct(
        private ProcessRunner $processes = new ProcessRunner,
        private ?ExecutableFinder $executableFinder = null,
        private string $osFamily = PHP_OS_FAMILY,
    ) {
        $this->executableFinder ??= new ExecutableFinder;
    }

    public function ensure(WindowedDisplayBackend $backend, OutputInterface $output): void
    {
        match ($backend) {
            WindowedDisplayBackend::SDL3 => $this->ensureSdl3($output),
            WindowedDisplayBackend::GLFW => $this->ensureGlfwStack($output),
        };
    }

    public function ensureFtdi(OutputInterface $output): void
    {
        $output->writeln('Checking for the FTDI (libftdi1) system library...');

        if ($this->pkgConfigExists('libftdi1')) {
            $output->writeln('<info>libftdi1 already available.</info>');

            return;
        }

        $output->writeln('libftdi1 not found. Installing for this platform...');
        $this->installPackage('ftdi', $output);

        if (! $this->pkgConfigExists('libftdi1')) {
            throw new RuntimeException('libftdi1 was installed but is still not visible to pkg-config.');
        }

        $output->writeln('<info>libftdi1 installed.</info>');
    }

    protected function ensureSdl3(OutputInterface $output): void
    {
        $output->writeln('Checking for the SDL3 system library...');

        if ($this->pkgConfigExists('sdl3')) {
            $output->writeln('<info>SDL3 already available.</info>');

            return;
        }

        $output->writeln('SDL3 not found. Installing for this platform...');
        $this->installPackage('sdl3', $output);

        if (! $this->pkgConfigExists('sdl3')) {
            throw new RuntimeException('SDL3 was installed but is still not visible to pkg-config.');
        }

        $output->writeln('<info>SDL3 installed.</info>');
    }

    protected function ensureGlfwStack(OutputInterface $output): void
    {
        $output->writeln('Checking for OpenGL...');
        $this->ensureOpenGl($output);

        $minimum = GlfwVersion::MINIMUM->value;
        $output->writeln(sprintf('Checking for GLFW >= %s...', $minimum));

        $installed = $this->pkgConfigModversion('glfw3');

        if (! is_null($installed) && version_compare($installed, $minimum, '>=')) {
            $output->writeln(sprintf('<info>GLFW %s already available.</info>', $installed));

            return;
        }

        if (! is_null($installed)) {
            $output->writeln(sprintf(
                '<comment>GLFW %s is installed but php-io-extensions/glfw requires >= %s.</comment>',
                $installed,
                $minimum,
            ));
        } else {
            $output->writeln('GLFW not found. Installing for this platform...');
        }

        $this->installGlfw($output);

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

        $output->writeln(sprintf('<info>GLFW %s ready.</info>', $installed));
    }

    protected function ensureOpenGl(OutputInterface $output): void
    {
        if ($this->osFamily === 'Darwin') {
            $framework = '/System/Library/Frameworks/OpenGL.framework';

            if (is_dir($framework)) {
                $output->writeln('<info>OpenGL.framework already available.</info>');

                return;
            }

            throw new RuntimeException(
                'OpenGL.framework was not found. Install Xcode Command Line Tools, then retry.'
            );
        }

        if ($this->osFamily === 'Linux') {
            if ($this->pkgConfigExists('gl') || $this->pkgConfigExists('opengl')) {
                $output->writeln('<info>OpenGL already available.</info>');

                return;
            }

            $output->writeln('OpenGL development libraries not found. Installing...');
            $this->installLinuxPackages(['libgl1-mesa-dev', 'libegl1-mesa-dev'], $output);

            if (! $this->pkgConfigExists('gl') && ! $this->pkgConfigExists('opengl')) {
                throw new RuntimeException('OpenGL development libraries are still missing after install.');
            }

            $output->writeln('<info>OpenGL libraries installed.</info>');

            return;
        }

        throw new RuntimeException(sprintf(
            'Automatic OpenGL installation is not supported on [%s]. Install OpenGL manually, then retry.',
            $this->osFamily,
        ));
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

    protected function installGlfw(OutputInterface $output): void
    {
        if ($this->osFamily === 'Darwin') {
            $this->installWithBrew(['glfw'], $output);

            $installed = $this->pkgConfigModversion('glfw3');
            $minimum = GlfwVersion::MINIMUM->value;

            if (! is_null($installed) && version_compare($installed, $minimum, '>=')) {
                return;
            }

            $output->writeln(sprintf(
                '<comment>Homebrew GLFW %s is below %s; building from source...</comment>',
                $installed ?? 'unknown',
                $minimum,
            ));
            $this->buildGlfwFromSource($output);

            return;
        }

        if ($this->osFamily === 'Linux') {
            if (! is_null($this->executableFinder->find('apt-get'))) {
                $this->installLinuxPackages(['libglfw3-dev'], $output);

                $installed = $this->pkgConfigModversion('glfw3');
                $minimum = GlfwVersion::MINIMUM->value;

                if (! is_null($installed) && version_compare($installed, $minimum, '>=')) {
                    return;
                }

                $output->writeln(sprintf(
                    '<comment>apt provided GLFW %s which is below %s; building from source...</comment>',
                    $installed ?? 'unknown',
                    $minimum,
                ));
            }

            $this->buildGlfwFromSource($output);

            return;
        }

        throw new RuntimeException(sprintf(
            'Automatic installation of GLFW is not supported on [%s].',
            $this->osFamily,
        ));
    }

    protected function buildGlfwFromSource(OutputInterface $output): void
    {
        $minimum = GlfwVersion::MINIMUM->value;
        $output->writeln(sprintf('Building GLFW %s from source...', $minimum));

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
            ], $output);
        } elseif ($this->osFamily === 'Darwin') {
            if (is_null($this->executableFinder->find('cmake'))) {
                $this->installWithBrew(['cmake'], $output);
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
                $output,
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
                $output,
                'GLFW cmake configure failed.',
            );

            $this->runOrFail(
                ['cmake', '--build', $tmp.'/glfw/build', '--parallel'],
                $output,
                'GLFW build failed.',
            );

            $this->runOrFail(
                ['sudo', 'cmake', '--install', $tmp.'/glfw/build'],
                $output,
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

    protected function installPackage(string $package, OutputInterface $output): void
    {
        if ($this->osFamily === 'Darwin') {
            $brewPackage = match ($package) {
                'sdl3' => 'sdl3',
                'ftdi' => 'libftdi',
                default => throw new RuntimeException("Unknown native package [{$package}]."),
            };

            $this->installWithBrew([$brewPackage], $output);

            return;
        }

        if ($this->osFamily === 'Linux') {
            $packages = match ($package) {
                'sdl3' => ['libsdl3-dev'],
                'ftdi' => ['libftdi1-dev'],
                default => throw new RuntimeException("Unknown native package [{$package}]."),
            };

            $this->installLinuxPackages($packages, $output);

            return;
        }

        throw new RuntimeException(sprintf(
            'Automatic installation of [%s] is not supported on [%s].',
            $package,
            $this->osFamily,
        ));
    }

    /**
     * @param  list<string>  $packages
     */
    protected function installWithBrew(array $packages, OutputInterface $output): void
    {
        if (is_null($this->executableFinder->find('brew'))) {
            throw new RuntimeException(
                'Homebrew is required on macOS. Install it from https://brew.sh/ and retry.'
            );
        }

        if (is_null($this->executableFinder->find('pkg-config'))) {
            $output->writeln('Installing pkg-config via Homebrew...');
            $this->runOrFail(['brew', 'install', 'pkg-config'], $output, 'Failed to install pkg-config.');
        }

        $command = array_merge(['brew', 'install'], $packages);
        $this->runOrFail($command, $output, sprintf('Failed to install [%s] via Homebrew.', implode(', ', $packages)));
        $this->exportPkgConfigPath();
    }

    /**
     * @param  list<string>  $packages
     */
    protected function installLinuxPackages(array $packages, OutputInterface $output): void
    {
        if (! is_null($this->executableFinder->find('apt-get'))) {
            $this->runOrFail(
                array_merge(['sudo', 'apt-get', 'install', '-y'], $packages),
                $output,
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
    protected function runOrFail(array $command, OutputInterface $output, string $error): void
    {
        $exitCode = $this->processes->run(
            $command,
            null,
            static function (string $type, string $buffer) use ($output): void {
                $output->write($buffer);
            },
        );

        if ($exitCode !== 0) {
            throw new RuntimeException($error);
        }
    }

    protected function exportPkgConfigPath(): void
    {
        // Prefer /usr/local so a source-built GLFW 3.4 wins over apt's 3.3.x.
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
}
