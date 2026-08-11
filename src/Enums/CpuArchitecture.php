<?php

namespace ScrapyardIO\Installer\Enums;

enum CpuArchitecture: string
{
    case ARM64 = 'arm64';
    case X86_64 = 'x86_64';
    case OTHER = 'other';

    public static function detect(?string $machine = null): self
    {
        $machine = strtolower($machine ?? php_uname('m'));

        return match (true) {
            in_array($machine, ['arm64', 'aarch64'], true) => self::ARM64,
            in_array($machine, ['x86_64', 'amd64'], true) => self::X86_64,
            default => self::OTHER,
        };
    }

    public function isArm64(): bool
    {
        return $this === self::ARM64;
    }
}
