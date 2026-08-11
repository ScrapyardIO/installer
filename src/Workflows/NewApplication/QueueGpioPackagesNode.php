<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\FtdiProtocolChoice;
use ScrapyardIO\Installer\Enums\GpioFrameworkPackage;
use ScrapyardIO\Installer\Enums\GpioImplementation;
use ScrapyardIO\Installer\Enums\PosixGpioProtocol;

class QueueGpioPackagesNode extends Node
{
    public function prep(mixed &$shared): mixed
    {
        return [
            'want_gpio' => (bool) ($shared['want_gpio'] ?? false),
            'implementations' => $shared['gpio_implementations'] ?? [],
            'posix_protocols' => $shared['gpio_posix_protocols'] ?? [],
            'ftdi_protocol' => $shared['gpio_ftdi_protocol'] ?? null,
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        if (($prep_res['want_gpio'] ?? false) !== true) {
            return [];
        }

        $packages = [GpioFrameworkPackage::FRAMEWORK->value];
        $implementations = $prep_res['implementations'] ?? [];

        if ($this->hasImplementation($implementations, GpioImplementation::POSIX)) {
            $packages[] = GpioFrameworkPackage::POSIX->value;

            foreach ($prep_res['posix_protocols'] ?? [] as $protocol) {
                if ($protocol instanceof PosixGpioProtocol) {
                    $packages[] = $protocol->composerPackage();

                    continue;
                }

                if (is_string($protocol) && $protocol !== '') {
                    $resolved = PosixGpioProtocol::tryFrom($protocol);

                    if (! is_null($resolved)) {
                        $packages[] = $resolved->composerPackage();
                    }
                }
            }
        }

        if ($this->hasImplementation($implementations, GpioImplementation::FTDI)) {
            $choice = $prep_res['ftdi_protocol'] ?? null;

            if (is_string($choice) && $choice !== '') {
                $choice = FtdiProtocolChoice::tryFrom($choice);
            }

            if (! $choice instanceof FtdiProtocolChoice) {
                $choice = FtdiProtocolChoice::UART;
            }

            foreach ($choice->composerPackages() as $package) {
                $packages[] = $package;
            }
        }

        return array_values(array_unique($packages));
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        /** @var list<string> $exec_res */
        $shared['additional_packages'] ??= [];

        foreach ($exec_res as $package) {
            if (! in_array($package, $shared['additional_packages'], true)) {
                $shared['additional_packages'][] = $package;
            }
        }

        return 'default';
    }

    /**
     * @param  list<mixed>  $implementations
     */
    protected function hasImplementation(array $implementations, GpioImplementation $needle): bool
    {
        foreach ($implementations as $implementation) {
            if ($implementation === $needle || $implementation === $needle->value) {
                return true;
            }
        }

        return false;
    }
}
