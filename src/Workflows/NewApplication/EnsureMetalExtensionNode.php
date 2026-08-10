<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\Enums\PhpIoExtension;
use ScrapyardIO\Installer\Enums\TubesGraphicsProvider;
use ScrapyardIO\Installer\PhpExtensionActionFactory;

class EnsureMetalExtensionNode extends Node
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
            'provider' => $shared['tubes_provider'] ?? null,
            'uses_herd' => (bool) ($shared['uses_herd'] ?? false),
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $provider = is_array($prep_res) ? ($prep_res['provider'] ?? null) : null;
        $usesHerd = is_array($prep_res) ? (bool) ($prep_res['uses_herd'] ?? false) : false;

        if (! $provider instanceof TubesGraphicsProvider) {
            throw new RuntimeException('Tubes graphics provider was not selected.');
        }

        if ($provider !== TubesGraphicsProvider::METAL) {
            return null;
        }

        if (($this->extensionLoadedCallback)(PhpIoExtension::METAL->value)) {
            return null;
        }

        return PhpExtensionActionFactory::plan(PhpIoExtension::METAL, $usesHerd);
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
