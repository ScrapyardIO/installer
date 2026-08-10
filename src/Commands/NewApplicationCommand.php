<?php

namespace ScrapyardIO\Installer\Commands;

use RuntimeException;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\CudaToolkitDetector;
use ScrapyardIO\Installer\Enums\OperatingSystemFamily;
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
        $wantTubes = null;
        $tubesProvider = null;
        $wantTubesAddons = null;
        $tubesAddons = null;

        $hasTubes = (bool) $input->getOption('tubes');
        $hasNoTubes = (bool) $input->getOption('no-tubes');
        $providerOption = $input->getOption('tubes-provider');
        $hasNoTubesAddons = (bool) $input->getOption('no-tubes-addons');
        $addonsOption = $input->getOption('tubes-addons');

        if ($hasTubes && $hasNoTubes) {
            throw new RuntimeException('Options --tubes and --no-tubes cannot be combined.');
        }

        if ($hasNoTubesAddons && is_string($addonsOption) && $addonsOption !== '') {
            throw new RuntimeException('Options --tubes-addons and --no-tubes-addons cannot be combined.');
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

        if (! $input->isInteractive() && is_null($wantTubes)) {
            $wantTubes = false;
        }

        if (! $input->isInteractive() && $wantTubes === true && is_null($wantTubesAddons)) {
            $wantTubesAddons = false;
            $tubesAddons = [];
        }

        return [
            'name' => rtrim((string) $input->getArgument('name'), '/\\'),
            'actions' => [],
            'additional_packages' => [],
            'interactive' => $input->isInteractive(),
            'want_tubes' => $wantTubes,
            'tubes_provider' => $tubesProvider,
            'want_tubes_addons' => $wantTubesAddons,
            'tubes_addons' => $tubesAddons,
            'cuda_available' => (new CudaToolkitDetector)->isAvailable(),
        ];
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
