<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\Enums\FtdiProtocolChoice;
use ScrapyardIO\Installer\Enums\GpioImplementation;

use function Laravel\Prompts\select;

class SelectFtdiProtocolNode extends Node
{
    /**
     * @param  callable(array<string, string>): string|null  $selectCallback
     */
    public function __construct(
        private $selectCallback = null,
    ) {
        parent::__construct();

        $this->selectCallback ??= static fn (array $options): string => select(
            label: 'Which FTDI protocol mode should be installed?',
            options: $options,
            default: FtdiProtocolChoice::UART->value,
            hint: 'UART installs microscrap/ftdi. The broader choice also installs microscrap/mpsse.',
        );
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'implementations' => $shared['gpio_implementations'] ?? [],
            'choice' => $shared['gpio_ftdi_protocol'] ?? null,
            'interactive' => $shared['interactive'] ?? true,
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        if (! $this->hasFtdi($prep_res['implementations'] ?? [])) {
            return null;
        }

        $preset = $prep_res['choice'] ?? null;

        if ($preset instanceof FtdiProtocolChoice) {
            return $preset;
        }

        if (is_string($preset) && $preset !== '') {
            $choice = FtdiProtocolChoice::tryFrom($preset);

            if (is_null($choice)) {
                throw new RuntimeException(sprintf(
                    'Unknown FTDI protocol choice [%s]. Available: %s',
                    $preset,
                    implode(', ', array_map(
                        static fn (FtdiProtocolChoice $case): string => $case->value,
                        FtdiProtocolChoice::cases(),
                    )),
                ));
            }

            return $choice;
        }

        if (($prep_res['interactive'] ?? true) !== true) {
            return FtdiProtocolChoice::UART;
        }

        $selected = ($this->selectCallback)(FtdiProtocolChoice::selectOptions());
        $choice = FtdiProtocolChoice::tryFrom((string) $selected);

        if (is_null($choice)) {
            throw new RuntimeException(sprintf('Unknown FTDI protocol choice [%s].', (string) $selected));
        }

        return $choice;
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared['gpio_ftdi_protocol'] = $exec_res instanceof FtdiProtocolChoice ? $exec_res : null;

        return 'default';
    }

    /**
     * @param  list<mixed>  $implementations
     */
    protected function hasFtdi(array $implementations): bool
    {
        foreach ($implementations as $implementation) {
            if ($implementation === GpioImplementation::FTDI || $implementation === GpioImplementation::FTDI->value) {
                return true;
            }
        }

        return false;
    }
}
