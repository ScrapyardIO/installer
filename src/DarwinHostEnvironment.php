<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;

class DarwinHostEnvironment
{
    /**
     * @param  callable(string, string): void|null  $outputCallback
     * @param  callable(string, array<string, string>): string|null  $missingToolSelectCallback
     */
    public function __construct(
        private ProcessRunner $processes = new ProcessRunner,
        private ?ExecutableFinder $executableFinder = null,
        private $outputCallback = null,
        private $missingToolSelectCallback = null,
        private ?HostToolBootstrap $tools = null,
    ) {
        $this->executableFinder ??= new ExecutableFinder;
        $this->tools ??= new HostToolBootstrap(
            $this->processes,
            $this->executableFinder,
            $this->outputCallback,
            $this->missingToolSelectCallback,
        );
    }

    public function hasHomebrew(): bool
    {
        return ! is_null($this->executableFinder->find('brew'));
    }

    public function hasHerd(): bool
    {
        return ! is_null($this->executableFinder->find('herd'));
    }

    public function hasPie(): bool
    {
        return $this->tools->hasPie();
    }

    public function hasZephir(): bool
    {
        return ! is_null($this->executableFinder->find('zephir'));
    }

    public function installHomebrew(): void
    {
        $this->tools->writeLine('Installing Homebrew...');

        $exitCode = $this->processes->run(
            [
                '/bin/bash',
                '-c',
                'NONINTERACTIVE=1 /bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"',
            ],
            null,
            $this->outputCallback,
        );

        if ($exitCode !== 0 || ! $this->hasHomebrew()) {
            throw new RuntimeException(
                'Homebrew installation failed. Install Homebrew from https://brew.sh/ then retry.'
            );
        }

        $this->tools->writeLine('<info>Homebrew installed.</info>');
    }

    public function installPie(): void
    {
        $this->tools->installPie();
    }

    /**
     * @param  callable(): bool  $isPresent
     * @param  callable(): void  $autoInstall
     */
    public function ensureTool(
        string $toolLabel,
        callable $isPresent,
        callable $autoInstall,
        bool $interactive,
    ): void {
        $this->tools->ensureTool($toolLabel, $isPresent, $autoInstall, $interactive);
    }

    public function requireZephirForHerd(): void
    {
        if ($this->hasZephir()) {
            return;
        }

        throw new RuntimeException(
            'Laravel Herd was detected, but Zephir is not installed. '
            .'Install ZephirPHP (composer global require phalcon/zephir) to build php-io-extensions for Herd, '
            .'or uninstall Laravel Herd and use PIE to install those extensions instead.'
        );
    }
}
