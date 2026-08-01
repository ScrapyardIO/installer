<?php

namespace ScrapyardIO\Installer;

use ScrapyardIO\Installer\Enums\OptionalScrapyardPackage;
use Symfony\Component\Console\Output\OutputInterface;

class OptionalPackagesSetup
{
    public function __construct(
        private ComposerPackageInstaller $composerPackages = new ComposerPackageInstaller,
    ) {}

    /**
     * @param  list<OptionalScrapyardPackage>  $packages
     */
    public function setup(string $projectDirectory, array $packages, OutputInterface $output): void
    {
        if ($packages === []) {
            return;
        }

        $output->writeln('');
        $output->writeln('Installing additional ScrapyardIO packages...');

        $constraints = array_map(
            static fn (OptionalScrapyardPackage $package): string => $package->composerPackage(),
            $packages,
        );

        $this->composerPackages->require($projectDirectory, $constraints, $output);

        $output->writeln('<info>Additional ScrapyardIO packages installed.</info>');
    }
}
