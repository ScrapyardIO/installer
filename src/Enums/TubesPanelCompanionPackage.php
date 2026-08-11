<?php

namespace ScrapyardIO\Installer\Enums;

/**
 * Soft CPU Renderer2D companions for PanelIC (auto-queued; never interviewed).
 */
enum TubesPanelCompanionPackage: string
{
    case PHPDAFRUIT_GFX = 'microscrap/phpdafruit-gfx:^0.7.0';

    public function composerPackage(): string
    {
        return $this->value;
    }
}
