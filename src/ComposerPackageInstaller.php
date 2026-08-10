<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use ScrapyardIO\Installer\Exceptions\ComposerNotFoundException;

class ComposerPackageInstaller
{
    /**
     * @param  callable(string, string): void|null  $outputCallback
     */
    public function __construct(
        private ProcessRunner $processes = new ProcessRunner,
        private ComposerProjectCreator $composer = new ComposerProjectCreator,
        private $outputCallback = null,
    ) {}

    /**
     * @param  list<string>  $packages
     */
    public function require(string $projectDirectory, array $packages): void
    {
        if ($packages === []) {
            return;
        }

        $composer = $this->composer->findComposer();

        if (is_null($composer)) {
            throw new ComposerNotFoundException;
        }

        $command = [$composer, 'require', ...$packages, '--no-interaction'];

        $exitCode = $this->processes->run(
            $command,
            $projectDirectory,
            $this->outputCallback,
        );

        if ($exitCode !== 0) {
            throw new RuntimeException(sprintf(
                'Composer require failed for [%s].',
                implode(', ', $packages),
            ));
        }
    }
}
