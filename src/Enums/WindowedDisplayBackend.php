<?php

namespace ScrapyardIO\Installer\Enums;

enum WindowedDisplayBackend: string
{
    case SDL3 = 'sdl3';
    case GLFW = 'glfw';

    public function label(): string
    {
        return match ($this) {
            self::SDL3 => 'SDL3',
            self::GLFW => 'GLFW',
        };
    }

    public function phpExtension(): string
    {
        return match ($this) {
            self::SDL3 => 'sdl3',
            self::GLFW => 'glfw',
        };
    }

    public function piePackage(): string
    {
        return match ($this) {
            self::SDL3 => 'php-io-extensions/sdl3',
            self::GLFW => 'php-io-extensions/glfw',
        };
    }

    /**
     * @return list<string>
     */
    public function composerPackages(): array
    {
        return match ($this) {
            self::SDL3 => [
                'microscrap/sdl3',
                'microscrap/sdl3-gfx',
                'dept-of-scrapyard-robotics/sdl3-display',
            ],
            self::GLFW => [
                'microscrap/glfw',
                'microscrap/glfw-gfx',
                'dept-of-scrapyard-robotics/glfw-display',
            ],
        };
    }

    /**
     * @return array{driver: string, renderer: string, buffer: string}
     */
    public function mainDisplayKeys(): array
    {
        return match ($this) {
            self::SDL3 => [
                'driver' => 'sdl3',
                'renderer' => 'sdl3',
                'buffer' => 'sdl3',
            ],
            self::GLFW => [
                'driver' => 'glfw',
                'renderer' => 'glfw',
                'buffer' => 'glfw-ogl',
            ],
        };
    }

    public function windowedEntrySnippet(): string
    {
        return match ($this) {
            self::SDL3 => <<<'PHP'
        'sdl3' => [
            'width' => 1024,
            'height' => 768,
            'scale_factor' => 1,
            'title' => env('APP_NAME'),
            'boot_now' => true,
        ],
PHP,
            self::GLFW => <<<'PHP'
        'glfw' => [
            'width' => 1024,
            'height' => 768,
            'title' => env('APP_NAME'),
            'boot_now' => true,
        ],
PHP,
        };
    }
}
