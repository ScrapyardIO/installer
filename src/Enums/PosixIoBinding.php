<?php

namespace ScrapyardIO\Installer\Enums;

enum PosixIoBinding: string
{
    case DIGITAL = 'digital';
    case I2C = 'i2c';
    case SPI = 'spi';
    case UART = 'uart';

    public function label(): string
    {
        return match ($this) {
            self::DIGITAL => 'DigitalIO via microscrap/gpio',
            self::I2C => 'I2C via microscrap/i2c',
            self::SPI => 'SPI via microscrap/spi',
            self::UART => 'UART via microscrap/uart',
        };
    }

    public function composerPackage(): string
    {
        return match ($this) {
            self::DIGITAL => 'microscrap/gpio',
            self::I2C => 'microscrap/i2c',
            self::SPI => 'microscrap/spi',
            self::UART => 'microscrap/uart',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function promptOptions(): array
    {
        $options = [];

        foreach (self::cases() as $binding) {
            $options[$binding->value] = $binding->label();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function defaultValues(): array
    {
        return array_map(
            static fn (self $binding): string => $binding->value,
            self::cases(),
        );
    }
}
