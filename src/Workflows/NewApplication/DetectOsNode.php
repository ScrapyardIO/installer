<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\CpuArchitecture;
use ScrapyardIO\Installer\Enums\OperatingSystemFamily;

class DetectOsNode extends Node
{
    public function __construct(
        private ?string $osFamilyOverride = null,
        private ?string $cpuArchitectureOverride = null,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'os_family_override' => $shared['os_family_override'] ?? $this->osFamilyOverride,
            'cpu_architecture_override' => $shared['cpu_architecture_override'] ?? $this->cpuArchitectureOverride,
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $osOverride = is_array($prep_res) ? ($prep_res['os_family_override'] ?? null) : null;
        $archOverride = is_array($prep_res) ? ($prep_res['cpu_architecture_override'] ?? null) : null;

        $osFamily = is_string($osOverride) && $osOverride !== '' ? $osOverride : null;
        $architecture = null;

        if ($archOverride instanceof CpuArchitecture) {
            $architecture = $archOverride;
        } elseif (is_string($archOverride) && $archOverride !== '') {
            $architecture = CpuArchitecture::tryFrom(strtolower($archOverride))
                ?? CpuArchitecture::detect($archOverride);
        }

        return [
            'os' => OperatingSystemFamily::detect($osFamily),
            'architecture' => $architecture ?? CpuArchitecture::detect(),
        ];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        /** @var array{os: OperatingSystemFamily, architecture: CpuArchitecture} $exec_res */
        $shared['os'] = $exec_res['os'];
        $shared['os_family'] = $exec_res['os']->value;
        $shared['cpu_architecture'] = $exec_res['architecture'];
        $shared['cpu_architecture_family'] = $exec_res['architecture']->value;

        // Default successor continues into the feature interview graph.
        // Future OS-specific branches can return the family value instead.
        return 'default';
    }
}
