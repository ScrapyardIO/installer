<?php

namespace ScrapyardIO\Installer\Enums;

enum PosixGpioProtocol: string
{
    case UART = 'uart';
    case I2C = 'i2c';
    case DIGITAL_IO = 'digital-io';
    case SPI = 'spi';

    public function label(): string
    {
        return match ($this) {
            self::UART => 'UART',
            self::I2C => 'I2C',
            self::DIGITAL_IO => 'Digital I/O',
            self::SPI => 'SPI',
        };
    }

    public function composerPackage(): string
    {
        return match ($this) {
            self::UART => 'microscrap/uart:^0.7.0',
            self::I2C => 'microscrap/i2c:^0.7.0',
            self::DIGITAL_IO => 'microscrap/gpio:^0.7.0',
            self::SPI => 'microscrap/spi:^0.7.0',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function selectOptions(): array
    {
        $options = [];

        foreach (self::cases() as $protocol) {
            $options[$protocol->value] = $protocol->label();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function defaultSelectedValues(): array
    {
        return array_map(
            static fn (self $protocol): string => $protocol->value,
            self::cases(),
        );
    }
}
