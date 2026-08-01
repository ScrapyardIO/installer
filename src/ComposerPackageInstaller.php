<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;

class ComposerPackageInstaller
{
    public function __construct(
        private ProcessRunner $processes = new ProcessRunner,
        private ComposerProjectCreator $composer = new ComposerProjectCreator,
    ) {}

    /**
     * @param  list<string>  $packages
     */
    public function require(string $projectDirectory, array $packages, OutputInterface $output): void
    {
        if ($packages === []) {
            return;
        }

        $composer = $this->composer->findComposer();

        if (is_null($composer)) {
            throw new RuntimeException(
                'Composer could not be found. Install Composer and ensure it is available on your PATH: https://getcomposer.org/download/'
            );
        }

        $output->writeln(sprintf('Installing Composer packages: %s', implode(', ', $packages)));

        $command = array_merge([$composer, 'require', ...$packages], ['--no-interaction']);

        $exitCode = $this->processes->run(
            $command,
            $projectDirectory,
            static function (string $type, string $buffer) use ($output): void {
                $output->write($buffer);
            },
        );

        if ($exitCode !== 0) {
            throw new RuntimeException(sprintf(
                'Composer require failed for [%s].',
                implode(', ', $packages),
            ));
        }
    }
}
