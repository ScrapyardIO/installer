<?php

namespace ScrapyardIO\Installer\Tests;

use PHPUnit\Framework\TestCase;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\Enums\FtdiProtocolChoice;
use ScrapyardIO\Installer\Enums\GpioImplementation;
use ScrapyardIO\Installer\Enums\InstallActionType;
use ScrapyardIO\Installer\Enums\NativeLibrary;
use ScrapyardIO\Installer\Enums\OperatingSystemFamily;
use ScrapyardIO\Installer\Enums\PosixGpioProtocol;
use ScrapyardIO\Installer\Enums\SkeletonPackage;
use ScrapyardIO\Installer\Enums\TubesAddonPackage;
use ScrapyardIO\Installer\Enums\TubesGraphicsProvider;
use ScrapyardIO\Installer\ProcessRunner;
use ScrapyardIO\Installer\Workflows\NewApplication\NewApplicationFlow;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class NewApplicationFlowTest extends TestCase
{
    public function test_plan_then_execute_runs_create_project_action(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-flow-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'demo-app';
        $tmp = realpath($tmp) ?: $tmp;
        $targetPath = $tmp.DIRECTORY_SEPARATOR.$targetName;

        $ran = null;

        $creator = new ComposerProjectCreator(
            new class extends ExecutableFinder
            {
                public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
                {
                    return '/usr/bin/composer';
                }
            },
            function (array $command, ?string $cwd = null) use (&$ran): Process {
                $ran = $command;

                return $this->successfulProcess();
            },
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'want_tubes' => false,
                'interactive' => false,
            ];

            (new NewApplicationFlow(new Filesystem, $creator, null, null, null, null, null, null, null, null, null, $this->readyDarwinHost(), null, $this->readyLinuxHost()))->run($shared);

            $this->assertSame($targetPath, $shared['directory']);
            $this->assertCount(1, $shared['actions']);
            $this->assertSame(InstallActionType::CREATE_PROJECT->value, $shared['actions'][0]['type']);
            $this->assertSame(SkeletonPackage::SCRAPYARD_IO->value, $shared['actions'][0]['package']);
            $this->assertSame(1, $shared['executed_count']);
            $this->assertSame([
                '/usr/bin/composer',
                'create-project',
                SkeletonPackage::SCRAPYARD_IO->value,
                $targetPath,
                '--remove-vcs',
                '--prefer-dist',
            ], $ran);
        } finally {
            chdir($cwd ?: __DIR__);
            @rmdir($tmp);
        }
    }

    public function test_darwin_tubes_metal_installs_pie_before_skeleton_then_requires_packages(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-tubes-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'tubes-app';
        $tmp = realpath($tmp) ?: $tmp;
        $targetPath = $tmp.DIRECTORY_SEPARATOR.$targetName;

        $commands = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::METAL,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            $flow = new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            );

            $flow->run($shared);

            $this->assertSame([
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));

            $this->assertSame('php-io-extensions/metal', $shared['actions'][0]['package']);
            $this->assertSame([
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/metal-gfx:^0.7.0',
            ], $shared['additional_packages']);
            $this->assertSame([
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/metal-gfx:^0.7.0',
            ], $shared['actions'][2]['packages']);
            $this->assertSame('metal', $shared['actions'][3]['window_driver']);

            $this->assertSame([
                '/usr/bin/pie',
                'install',
                'php-io-extensions/metal',
                '--auto-install-system-dependencies',
                '--auto-install-build-tools',
            ], $commands[0]['command']);

            $this->assertSame('create-project', $commands[1]['command'][1]);
            $this->assertSame([
                '/usr/bin/composer',
                'require',
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/metal-gfx:^0.7.0',
                '--no-interaction',
            ], $commands[2]['command']);
            $this->assertSame($targetPath, $commands[2]['cwd']);
            $this->assertSame(4, $shared['executed_count']);

            $tubesConfig = $targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'tubes.php';
            $this->assertFileExists($tubesConfig);
            $this->assertStringContainsString("'driver' => 'metal'", (string) file_get_contents($tubesConfig));
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_skips_pie_when_metal_extension_already_loaded(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-metal-loaded-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'metal-ready';
        $tmp = realpath($tmp) ?: $tmp;

        $commands = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = $command;

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = $command;

                return $this->successfulProcess();
            },
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::METAL,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => $extension === 'metal',
                $runner,
                $finder,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);

            $this->assertSame([
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));
            $this->assertSame('create-project', $commands[0][1]);
            $this->assertSame('require', $commands[1][1]);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_tubes_addons_autopen_and_ux_are_queued_before_skeleton(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-addons-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'addons-app';
        $tmp = realpath($tmp) ?: $tmp;

        $commands = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = $command;

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = $command;

                return $this->successfulProcess();
            },
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::METAL,
                'want_tubes_addons' => true,
                'tubes_addons' => [
                    TubesAddonPackage::AUTOPEN,
                    TubesAddonPackage::UX,
                ],
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => true,
                $runner,
                $finder,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);

            $this->assertSame([
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/metal-gfx:^0.7.0',
                'scrapyard-io/autopen:^0.7.0',
                'scrapyard-io/ux:^0.7.0',
            ], $shared['additional_packages']);

            $require = null;

            foreach ($commands as $command) {
                if (($command[1] ?? null) === 'require') {
                    $require = $command;
                    break;
                }
            }

            $this->assertNotNull($require);
            $this->assertSame([
                '/usr/bin/composer',
                'require',
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/metal-gfx:^0.7.0',
                'scrapyard-io/autopen:^0.7.0',
                'scrapyard-io/ux:^0.7.0',
                '--no-interaction',
            ], $require);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_darwin_tubes_sdl3_ensures_lib_and_extension_then_requires_sdl3_gfx(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-sdl3-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'sdl3-app';
        $tmp = realpath($tmp) ?: $tmp;
        $targetPath = $tmp.DIRECTORY_SEPARATOR.$targetName;

        $commands = [];
        $ensuredLibraries = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $native = new class($ensuredLibraries) extends \ScrapyardIO\Installer\NativeDependencyInstaller
        {
            /**
             * @param  list<\ScrapyardIO\Installer\Enums\NativeLibrary>  $ensuredLibraries
             */
            public function __construct(private array &$ensuredLibraries)
            {
                parent::__construct();
            }

            public function isPresent(\ScrapyardIO\Installer\Enums\NativeLibrary $library): bool
            {
                return false;
            }

            public function ensure(\ScrapyardIO\Installer\Enums\NativeLibrary $library): void
            {
                $this->ensuredLibraries[] = $library;
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::SDL3,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            $flow = new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                $native,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            );

            $flow->run($shared);

            $this->assertSame([
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));

            $this->assertSame('sdl3', $shared['actions'][0]['library']);
            $this->assertSame('php-io-extensions/sdl3', $shared['actions'][1]['package']);
            $this->assertSame([
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/sdl3-gfx:^0.7.0',
            ], $shared['additional_packages']);
            $this->assertSame('sdl3', $shared['actions'][4]['window_driver']);

            $this->assertSame([
                \ScrapyardIO\Installer\Enums\NativeLibrary::SDL3,
            ], $ensuredLibraries);

            $this->assertSame('php-io-extensions/sdl3', $commands[0]['command'][2]);
            $this->assertSame('create-project', $commands[1]['command'][1]);
            $this->assertSame([
                '/usr/bin/composer',
                'require',
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/sdl3-gfx:^0.7.0',
                '--no-interaction',
            ], $commands[2]['command']);
            $this->assertSame($targetPath, $commands[2]['cwd']);
            $this->assertSame(5, $shared['executed_count']);

            $tubesConfig = $targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'tubes.php';
            $this->assertFileExists($tubesConfig);
            $config = (string) file_get_contents($tubesConfig);
            $this->assertStringContainsString("env('WINDOW_DRIVER', 'sdl3')", $config);
            $this->assertStringContainsString("'canvas-window-demo' => [", $config);
            $this->assertStringContainsString("'driver' => 'sdl3'", $config);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_skips_sdl3_native_and_pie_when_already_present(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-sdl3-ready-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'sdl3-ready';
        $tmp = realpath($tmp) ?: $tmp;

        $commands = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = $command;

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = $command;

                return $this->successfulProcess();
            },
        );

        $native = new class extends \ScrapyardIO\Installer\NativeDependencyInstaller
        {
            public function isPresent(\ScrapyardIO\Installer\Enums\NativeLibrary $library): bool
            {
                return true;
            }

            public function ensure(\ScrapyardIO\Installer\Enums\NativeLibrary $library): void
            {
                throw new \RuntimeException('ensure should not run when libraries are present.');
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::SDL3,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => $extension === 'sdl3',
                $runner,
                $finder,
                $native,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);

            $this->assertSame([
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));
            $this->assertSame('create-project', $commands[0][1]);
            $this->assertSame([
                '/usr/bin/composer',
                'require',
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/sdl3-gfx:^0.7.0',
                '--no-interaction',
            ], $commands[1]);
            $this->assertSame('sdl3', $shared['actions'][2]['window_driver']);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_darwin_tubes_opengl_ensures_libs_and_extensions_then_requires_ogx(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-opengl-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'opengl-app';
        $tmp = realpath($tmp) ?: $tmp;
        $targetPath = $tmp.DIRECTORY_SEPARATOR.$targetName;

        $commands = [];
        $ensuredLibraries = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $native = new class($ensuredLibraries) extends \ScrapyardIO\Installer\NativeDependencyInstaller
        {
            /**
             * @param  list<\ScrapyardIO\Installer\Enums\NativeLibrary>  $ensuredLibraries
             */
            public function __construct(private array &$ensuredLibraries)
            {
                parent::__construct();
            }

            public function isPresent(\ScrapyardIO\Installer\Enums\NativeLibrary $library): bool
            {
                return false;
            }

            public function ensure(\ScrapyardIO\Installer\Enums\NativeLibrary $library): void
            {
                $this->ensuredLibraries[] = $library;
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::OPEN_GL,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            $flow = new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                $native,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            );

            $flow->run($shared);

            $this->assertSame([
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));

            $this->assertSame('opengl', $shared['actions'][0]['library']);
            $this->assertSame('glfw', $shared['actions'][1]['library']);
            $this->assertSame('php-io-extensions/open-gl', $shared['actions'][2]['package']);
            $this->assertSame('php-io-extensions/glfw', $shared['actions'][3]['package']);
            $this->assertSame([
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/ogx:^0.7.0',
            ], $shared['additional_packages']);
            $this->assertSame('open-gl', $shared['actions'][6]['window_driver']);

            $this->assertSame([
                \ScrapyardIO\Installer\Enums\NativeLibrary::OPEN_GL,
                \ScrapyardIO\Installer\Enums\NativeLibrary::GLFW,
            ], $ensuredLibraries);

            $this->assertSame('php-io-extensions/open-gl', $commands[0]['command'][2]);
            $this->assertSame('php-io-extensions/glfw', $commands[1]['command'][2]);
            $this->assertSame('create-project', $commands[2]['command'][1]);
            $this->assertSame([
                '/usr/bin/composer',
                'require',
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/ogx:^0.7.0',
                '--no-interaction',
            ], $commands[3]['command']);
            $this->assertSame($targetPath, $commands[3]['cwd']);
            $this->assertSame(7, $shared['executed_count']);

            $tubesConfig = $targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'tubes.php';
            $this->assertFileExists($tubesConfig);
            $config = (string) file_get_contents($tubesConfig);
            $this->assertStringContainsString("env('WINDOW_DRIVER', 'open-gl')", $config);
            $this->assertStringContainsString("'canvas-window-demo' => [", $config);
            $this->assertStringContainsString("'driver' => 'open-gl'", $config);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_skips_opengl_native_and_pie_when_already_present(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-opengl-ready-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'opengl-ready';
        $tmp = realpath($tmp) ?: $tmp;

        $commands = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = $command;

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = $command;

                return $this->successfulProcess();
            },
        );

        $native = new class extends \ScrapyardIO\Installer\NativeDependencyInstaller
        {
            public function isPresent(\ScrapyardIO\Installer\Enums\NativeLibrary $library): bool
            {
                return true;
            }

            public function ensure(\ScrapyardIO\Installer\Enums\NativeLibrary $library): void
            {
                throw new \RuntimeException('ensure should not run when libraries are present.');
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::OPEN_GL,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => in_array($extension, ['opengl', 'glfw'], true),
                $runner,
                $finder,
                $native,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);

            $this->assertSame([
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));
            $this->assertSame('create-project', $commands[0][1]);
            $this->assertSame([
                '/usr/bin/composer',
                'require',
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/ogx:^0.7.0',
                '--no-interaction',
            ], $commands[1]);
            $this->assertSame('open-gl', $shared['actions'][2]['window_driver']);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_darwin_tubes_vulkan_ensures_libs_and_extensions_then_requires_vulkan_gfx(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-vulkan-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'vulkan-app';
        $tmp = realpath($tmp) ?: $tmp;
        $targetPath = $tmp.DIRECTORY_SEPARATOR.$targetName;

        $commands = [];
        $ensuredLibraries = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $native = new class($ensuredLibraries) extends \ScrapyardIO\Installer\NativeDependencyInstaller
        {
            /**
             * @param  list<\ScrapyardIO\Installer\Enums\NativeLibrary>  $ensuredLibraries
             */
            public function __construct(private array &$ensuredLibraries)
            {
                parent::__construct();
            }

            public function isPresent(\ScrapyardIO\Installer\Enums\NativeLibrary $library): bool
            {
                return false;
            }

            public function ensure(\ScrapyardIO\Installer\Enums\NativeLibrary $library): void
            {
                $this->ensuredLibraries[] = $library;
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::VULKAN,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            $flow = new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                $native,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            );

            $flow->run($shared);

            $this->assertSame([
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));

            $this->assertSame('vulkan', $shared['actions'][0]['library']);
            $this->assertSame('glfw', $shared['actions'][1]['library']);
            $this->assertSame('php-io-extensions/vulkan', $shared['actions'][2]['package']);
            $this->assertSame('php-io-extensions/glfw', $shared['actions'][3]['package']);
            $this->assertSame([
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/vulkan-gfx:^0.7.0',
            ], $shared['additional_packages']);
            $this->assertSame('vulkan', $shared['actions'][6]['window_driver']);

            $this->assertSame([
                \ScrapyardIO\Installer\Enums\NativeLibrary::VULKAN,
                \ScrapyardIO\Installer\Enums\NativeLibrary::GLFW,
            ], $ensuredLibraries);

            $this->assertSame('php-io-extensions/vulkan', $commands[0]['command'][2]);
            $this->assertSame('php-io-extensions/glfw', $commands[1]['command'][2]);
            $this->assertSame('create-project', $commands[2]['command'][1]);
            $this->assertSame([
                '/usr/bin/composer',
                'require',
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/vulkan-gfx:^0.7.0',
                '--no-interaction',
            ], $commands[3]['command']);
            $this->assertSame($targetPath, $commands[3]['cwd']);
            $this->assertSame(7, $shared['executed_count']);

            $tubesConfig = $targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'tubes.php';
            $this->assertFileExists($tubesConfig);
            $config = (string) file_get_contents($tubesConfig);
            $this->assertStringContainsString("env('WINDOW_DRIVER', 'vulkan')", $config);
            $this->assertStringContainsString("'canvas-window-demo' => [", $config);
            $this->assertStringContainsString("'driver' => 'vulkan'", $config);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_skips_vulkan_native_and_pie_when_already_present(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-vulkan-ready-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'vulkan-ready';
        $tmp = realpath($tmp) ?: $tmp;

        $commands = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = $command;

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = $command;

                return $this->successfulProcess();
            },
        );

        $native = new class extends \ScrapyardIO\Installer\NativeDependencyInstaller
        {
            public function isPresent(\ScrapyardIO\Installer\Enums\NativeLibrary $library): bool
            {
                return true;
            }

            public function ensure(\ScrapyardIO\Installer\Enums\NativeLibrary $library): void
            {
                throw new \RuntimeException('ensure should not run when libraries are present.');
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::VULKAN,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => in_array($extension, ['vulkan', 'glfw'], true),
                $runner,
                $finder,
                $native,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);

            $this->assertSame([
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));
            $this->assertSame('create-project', $commands[0][1]);
            $this->assertSame([
                '/usr/bin/composer',
                'require',
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/vulkan-gfx:^0.7.0',
                '--no-interaction',
            ], $commands[1]);
            $this->assertSame('vulkan', $shared['actions'][2]['window_driver']);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_darwin_herd_metal_clones_and_runs_herd_installer(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-herd-metal-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'herd-metal';
        $tmp = realpath($tmp) ?: $tmp;

        $commands = [];
        $herdInstalled = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'git', 'bash' => '/usr/bin/'.$name,
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $herd = new class($herdInstalled) extends \ScrapyardIO\Installer\HerdExtensionInstaller
        {
            /**
             * @param  list<\ScrapyardIO\Installer\Enums\PhpIoExtension>  $herdInstalled
             */
            public function __construct(private array &$herdInstalled)
            {
                parent::__construct();
            }

            public function install(\ScrapyardIO\Installer\Enums\PhpIoExtension $extension): void
            {
                $this->herdInstalled[] = $extension;
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::METAL,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            $flow = new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                null,
                null,
                null,
                $this->readyDarwinHost(true),
                $herd,
                $this->readyLinuxHost(),
            );

            $flow->run($shared);

            $this->assertTrue($shared['uses_herd']);
            $this->assertSame([
                InstallActionType::INSTALL_HERD_EXTENSION->value,
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));
            $this->assertSame('metal', $shared['actions'][0]['extension']);
            $this->assertSame('install-macos-herd.sh', $shared['actions'][0]['script']);
            $this->assertSame([
                \ScrapyardIO\Installer\Enums\PhpIoExtension::METAL,
            ], $herdInstalled);
            $this->assertSame('create-project', $commands[0]['command'][1]);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_darwin_herd_without_zephir_aborts_before_tubes(): void
    {
        $host = new class extends \ScrapyardIO\Installer\DarwinHostEnvironment
        {
            public function hasHomebrew(): bool
            {
                return true;
            }

            public function hasHerd(): bool
            {
                return true;
            }

            public function hasZephir(): bool
            {
                return false;
            }
        };

        $tmp = sys_get_temp_dir().'/scrapyard-installer-no-zephir-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $cwd = getcwd();
        chdir($tmp);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Zephir is not installed');

            $shared = [
                'name' => 'nope',
                'actions' => [],
                'want_tubes' => false,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                $host,
                null,
                $this->readyLinuxHost(),
            ))->run($shared);
        } finally {
            chdir($cwd ?: __DIR__);
            @rmdir($tmp);
        }
    }

    public function test_darwin_missing_homebrew_noninteractive_aborts(): void
    {
        $host = new class extends \ScrapyardIO\Installer\DarwinHostEnvironment
        {
            public function hasHomebrew(): bool
            {
                return false;
            }
        };

        $tmp = sys_get_temp_dir().'/scrapyard-installer-no-brew-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $cwd = getcwd();
        chdir($tmp);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Homebrew is required');

            $shared = [
                'name' => 'nope',
                'actions' => [],
                'want_tubes' => false,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                $host,
                null,
                $this->readyLinuxHost(),
            ))->run($shared);
        } finally {
            chdir($cwd ?: __DIR__);
            @rmdir($tmp);
        }
    }

    public function test_linux_host_ready_skips_tubes_and_creates_project(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-linux-ready-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'linux-app';
        $tmp = realpath($tmp) ?: $tmp;

        $ran = null;
        $creator = new ComposerProjectCreator(
            new class extends ExecutableFinder
            {
                public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
                {
                    return '/usr/bin/composer';
                }
            },
            function (array $command, ?string $cwd = null) use (&$ran): Process {
                $ran = $command;

                return $this->successfulProcess();
            },
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'want_tubes' => false,
                'os_family_override' => OperatingSystemFamily::LINUX->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);

            $this->assertTrue($shared['linux_host_ready']);
            $this->assertFalse($shared['want_tubes']);
            $this->assertSame([
                InstallActionType::CREATE_PROJECT->value,
            ], array_column($shared['actions'], 'type'));
            $this->assertSame('create-project', $ran[1]);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_linux_missing_build_tools_aborts_after_message(): void
    {
        $acknowledged = false;
        $host = new class($acknowledged) extends \ScrapyardIO\Installer\LinuxHostEnvironment
        {
            public function __construct(private bool &$acknowledged)
            {
                parent::__construct(
                    acknowledgeCallback: function (string $message) use (&$acknowledged): void {
                        $acknowledged = true;
                    },
                );
            }

            public function hasBuildTools(): bool
            {
                return false;
            }

            public function missingBuildTools(): array
            {
                return [\ScrapyardIO\Installer\Enums\LinuxExtensionBuildTool::PHP_IZE];
            }

            public function hasCompiler(): bool
            {
                return true;
            }
        };

        $tmp = sys_get_temp_dir().'/scrapyard-installer-no-build-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $cwd = getcwd();
        chdir($tmp);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('PHP extension build dependencies are required on Linux');

            $shared = [
                'name' => 'nope',
                'actions' => [],
                'want_tubes' => false,
                'os_family_override' => OperatingSystemFamily::LINUX->value,
                'interactive' => true,
            ];

            (new NewApplicationFlow(
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $host,
            ))->run($shared);
        } finally {
            $this->assertTrue($acknowledged);
            chdir($cwd ?: __DIR__);
            @rmdir($tmp);
        }
    }

    public function test_linux_missing_pie_noninteractive_aborts(): void
    {
        $host = new class extends \ScrapyardIO\Installer\LinuxHostEnvironment
        {
            public function hasBuildTools(): bool
            {
                return true;
            }

            public function requireBuildTools(bool $interactive): void
            {
                // present
            }

            public function hasPie(): bool
            {
                return false;
            }

            public function ensurePie(bool $interactive): void
            {
                if (! $interactive) {
                    throw new \RuntimeException('PIE (php/pie) is required but was not found. Install it, then retry.');
                }
            }
        };

        $tmp = sys_get_temp_dir().'/scrapyard-installer-linux-no-pie-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $cwd = getcwd();
        chdir($tmp);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('PIE (php/pie) is required');

            $shared = [
                'name' => 'nope',
                'actions' => [],
                'want_tubes' => false,
                'os_family_override' => OperatingSystemFamily::LINUX->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $host,
            ))->run($shared);
        } finally {
            chdir($cwd ?: __DIR__);
            @rmdir($tmp);
        }
    }

    public function test_refuses_tubes_flag_on_unsupported_os(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-windows-tubes-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $cwd = getcwd();
        chdir($tmp);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('macOS and Linux only');

            $shared = [
                'name' => 'nope',
                'actions' => [],
                'want_tubes' => true,
                'os_family_override' => OperatingSystemFamily::WINDOWS->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(null, null, null, null, null, null, null, null, null, null, null, $this->readyDarwinHost(), null, $this->readyLinuxHost()))->run($shared);
        } finally {
            chdir($cwd ?: __DIR__);
            @rmdir($tmp);
        }
    }

    public function test_linux_tubes_opengl_ensures_libs_and_pie_then_requires_ogx(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-linux-opengl-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'linux-opengl-app';
        $tmp = realpath($tmp) ?: $tmp;
        $targetPath = $tmp.DIRECTORY_SEPARATOR.$targetName;

        $commands = [];
        $ensuredLibraries = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $native = new class($ensuredLibraries) extends \ScrapyardIO\Installer\NativeDependencyInstaller
        {
            /**
             * @param  list<\ScrapyardIO\Installer\Enums\NativeLibrary>  $ensuredLibraries
             */
            public function __construct(private array &$ensuredLibraries)
            {
                parent::__construct();
            }

            public function isPresent(\ScrapyardIO\Installer\Enums\NativeLibrary $library): bool
            {
                return false;
            }

            public function ensure(\ScrapyardIO\Installer\Enums\NativeLibrary $library): void
            {
                $this->ensuredLibraries[] = $library;
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::OPEN_GL,
                'os_family_override' => OperatingSystemFamily::LINUX->value,
                'interactive' => false,
            ];

            $flow = new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                $native,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            );

            $flow->run($shared);

            $this->assertSame([
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));

            $this->assertFalse($shared['uses_herd']);
            $this->assertSame('opengl', $shared['actions'][0]['library']);
            $this->assertSame('glfw', $shared['actions'][1]['library']);
            $this->assertSame('php-io-extensions/open-gl', $shared['actions'][2]['package']);
            $this->assertSame('php-io-extensions/glfw', $shared['actions'][3]['package']);
            $this->assertSame([
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/ogx:^0.7.0',
            ], $shared['additional_packages']);
            $this->assertSame('open-gl', $shared['actions'][6]['window_driver']);
            $this->assertSame([
                \ScrapyardIO\Installer\Enums\NativeLibrary::OPEN_GL,
                \ScrapyardIO\Installer\Enums\NativeLibrary::GLFW,
            ], $ensuredLibraries);
            $this->assertSame($targetPath, $commands[3]['cwd']);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_linux_tubes_vulkan_ensures_libs_and_pie_then_requires_vulkan_gfx(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-linux-vulkan-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'linux-vulkan-app';
        $tmp = realpath($tmp) ?: $tmp;

        $commands = [];
        $ensuredLibraries = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $native = new class($ensuredLibraries) extends \ScrapyardIO\Installer\NativeDependencyInstaller
        {
            /**
             * @param  list<\ScrapyardIO\Installer\Enums\NativeLibrary>  $ensuredLibraries
             */
            public function __construct(private array &$ensuredLibraries)
            {
                parent::__construct();
            }

            public function isPresent(\ScrapyardIO\Installer\Enums\NativeLibrary $library): bool
            {
                return false;
            }

            public function ensure(\ScrapyardIO\Installer\Enums\NativeLibrary $library): void
            {
                $this->ensuredLibraries[] = $library;
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::VULKAN,
                'os_family_override' => OperatingSystemFamily::LINUX->value,
                'interactive' => false,
            ];

            $flow = new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                $native,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            );

            $flow->run($shared);

            $this->assertSame([
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));

            $this->assertSame('vulkan', $shared['actions'][0]['library']);
            $this->assertSame('glfw', $shared['actions'][1]['library']);
            $this->assertSame('php-io-extensions/vulkan', $shared['actions'][2]['package']);
            $this->assertSame('php-io-extensions/glfw', $shared['actions'][3]['package']);
            $this->assertSame([
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/vulkan-gfx:^0.7.0',
            ], $shared['additional_packages']);
            $this->assertSame('vulkan', $shared['actions'][6]['window_driver']);
            $this->assertSame([
                \ScrapyardIO\Installer\Enums\NativeLibrary::VULKAN,
                \ScrapyardIO\Installer\Enums\NativeLibrary::GLFW,
            ], $ensuredLibraries);
            $this->assertSame('create-project', $commands[2]['command'][1]);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_linux_provider_select_options_omit_metal_and_gate_cuda(): void
    {
        $withoutCuda = TubesGraphicsProvider::selectOptions(OperatingSystemFamily::LINUX, false);
        $withCuda = TubesGraphicsProvider::selectOptions(OperatingSystemFamily::LINUX, true);
        $darwin = TubesGraphicsProvider::selectOptions(OperatingSystemFamily::DARWIN, false);

        $this->assertArrayNotHasKey(TubesGraphicsProvider::METAL->value, $withoutCuda);
        $this->assertArrayNotHasKey(TubesGraphicsProvider::CUDA->value, $withoutCuda);
        $this->assertArrayHasKey(TubesGraphicsProvider::SDL3->value, $withoutCuda);
        $this->assertSame('SDL3', $withoutCuda[TubesGraphicsProvider::SDL3->value]);
        $this->assertArrayHasKey(TubesGraphicsProvider::OPEN_GL->value, $withoutCuda);
        $this->assertArrayHasKey(TubesGraphicsProvider::VULKAN->value, $withoutCuda);

        $this->assertArrayHasKey(TubesGraphicsProvider::CUDA->value, $withCuda);
        $this->assertSame('CUDA', $withCuda[TubesGraphicsProvider::CUDA->value]);
        $this->assertArrayNotHasKey(TubesGraphicsProvider::CUDA->value, $darwin);

        $this->assertArrayHasKey(TubesGraphicsProvider::METAL->value, $darwin);
        $this->assertSame('Metal', $darwin[TubesGraphicsProvider::METAL->value]);
    }

    public function test_linux_tubes_cuda_ensures_glfw_and_pie_then_requires_cuda_gfx(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-linux-cuda-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'linux-cuda-app';
        $tmp = realpath($tmp) ?: $tmp;
        $targetPath = $tmp.DIRECTORY_SEPARATOR.$targetName;

        $commands = [];
        $ensuredLibraries = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $native = new class($ensuredLibraries) extends \ScrapyardIO\Installer\NativeDependencyInstaller
        {
            /**
             * @param  list<\ScrapyardIO\Installer\Enums\NativeLibrary>  $ensuredLibraries
             */
            public function __construct(private array &$ensuredLibraries)
            {
                parent::__construct();
            }

            public function isPresent(\ScrapyardIO\Installer\Enums\NativeLibrary $library): bool
            {
                return false;
            }

            public function ensure(\ScrapyardIO\Installer\Enums\NativeLibrary $library): void
            {
                $this->ensuredLibraries[] = $library;
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::CUDA,
                'want_tubes_addons' => false,
                'cuda_available' => true,
                'os_family_override' => OperatingSystemFamily::LINUX->value,
                'interactive' => false,
            ];

            $flow = new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                $native,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            );

            $flow->run($shared);

            $this->assertSame([
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));
            $this->assertSame([NativeLibrary::GLFW], $ensuredLibraries);
            $this->assertSame('php-io-extensions/cuda', $shared['actions'][1]['package']);
            $this->assertSame('php-io-extensions/glfw', $shared['actions'][2]['package']);
            $this->assertSame([
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/cuda-gfx:^0.7.0',
            ], $shared['actions'][4]['packages']);
            $this->assertSame('cuda', $shared['actions'][5]['window_driver']);
            $this->assertTrue($shared['cuda_available']);
            $this->assertDirectoryExists($targetPath);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_linux_refuses_cuda_when_toolkit_missing(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-linux-cuda-missing-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $cwd = getcwd();
        chdir($tmp);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('requires NVIDIA CUDA Toolkit >= 12');

            $shared = [
                'name' => 'nope',
                'actions' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::CUDA,
                'cuda_available' => false,
                'os_family_override' => OperatingSystemFamily::LINUX->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);
        } finally {
            chdir($cwd ?: __DIR__);
            @rmdir($tmp);
        }
    }

    public function test_linux_tubes_sdl3_ensures_lib_and_pie_then_requires_sdl3_gfx(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-linux-sdl3-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));

        $targetName = 'linux-sdl3-app';
        $tmp = realpath($tmp) ?: $tmp;
        $targetPath = $tmp.DIRECTORY_SEPARATOR.$targetName;

        $commands = [];
        $ensuredLibraries = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $native = new class($ensuredLibraries) extends \ScrapyardIO\Installer\NativeDependencyInstaller
        {
            /**
             * @param  list<\ScrapyardIO\Installer\Enums\NativeLibrary>  $ensuredLibraries
             */
            public function __construct(private array &$ensuredLibraries)
            {
                parent::__construct();
            }

            public function isPresent(\ScrapyardIO\Installer\Enums\NativeLibrary $library): bool
            {
                return false;
            }

            public function ensure(\ScrapyardIO\Installer\Enums\NativeLibrary $library): void
            {
                $this->ensuredLibraries[] = $library;
            }
        };

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::SDL3,
                'want_tubes_addons' => false,
                'os_family_override' => OperatingSystemFamily::LINUX->value,
                'interactive' => false,
            ];

            $flow = new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                $native,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            );

            $flow->run($shared);

            $this->assertSame([
                InstallActionType::ENSURE_NATIVE_LIBRARY->value,
                InstallActionType::INSTALL_PIE_EXTENSION->value,
                InstallActionType::CREATE_PROJECT->value,
                InstallActionType::REQUIRE_COMPOSER_PACKAGES->value,
                InstallActionType::CONFIGURE_TUBES_DEFAULTS->value,
            ], array_column($shared['actions'], 'type'));
            $this->assertSame([NativeLibrary::SDL3], $ensuredLibraries);
            $this->assertSame('php-io-extensions/sdl3', $shared['actions'][1]['package']);
            $this->assertSame([
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/sdl3-gfx:^0.7.0',
            ], $shared['actions'][3]['packages']);
            $this->assertSame('sdl3', $shared['actions'][4]['window_driver']);
            $this->assertFalse($shared['uses_herd'] ?? true);
            $this->assertDirectoryExists($targetPath);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_linux_refuses_metal_provider(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-linux-metal-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $cwd = getcwd();
        chdir($tmp);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('not available on [Linux]');

            $shared = [
                'name' => 'nope',
                'actions' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::METAL,
                'os_family_override' => OperatingSystemFamily::LINUX->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);
        } finally {
            chdir($cwd ?: __DIR__);
            @rmdir($tmp);
        }
    }

    public function test_refuses_existing_directory(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-exists-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $existing = $tmp.DIRECTORY_SEPARATOR.'taken';
        $this->assertTrue(mkdir($existing));

        $cwd = getcwd();
        chdir($tmp);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Application already exists');

            $shared = [
                'name' => 'taken',
                'actions' => [],
                'want_tubes' => false,
                'interactive' => false,
            ];
            (new NewApplicationFlow(null, null, null, null, null, null, null, null, null, null, null, $this->readyDarwinHost(), null, $this->readyLinuxHost()))->run($shared);
        } finally {
            chdir($cwd ?: __DIR__);
            @rmdir($existing);
            @rmdir($tmp);
        }
    }

    private function successfulProcess(): Process
    {
        return new class(['true']) extends Process
        {
            public function run(?callable $callback = null, array $env = []): int
            {
                return 0;
            }

            public function getExitCode(): ?int
            {
                return 0;
            }
        };
    }

    public function test_gpio_framework_only_when_ics_yes_but_no_implementations(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-gpio-framework-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $tmp = realpath($tmp) ?: $tmp;
        $targetName = 'gpio-app';
        $targetPath = $tmp.DIRECTORY_SEPARATOR.$targetName;

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return '/usr/bin/composer';
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            fn (array $command, ?string $cwd = null): Process => $this->successfulProcess(),
        );

        $runner = new ProcessRunner(
            fn (array $command, ?string $cwd = null): Process => $this->successfulProcess(),
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'want_gpio' => true,
                'gpio_implementations' => [],
                'want_tubes' => false,
                'interactive' => false,
                'cpu_architecture_override' => 'arm64',
            ];

            (new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                null,
                $runner,
                $finder,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);

            $this->assertSame($targetPath, $shared['directory']);
            $this->assertSame([
                'scrapyard-io/gpio-framework:^0.7.0',
            ], $shared['additional_packages']);
            $require = $this->findAction($shared['actions'], InstallActionType::REQUIRE_COMPOSER_PACKAGES);
            $this->assertSame([
                'scrapyard-io/gpio-framework:^0.7.0',
            ], $require['packages']);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_tubes_with_gpio_framework_auto_queues_phpdafruit_gfx_without_asking(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-tubes-gpio-phpdafruit-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $tmp = realpath($tmp) ?: $tmp;
        $targetName = 'tubes-gpio-app';
        $targetPath = $tmp.DIRECTORY_SEPARATOR.$targetName;

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            fn (array $command, ?string $cwd = null): Process => $this->successfulProcess(),
        );

        $runner = new ProcessRunner(
            fn (array $command, ?string $cwd = null): Process => $this->successfulProcess(),
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'additional_packages' => [],
                'want_gpio' => true,
                'gpio_implementations' => [],
                'want_tubes' => true,
                'tubes_provider' => TubesGraphicsProvider::METAL,
                'want_tubes_addons' => false,
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
                'interactive' => false,
            ];

            (new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);

            $this->assertSame($targetPath, $shared['directory']);
            $this->assertSame([
                'scrapyard-io/gpio-framework:^0.7.0',
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/metal-gfx:^0.7.0',
                'microscrap/phpdafruit-gfx:^0.7.0',
            ], $shared['additional_packages']);

            $require = $this->findAction($shared['actions'], InstallActionType::REQUIRE_COMPOSER_PACKAGES);
            $this->assertSame([
                'scrapyard-io/gpio-framework:^0.7.0',
                'scrapyard-io/tubes:^0.7.0',
                'microscrap/metal-gfx:^0.7.0',
                'microscrap/phpdafruit-gfx:^0.7.0',
            ], $require['packages']);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_gpio_posix_plans_posi_extension_and_protocol_packages_before_tubes(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-gpio-posix-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $tmp = realpath($tmp) ?: $tmp;
        $targetName = 'gpio-posix-app';

        $commands = [];

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $runner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$commands): Process {
                $commands[] = ['cwd' => $cwd, 'command' => $command];

                return $this->successfulProcess();
            },
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'want_gpio' => true,
                'gpio_implementations' => [GpioImplementation::POSIX],
                'gpio_posix_protocols' => [
                    PosixGpioProtocol::UART,
                    PosixGpioProtocol::I2C,
                    PosixGpioProtocol::DIGITAL_IO,
                    PosixGpioProtocol::SPI,
                ],
                'want_tubes' => false,
                'interactive' => false,
                'cpu_architecture_override' => 'arm64',
                'os_family_override' => OperatingSystemFamily::LINUX->value,
            ];

            (new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);

            $types = array_column($shared['actions'], 'type');
            $this->assertSame(InstallActionType::INSTALL_PIE_EXTENSION->value, $types[0]);
            $this->assertSame('posi', $shared['actions'][0]['extension']);
            $this->assertSame('php-io-extensions/posi', $shared['actions'][0]['package']);

            $this->assertSame([
                'scrapyard-io/gpio-framework:^0.7.0',
                'microscrap/posix:^0.7.0',
                'microscrap/uart:^0.7.0',
                'microscrap/i2c:^0.7.0',
                'microscrap/gpio:^0.7.0',
                'microscrap/spi:^0.7.0',
            ], $shared['additional_packages']);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_gpio_ftdi_uart_mpsse_plans_ftdi_extension_and_packages(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-gpio-ftdi-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $tmp = realpath($tmp) ?: $tmp;
        $targetName = 'gpio-ftdi-app';

        $finder = new class extends ExecutableFinder
        {
            public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
            {
                return match ($name) {
                    'composer' => '/usr/bin/composer',
                    'pie' => '/usr/bin/pie',
                    default => null,
                };
            }
        };

        $creator = new ComposerProjectCreator(
            $finder,
            fn (array $command, ?string $cwd = null): Process => $this->successfulProcess(),
        );

        $runner = new ProcessRunner(
            fn (array $command, ?string $cwd = null): Process => $this->successfulProcess(),
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
                'want_gpio' => true,
                'gpio_implementations' => [GpioImplementation::FTDI],
                'gpio_ftdi_protocol' => FtdiProtocolChoice::UART_MPSSE,
                'want_tubes' => false,
                'interactive' => false,
                'cpu_architecture_override' => 'x86_64',
            ];

            (new NewApplicationFlow(
                new Filesystem,
                $creator,
                null,
                null,
                null,
                static fn (string $extension): bool => false,
                $runner,
                $finder,
                null,
                null,
                null,
                $this->readyDarwinHost(),
                null,
                $this->readyLinuxHost(),
            ))->run($shared);

            $this->assertSame('ftdi', $shared['actions'][0]['extension']);
            $this->assertSame('php-io-extensions/ftdi', $shared['actions'][0]['package']);
            $this->assertSame([
                'scrapyard-io/gpio-framework:^0.7.0',
                'microscrap/ftdi:^0.7.0',
                'microscrap/mpsse:^0.7.0',
            ], $shared['additional_packages']);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_gpio_posix_rejected_on_darwin_even_when_arm64(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-gpio-darwin-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $tmp = realpath($tmp) ?: $tmp;

        $creator = new ComposerProjectCreator(
            new class extends ExecutableFinder
            {
                public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
                {
                    return '/usr/bin/composer';
                }
            },
            fn (array $command, ?string $cwd = null): Process => $this->successfulProcess(),
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => 'darwin-posix',
                'actions' => [],
                'want_gpio' => true,
                'gpio_implementations' => [GpioImplementation::POSIX],
                'want_tubes' => false,
                'interactive' => false,
                'cpu_architecture_override' => 'arm64',
                'os_family_override' => OperatingSystemFamily::DARWIN->value,
            ];

            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('non-Darwin arm64');

            (new NewApplicationFlow(new Filesystem, $creator, null, null, null, null, null, null, null, null, null, $this->readyDarwinHost(), null, $this->readyLinuxHost()))->run($shared);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    public function test_gpio_posix_rejected_on_non_arm64(): void
    {
        $tmp = sys_get_temp_dir().'/scrapyard-installer-gpio-arch-'.uniqid('', true);
        $this->assertTrue(mkdir($tmp));
        $tmp = realpath($tmp) ?: $tmp;

        $creator = new ComposerProjectCreator(
            new class extends ExecutableFinder
            {
                public function find(string $name, ?string $default = null, array $extraDirs = []): ?string
                {
                    return '/usr/bin/composer';
                }
            },
            fn (array $command, ?string $cwd = null): Process => $this->successfulProcess(),
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => 'bad-arch',
                'actions' => [],
                'want_gpio' => true,
                'gpio_implementations' => [GpioImplementation::POSIX],
                'want_tubes' => false,
                'interactive' => false,
                'cpu_architecture_override' => 'x86_64',
                'os_family_override' => OperatingSystemFamily::LINUX->value,
            ];

            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('non-Darwin arm64');

            (new NewApplicationFlow(new Filesystem, $creator, null, null, null, null, null, null, null, null, null, $this->readyDarwinHost(), null, $this->readyLinuxHost()))->run($shared);
        } finally {
            chdir($cwd ?: __DIR__);
            $this->removeTree($tmp);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $actions
     * @return array<string, mixed>
     */
    private function findAction(array $actions, InstallActionType $type): array
    {
        foreach ($actions as $action) {
            if (($action['type'] ?? null) === $type->value) {
                return $action;
            }
        }

        $this->fail('Expected action type '.$type->value.' was not planned.');
    }

    private function removeTree(string $path): void
    {
        if (! is_dir($path) && ! is_file($path)) {
            return;
        }

        if (is_file($path)) {
            @unlink($path);

            return;
        }

        $entries = scandir($path) ?: [];

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $this->removeTree($path.DIRECTORY_SEPARATOR.$entry);
        }

        @rmdir($path);
    }

    private function readyDarwinHost(bool $usesHerd = false): \ScrapyardIO\Installer\DarwinHostEnvironment
    {
        return new class($usesHerd) extends \ScrapyardIO\Installer\DarwinHostEnvironment
        {
            public function __construct(private bool $usesHerd)
            {
                parent::__construct();
            }

            public function hasHomebrew(): bool
            {
                return true;
            }

            public function hasHerd(): bool
            {
                return $this->usesHerd;
            }

            public function hasPie(): bool
            {
                return ! $this->usesHerd;
            }

            public function hasZephir(): bool
            {
                return $this->usesHerd;
            }

            public function installHomebrew(): void
            {
                throw new \RuntimeException('Homebrew auto-install should not run in this test.');
            }

            public function installPie(): void
            {
                throw new \RuntimeException('PIE auto-install should not run in this test.');
            }
        };
    }

    private function readyLinuxHost(): \ScrapyardIO\Installer\LinuxHostEnvironment
    {
        return new class extends \ScrapyardIO\Installer\LinuxHostEnvironment
        {
            public function hasBuildTools(): bool
            {
                return true;
            }

            public function requireBuildTools(bool $interactive): void
            {
                // no-op for tests
            }

            public function ensurePie(bool $interactive): void
            {
                // no-op for tests
            }

            public function hasPie(): bool
            {
                return true;
            }
        };
    }
}
