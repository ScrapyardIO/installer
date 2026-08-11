<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\GpioImplementation;
use ScrapyardIO\Installer\Enums\PhpIoExtension;
use ScrapyardIO\Installer\PhpExtensionActionFactory;

class EnsurePosiExtensionNode extends Node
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
            'implementations' => $shared['gpio_implementations'] ?? [],
            'uses_herd' => (bool) ($shared['uses_herd'] ?? false),
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        if (! $this->hasImplementation($prep_res['implementations'] ?? [], GpioImplementation::POSIX)) {
            return null;
        }

        if (($this->extensionLoadedCallback)(PhpIoExtension::POSI->value)) {
            return null;
        }

        return PhpExtensionActionFactory::plan(
            PhpIoExtension::POSI,
            (bool) ($prep_res['uses_herd'] ?? false),
        );
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        if (is_array($exec_res)) {
            $shared['actions'] ??= [];
            $shared['actions'][] = $exec_res;
        }

        return 'default';
    }

    /**
     * @param  list<mixed>  $implementations
     */
    protected function hasImplementation(array $implementations, GpioImplementation $needle): bool
    {
        foreach ($implementations as $implementation) {
            if ($implementation === $needle || $implementation === $needle->value) {
                return true;
            }
        }

        return false;
    }
}
