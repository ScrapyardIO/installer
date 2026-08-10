<?php

namespace ScrapyardIO\Installer\Enums;

enum InstallActionType: string
{
    case CREATE_PROJECT = 'create_project';
    case ENSURE_NATIVE_LIBRARY = 'ensure_native_library';
    case INSTALL_PIE_EXTENSION = 'install_pie_extension';
    case INSTALL_HERD_EXTENSION = 'install_herd_extension';
    case REQUIRE_COMPOSER_PACKAGES = 'require_composer_packages';
    case CONFIGURE_TUBES_DEFAULTS = 'configure_tubes_defaults';
}
