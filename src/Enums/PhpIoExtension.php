<?php

namespace ScrapyardIO\Installer\Enums;

/**
 * php-io-extensions used by Tubes graphics providers.
 */
enum PhpIoExtension: string
{
    case METAL = 'metal';
    case SDL3 = 'sdl3';
    case OPEN_GL = 'opengl';
    case VULKAN = 'vulkan';
    case GLFW = 'glfw';
    case CUDA = 'cuda';

    public function piePackage(): string
    {
        return match ($this) {
            self::METAL => 'php-io-extensions/metal',
            self::SDL3 => 'php-io-extensions/sdl3',
            self::OPEN_GL => 'php-io-extensions/open-gl',
            self::VULKAN => 'php-io-extensions/vulkan',
            self::GLFW => 'php-io-extensions/glfw',
            self::CUDA => 'php-io-extensions/cuda',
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
        };
    }

    public function gitRef(): string
    {
        return '0.7.x';
    }

    public function herdInstallScript(): string
    {
        return 'install-macos-herd.sh';
    }
}
