<?php

namespace ScrapyardIO\Installer\Commands;

use RuntimeException;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\CudaToolkitDetector;
use ScrapyardIO\Installer\Enums\CpuArchitecture;
use ScrapyardIO\Installer\Enums\FtdiProtocolChoice;
use ScrapyardIO\Installer\Enums\GpioImplementation;
use ScrapyardIO\Installer\Enums\OperatingSystemFamily;
use ScrapyardIO\Installer\Enums\PosixGpioProtocol;
use ScrapyardIO\Installer\Enums\TubesAddonPackage;
use ScrapyardIO\Installer\Enums\TubesGraphicsProvider;
use ScrapyardIO\Installer\Exceptions\ComposerNotFoundException;
use ScrapyardIO\Installer\Workflows\NewApplication\NewApplicationFlow;
use ScrapyardIO\Installer\Workflows\NewApplication\ResolveDirectoryNode;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;

#[AsCommand(
    name: 'new',
    description: 'Create a new ScrapyardIO application',
)]
class NewApplicationCommand extends Command
{
    public function __construct(
        private ?ComposerProjectCreator $projectCreator = null,
        private ?Filesystem $filesystem = null,
    ) {
        parent::__construct();

        $this->projectCreator ??= new ComposerProjectCreator;
        $this->filesystem ??= new Filesystem;
    }

    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::REQUIRED, 'The name (or path) of the application')
            ->addOption('gpio', null, InputOption::VALUE_NONE, 'Install scrapyard-io/gpio-framework (Integrated Circuits path)')
            ->addOption('no-gpio', null, InputOption::VALUE_NONE, 'Skip Integrated Circuits / GPIO setup')
            ->addOption(
                'gpio-impl',
                null,
                InputOption::VALUE_REQUIRED,
                'Comma-separated GPIO implementations: posix,ftdi (posix requires non-Darwin arm64)',
                null,
            )
            ->addOption(
                'gpio-posix-protocols',
                null,
                InputOption::VALUE_REQUIRED,
                'Comma-separated POSIX protocols: uart,i2c,digital-io,spi',
                null,
            )
            ->addOption(
                'gpio-ftdi-protocol',
                null,
                InputOption::VALUE_REQUIRED,
                'FTDI mode: uart | uart-mpsse',
                null,
            )
            ->addOption('tubes', null, InputOption::VALUE_NONE, 'Install scrapyard-io/tubes (defaults: Metal on macOS, OpenGL on Linux)')
            ->addOption('no-tubes', null, InputOption::VALUE_NONE, 'Skip the Tubes display framework')
            ->addOption(
                'tubes-provider',
                null,
                InputOption::VALUE_REQUIRED,
                'Tubes graphics provider (macOS: metal|sdl3|open-gl|vulkan; Linux: open-gl|vulkan|sdl3|cuda when Toolkit >= 12)',
                null,
            )
            ->addOption(
                'tubes-addons',
                null,
                InputOption::VALUE_REQUIRED,
                'Comma-separated Tubes add-ons: autopen,ux',
                null,
            )
            ->addOption('no-tubes-addons', null, InputOption::VALUE_NONE, 'Skip Tubes Framework add-ons');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $name = rtrim((string) $input->getArgument('name'), '/\\');
        $resolver = new ResolveDirectoryNode($this->filesystem);
        $directory = $resolver->resolveDirectory($name);

        $output->writeln(sprintf('Creating a new ScrapyardIO application in <info>%s</info>', $directory));

        try {
            $shared = $this->buildSharedState($input);
        } catch (RuntimeException $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::FAILURE;
        }

        $flow = new NewApplicationFlow(
            $this->filesystem,
            $this->projectCreator,
            function (string $type, string $buffer) use ($output): void {
                $output->write($buffer);
            },
        );

        try {
            $flow->run($shared);
        } catch (ComposerNotFoundException $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::FAILURE;
        } catch (RuntimeException $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::FAILURE;
        }

        $output->writeln(sprintf('<info>Application ready at %s</info>', $shared['directory'] ?? $directory));

        return self::SUCCESS;
    }

    /**
     * Seed the PocketFlow shared bag from CLI flags. Extend here as the
     * decision tree grows (GPIO, windowed, extras, …).
     *
     * @return array<string, mixed>
     */
    protected function buildSharedState(InputInterface $input): array
    {
        $wantGpio = null;
        $gpioImplementations = null;
        $gpioPosixProtocols = null;
        $gpioFtdiProtocol = null;
        $wantTubes = null;
        $tubesProvider = null;
        $wantTubesAddons = null;
        $tubesAddons = null;

        $hasGpio = (bool) $input->getOption('gpio');
        $hasNoGpio = (bool) $input->getOption('no-gpio');
        $gpioImplOption = $input->getOption('gpio-impl');
        $gpioPosixProtocolsOption = $input->getOption('gpio-posix-protocols');
        $gpioFtdiProtocolOption = $input->getOption('gpio-ftdi-protocol');

        $hasTubes = (bool) $input->getOption('tubes');
        $hasNoTubes = (bool) $input->getOption('no-tubes');
        $providerOption = $input->getOption('tubes-provider');
        $hasNoTubesAddons = (bool) $input->getOption('no-tubes-addons');
        $addonsOption = $input->getOption('tubes-addons');

        if ($hasGpio && $hasNoGpio) {
            throw new RuntimeException('Options --gpio and --no-gpio cannot be combined.');
        }

        if ($hasTubes && $hasNoTubes) {
            throw new RuntimeException('Options --tubes and --no-tubes cannot be combined.');
        }

        if ($hasNoTubesAddons && is_string($addonsOption) && $addonsOption !== '') {
            throw new RuntimeException('Options --tubes-addons and --no-tubes-addons cannot be combined.');
        }

        if ($hasNoGpio) {
            $wantGpio = false;
            $gpioImplementations = [];
            $gpioPosixProtocols = [];
            $gpioFtdiProtocol = null;
        }

        if ($hasGpio) {
            $wantGpio = true;
            $gpioImplementations ??= [];
        }

        if (is_string($gpioImplOption)) {
            $wantGpio = true;
            $gpioImplementations = $this->parseGpioImplementationsCsv($gpioImplOption);
        }

        if (is_string($gpioPosixProtocolsOption)) {
            $wantGpio = true;
            $gpioPosixProtocols = $this->parsePosixProtocolsCsv($gpioPosixProtocolsOption);

            if (is_null($gpioImplementations)) {
                $gpioImplementations = [GpioImplementation::POSIX];
            } elseif (! $this->listHasImplementation($gpioImplementations, GpioImplementation::POSIX)) {
                $gpioImplementations[] = GpioImplementation::POSIX;
            }
        }

        if (is_string($gpioFtdiProtocolOption) && $gpioFtdiProtocolOption !== '') {
            $wantGpio = true;
            $gpioFtdiProtocol = $this->parseFtdiProtocol($gpioFtdiProtocolOption);

            if (is_null($gpioImplementations)) {
                $gpioImplementations = [GpioImplementation::FTDI];
            } elseif (! $this->listHasImplementation($gpioImplementations, GpioImplementation::FTDI)) {
                $gpioImplementations[] = GpioImplementation::FTDI;
            }
        }

        if ($hasNoTubes) {
            $wantTubes = false;
        }

        if ($hasTubes) {
            $wantTubes = true;
            $tubesProvider = TubesGraphicsProvider::defaultFor(OperatingSystemFamily::detect());
        }

        if (is_string($providerOption) && $providerOption !== '') {
            $provider = TubesGraphicsProvider::tryFrom($providerOption);

            if (is_null($provider)) {
                throw new RuntimeException(sprintf(
                    'Unknown --tubes-provider [%s]. Available: %s',
                    $providerOption,
                    implode(', ', array_map(
                        static fn (TubesGraphicsProvider $case): string => $case->value,
                        TubesGraphicsProvider::cases(),
                    )),
                ));
            }

            $os = OperatingSystemFamily::detect();
            $cudaAvailable = (new CudaToolkitDetector)->isAvailable();

            if (! $provider->isSelectableOn($os, $cudaAvailable)) {
                if ($provider === TubesGraphicsProvider::CUDA) {
                    throw new RuntimeException(
                        'Tubes graphics provider [cuda] requires NVIDIA CUDA Toolkit >= 12 on Linux.'
                    );
                }

                throw new RuntimeException(sprintf(
                    'Tubes graphics provider [%s] is not available on [%s].',
                    $provider->value,
                    $os->value,
                ));
            }

            $wantTubes = true;
            $tubesProvider = $provider;
        }

        if ($hasNoTubesAddons) {
            $wantTubesAddons = false;
            $tubesAddons = [];
        }

        if (is_string($addonsOption)) {
            $wantTubesAddons = true;
            $tubesAddons = $this->parseTubesAddonsCsv($addonsOption);
        }

        if ($wantTubesAddons === true && $wantTubes === false) {
            throw new RuntimeException('Tubes add-ons require Tubes. Pass --tubes (or omit --no-tubes).');
        }

        if (! $input->isInteractive() && is_null($wantGpio)) {
            $wantGpio = false;
        }

        if (! $input->isInteractive() && is_null($wantTubes)) {
            $wantTubes = false;
        }

        if (! $input->isInteractive() && $wantTubes === true && is_null($wantTubesAddons)) {
            $wantTubesAddons = false;
            $tubesAddons = [];
        }

        if ($wantGpio === true && is_array($gpioImplementations)) {
            $os = OperatingSystemFamily::detect();
            $architecture = CpuArchitecture::detect();

            foreach ($gpioImplementations as $implementation) {
                if (! $implementation->isSelectableOn($os, $architecture)) {
                    throw new RuntimeException(
                        $implementation->unavailableReason($os, $architecture)
                            ?? sprintf(
                                'GPIO implementation [%s] is not available on this host.',
                                $implementation->value,
                            ),
                    );
                }
            }
        }

        return [
            'name' => rtrim((string) $input->getArgument('name'), '/\\'),
            'actions' => [],
            'additional_packages' => [],
            'interactive' => $input->isInteractive(),
            'want_gpio' => $wantGpio,
            'gpio_implementations' => $gpioImplementations,
            'gpio_posix_protocols' => $gpioPosixProtocols,
            'gpio_ftdi_protocol' => $gpioFtdiProtocol,
            'want_tubes' => $wantTubes,
            'tubes_provider' => $tubesProvider,
            'want_tubes_addons' => $wantTubesAddons,
            'tubes_addons' => $tubesAddons,
            'cuda_available' => (new CudaToolkitDetector)->isAvailable(),
        ];
    }

    /**
     * @return list<GpioImplementation>
     */
    protected function parseGpioImplementationsCsv(string $csv): array
    {
        $values = array_values(array_filter(array_map(
            static fn (string $value): string => strtolower(trim($value)),
            explode(',', $csv),
        )));

        $implementations = [];

        foreach ($values as $value) {
            $implementation = GpioImplementation::tryFrom($value);

            if (is_null($implementation)) {
                throw new RuntimeException(sprintf(
                    'Unknown GPIO implementation [%s]. Available: %s',
                    $value,
                    implode(', ', array_map(
                        static fn (GpioImplementation $case): string => $case->value,
                        GpioImplementation::cases(),
                    )),
                ));
            }

            $implementations[$implementation->value] = $implementation;
        }

        return array_values($implementations);
    }

    /**
     * @return list<PosixGpioProtocol>
     */
    protected function parsePosixProtocolsCsv(string $csv): array
    {
        $values = array_values(array_filter(array_map(
            static fn (string $value): string => strtolower(trim($value)),
            explode(',', $csv),
        )));

        $protocols = [];

        foreach ($values as $value) {
            $protocol = PosixGpioProtocol::tryFrom($value);

            if (is_null($protocol)) {
                throw new RuntimeException(sprintf(
                    'Unknown POSIX GPIO protocol [%s]. Available: %s',
                    $value,
                    implode(', ', array_map(
                        static fn (PosixGpioProtocol $case): string => $case->value,
                        PosixGpioProtocol::cases(),
                    )),
                ));
            }

            $protocols[$protocol->value] = $protocol;
        }

        return array_values($protocols);
    }

    protected function parseFtdiProtocol(string $value): FtdiProtocolChoice
    {
        $choice = FtdiProtocolChoice::tryFrom(strtolower(trim($value)));

        if (is_null($choice)) {
            throw new RuntimeException(sprintf(
                'Unknown --gpio-ftdi-protocol [%s]. Available: %s',
                $value,
                implode(', ', array_map(
                    static fn (FtdiProtocolChoice $case): string => $case->value,
                    FtdiProtocolChoice::cases(),
                )),
            ));
        }

        return $choice;
    }

    /**
     * @param  list<GpioImplementation>  $implementations
     */
    protected function listHasImplementation(array $implementations, GpioImplementation $needle): bool
    {
        foreach ($implementations as $implementation) {
            if ($implementation === $needle) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<TubesAddonPackage>
     */
    protected function parseTubesAddonsCsv(string $csv): array
    {
        $values = array_values(array_filter(array_map(
            static fn (string $value): string => strtolower(trim($value)),
            explode(',', $csv),
        )));

        $addons = [];

        foreach ($values as $value) {
            $addon = TubesAddonPackage::tryFrom($value);

            if (is_null($addon)) {
                throw new RuntimeException(sprintf(
                    'Unknown Tubes add-on [%s]. Available: %s',
                    $value,
                    implode(', ', array_map(
                        static fn (TubesAddonPackage $case): string => $case->value,
                        TubesAddonPackage::cases(),
                    )),
                ));
            }

            $addons[$addon->value] = $addon;
        }

        return array_values($addons);
    }
}
