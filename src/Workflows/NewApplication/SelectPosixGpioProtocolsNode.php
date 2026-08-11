<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\GpioImplementation;
use ScrapyardIO\Installer\Enums\PosixGpioProtocol;

use function Laravel\Prompts\multiselect;

class SelectPosixGpioProtocolsNode extends Node
{
    /**
     * @param  callable(array<string, string>): list<string>|null  $multiselectCallback
     */
    public function __construct(
        private $multiselectCallback = null,
    ) {
        parent::__construct();

        $this->multiselectCallback ??= static fn (array $options): array => multiselect(
            label: 'Which POSIX protocols should be supported?',
            options: $options,
            default: PosixGpioProtocol::defaultSelectedValues(),
            required: false,
            hint: 'All protocols are selected by default. Space to toggle. Enter to continue.',
        );
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'implementations' => $shared['gpio_implementations'] ?? [],
            'protocols' => $shared['gpio_posix_protocols'] ?? null,
            'interactive' => $shared['interactive'] ?? true,
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        if (! $this->hasPosix($prep_res['implementations'] ?? [])) {
            return [];
        }

        $preset = $prep_res['protocols'] ?? null;

        if (is_array($preset)) {
            return $this->normalizeProtocols($preset);
        }

        if (($prep_res['interactive'] ?? true) !== true) {
            return PosixGpioProtocol::cases();
        }

        $selected = ($this->multiselectCallback)(PosixGpioProtocol::selectOptions());

        return $this->normalizeProtocols(is_array($selected) ? $selected : []);
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        /** @var list<PosixGpioProtocol> $exec_res */
        $shared['gpio_posix_protocols'] = $exec_res;

        return 'default';
    }

    /**
     * @param  list<mixed>  $implementations
     */
    protected function hasPosix(array $implementations): bool
    {
        foreach ($implementations as $implementation) {
            if ($implementation === GpioImplementation::POSIX || $implementation === GpioImplementation::POSIX->value) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<mixed>  $values
     * @return list<PosixGpioProtocol>
     */
    protected function normalizeProtocols(array $values): array
    {
        $protocols = [];

        foreach ($values as $value) {
            if ($value instanceof PosixGpioProtocol) {
                $protocols[$value->value] = $value;

                continue;
            }

            if (! is_string($value) || $value === '') {
                continue;
            }

            $protocol = PosixGpioProtocol::tryFrom($value);

            if (! is_null($protocol)) {
                $protocols[$protocol->value] = $protocol;
            }
        }

        return array_values($protocols);
    }
}
