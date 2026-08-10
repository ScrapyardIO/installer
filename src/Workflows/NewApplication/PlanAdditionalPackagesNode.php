<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\InstallActionType;

class PlanAdditionalPackagesNode extends Node
{
    public function prep(mixed &$shared): mixed
    {
        return [
            'directory' => $shared['directory'] ?? null,
            'packages' => $shared['additional_packages'] ?? [],
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $packages = $prep_res['packages'] ?? [];

        if (! is_array($packages) || $packages === []) {
            return null;
        }

        $directory = $prep_res['directory'] ?? null;

        if (! is_string($directory) || $directory === '') {
            return null;
        }

        return [
            'type' => InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
            'directory' => $directory,
            'packages' => array_values($packages),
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
