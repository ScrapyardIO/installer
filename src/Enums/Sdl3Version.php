<?php

namespace ScrapyardIO\Installer\Enums;

enum Sdl3Version: string
{
    /**
     * php-io-extensions/sdl3 needs APIs from SDL3 3.4.0+
     * (animated cursor / mouse wheel integer fields, etc.).
     * Debian Trixie apt often ships 3.2.x — too old.
     */
    case MINIMUM = '3.4.0';
}
