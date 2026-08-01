<?php

namespace ScrapyardIO\Installer;

use ScrapyardIO\Installer\Enums\WindowedDisplayBackend;
use Symfony\Component\Console\Output\OutputInterface;

class WindowedDisplaySetup
{
    public function __construct(
        private NativeDependencyInstaller $nativeDependencies = new NativeDependencyInstaller,
        private PieExtensionInstaller $pieExtensions = new PieExtensionInstaller,
        private ComposerPackageInstaller $composerPackages = new ComposerPackageInstaller,
        private DisplaysConfigWriter $displaysConfig = new DisplaysConfigWriter,
    ) {}

    public function setup(
        string $projectDirectory,
        WindowedDisplayBackend $backend,
        OutputInterface $output,
        bool $interactive,
    ): void {
        $output->writeln('');
        $output->writeln(sprintf('Configuring windowed displays with <info>%s</info>...', $backend->label()));

        $this->nativeDependencies->ensure($backend, $output);
        $this->pieExtensions->ensureBackend($backend, $output, $interactive);
        $this->composerPackages->require($projectDirectory, $backend->composerPackages(), $output);
        $this->displaysConfig->configure($projectDirectory, $backend);

        $output->writeln(sprintf(
            '<info>Windowed [%s] display configured in config/displays.php.</info>',
            $backend->label(),
        ));
    }
}
