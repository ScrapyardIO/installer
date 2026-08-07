<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\Enums\InstallActionType;

class ExecuteActionsNode extends Node
{
    public function __construct(
        private ComposerProjectCreator $projectCreator = new ComposerProjectCreator,
        private $outputCallback = null,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return $shared['actions'] ?? [];
    }

    public function exec(mixed $prep_res): mixed
    {
        if (! is_array($prep_res)) {
            throw new RuntimeException('Install actions log is missing.');
        }

        foreach ($prep_res as $action) {
            if (! is_array($action)) {
                throw new RuntimeException('Invalid install action entry.');
            }

            $type = $action['type'] ?? null;

            if ($type === InstallActionType::CREATE_PROJECT->value) {
                $directory = $action['directory'] ?? null;

                if (! is_string($directory) || $directory === '') {
                    throw new RuntimeException('create_project action is missing directory.');
                }

                $exitCode = $this->projectCreator->create(
                    $directory,
                    $this->outputCallback,
                );

                if ($exitCode !== 0) {
                    throw new RuntimeException(sprintf(
                        'composer create-project failed with exit code %d.',
                        $exitCode,
                    ));
                }

                continue;
            }

            throw new RuntimeException(sprintf('Unknown install action type [%s].', (string) $type));
        }

        return count($prep_res);
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared['executed_count'] = $exec_res;

        return null;
    }
}
