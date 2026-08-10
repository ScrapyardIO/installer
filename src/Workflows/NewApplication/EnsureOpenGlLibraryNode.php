<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\InstallActionType;
use ScrapyardIO\Installer\Enums\NativeLibrary;
use ScrapyardIO\Installer\NativeDependencyInstaller;

class EnsureOpenGlLibraryNode extends Node
{
    public function __construct(
        private NativeDependencyInstaller $nativeDependencies = new NativeDependencyInstaller,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return null;
    }

    public function exec(mixed $prep_res): mixed
    {
        if ($this->nativeDependencies->isPresent(NativeLibrary::OPEN_GL)) {
            return null;
        }

        return [
            'type' => InstallActionType::ENSURE_NATIVE_LIBRARY->value,
            'library' => NativeLibrary::OPEN_GL->value,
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
