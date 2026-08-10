<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\OperatingSystemFamily;
use ScrapyardIO\Installer\LinuxHostEnvironment;

/**
 * Linux-only: require extension build deps → ensure PIE.
 * Non-Linux: pass-through. Tubes providers on Linux use the shared OpenGL/Vulkan graph (PIE).
 */
class EnsureLinuxHostToolsNode extends Node
{
    public function __construct(
        private LinuxHostEnvironment $host = new LinuxHostEnvironment,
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

        if (! $os instanceof OperatingSystemFamily || $os !== OperatingSystemFamily::LINUX) {
            return null;
        }

        $this->host->requireBuildTools($interactive);
        $this->host->ensurePie($interactive);

        return [
            'linux_host_ready' => true,
        ];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        if (is_array($exec_res)) {
            $shared['linux_host_ready'] = (bool) ($exec_res['linux_host_ready'] ?? false);
        }

        return 'default';
    }
}
