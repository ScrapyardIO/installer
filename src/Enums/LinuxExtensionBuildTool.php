<?php

namespace ScrapyardIO\Installer\Enums;

/**
 * Commands required to build php-io-extensions / PIE packages on Linux.
 */
enum LinuxExtensionBuildTool: string
{
    case PHP_IZE = 'phpize';
    case PHP_CONFIG = 'php-config';
    case MAKE = 'make';
    case PKG_CONFIG = 'pkg-config';
    case CURL = 'curl';

    public function label(): string
    {
        return match ($this) {
            self::PHP_IZE => 'phpize (PHP development headers)',
            self::PHP_CONFIG => 'php-config (PHP development headers)',
            self::MAKE => 'make',
            self::PKG_CONFIG => 'pkg-config',
            self::CURL => 'curl',
        };
    }

    /**
     * @return list<self>
     */
    public static function required(): array
    {
        return self::cases();
    }
}
