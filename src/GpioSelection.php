<?php

namespace ScrapyardIO\Installer;

use ScrapyardIO\Installer\Enums\GpioTransport;
use ScrapyardIO\Installer\Enums\PosixIoBinding;

class GpioSelection
{
    /**
     * @param  list<PosixIoBinding>  $posixBindings
     */
    public function __construct(
        public GpioTransport $transport,
        public array $posixBindings = [],
    ) {}
}
