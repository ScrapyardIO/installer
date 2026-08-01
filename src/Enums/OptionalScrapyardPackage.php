<?php

namespace ScrapyardIO\Installer\Enums;

enum OptionalScrapyardPackage: string
{
    case FONTS = 'fonts';
    case WAVEFORMS = 'waveforms';
    case TUBES = 'tubes';
    case LUX = 'lux';

    public function label(): string
    {
        return match ($this) {
            self::FONTS => 'Fonts (scrapyard-io/autopen)',
            self::WAVEFORMS => 'Sensor and Actuator Abstracts (scrapyard-io/waveforms)',
            self::TUBES => 'Embedded Display Abstracts (scrapyard-io/tubes)',
            self::LUX => 'RGB LED Visualizations (scrapyard-io/lux)',
        };
    }

    public function composerPackage(): string
    {
        return match ($this) {
            self::FONTS => 'scrapyard-io/autopen',
            self::WAVEFORMS => 'scrapyard-io/waveforms',
            self::TUBES => 'scrapyard-io/tubes',
            self::LUX => 'scrapyard-io/lux',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function promptOptions(): array
    {
        $options = [];

        foreach (self::cases() as $package) {
            $options[$package->value] = $package->label();
        }

        return $options;
    }
}
