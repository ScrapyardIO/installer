<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\Enums\TubesGraphicsProvider;

class QueueTubesPackagesNode extends Node
{
    public function prep(mixed &$shared): mixed
    {
        return $shared['tubes_provider'] ?? null;
    }

    public function exec(mixed $prep_res): mixed
    {
        if (! $prep_res instanceof TubesGraphicsProvider) {
            throw new RuntimeException('Tubes graphics provider was not selected.');
        }

        return $prep_res->composerPackages();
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
}
