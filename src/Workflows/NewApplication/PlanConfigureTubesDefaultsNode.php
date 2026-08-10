<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\InstallActionType;
use ScrapyardIO\Installer\Enums\TubesGraphicsProvider;

class PlanConfigureTubesDefaultsNode extends Node
{
    public function prep(mixed &$shared): mixed
    {
        return [
            'directory' => $shared['directory'] ?? null,
            'provider' => $shared['tubes_provider'] ?? null,
            'want_tubes' => $shared['want_tubes'] ?? false,
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        if (($prep_res['want_tubes'] ?? false) !== true) {
            return null;
        }

        $provider = $prep_res['provider'] ?? null;

        if (! $provider instanceof TubesGraphicsProvider) {
            return null;
        }

        $windowDriver = $provider->windowDriver();

        if (is_null($windowDriver) || $windowDriver === '') {
            return null;
        }

        $directory = $prep_res['directory'] ?? null;

        if (! is_string($directory) || $directory === '') {
            return null;
        }

        return [
            'type' => InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            'directory' => $directory,
            'window_driver' => $windowDriver,
            'provider' => $provider->value,
        ];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        if (is_array($exec_res)) {
            $shared['actions'] ??= [];
            $shared['actions'][] = $exec_res;
        }

        return 'default';
    }
}
