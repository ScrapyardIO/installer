<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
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

        $output->writeln('Checking for the GLFW system library...');

        if ($this->pkgConfigExists('glfw3')) {
            $output->writeln('<info>GLFW already available.</info>');

            return;
        }

        $output->writeln('GLFW not found. Installing for this platform...');
        $this->installPackage('glfw', $output);

        if (! $this->pkgConfigExists('glfw3')) {
            throw new RuntimeException('GLFW was installed but is still not visible to pkg-config.');
        }

        $output->writeln('<info>GLFW installed.</info>');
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

        $this->exportHomebrewPkgConfigPath();

        return $this->processes->succeeds(['pkg-config', '--exists', $module]);
    }

    protected function installPackage(string $package, OutputInterface $output): void
    {
        if ($this->osFamily === 'Darwin') {
            $brewPackage = match ($package) {
                'sdl3' => 'sdl3',
                'glfw' => 'glfw',
                'ftdi' => 'libftdi',
                default => throw new RuntimeException("Unknown native package [{$package}]."),
            };

            $this->installWithBrew([$brewPackage], $output);

            return;
        }

        if ($this->osFamily === 'Linux') {
            $packages = match ($package) {
                'sdl3' => ['libsdl3-dev'],
                'glfw' => ['libglfw3-dev'],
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
        $this->exportHomebrewPkgConfigPath();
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

    protected function exportHomebrewPkgConfigPath(): void
    {
        foreach (['/opt/homebrew/lib/pkgconfig', '/usr/local/lib/pkgconfig'] as $path) {
            if (! is_dir($path)) {
                continue;
            }

            $current = getenv('PKG_CONFIG_PATH') ?: '';
            $parts = array_filter(explode(':', $current));

            if (! in_array($path, $parts, true)) {
                array_unshift($parts, $path);
                putenv('PKG_CONFIG_PATH='.implode(':', $parts));
            }
        }
    }
}
