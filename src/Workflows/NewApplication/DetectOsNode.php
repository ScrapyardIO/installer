<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\OperatingSystemFamily;

class DetectOsNode extends Node
{
    public function __construct(
        private ?string $osFamilyOverride = null,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return $shared['os_family_override'] ?? $this->osFamilyOverride;
    }

    public function exec(mixed $prep_res): mixed
    {
        $override = is_string($prep_res) && $prep_res !== '' ? $prep_res : null;

        return OperatingSystemFamily::detect($override);
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        /** @var OperatingSystemFamily $exec_res */
        $shared['os'] = $exec_res;
        $shared['os_family'] = $exec_res->value;

        // Default successor continues into the feature interview graph.
        // Future OS-specific branches can return the family value instead.
        return 'default';
    }
}
