<?php

namespace ScrapyardIO\Installer\Enums;

enum InstallerPackage: string
{
    case COMPOSER = 'scrapyard-io/installer';

    case BINARY = 'scrapyard-io';

    case PACKAGIST_P2_URL = 'https://repo.packagist.org/p2/scrapyard-io/installer.json';

    case USER_AGENT = 'ScrapyardIO Installer';

    case CACHE_BODY_FILENAME = 'scrapyard-io-installer-version-check.json';

    case CACHE_LAST_MODIFIED_FILENAME = 'scrapyard-io-installer-last-modified';

    case NO_UPDATE_CHECK_ENV = 'SCRAPYARD_IO_INSTALLER_NO_UPDATE_CHECK';
}
