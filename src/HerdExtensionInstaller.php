<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use ScrapyardIO\Installer\Enums\PhpIoExtension;
use Symfony\Component\Process\ExecutableFinder;

class HerdExtensionInstaller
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

    public function install(PhpIoExtension $extension): void
    {
        if (is_null($this->executableFinder->find('git'))) {
            throw new RuntimeException('git is required to install php-io-extensions for Laravel Herd.');
        }

        if (is_null($this->executableFinder->find('bash'))) {
            throw new RuntimeException('bash is required to run the Herd macOS extension installer.');
        }

        $tmp = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            .'scrapyard-'.$extension->value.'-'
            .bin2hex(random_bytes(4));

        try {
            $exitCode = $this->processes->run(
                [
                    'git',
                    'clone',
                    '--branch',
                    $extension->gitRef(),
                    '--depth',
                    '1',
                    $extension->githubRepository(),
                    $tmp,
                ],
                null,
                $this->outputCallback,
            );

            if ($exitCode !== 0) {
                throw new RuntimeException(sprintf(
                    'Failed to clone [%s] for Herd extension install.',
                    $extension->githubRepository(),
                ));
            }

            $script = $tmp.DIRECTORY_SEPARATOR.$extension->herdInstallScript();

            if (! is_file($script)) {
                throw new RuntimeException(sprintf(
                    'Herd installer script [%s] was not found in the cloned repository.',
                    $extension->herdInstallScript(),
                ));
            }

            $exitCode = $this->processes->run(
                ['bash', $script],
                $tmp,
                $this->outputCallback,
            );

            if ($exitCode !== 0) {
                throw new RuntimeException(sprintf(
                    'Herd macOS installer failed for extension [%s].',
                    $extension->value,
                ));
            }
        } finally {
            $this->processes->run(['rm', '-rf', $tmp]);
        }
    }
}
