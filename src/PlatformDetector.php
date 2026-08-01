<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use ScrapyardIO\Installer\Enums\GpioTransport;

class PlatformDetector
{
    private string $osFamily;

    private string $machine;

    public function __construct(?string $osFamily = null, ?string $machine = null)
    {
        $this->osFamily = $osFamily ?? PHP_OS_FAMILY;
        $this->machine = $machine ?? (php_uname('m') ?: '');
    }

    public function gpioTransport(): GpioTransport
    {
        if ($this->osFamily === 'Darwin') {
            return GpioTransport::FTDI;
        }

        if ($this->isArm64()) {
            return GpioTransport::POSI;
        }

        if ($this->osFamily === 'Linux' && $this->isX86()) {
            return GpioTransport::FTDI;
        }

        throw new RuntimeException(sprintf(
            'GPIO setup is not supported on [%s/%s]. Supported targets: Darwin, x86 Linux (FTDI), and arm64 (POSI).',
            $this->osFamily,
            $this->machine,
        ));
    }

    public function isArm64(): bool
    {
        $machine = strtolower($this->machine);

        return in_array($machine, ['arm64', 'aarch64'], true);
    }

    public function isX86(): bool
    {
        $machine = strtolower($this->machine);

        return in_array($machine, ['x86_64', 'amd64', 'x86', 'i386', 'i686'], true);
    }
}
