<?php

namespace ScrapyardIO\Installer\Enums;

/**
 * php-io-extensions used by Tubes graphics providers and GPIO transports.
 */
enum PhpIoExtension: string
{
    case METAL = 'metal';
    case SDL3 = 'sdl3';
    case OPEN_GL = 'opengl';
    case VULKAN = 'vulkan';
    case GLFW = 'glfw';
    case CUDA = 'cuda';
    case POSI = 'posi';
    case FTDI = 'ftdi';

    public function piePackage(): string
    {
        return match ($this) {
            self::METAL => 'php-io-extensions/metal',
            self::SDL3 => 'php-io-extensions/sdl3',
            self::OPEN_GL => 'php-io-extensions/open-gl',
            self::VULKAN => 'php-io-extensions/vulkan',
            self::GLFW => 'php-io-extensions/glfw',
            self::CUDA => 'php-io-extensions/cuda',
            self::POSI => 'php-io-extensions/posi',
            self::FTDI => 'php-io-extensions/ftdi',
        };
    }

    public function githubRepository(): string
    {
        return match ($this) {
            self::METAL => 'https://github.com/php-io-extensions/metal.git',
            self::SDL3 => 'https://github.com/php-io-extensions/sdl3.git',
            self::OPEN_GL => 'https://github.com/php-io-extensions/open-gl.git',
            self::VULKAN => 'https://github.com/php-io-extensions/vulkan.git',
            self::GLFW => 'https://github.com/php-io-extensions/glfw.git',
            self::CUDA => 'https://github.com/php-io-extensions/cuda.git',
            self::POSI => 'https://github.com/php-io-extensions/posi.git',
            self::FTDI => 'https://github.com/php-io-extensions/ftdi.git',
        };
    }

    public function gitRef(): string
    {
        return '0.7.x';
    }

    public function herdInstallScript(): string
    {
        // POSI/FTDI ship install-macos.sh today; gfx extensions use the Herd wrapper.
        return match ($this) {
            self::POSI, self::FTDI => 'install-macos.sh',
            default => 'install-macos-herd.sh',
        };
    }
}
