<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\DarwinHostEnvironment;
use ScrapyardIO\Installer\Enums\OperatingSystemFamily;

/**
 * Darwin-only: Homebrew → detect Herd → Zephir (Herd) or PIE (no Herd).
 * Non-Darwin: pass-through.
 */
class EnsureDarwinHostToolsNode extends Node
{
    public function __construct(
        private DarwinHostEnvironment $host = new DarwinHostEnvironment,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'os' => $shared['os'] ?? null,
            'interactive' => (bool) ($shared['interactive'] ?? true),
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $os = is_array($prep_res) ? ($prep_res['os'] ?? null) : null;
        $interactive = is_array($prep_res) ? (bool) ($prep_res['interactive'] ?? true) : true;

        if (! $os instanceof OperatingSystemFamily || $os !== OperatingSystemFamily::DARWIN) {
            return [
                'uses_herd' => false,
            ];
        }

        $this->host->ensureTool(
            'Homebrew',
            fn (): bool => $this->host->hasHomebrew(),
            function (): void {
                $this->host->installHomebrew();
            },
            $interactive,
        );

        $usesHerd = $this->host->hasHerd();

        if ($usesHerd) {
            $this->host->requireZephirForHerd();

            return [
                'uses_herd' => true,
            ];
        }

        $this->host->ensureTool(
            'PIE (php/pie)',
            fn (): bool => $this->host->hasPie(),
            function (): void {
                $this->host->installPie();
            },
            $interactive,
        );

        return [
            'uses_herd' => false,
        ];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        if (is_array($exec_res)) {
            $shared['uses_herd'] = (bool) ($exec_res['uses_herd'] ?? false);
        }

        return 'default';
    }
}
