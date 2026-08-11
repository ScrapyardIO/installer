<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\Enums\CpuArchitecture;
use ScrapyardIO\Installer\Enums\GpioImplementation;
use ScrapyardIO\Installer\Enums\OperatingSystemFamily;

use function Laravel\Prompts\multiselect;

class SelectGpioImplementationsNode extends Node
{
    /**
     * @param  callable(array<string, string>, OperatingSystemFamily, CpuArchitecture): list<string>|null  $multiselectCallback
     */
    public function __construct(
        private $multiselectCallback = null,
    ) {
        parent::__construct();

        $this->multiselectCallback ??= static function (
            array $options,
            OperatingSystemFamily $os,
            CpuArchitecture $architecture,
        ): array {
            $hint = match (true) {
                $architecture->isArm64() && $os !== OperatingSystemFamily::DARWIN
                    => 'Space to toggle. Enter to continue (none installs gpio-framework only).',
                default
                    => 'POSIX is Linux arm64 only (no Darwin GPIO userland). Space to toggle. Enter to continue.',
            };

            return multiselect(
                label: 'Which GPIO implementation(s) should be installed?',
                options: $options,
                default: [],
                required: false,
                hint: $hint,
                validate: static function (array $values) use ($os, $architecture): ?string {
                    foreach ($values as $value) {
                        $implementation = GpioImplementation::tryFrom((string) $value);

                        if (is_null($implementation) || ! $implementation->isSelectableOn($os, $architecture)) {
                            return 'POSIX GPIO requires a non-Darwin arm64 host (Linux SBC userland).';
                        }
                    }

                    return null;
                },
            );
        };
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'implementations' => $shared['gpio_implementations'] ?? null,
            'os' => $shared['os'] ?? null,
            'architecture' => $shared['cpu_architecture'] ?? null,
            'interactive' => $shared['interactive'] ?? true,
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $os = $prep_res['os'] ?? null;
        $architecture = $prep_res['architecture'] ?? null;

        if (! $os instanceof OperatingSystemFamily) {
            throw new RuntimeException('Operating system was not detected before selecting GPIO implementations.');
        }

        if (! $architecture instanceof CpuArchitecture) {
            throw new RuntimeException('CPU architecture was not detected before selecting GPIO implementations.');
        }

        $preset = $prep_res['implementations'] ?? null;

        if (is_array($preset)) {
            return $this->normalizeImplementations($preset, $os, $architecture, true);
        }

        if (($prep_res['interactive'] ?? true) !== true) {
            return [];
        }

        $selected = ($this->multiselectCallback)(
            GpioImplementation::selectOptions($os, $architecture),
            $os,
            $architecture,
        );

        return $this->normalizeImplementations(is_array($selected) ? $selected : [], $os, $architecture, true);
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        /** @var list<GpioImplementation> $exec_res */
        $shared['gpio_implementations'] = $exec_res;

        return 'default';
    }

    /**
     * @param  list<mixed>  $values
     * @return list<GpioImplementation>
     */
    protected function normalizeImplementations(
        array $values,
        OperatingSystemFamily $os,
        CpuArchitecture $architecture,
        bool $strict,
    ): array {
        $implementations = [];

        foreach ($values as $value) {
            if ($value instanceof GpioImplementation) {
                $implementation = $value;
            } elseif (is_string($value) && $value !== '') {
                $implementation = GpioImplementation::tryFrom($value);
            } else {
                continue;
            }

            if (is_null($implementation)) {
                if ($strict) {
                    throw new RuntimeException(sprintf('Unknown GPIO implementation [%s].', (string) $value));
                }

                continue;
            }

            if (! $implementation->isSelectableOn($os, $architecture)) {
                throw new RuntimeException(
                    $implementation->unavailableReason($os, $architecture)
                        ?? sprintf('GPIO implementation [%s] is not available on this host.', $implementation->value),
                );
            }

            $implementations[$implementation->value] = $implementation;
        }

        return array_values($implementations);
    }
}
