<?php

namespace ScrapyardIO\Installer;

use ScrapyardIO\Installer\Enums\InstallActionType;
use ScrapyardIO\Installer\Enums\PhpIoExtension;

class PhpExtensionActionFactory
{
    /**
     * @return array{type: string, extension: string, package?: string, repository?: string, ref?: string, script?: string}
     */
    public static function plan(PhpIoExtension $extension, bool $usesHerd): array
    {
        if ($usesHerd) {
            return [
                'type' => InstallActionType::INSTALL_HERD_EXTENSION->value,
                'extension' => $extension->value,
                'repository' => $extension->githubRepository(),
                'ref' => $extension->gitRef(),
                'script' => $extension->herdInstallScript(),
            ];
        }

        return [
            'type' => InstallActionType::INSTALL_PIE_EXTENSION->value,
            'extension' => $extension->value,
            'package' => $extension->piePackage(),
        ];
    }
}
