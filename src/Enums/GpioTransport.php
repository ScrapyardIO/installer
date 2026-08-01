<?php

namespace ScrapyardIO\Installer\Enums;

enum GpioTransport: string
{
    case FTDI = 'ftdi';
    case POSI = 'posi';

    public function label(): string
    {
        return match ($this) {
            self::FTDI => 'FTDI / MPSSE',
            self::POSI => 'POSIX (native)',
        };
    }

    public function phpExtension(): string
    {
        return match ($this) {
            self::FTDI => 'ftdi',
            self::POSI => 'posi',
        };
    }

    public function piePackage(): string
    {
        return match ($this) {
            self::FTDI => 'php-io-extensions/ftdi',
            self::POSI => 'php-io-extensions/posi',
        };
    }

    /**
     * @return list<string>
     */
    public function baseComposerPackages(): array
    {
        return match ($this) {
            self::FTDI => [
                'microscrap/ftdi',
                'microscrap/mpsse',
            ],
            self::POSI => [
                'microscrap/posix',
            ],
        };
    }
}
