<?php

namespace ScrapyardIO\Installer\Enums;

enum FtdiProtocolChoice: string
{
    case UART = 'uart';
    case UART_MPSSE = 'uart-mpsse';

    public function label(): string
    {
        return match ($this) {
            self::UART => 'UART',
            self::UART_MPSSE => 'UART + SPI, I2C, Digital I/O',
        };
    }

    /**
     * @return list<string>
     */
    public function composerPackages(): array
    {
        return match ($this) {
            self::UART => [
                'microscrap/ftdi:^0.7.0',
            ],
            self::UART_MPSSE => [
                'microscrap/ftdi:^0.7.0',
                'microscrap/mpsse:^0.7.0',
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function selectOptions(): array
    {
        $options = [];

        foreach (self::cases() as $choice) {
            $options[$choice->value] = $choice->label();
        }

        return $options;
    }
}
