<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;

class PieExtensionInstaller
{
    /**
     * @param  callable(string, string): void|null  $outputCallback
     */
    public function __construct(
        private ProcessRunner $processes = new ProcessRunner,
        private ?ExecutableFinder $executableFinder = null,
        private $outputCallback = null,
    ) {
        $this->executableFinder ??= new ExecutableFinder;
    }

    /**
     * Install a PHP extension via PIE. Assumes `pie` is already on PATH.
     */
    public function install(string $piePackage): void
    {
        $pie = $this->executableFinder->find('pie');

        if (is_null($pie)) {
            throw new RuntimeException(
                'PIE (pie) was not found on PATH. Install PIE first, then retry.'
            );
        }

        $exitCode = $this->processes->run(
            [
                $pie,
                'install',
                $piePackage,
                '--auto-install-system-dependencies',
                '--auto-install-build-tools',
            ],
            null,
            $this->outputCallback,
            inheritTty: true,
        );

        if ($exitCode !== 0) {
            throw new RuntimeException(sprintf(
                'PIE failed to install [%s]. Fix the errors above, then retry.%s',
                $piePackage,
                $this->processes->canInheritTty()
                    ? ''
                    : ' (Hint: run scrapyard-io from an interactive terminal so sudo can ask for your password.)',
            ));
        }
    }
}
