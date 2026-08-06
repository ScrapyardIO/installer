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
    ) {
        $this->executableFinder ??= new ExecutableFinder;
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

        $hasGh = ! is_null($this->executableFinder->find('gh'));
        $installCommand = $this->pieInstallCommand($hasGh);

        if (! $interactive || ! confirm('Install PIE now from https://github.com/php/pie?', default: true)) {
            throw new RuntimeException(
                'PIE is required to install php-io-extensions. Install it with:'."\n".$installCommand
            );
        }

        if (is_null($this->executableFinder->find('curl'))) {
            throw new RuntimeException(
                'curl is required to install PIE. Install curl, then retry or install PIE manually:'."\n".$installCommand
            );
        }

        if (! $hasGh) {
            $output->writeln('<comment>GitHub CLI (gh) not found; skipping PIE attestation verification.</comment>');
        }

        $output->writeln('Installing PIE...');

        $exitCode = $this->processes->run(
            ['sh', '-c', $installCommand],
            null,
            static function (string $type, string $buffer) use ($output): void {
                $output->write($buffer);
            },
        );

        if ($exitCode !== 0) {
            throw new RuntimeException(
                'Failed to install PIE. Install it manually:'."\n".$this->pieInstallCommand(true)
            );
        }

        $pie = $this->executableFinder->find('pie');

        if (is_null($pie)) {
            throw new RuntimeException(
                'PIE was installed to /usr/local/bin/pie but is not on PATH. Ensure /usr/local/bin is on PATH, then retry.'
            );
        }

        return $pie;
    }

    protected function pieInstallCommand(bool $verifyAttestation): string
    {
        $steps = [
            'curl -fL --output /tmp/pie.phar https://github.com/php/pie/releases/latest/download/pie.phar',
        ];

        if ($verifyAttestation) {
            $steps[] = 'gh attestation verify --owner php /tmp/pie.phar';
        }

        $steps[] = 'if [ ! -d /usr/local/bin ]; then sudo mkdir -p /usr/local/bin; fi';
        $steps[] = 'sudo mv /tmp/pie.phar /usr/local/bin/pie';
        $steps[] = 'sudo chmod +x /usr/local/bin/pie';

        return implode(" \\\n  && ", $steps);
    }
}
