<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\Enums\InstallActionType;
use ScrapyardIO\Installer\Enums\SkeletonPackage;

class PlanCreateProjectNode extends Node
{
    public function prep(mixed &$shared): mixed
    {
        return $shared['directory'] ?? null;
    }

    public function exec(mixed $prep_res): mixed
    {
        if (! is_string($prep_res) || $prep_res === '') {
            throw new RuntimeException('Install directory was not resolved.');
        }

        $actions = [];

        // @todo - orchestrate a workflow that interviews the user for additional features
        //      to be included in the build

        // also @todo - support argument based automated installation

        $actions[] = [
            'type' => InstallActionType::CREATE_PROJECT->value,
            'package' => SkeletonPackage::SCRAPYARD_IO->value,
            'directory' => $prep_res,
        ];

        return $actions;
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared['actions'] ??= [];
        $shared['actions'] = [...$shared['actions'], ...$exec_res];

        return 'default';
    }
}
