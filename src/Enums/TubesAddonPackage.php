<?php

namespace ScrapyardIO\Installer\Enums;

enum TubesAddonPackage: string
{
    case AUTOPEN = 'autopen';
    case UX = 'ux';

    public function label(): string
    {
        return match ($this) {
            self::AUTOPEN => 'Extended Font Package (scrapyard-io/autopen)',
            self::UX => 'UX Components package (scrapyard-io/ux)',
        };
    }

    public function composerPackage(): string
    {
        return match ($this) {
            self::AUTOPEN => 'scrapyard-io/autopen:^0.7.0',
            self::UX => 'scrapyard-io/ux:^0.7.0',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function selectOptions(): array
    {
        $options = [];

        foreach (self::cases() as $addon) {
            $options[$addon->value] = $addon->label();
        }

        return $options;
    }
}
