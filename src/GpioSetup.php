<?php

namespace ScrapyardIO\Installer;

use ScrapyardIO\Installer\Enums\GpioTransport;
use Symfony\Component\Console\Output\OutputInterface;

class GpioSetup
{
    public function __construct(
        private NativeDependencyInstaller $nativeDependencies = new NativeDependencyInstaller,
        private PieExtensionInstaller $pieExtensions = new PieExtensionInstaller,
        private ComposerPackageInstaller $composerPackages = new ComposerPackageInstaller,
    ) {}

    public function setup(
        string $projectDirectory,
        GpioSelection $selection,
        OutputInterface $output,
        bool $interactive,
    ): void {
        $output->writeln('');
        $output->writeln(sprintf(
            'Configuring GPIO with <info>%s</info>...',
            $selection->transport->label(),
        ));

        if ($selection->transport === GpioTransport::FTDI) {
            $this->nativeDependencies->ensureFtdi($output);
        }

        $this->pieExtensions->ensure(
            $selection->transport->phpExtension(),
            $selection->transport->piePackage(),
            $output,
            $interactive,
        );

        $packages = $selection->transport->baseComposerPackages();

        foreach ($selection->posixBindings as $binding) {
            $packages[] = $binding->composerPackage();
        }

        $packages[] = 'scrapyard-io/gpio-framework';

        $this->composerPackages->require($projectDirectory, array_values(array_unique($packages)), $output);

        $output->writeln('<info>GPIO stack installed.</info>');
    }
}
