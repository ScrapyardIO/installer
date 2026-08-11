<?php

namespace ScrapyardIO\Installer\Enums;

enum GpioPromptAction: string
{
    case SKIP = 'skip';
    case CONFIGURE = 'configure';
}
