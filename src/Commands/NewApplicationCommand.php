<?php

namespace ScrapyardIO\Installer\Commands;

use RuntimeException;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\Exceptions\ComposerNotFoundException;
use ScrapyardIO\Installer\Workflows\NewApplication\NewApplicationFlow;
use ScrapyardIO\Installer\Workflows\NewApplication\ResolveDirectoryNode;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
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
        $this->addArgument('name', InputArgument::REQUIRED, 'The name (or path) of the application');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $name = rtrim((string) $input->getArgument('name'), '/\\');
        $resolver = new ResolveDirectoryNode($this->filesystem);
        $directory = $resolver->resolveDirectory($name);

        $output->writeln(sprintf('Creating a new ScrapyardIO application in <info>%s</info>', $directory));

        $shared = [
            'name' => $name,
            'actions' => [],
        ];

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
}
