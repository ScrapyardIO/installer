<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\Enums\PhpIoExtension;
use ScrapyardIO\Installer\Enums\TubesGraphicsProvider;
use ScrapyardIO\Installer\PhpExtensionActionFactory;

class EnsureCudaExtensionNode extends Node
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
            'cuda_available' => (bool) ($shared['cuda_available'] ?? false),
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $provider = is_array($prep_res) ? ($prep_res['provider'] ?? null) : null;
        $cudaAvailable = is_array($prep_res) ? (bool) ($prep_res['cuda_available'] ?? false) : false;

        if (! $provider instanceof TubesGraphicsProvider) {
            throw new RuntimeException('Tubes graphics provider was not selected.');
        }

        if ($provider !== TubesGraphicsProvider::CUDA) {
            return null;
        }

        if (! $cudaAvailable) {
            throw new RuntimeException(
                'CUDA Toolkit >= 12 was not detected. Install the NVIDIA CUDA Toolkit, then retry.'
            );
        }

        if (($this->extensionLoadedCallback)(PhpIoExtension::CUDA->value)) {
            return null;
        }

        // CUDA is Linux-only; never use macOS Herd install scripts.
        return PhpExtensionActionFactory::plan(PhpIoExtension::CUDA, false);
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
