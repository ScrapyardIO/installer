<?php

namespace ScrapyardIO\Installer\Console;

use ScrapyardIO\Installer\ReleaseChannel\PackagistReleaseWatcher;
use Symfony\Component\Console\Application as SymfonyApplication;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class Application extends SymfonyApplication
{
    public function __construct(
        string $name = 'UNKNOWN',
        string $version = 'UNKNOWN',
        private ?PackagistReleaseWatcher $releaseWatcher = null,
    ) {
        parent::__construct($name, $version);
        $this->releaseWatcher ??= new PackagistReleaseWatcher;
    }

    public function doRun(InputInterface $input, OutputInterface $output): int
    {
        /** @var list<string> $argv */
        $argv = $_SERVER['argv'] ?? [];

        $this->releaseWatcher->maybeOfferUpdate($input, $output, $argv, $this->getVersion());

        return parent::doRun($input, $output);
    }
}
