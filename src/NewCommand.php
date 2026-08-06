<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use ScrapyardIO\Installer\Exceptions\ComposerNotFoundException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;

use function Laravel\Prompts\confirm;

#[AsCommand(
    name: 'new',
    description: 'Create a new ScrapyardIO application',
)]
class NewCommand extends Command
{
    public function __construct(
        private ?ComposerProjectCreator $projectCreator = null,
        private ?Filesystem $filesystem = null,
        private ?WindowedDisplayPrompter $windowedPrompter = null,
        private ?WindowedDisplaySetup $windowedSetup = null,
        private ?GpioPrompter $gpioPrompter = null,
        private ?GpioSetup $gpioSetup = null,
        private ?OptionalPackagesPrompter $optionalPackagesPrompter = null,
        private ?OptionalPackagesSetup $optionalPackagesSetup = null,
        private ?ProcessRunner $processes = null,
    ) {
        parent::__construct();

        $this->projectCreator ??= new ComposerProjectCreator;
        $this->filesystem ??= new Filesystem;
        $this->windowedPrompter ??= new WindowedDisplayPrompter;
        $this->windowedSetup ??= new WindowedDisplaySetup;
        $this->gpioPrompter ??= new GpioPrompter;
        $this->gpioSetup ??= new GpioSetup;
        $this->optionalPackagesPrompter ??= new OptionalPackagesPrompter;
        $this->optionalPackagesSetup ??= new OptionalPackagesSetup;
        $this->processes ??= new ProcessRunner;
    }

    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::REQUIRED, 'The name (or path) of the application')
            ->addOption('sdl3', null, InputOption::VALUE_NONE, 'Install the SDL3 windowed display stack after create-project')
            ->addOption('glfw', null, InputOption::VALUE_NONE, 'Install the GLFW windowed display stack after create-project')
            ->addOption('no-windowed', null, InputOption::VALUE_NONE, 'Skip windowed display prompts and setup')
            ->addOption('gpio', null, InputOption::VALUE_NONE, 'Install the GPIO stack after create-project')
            ->addOption('no-gpio', null, InputOption::VALUE_NONE, 'Skip GPIO prompts and setup')
            ->addOption('extras', null, InputOption::VALUE_REQUIRED, 'Comma-separated optional packages: fonts,waveforms,tubes,lux')
            ->addOption('no-extras', null, InputOption::VALUE_NONE, 'Skip additional ScrapyardIO package prompts');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->getOption('sdl3') && $input->getOption('glfw')) {
            $output->writeln('<error>Choose either --sdl3 or --glfw, not both.</error>');

            return self::FAILURE;
        }

        if ($input->getOption('gpio') && $input->getOption('no-gpio')) {
            $output->writeln('<error>Choose either --gpio or --no-gpio, not both.</error>');

            return self::FAILURE;
        }

        $name = rtrim((string) $input->getArgument('name'), '/\\');
        $directory = $this->getInstallationDirectory($name);

        try {
            $this->verifyApplicationDoesntExist($directory);
        } catch (RuntimeException $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::FAILURE;
        }

        try {
            $backend = $this->windowedPrompter->choose($input);
            $gpio = $this->gpioPrompter->choose($input);
            $extras = $this->optionalPackagesPrompter->choose($input);
        } catch (RuntimeException $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::FAILURE;
        }

        if (! is_null($backend)) {
            $output->writeln(sprintf('Windowed display backend: <info>%s</info>', $backend->label()));
        }

        if (! is_null($gpio)) {
            $output->writeln(sprintf('GPIO transport: <info>%s</info>', $gpio->transport->label()));
        }

        if ($extras !== []) {
            $labels = array_map(static fn ($package): string => $package->label(), $extras);
            $output->writeln(sprintf('Additional packages: <info>%s</info>', implode(', ', $labels)));
        }

        $output->writeln(sprintf('Creating a new ScrapyardIO application in <info>%s</info>', $directory));

        try {
            $exitCode = $this->projectCreator->create(
                $directory,
                function (string $type, string $buffer) use ($output): void {
                    $output->write($buffer);
                },
            );
        } catch (ComposerNotFoundException $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::FAILURE;
        }

        if ($exitCode !== self::SUCCESS) {
            $output->writeln('<error>Composer create-project failed. See the output above for details.</error>');

            return $exitCode;
        }

        $projectDirectory = $directory === '.' ? (getcwd() ?: '.') : $directory;

        try {
            if (! is_null($backend)) {
                $this->windowedSetup->setup(
                    $projectDirectory,
                    $backend,
                    $output,
                    $input->isInteractive(),
                );
            }

            if (! is_null($gpio)) {
                $this->gpioSetup->setup(
                    $projectDirectory,
                    $gpio,
                    $output,
                    $input->isInteractive(),
                );
            }

            $this->optionalPackagesSetup->setup($projectDirectory, $extras, $output);
        } catch (RuntimeException $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return self::FAILURE;
        }

        $output->writeln(sprintf('<info>Application ready in %s</info>', $directory));

        $this->offerWelcomeSketch($projectDirectory, $input, $output);

        return self::SUCCESS;
    }

    protected function offerWelcomeSketch(string $projectDirectory, InputInterface $input, OutputInterface $output): void
    {
        if (! $input->isInteractive()) {
            return;
        }

        if (! confirm('Would you like to run the welcome sketch now?', default: true)) {
            return;
        }

        $workshop = $projectDirectory.DIRECTORY_SEPARATOR.'workshop';

        if (! is_file($workshop)) {
            $output->writeln('<error>Could not find workshop in the new application.</error>');

            return;
        }

        $output->writeln('Running welcome sketch...');

        $exitCode = $this->processes->run(
            [PHP_BINARY, $workshop, 'sketch', 'welcome'],
            $projectDirectory,
            static function (string $type, string $buffer) use ($output): void {
                $output->write($buffer);
            },
        );

        if ($exitCode !== 0) {
            $output->writeln('<error>Welcome sketch exited with an error.</error>');
        }
    }

    public function getInstallationDirectory(string $name): string
    {
        if ($name === '.') {
            return '.';
        }

        if ($this->filesystem->isAbsolutePath($name)) {
            return $name;
        }

        $cwd = getcwd();

        if ($cwd === false) {
            return $name;
        }

        return $cwd.DIRECTORY_SEPARATOR.$name;
    }

    protected function verifyApplicationDoesntExist(string $directory): void
    {
        if ($directory === '.') {
            $cwd = getcwd();

            if ($cwd === false) {
                throw new RuntimeException('Unable to determine the current working directory.');
            }

            $entries = array_values(array_diff(scandir($cwd) ?: [], ['.', '..']));

            if ($entries !== []) {
                throw new RuntimeException(
                    'Application already exists at [.]. Choose a different name or use an empty directory.'
                );
            }

            return;
        }

        if ($this->filesystem->exists($directory)) {
            throw new RuntimeException(sprintf(
                'Application already exists at [%s]. Choose a different name or remove the existing directory.',
                $directory,
            ));
        }
    }
}
