<?php

namespace ScrapyardIO\Installer\Enums;

enum TubesGraphicsProvider: string
{
    case METAL = 'metal';
    case SDL3 = 'sdl3';
    case OPEN_GL = 'open-gl';
    case VULKAN = 'vulkan';
    case CUDA = 'cuda';

    public function label(): string
    {
        return match ($this) {
            self::METAL => 'Metal',
            self::SDL3 => 'SDL3',
            self::OPEN_GL => 'OpenGL',
            self::VULKAN => 'Vulkan',
            self::CUDA => 'CUDA',
        };
    }

    public function isSelectableOn(OperatingSystemFamily $os, bool $cudaAvailable = false): bool
    {
        return match ($this) {
            self::METAL => $os === OperatingSystemFamily::DARWIN,
            self::CUDA => $os === OperatingSystemFamily::LINUX && $cudaAvailable,
            self::SDL3, self::OPEN_GL, self::VULKAN => $os === OperatingSystemFamily::DARWIN
                || $os === OperatingSystemFamily::LINUX,
        };
    }

    /**
     * Whether this provider appears in the interactive select list.
     * Metal is Darwin-only. CUDA is Linux-only and omitted unless Toolkit >= 12 is detected.
     */
    public function isListedOn(OperatingSystemFamily $os, bool $cudaAvailable = false): bool
    {
        return match ($this) {
            self::METAL => $os === OperatingSystemFamily::DARWIN,
            self::CUDA => $os === OperatingSystemFamily::LINUX && $cudaAvailable,
            default => true,
        };
    }

    public function selectLabel(OperatingSystemFamily $os, bool $cudaAvailable = false): string
    {
        if ($this->isSelectableOn($os, $cudaAvailable)) {
            return $this->label();
        }

        return sprintf('%s (unavailable)', $this->label());
    }

    /**
     * Window / canvas profile driver slug registered by the GFX companion.
     */
    public function windowDriver(): ?string
    {
        return match ($this) {
            self::METAL => 'metal',
            self::OPEN_GL => 'open-gl',
            self::SDL3 => 'sdl3',
            self::VULKAN => 'vulkan',
            self::CUDA => 'cuda',
        };
    }

    /**
     * Composer packages to require after the application skeleton is installed.
     *
     * @return list<string>
     */
    public function composerPackages(): array
    {
        return match ($this) {
            self::METAL => [
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/metal-gfx:^0.7.0',
            ],
            self::SDL3 => [
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/sdl3-gfx:^0.7.0',
            ],
            self::OPEN_GL => [
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/ogx:^0.7.0',
            ],
            self::VULKAN => [
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/vulkan-gfx:^0.7.0',
            ],
            self::CUDA => [
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/cuda-gfx:^0.7.0',
            ],
        };
    }

    public static function defaultFor(OperatingSystemFamily $os): self
    {
        return match ($os) {
            OperatingSystemFamily::LINUX => self::OPEN_GL,
            default => self::METAL,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function selectOptions(OperatingSystemFamily $os, bool $cudaAvailable = false): array
    {
        $options = [];

        foreach (self::cases() as $provider) {
            if (! $provider->isListedOn($os, $cudaAvailable)) {
                continue;
            }

            $options[$provider->value] = $provider->selectLabel($os, $cudaAvailable);
        }

        return $options;
    }
}
