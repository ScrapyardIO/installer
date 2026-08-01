<?php

namespace ScrapyardIO\Installer\Tests;

use PHPUnit\Framework\TestCase;
use ScrapyardIO\Installer\ComposerPackageInstaller;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\Enums\GpioTransport;
use ScrapyardIO\Installer\Enums\OptionalScrapyardPackage;
use ScrapyardIO\Installer\Enums\PosixIoBinding;
use ScrapyardIO\Installer\GpioPrompter;
use ScrapyardIO\Installer\GpioSelection;
use ScrapyardIO\Installer\GpioSetup;
use ScrapyardIO\Installer\NativeDependencyInstaller;
use ScrapyardIO\Installer\OptionalPackagesPrompter;
use ScrapyardIO\Installer\OptionalPackagesSetup;
use ScrapyardIO\Installer\PieExtensionInstaller;
use ScrapyardIO\Installer\PlatformDetector;
use ScrapyardIO\Installer\ProcessRunner;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class GpioAndExtrasTest extends TestCase
{
    public function test_platform_detector_maps_darwin_and_x86_linux_to_ftdi_and_arm64_to_posi(): void
    {
        $this->assertSame(GpioTransport::FTDI, (new PlatformDetector('Darwin', 'arm64'))->gpioTransport());
        $this->assertSame(GpioTransport::FTDI, (new PlatformDetector('Linux', 'x86_64'))->gpioTransport());
        $this->assertSame(GpioTransport::POSI, (new PlatformDetector('Linux', 'aarch64'))->gpioTransport());
    }

    public function test_gpio_prompter_skips_when_not_interactive(): void
    {
        $prompter = new GpioPrompter(new PlatformDetector('Darwin', 'arm64'));
        $input = $this->input([]);
        $input->setInteractive(false);

        $this->assertNull($prompter->choose($input));
    }

    public function test_gpio_prompter_selects_ftdi_on_darwin_without_posix_bindings(): void
    {
        $prompter = new GpioPrompter(
            new PlatformDetector('Darwin', 'arm64'),
            confirmCallback: static fn (): bool => true,
        );

        $input = $this->input([]);
        $input->setInteractive(true);

        $selection = $prompter->choose($input);

        $this->assertInstanceOf(GpioSelection::class, $selection);
        $this->assertSame(GpioTransport::FTDI, $selection->transport);
        $this->assertSame([], $selection->posixBindings);
    }

    public function test_gpio_prompter_multiselects_posix_bindings_on_arm64_with_all_preselected(): void
    {
        $seenDefault = null;

        $prompter = new GpioPrompter(
            new PlatformDetector('Linux', 'aarch64'),
            confirmCallback: static fn (): bool => true,
            multiselectCallback: function (array $options, array $default) use (&$seenDefault): array {
                $seenDefault = $default;
                $this->assertSame(PosixIoBinding::promptOptions(), $options);

                return ['digital', 'i2c'];
            },
        );

        $input = $this->input([]);
        $input->setInteractive(true);
        $selection = $prompter->choose($input);

        $this->assertSame(PosixIoBinding::defaultValues(), $seenDefault);
        $this->assertSame(GpioTransport::POSI, $selection->transport);
        $this->assertSame(
            [PosixIoBinding::DIGITAL, PosixIoBinding::I2C],
            $selection->posixBindings,
        );
    }

    public function test_ftdi_gpio_setup_order_and_packages(): void
    {
        $steps = [];
        $seenPackages = null;

        $native = $this->createMock(NativeDependencyInstaller::class);
        $native->expects($this->once())
            ->method('ensureFtdi')
            ->willReturnCallback(function () use (&$steps): void {
                $steps[] = 'ftdi-lib';
            });

        $pie = $this->createMock(PieExtensionInstaller::class);
        $pie->expects($this->once())
            ->method('ensure')
            ->with('ftdi', 'php-io-extensions/ftdi', $this->anything(), true)
            ->willReturnCallback(function () use (&$steps): void {
                $steps[] = 'pie';
            });

        $finder = $this->createMock(ExecutableFinder::class);
        $finder->method('find')->with('composer')->willReturn('/usr/bin/composer');

        $processes = new ProcessRunner(function (array $command) use (&$steps, &$seenPackages): Process {
            $steps[] = 'composer';
            $seenPackages = $command;

            return new Process([PHP_BINARY, '-r', 'exit(0);']);
        });

        $setup = new GpioSetup(
            $native,
            $pie,
            new ComposerPackageInstaller($processes, new ComposerProjectCreator($finder)),
        );

        $setup->setup(
            '/tmp/app',
            new GpioSelection(GpioTransport::FTDI),
            new BufferedOutput,
            true,
        );

        $this->assertSame(['ftdi-lib', 'pie', 'composer'], $steps);
        $this->assertSame(
            [
                '/usr/bin/composer',
                'require',
                'microscrap/ftdi',
                'microscrap/mpsse',
                'scrapyard-io/gpio-framework',
                '--no-interaction',
            ],
            $seenPackages,
        );
    }

    public function test_posi_gpio_setup_requires_selected_bindings_and_framework(): void
    {
        $seenPackages = null;

        $native = $this->createMock(NativeDependencyInstaller::class);
        $native->expects($this->never())->method('ensureFtdi');

        $pie = $this->createMock(PieExtensionInstaller::class);
        $pie->expects($this->once())
            ->method('ensure')
            ->with('posi', 'php-io-extensions/posi', $this->anything(), false);

        $finder = $this->createMock(ExecutableFinder::class);
        $finder->method('find')->with('composer')->willReturn('/usr/bin/composer');

        $processes = new ProcessRunner(function (array $command) use (&$seenPackages): Process {
            $seenPackages = $command;

            return new Process([PHP_BINARY, '-r', 'exit(0);']);
        });

        $setup = new GpioSetup(
            $native,
            $pie,
            new ComposerPackageInstaller($processes, new ComposerProjectCreator($finder)),
        );

        $setup->setup(
            '/tmp/app',
            new GpioSelection(GpioTransport::POSI, [PosixIoBinding::SPI, PosixIoBinding::UART]),
            new BufferedOutput,
            false,
        );

        $this->assertSame(
            [
                '/usr/bin/composer',
                'require',
                'microscrap/posix',
                'microscrap/spi',
                'microscrap/uart',
                'scrapyard-io/gpio-framework',
                '--no-interaction',
            ],
            $seenPackages,
        );
    }

    public function test_optional_packages_prompter_and_setup(): void
    {
        $prompter = new OptionalPackagesPrompter(
            confirmCallback: static fn (): bool => true,
            multiselectCallback: static fn (): array => ['fonts', 'lux'],
        );

        $input = $this->input([]);
        $input->setInteractive(true);

        $this->assertSame(
            [OptionalScrapyardPackage::FONTS, OptionalScrapyardPackage::LUX],
            $prompter->choose($input),
        );

        $csvInput = $this->input(['--extras' => 'waveforms,tubes']);
        $csvInput->setInteractive(false);
        $this->assertSame(
            [OptionalScrapyardPackage::WAVEFORMS, OptionalScrapyardPackage::TUBES],
            $prompter->choose($csvInput),
        );

        $seenPackages = null;
        $finder = $this->createMock(ExecutableFinder::class);
        $finder->method('find')->with('composer')->willReturn('/usr/bin/composer');
        $processes = new ProcessRunner(function (array $command) use (&$seenPackages): Process {
            $seenPackages = $command;

            return new Process([PHP_BINARY, '-r', 'exit(0);']);
        });

        (new OptionalPackagesSetup(
            new ComposerPackageInstaller($processes, new ComposerProjectCreator($finder)),
        ))->setup('/tmp/app', [
            OptionalScrapyardPackage::FONTS,
            OptionalScrapyardPackage::WAVEFORMS,
        ], new BufferedOutput);

        $this->assertSame(
            [
                '/usr/bin/composer',
                'require',
                'scrapyard-io/autopen',
                'scrapyard-io/waveforms',
                '--no-interaction',
            ],
            $seenPackages,
        );
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function input(array $parameters): ArrayInput
    {
        return new ArrayInput($parameters, new InputDefinition([
            new InputOption('gpio', null, InputOption::VALUE_NONE),
            new InputOption('no-gpio', null, InputOption::VALUE_NONE),
            new InputOption('extras', null, InputOption::VALUE_REQUIRED),
            new InputOption('no-extras', null, InputOption::VALUE_NONE),
        ]));
    }
}
