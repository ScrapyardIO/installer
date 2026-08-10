<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use ScrapyardIO\Installer\Enums\HostToolPromptChoice;
use Symfony\Component\Process\ExecutableFinder;

use function Laravel\Prompts\select;

/**
 * Shared host-tool prompts + PIE bootstrap for Darwin / Linux.
 */
class HostToolBootstrap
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
    ) {
        $this->executableFinder ??= new ExecutableFinder;
        $this->missingToolSelectCallback ??= static function (string $toolLabel, array $options): string {
            return select(
                label: sprintf('%s is required but was not found. How do you want to proceed?', $toolLabel),
                options: $options,
                default: HostToolPromptChoice::AUTO->value,
                hint: 'Auto Install lets the installer try. Manual Install re-checks after you install it yourself.',
            );
        };
    }

    public function executableFinder(): ExecutableFinder
    {
        return $this->executableFinder;
    }

    public function processes(): ProcessRunner
    {
        return $this->processes;
    }

    public function hasPie(): bool
    {
        return ! is_null($this->executableFinder->find('pie'));
    }

    public function installPie(): void
    {
        $this->writeLine('Installing PIE...');

        $binDir = rtrim((string) getenv('HOME'), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            .'.local'
            .DIRECTORY_SEPARATOR
            .'bin';

        if (! is_dir($binDir) && ! mkdir($binDir, 0755, true) && ! is_dir($binDir)) {
            throw new RuntimeException(sprintf('Unable to create PIE bin directory [%s].', $binDir));
        }

        $target = $binDir.DIRECTORY_SEPARATOR.'pie';

        $exitCode = $this->processes->run(
            [
                'curl',
                '-fL',
                '--output',
                $target,
                'https://github.com/php/pie/releases/latest/download/pie.phar',
            ],
            null,
            $this->outputCallback,
        );

        if ($exitCode !== 0) {
            throw new RuntimeException('Failed to download PIE. Install it from https://github.com/php/pie then retry.');
        }

        $this->processes->run(['chmod', '+x', $target], null, $this->outputCallback);

        $path = getenv('PATH') ?: '';
        if (! str_contains($path, $binDir)) {
            putenv('PATH='.$binDir.':'.$path);
            $_ENV['PATH'] = $binDir.':'.$path;
        }

        if (! $this->hasPie()) {
            throw new RuntimeException(sprintf(
                'PIE was downloaded to [%s] but is not on PATH. Add that directory to PATH, then retry.',
                $target,
            ));
        }

        $this->writeLine('<info>PIE installed.</info>');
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
        if ($isPresent()) {
            return;
        }

        if (! $interactive) {
            throw new RuntimeException(sprintf(
                '%s is required but was not found. Install it, then retry.',
                $toolLabel,
            ));
        }

        while (! $isPresent()) {
            $selected = ($this->missingToolSelectCallback)(
                $toolLabel,
                HostToolPromptChoice::selectOptions(),
            );
            $choice = HostToolPromptChoice::tryFrom($selected);

            if (is_null($choice)) {
                throw new RuntimeException(sprintf('Unknown choice [%s].', (string) $selected));
            }

            if ($choice === HostToolPromptChoice::NO) {
                throw new RuntimeException(sprintf(
                    '%s is required. Aborting.',
                    $toolLabel,
                ));
            }

            if ($choice === HostToolPromptChoice::AUTO) {
                $autoInstall();

                return;
            }

            if (! $isPresent()) {
                $this->writeLine(sprintf(
                    '<comment>%s still not found. Install it, then choose Manual Install again — or Auto Install / No.</comment>',
                    $toolLabel,
                ));
            }
        }
    }

    public function writeLine(string $message): void
    {
        if (! is_null($this->outputCallback)) {
            ($this->outputCallback)('out', $message."\n");
        }
    }
}
