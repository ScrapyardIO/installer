<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\Enums\OperatingSystemFamily;
use ScrapyardIO\Installer\Enums\TubesGraphicsProvider;

use function Laravel\Prompts\select;

class PromptTubesProviderNode extends Node
{
    /**
     * @param  callable(array<string, string>, OperatingSystemFamily, bool): string|null  $selectCallback
     */
    public function __construct(
        private $selectCallback = null,
    ) {
        parent::__construct();

        $this->selectCallback ??= static function (array $options, OperatingSystemFamily $os, bool $cudaAvailable): string {
            $default = TubesGraphicsProvider::defaultFor($os)->value;
            $hint = match ($os) {
                OperatingSystemFamily::LINUX => $cudaAvailable
                    ? 'OpenGL, Vulkan, SDL3, and CUDA are available on this Linux host.'
                    : 'OpenGL, Vulkan, and SDL3 are available on Linux. CUDA appears when Toolkit >= 12 is detected.',
                default => 'Metal, SDL3, OpenGL, and Vulkan are available on macOS.',
            };

            return select(
                label: 'Which Tubes graphics provider should be installed?',
                options: $options,
                default: $default,
                hint: $hint,
                validate: static function (string $value) use ($os, $cudaAvailable): ?string {
                    $provider = TubesGraphicsProvider::tryFrom($value);

                    if (is_null($provider) || ! $provider->isSelectableOn($os, $cudaAvailable)) {
                        return match ($os) {
                            OperatingSystemFamily::LINUX => $cudaAvailable
                                ? 'That provider is not available on Linux. Choose OpenGL, Vulkan, SDL3, or CUDA.'
                                : 'That provider is not available on Linux. Choose OpenGL, Vulkan, or SDL3.',
                            default => 'That provider is not available yet. Choose Metal, SDL3, OpenGL, or Vulkan.',
                        };
                    }

                    return null;
                },
            );
        };
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'provider' => $shared['tubes_provider'] ?? null,
            'os' => $shared['os'] ?? null,
            'cuda_available' => (bool) ($shared['cuda_available'] ?? false),
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $os = is_array($prep_res) ? ($prep_res['os'] ?? null) : null;
        $providerInput = is_array($prep_res) ? ($prep_res['provider'] ?? null) : null;
        $cudaAvailable = is_array($prep_res) ? (bool) ($prep_res['cuda_available'] ?? false) : false;

        if (! $os instanceof OperatingSystemFamily) {
            throw new RuntimeException('Operating system was not detected before selecting a Tubes graphics provider.');
        }

        if ($providerInput instanceof TubesGraphicsProvider) {
            if (! $providerInput->isSelectableOn($os, $cudaAvailable)) {
                throw new RuntimeException($this->unavailableMessage($providerInput, $os, $cudaAvailable));
            }

            return $providerInput;
        }

        if (is_string($providerInput) && $providerInput !== '') {
            $provider = TubesGraphicsProvider::tryFrom($providerInput);

            if (is_null($provider) || ! $provider->isSelectableOn($os, $cudaAvailable)) {
                throw new RuntimeException(sprintf(
                    'Tubes graphics provider [%s] is not available on [%s].',
                    $providerInput,
                    $os->value,
                ));
            }

            return $provider;
        }

        $selected = ($this->selectCallback)(
            TubesGraphicsProvider::selectOptions($os, $cudaAvailable),
            $os,
            $cudaAvailable,
        );
        $provider = TubesGraphicsProvider::tryFrom($selected);

        if (is_null($provider) || ! $provider->isSelectableOn($os, $cudaAvailable)) {
            throw new RuntimeException(sprintf(
                'Tubes graphics provider [%s] is not available on [%s].',
                (string) $selected,
                $os->value,
            ));
        }

        return $provider;
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        /** @var TubesGraphicsProvider $exec_res */
        $shared['tubes_provider'] = $exec_res;

        return $exec_res->value;
    }

    private function unavailableMessage(
        TubesGraphicsProvider $provider,
        OperatingSystemFamily $os,
        bool $cudaAvailable,
    ): string {
        if ($provider === TubesGraphicsProvider::CUDA && $os === OperatingSystemFamily::LINUX && ! $cudaAvailable) {
            return 'Tubes graphics provider [cuda] requires NVIDIA CUDA Toolkit >= 12 on this host.';
        }

        return sprintf(
            'Tubes graphics provider [%s] is not available on [%s].',
            $provider->value,
            $os->value,
        );
    }
}
