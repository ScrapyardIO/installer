<?php

namespace ScrapyardIO\Installer\Enums;

enum OperatingSystemFamily: string
{
    case DARWIN = 'Darwin';
    case LINUX = 'Linux';
    case WINDOWS = 'Windows';
    case BSD = 'BSD';
    case SOLARIS = 'Solaris';
    case UNKNOWN = 'Unknown';

    public static function detect(?string $phpOsFamily = null): self
    {
        $family = $phpOsFamily ?? PHP_OS_FAMILY;

        return self::tryFrom($family) ?? self::UNKNOWN;
    }

    public function supportsTubesPrompt(): bool
    {
        return $this === self::DARWIN || $this === self::LINUX;
    }
}
