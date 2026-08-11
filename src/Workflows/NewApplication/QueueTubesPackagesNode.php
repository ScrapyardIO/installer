<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\Enums\GpioFrameworkPackage;
use ScrapyardIO\Installer\Enums\InstallActionType;
use ScrapyardIO\Installer\Enums\TubesGraphicsProvider;
use ScrapyardIO\Installer\Enums\TubesPanelCompanionPackage;

class QueueTubesPackagesNode extends Node
{
    public function prep(mixed &$shared): mixed
    {
        return [
            'provider' => $shared['tubes_provider'] ?? null,
            'additional_packages' => $shared['additional_packages'] ?? [],
            'actions' => $shared['actions'] ?? [],
            'want_gpio' => (bool) ($shared['want_gpio'] ?? false),
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $provider = $prep_res['provider'] ?? null;

        if (! $provider instanceof TubesGraphicsProvider) {
            throw new RuntimeException('Tubes graphics provider was not selected.');
        }

        $packages = $provider->composerPackages();

        // PanelIC soft path: gpio-framework already planned → always add phpdafruit-gfx
        // (CPU Managed renderer). Never prompt — window GFX companions are separate.
        if ($this->gpioFrameworkAlreadyPlanned($prep_res)) {
            $soft = TubesPanelCompanionPackage::PHPDAFRUIT_GFX->composerPackage();

            if (! in_array($soft, $packages, true)) {
                $packages[] = $soft;
            }
        }

        return $packages;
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
     * @param  array{additional_packages?: mixed, actions?: mixed, want_gpio?: bool}  $prep_res
     */
    protected function gpioFrameworkAlreadyPlanned(array $prep_res): bool
    {
        if (($prep_res['want_gpio'] ?? false) === true) {
            return true;
        }

        $needle = GpioFrameworkPackage::FRAMEWORK->value;
        $prefix = 'scrapyard-io/gpio-framework';

        foreach ($prep_res['additional_packages'] ?? [] as $package) {
            if (! is_string($package) || $package === '') {
                continue;
            }

            if ($package === $needle || str_starts_with($package, $prefix)) {
                return true;
            }
        }

        foreach ($prep_res['actions'] ?? [] as $action) {
            if (! is_array($action)) {
                continue;
            }

            if (($action['type'] ?? null) !== InstallActionType::REQUIRE_COMPOSER_PACKAGES->value) {
                continue;
            }

            foreach ($action['packages'] ?? [] as $package) {
                if (! is_string($package) || $package === '') {
                    continue;
                }

                if ($package === $needle || str_starts_with($package, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }
}
