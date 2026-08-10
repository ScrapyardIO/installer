<?php

namespace ScrapyardIO\Installer\Enums;

enum CudaToolkitVersion: string
{
    /**
     * php-io-extensions/cuda and microscrap/cuda-gfx target CUDA Toolkit 12+.
     */
    case MINIMUM = '12.0';
}
