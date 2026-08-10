<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\CudaToolkitDetector;

/**
 * Detect-only: set shared cuda_available when NVIDIA CUDA Toolkit >= 12 is present.
 * Never installs CUDA. Non-Linux → false.
 */
class DetectCudaToolkitNode extends Node
{
    public function __construct(
        private CudaToolkitDetector $detector = new CudaToolkitDetector,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'override' => array_key_exists('cuda_available', $shared)
                ? (bool) $shared['cuda_available']
                : null,
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $override = is_array($prep_res) ? ($prep_res['override'] ?? null) : null;

        if (! is_null($override)) {
            return ['cuda_available' => (bool) $override];
        }

        return ['cuda_available' => $this->detector->isAvailable()];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        if (is_array($exec_res)) {
            $shared['cuda_available'] = (bool) ($exec_res['cuda_available'] ?? false);
        }

        return 'default';
    }
}
