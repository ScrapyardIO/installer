<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use ScrapyardIO\Installer\Enums\LinuxExtensionBuildTool;
use Symfony\Component\Process\ExecutableFinder;

use function Laravel\Prompts\pause;

class LinuxHostEnvironment
{
    /**
     * @param  callable(string, string): void|null  $outputCallback
     * @param  callable(string, array<string, string>): string|null  $missingToolSelectCallback
     * @param  callable(string): void|null  $acknowledgeCallback
     */
    public function __construct(
        private ?HostToolBootstrap $tools = null,
        private ?ExecutableFinder $executableFinder = null,
        private ProcessRunner $processes = new ProcessRunner,
        private $outputCallback = null,
        private $missingToolSelectCallback = null,
        private $acknowledgeCallback = null,
    ) {
        $this->executableFinder ??= new ExecutableFinder;
        $this->tools ??= new HostToolBootstrap(
            $this->processes,
            $this->executableFinder,
            $this->outputCallback,
            $this->missingToolSelectCallback,
        );
        $this->acknowledgeCallback ??= static function (string $message): void {
            pause($message);
        };
    }

    /**
     * @return list<LinuxExtensionBuildTool>
     */
    public function missingBuildTools(): array
    {
        $missing = [];

        foreach (LinuxExtensionBuildTool::required() as $tool) {
            if (is_null($this->executableFinder->find($tool->value))) {
                $missing[] = $tool;
            }
        }

        return $missing;
    }

    public function hasCompiler(): bool
    {
        return ! is_null($this->executableFinder->find('gcc'))
            || ! is_null($this->executableFinder->find('cc'))
            || ! is_null($this->executableFinder->find('clang'));
    }

    public function hasBuildTools(): bool
    {
        return $this->missingBuildTools() === [] && $this->hasCompiler();
    }

    public function requireBuildTools(bool $interactive): void
    {
        if ($this->hasBuildTools()) {
            return;
        }

        $missing = [];

        foreach ($this->missingBuildTools() as $tool) {
            $missing[] = sprintf('- %s (%s)', $tool->value, $tool->label());
        }

        if (! $this->hasCompiler()) {
            $missing[] = '- gcc/cc/clang (C compiler from build-essential)';
        }

        $phpMinor = PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;
        $message = implode("\n", [
            'PHP extension build dependencies are missing on this Linux host:',
            ...$missing,
            '',
            'Install them (Debian/Ubuntu example), then re-run the installer:',
            sprintf(
                '  sudo apt-get update && sudo apt-get install -y build-essential pkg-config php%s-dev git curl',
                $phpMinor,
            ),
            '  # or: sudo apt-get install -y build-essential pkg-config php-dev git curl',
        ]);

        $this->tools->writeLine('<error>'.$message.'</error>');

        if ($interactive) {
            ($this->acknowledgeCallback)('Press enter to exit...');
        }

        throw new RuntimeException(
            'PHP extension build dependencies are required on Linux. Install them, then retry.'
        );
    }

    public function hasPie(): bool
    {
        return $this->tools->hasPie();
    }

    public function ensurePie(bool $interactive): void
    {
        $this->tools->ensureTool(
            'PIE (php/pie)',
            fn (): bool => $this->tools->hasPie(),
            function (): void {
                $this->tools->installPie();
            },
            $interactive,
        );
    }
}
