<?php

namespace ScrapyardIO\Installer;

use Symfony\Component\Process\Process;

class ProcessRunner
{
    /**
     * @param  callable(array<int, string>, ?string): Process|null  $processFactory
     */
    public function __construct(
        private $processFactory = null,
    ) {
        $this->processFactory ??= static fn (array $command, ?string $cwd = null): Process => new Process($command, $cwd, null, null, null);
    }

    /**
     * @param  list<string>  $command
     * @param  callable(string, string): void|null  $outputCallback
     */
    public function run(array $command, ?string $cwd = null, ?callable $outputCallback = null): int
    {
        $process = ($this->processFactory)($command, $cwd);

        $process->run(function (string $type, string $buffer) use ($outputCallback): void {
            if (! is_null($outputCallback)) {
                $outputCallback($type, $buffer);
            }
        });

        $exitCode = $process->getExitCode();

        return is_null($exitCode) ? 1 : $exitCode;
    }

    /**
     * @param  list<string>  $command
     */
    public function succeeds(array $command, ?string $cwd = null): bool
    {
        return $this->run($command, $cwd) === 0;
    }

    /**
     * @param  list<string>  $command
     */
    public function output(array $command, ?string $cwd = null): ?string
    {
        $process = ($this->processFactory)($command, $cwd);
        $process->run();

        $exitCode = $process->getExitCode();

        if (is_null($exitCode) || $exitCode !== 0) {
            return null;
        }

        return trim($process->getOutput());
    }
}
