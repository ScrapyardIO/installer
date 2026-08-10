<?php

namespace ScrapyardIO\Installer\Enums;

enum HostToolPromptChoice: string
{
    case AUTO = 'auto';
    case MANUAL = 'manual';
    case NO = 'no';

    public function label(): string
    {
        return match ($this) {
            self::AUTO => 'Auto Install',
            self::MANUAL => 'Manual Install',
            self::NO => 'No',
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
