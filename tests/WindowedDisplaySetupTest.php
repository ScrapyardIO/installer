<?php

namespace ScrapyardIO\Installer\Tests;

use PHPUnit\Framework\TestCase;
use ScrapyardIO\Installer\ComposerPackageInstaller;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\DisplaysConfigWriter;
use ScrapyardIO\Installer\Enums\WindowedDisplayBackend;
use ScrapyardIO\Installer\NativeDependencyInstaller;
use ScrapyardIO\Installer\PieExtensionInstaller;
use ScrapyardIO\Installer\ProcessRunner;
use ScrapyardIO\Installer\WindowedDisplayPrompter;
use ScrapyardIO\Installer\WindowedDisplaySetup;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class WindowedDisplaySetupTest extends TestCase
{
    public function test_prompter_returns_null_when_not_interactive(): void
    {
        $prompter = new WindowedDisplayPrompter(
            confirmCallback: static fn (): bool => true,
            selectCallback: static fn (): string => 'sdl3',
        );

        $input = $this->windowedInput([]);
        $input->setInteractive(false);

        $this->assertNull($prompter->choose($input));
    }

    public function test_prompter_honors_exclusive_backend_flags(): void
    {
        $prompter = new WindowedDisplayPrompter;

        $sdl3 = $this->windowedInput(['--sdl3' => true]);
        $sdl3->setInteractive(false);
        $this->assertSame(WindowedDisplayBackend::SDL3, $prompter->choose($sdl3));

        $glfw = $this->windowedInput(['--glfw' => true]);
        $glfw->setInteractive(false);
        $this->assertSame(WindowedDisplayBackend::GLFW, $prompter->choose($glfw));
    }

    public function test_prompter_asks_confirm_then_exclusive_select(): void
    {
        $confirmCalls = 0;
        $selectCalls = 0;

        $prompter = new WindowedDisplayPrompter(
            confirmCallback: function () use (&$confirmCalls): bool {
                $confirmCalls++;

                return true;
            },
            selectCallback: function (array $options) use (&$selectCalls): string {
                $selectCalls++;
                $this->assertSame(['sdl3' => 'SDL3', 'glfw' => 'GLFW'], $options);

                return 'glfw';
            },
        );

        $input = $this->windowedInput([]);
        $input->setInteractive(true);

        $this->assertSame(WindowedDisplayBackend::GLFW, $prompter->choose($input));
        $this->assertSame(1, $confirmCalls);
        $this->assertSame(1, $selectCalls);
    }

    public function test_backend_composer_and_pie_packages(): void
    {
        $this->assertSame(
            [
                'microscrap/sdl3',
                'microscrap/sdl3-gfx',
                'dept-of-scrapyard-robotics/sdl3-display',
            ],
            WindowedDisplayBackend::SDL3->composerPackages(),
        );
        $this->assertSame('php-io-extensions/sdl3', WindowedDisplayBackend::SDL3->piePackage());

        $this->assertSame(
            [
                'microscrap/glfw',
                'microscrap/glfw-gfx',
                'dept-of-scrapyard-robotics/glfw-display',
            ],
            WindowedDisplayBackend::GLFW->composerPackages(),
        );
        $this->assertSame('php-io-extensions/glfw', WindowedDisplayBackend::GLFW->piePackage());
    }

    public function test_displays_config_writer_sets_windowed_main_and_definition(): void
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'scrapyard-displays-'.bin2hex(random_bytes(4));
        mkdir($directory.DIRECTORY_SEPARATOR.'config', 0777, true);

        file_put_contents($directory.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'displays.php', <<<'PHP'
<?php

return [
    'main' => [
        'type' => 'console',
    ],
];
PHP);

        $path = $directory.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'displays.php';

        (new DisplaysConfigWriter)->configure($directory, WindowedDisplayBackend::SDL3);
        $sdl3 = file_get_contents($path);

        $this->assertStringContainsString("'type' => 'windowed'", $sdl3);
        $this->assertStringContainsString("'driver' => 'sdl3'", $sdl3);
        $this->assertStringContainsString("'renderer' => 'sdl3'", $sdl3);
        $this->assertStringContainsString("'buffer' => 'sdl3'", $sdl3);
        $this->assertStringContainsString("'sdl3' => [", $sdl3);
        $this->assertStringContainsString("'scale_factor' => 1", $sdl3);

        (new DisplaysConfigWriter)->configure($directory, WindowedDisplayBackend::GLFW);
        $glfw = file_get_contents($path);

        $this->assertStringContainsString("'driver' => 'glfw'", $glfw);
        $this->assertStringContainsString("'buffer' => 'glfw-ogl'", $glfw);
        $this->assertStringContainsString("'glfw' => [", $glfw);

        $this->removeDirectory($directory);
    }

    public function test_setup_runs_native_pie_composer_then_config_in_order(): void
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'scrapyard-setup-'.bin2hex(random_bytes(4));
        mkdir($directory.DIRECTORY_SEPARATOR.'config', 0777, true);
        file_put_contents($directory.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'displays.php', "<?php\nreturn ['main' => ['type' => 'console']];\n");

        $steps = [];

        $native = $this->createMock(NativeDependencyInstaller::class);
        $native->expects($this->once())
            ->method('ensure')
            ->with(WindowedDisplayBackend::SDL3, $this->anything())
            ->willReturnCallback(function () use (&$steps): void {
                $steps[] = 'native';
            });

        $pie = $this->createMock(PieExtensionInstaller::class);
        $pie->expects($this->once())
            ->method('ensureBackend')
            ->with(WindowedDisplayBackend::SDL3, $this->anything(), true)
            ->willReturnCallback(function () use (&$steps): void {
                $steps[] = 'pie';
            });

        $finder = $this->createMock(ExecutableFinder::class);
        $finder->method('find')->with('composer')->willReturn('/usr/bin/composer');

        $seenRequire = null;
        $processes = new ProcessRunner(function (array $command, ?string $cwd) use (&$seenRequire, &$steps): Process {
            $steps[] = 'composer';
            $seenRequire = [$command, $cwd];

            return new Process([PHP_BINARY, '-r', 'exit(0);']);
        });

        $setup = new WindowedDisplaySetup(
            $native,
            $pie,
            new ComposerPackageInstaller($processes, new ComposerProjectCreator($finder)),
            new DisplaysConfigWriter,
        );

        $setup->setup($directory, WindowedDisplayBackend::SDL3, new BufferedOutput, true);

        $this->assertSame(['native', 'pie', 'composer'], $steps);
        $this->assertSame($directory, $seenRequire[1]);
        $this->assertSame(
            [
                '/usr/bin/composer',
                'require',
                'microscrap/sdl3',
                'microscrap/sdl3-gfx',
                'dept-of-scrapyard-robotics/sdl3-display',
                '--no-interaction',
            ],
            $seenRequire[0],
        );

        $contents = file_get_contents($directory.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'displays.php');
        $this->assertStringContainsString("'driver' => 'sdl3'", $contents);

        $this->removeDirectory($directory);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function windowedInput(array $parameters): ArrayInput
    {
        return new ArrayInput($parameters, new InputDefinition([
            new InputOption('sdl3', null, InputOption::VALUE_NONE),
            new InputOption('glfw', null, InputOption::VALUE_NONE),
            new InputOption('no-windowed', null, InputOption::VALUE_NONE),
        ]));
    }

    private function removeDirectory(string $directory): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($directory);
    }
}
