<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use ScrapyardIO\Installer\Enums\WindowedDisplayBackend;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\ExecutableFinder;

use function Laravel\Prompts\confirm;

class PieExtensionInstaller
{
    public function __construct(
        private ProcessRunner $processes = new ProcessRunner,
        private ?ExecutableFinder $executableFinder = null,
        private ?ComposerProjectCreator $composer = null,
    ) {
        $this->executableFinder ??= new ExecutableFinder;
        $this->composer ??= new ComposerProjectCreator;
    }

    public function ensureBackend(WindowedDisplayBackend $backend, OutputInterface $output, bool $interactive): void
    {
        $this->ensure($backend->phpExtension(), $backend->piePackage(), $output, $interactive);
    }

    public function ensure(
        string $extensionName,
        string $piePackage,
        OutputInterface $output,
        bool $interactive,
    ): void {
        if (extension_loaded($extensionName)) {
            $output->writeln(sprintf('<info>PHP extension [%s] is already loaded.</info>', $extensionName));

            return;
        }

        $pie = $this->resolvePie($output, $interactive);

        $output->writeln(sprintf('Installing [%s] with PIE...', $piePackage));

        $exitCode = $this->processes->run(
            [
                $pie,
                'install',
                $piePackage,
                '--auto-install-system-dependencies',
                '--auto-install-build-tools',
            ],
            null,
            static function (string $type, string $buffer) use ($output): void {
                $output->write($buffer);
            },
        );

        if ($exitCode !== 0) {
            throw new RuntimeException(sprintf(
                'PIE failed to install [%s]. Fix the errors above, then retry.',
                $piePackage,
            ));
        }

        if (! extension_loaded($extensionName)) {
            $output->writeln(sprintf(
                '<comment>PIE installed [%s], but ext-%s is not loaded in this PHP process. Restart your shell or PHP runtime before using it.</comment>',
                $piePackage,
                $extensionName,
            ));

            return;
        }

        $output->writeln(sprintf('<info>PHP extension [%s] is ready.</info>', $extensionName));
    }

    protected function resolvePie(OutputInterface $output, bool $interactive): string
    {
        $pie = $this->executableFinder->find('pie');

        if (! is_null($pie)) {
            return $pie;
        }

        $output->writeln('<comment>PIE (PHP Installer for Extensions) was not found on PATH.</comment>');

        if (! $interactive || ! confirm('Install PIE now with Composer global require php/pie?', default: true)) {
            throw new RuntimeException(
                'PIE is required to install php-io-extensions. Install it with: composer global require php/pie'
            );
        }

        $composer = $this->composer->findComposer();

        if (is_null($composer)) {
            throw new RuntimeException(
                'Composer could not be found. Install Composer first: https://getcomposer.org/download/'
            );
        }

        $output->writeln('Installing PIE via Composer...');

        $exitCode = $this->processes->run(
            [$composer, 'global', 'require', 'php/pie'],
            null,
            static function (string $type, string $buffer) use ($output): void {
                $output->write($buffer);
            },
        );

        if ($exitCode !== 0) {
            throw new RuntimeException('Failed to install PIE via Composer.');
        }

        $pie = $this->executableFinder->find('pie');

        if (is_null($pie)) {
            throw new RuntimeException(
                'PIE was installed but is not on PATH. Add Composer\'s global bin directory to PATH, then retry.'
            );
        }

        return $pie;
    }
}
