<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\PhpIoExtension;
use ScrapyardIO\Installer\PhpExtensionActionFactory;

class EnsureOpenGlExtensionNode extends Node
{
    /**
     * @param  callable(string): bool|null  $extensionLoadedCallback
     */
    public function __construct(
        private $extensionLoadedCallback = null,
    ) {
        parent::__construct();

        $this->extensionLoadedCallback ??= static fn (string $extension): bool => extension_loaded($extension);
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'uses_herd' => (bool) ($shared['uses_herd'] ?? false),
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $usesHerd = is_array($prep_res) ? (bool) ($prep_res['uses_herd'] ?? false) : false;

        if (($this->extensionLoadedCallback)(PhpIoExtension::OPEN_GL->value)) {
            return null;
        }

        return PhpExtensionActionFactory::plan(PhpIoExtension::OPEN_GL, $usesHerd);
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
