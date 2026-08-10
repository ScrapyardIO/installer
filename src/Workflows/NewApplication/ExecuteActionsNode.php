<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\ComposerPackageInstaller;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\Enums\InstallActionType;
use ScrapyardIO\Installer\Enums\NativeLibrary;
use ScrapyardIO\Installer\Enums\PhpIoExtension;
use ScrapyardIO\Installer\HerdExtensionInstaller;
use ScrapyardIO\Installer\NativeDependencyInstaller;
use ScrapyardIO\Installer\PieExtensionInstaller;
use ScrapyardIO\Installer\TubesConfigWriter;

class ExecuteActionsNode extends Node
{
    /**
     * @param  callable(string, string): void|null  $outputCallback
     */
    public function __construct(
        private ComposerProjectCreator $projectCreator = new ComposerProjectCreator,
        private PieExtensionInstaller $pieExtensions = new PieExtensionInstaller,
        private ComposerPackageInstaller $composerPackages = new ComposerPackageInstaller,
        private NativeDependencyInstaller $nativeDependencies = new NativeDependencyInstaller,
        private TubesConfigWriter $tubesConfig = new TubesConfigWriter,
        private $outputCallback = null,
        private HerdExtensionInstaller $herdExtensions = new HerdExtensionInstaller,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return $shared['actions'] ?? [];
    }

    public function exec(mixed $prep_res): mixed
    {
        if (! is_array($prep_res)) {
            throw new RuntimeException('Install actions log is missing.');
        }

        foreach ($prep_res as $action) {
            if (! is_array($action)) {
                throw new RuntimeException('Invalid install action entry.');
            }

            $type = $action['type'] ?? null;

            if ($type === InstallActionType::ENSURE_NATIVE_LIBRARY->value) {
                $libraryValue = $action['library'] ?? null;

                if (! is_string($libraryValue) || $libraryValue === '') {
                    throw new RuntimeException('ensure_native_library action is missing library.');
                }

                $library = NativeLibrary::tryFrom($libraryValue);

                if (is_null($library)) {
                    throw new RuntimeException(sprintf(
                        'Unknown native library [%s].',
                        $libraryValue,
                    ));
                }

                $this->nativeDependencies->ensure($library);

                continue;
            }

            if ($type === InstallActionType::INSTALL_PIE_EXTENSION->value) {
                $package = $action['package'] ?? null;

                if (! is_string($package) || $package === '') {
                    throw new RuntimeException('install_pie_extension action is missing package.');
                }

                $this->pieExtensions->install($package);

                continue;
            }

            if ($type === InstallActionType::INSTALL_HERD_EXTENSION->value) {
                $extensionValue = $action['extension'] ?? null;

                if (! is_string($extensionValue) || $extensionValue === '') {
                    throw new RuntimeException('install_herd_extension action is missing extension.');
                }

                $extension = PhpIoExtension::tryFrom($extensionValue);

                if (is_null($extension)) {
                    throw new RuntimeException(sprintf(
                        'Unknown php-io-extension [%s].',
                        $extensionValue,
                    ));
                }

                $this->herdExtensions->install($extension);

                continue;
            }

            if ($type === InstallActionType::CREATE_PROJECT->value) {
                $directory = $action['directory'] ?? null;

                if (! is_string($directory) || $directory === '') {
                    throw new RuntimeException('create_project action is missing directory.');
                }

                $exitCode = $this->projectCreator->create(
                    $directory,
                    $this->outputCallback,
                );

                if ($exitCode !== 0) {
                    throw new RuntimeException(sprintf(
                        'composer create-project failed with exit code %d.',
                        $exitCode,
                    ));
                }

                continue;
            }

            if ($type === InstallActionType::REQUIRE_COMPOSER_PACKAGES->value) {
                $directory = $action['directory'] ?? null;
                $packages = $action['packages'] ?? null;

                if (! is_string($directory) || $directory === '') {
                    throw new RuntimeException('require_composer_packages action is missing directory.');
                }

                if (! is_array($packages)) {
                    throw new RuntimeException('require_composer_packages action is missing packages.');
                }

                /** @var list<string> $packages */
                $this->composerPackages->require($directory, array_values($packages));

                continue;
            }

            if ($type === InstallActionType::CONFIGURE_TUBES_DEFAULTS->value) {
                $directory = $action['directory'] ?? null;
                $windowDriver = $action['window_driver'] ?? null;

                if (! is_string($directory) || $directory === '') {
                    throw new RuntimeException('configure_tubes_defaults action is missing directory.');
                }

                if (! is_string($windowDriver) || $windowDriver === '') {
                    throw new RuntimeException('configure_tubes_defaults action is missing window_driver.');
                }

                $this->tubesConfig->configure($directory, $windowDriver);

                continue;
            }

            throw new RuntimeException(sprintf('Unknown install action type [%s].', (string) $type));
        }

        return count($prep_res);
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared['executed_count'] = $exec_res;

        return null;
    }
}
