<?php

namespace ScrapyardIO\Installer\Enums;

enum GpioImplementation: string
{
    case POSIX = 'posix';
    case FTDI = 'ftdi';

    public function label(): string
    {
        return match ($this) {
            self::POSIX => 'POSIX',
            self::FTDI => 'USB to Serial Connection',
        };
    }

    /**
     * POSIX needs Linux-class userland GPIO (chardev / sysfs), not Darwin —
     * even Apple Silicon has no GPIO expose path for microscrap/posix.
     */
    public function isSelectableOn(OperatingSystemFamily $os, CpuArchitecture $architecture): bool
    {
        return match ($this) {
            self::POSIX => $architecture->isArm64() && $os !== OperatingSystemFamily::DARWIN,
            self::FTDI => true,
        };
    }

    public function unavailableReason(OperatingSystemFamily $os, CpuArchitecture $architecture): ?string
    {
        if ($this->isSelectableOn($os, $architecture)) {
            return null;
        }

        return match ($this) {
            self::POSIX => 'POSIX GPIO requires a non-Darwin arm64 host (Linux SBC userland).',
            self::FTDI => null,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function selectOptions(OperatingSystemFamily $os, CpuArchitecture $architecture): array
    {
        $options = [];

        foreach (self::cases() as $implementation) {
            if (! $implementation->isSelectableOn($os, $architecture)) {
                continue;
            }

            $options[$implementation->value] = $implementation->label();
        }

        return $options;
    }
}
