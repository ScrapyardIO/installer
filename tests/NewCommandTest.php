<?php

namespace ScrapyardIO\Installer\Tests;

use PHPUnit\Framework\TestCase;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\Enums\SkeletonPackage;
use ScrapyardIO\Installer\Enums\WindowedDisplayBackend;
use ScrapyardIO\Installer\NewCommand;
use ScrapyardIO\Installer\WindowedDisplaySetup;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class NewCommandTest extends TestCase
{
    public function test_executable_registers_the_new_command(): void
    {
        $bin = realpath(__DIR__.'/../bin/scrapyard-io');

        $this->assertNotFalse($bin);
        $this->assertFileExists($bin);

        $process = new Process([PHP_BINARY, $bin, 'list', '--format=json']);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());

        $payload = json_decode($process->getOutput(), true);

        $this->assertIsArray($payload);
        $this->assertSame('ScrapyardIO Installer', $payload['application']['name']);

        $newCommands = array_values(array_filter(
            $payload['commands'] ?? [],
            static fn (array $command): bool => ($command['name'] ?? null) === 'new',
        ));

        $this->assertCount(1, $newCommands);
        $this->assertSame('Create a new ScrapyardIO application', $newCommands[0]['description']);
    }

    public function test_create_project_uses_exact_package_and_arguments(): void
    {
        $creator = new ComposerProjectCreator;

        $this->assertSame(
            [
                '/usr/local/bin/composer',
                'create-project',
                SkeletonPackage::SCRAPYARD_IO->value,
                '/tmp/some-app',
                '--remove-vcs',
                '--prefer-dist',
            ],
            $creator->buildCreateProjectCommand('/usr/local/bin/composer', '/tmp/some-app'),
        );

        $this->assertSame('scrapyard-io/scrapyard-io', SkeletonPackage::SCRAPYARD_IO->value);
    }

    public function test_it_normalizes_relative_absolute_trailing_separator_and_dot_paths(): void
    {
        $command = new NewCommand;

        $absolutePath = DIRECTORY_SEPARATOR === '\\' ? 'C:\\tmp\\my-app' : '/tmp/my-app';
        $this->assertSame($absolutePath, $command->getInstallationDirectory($absolutePath));

        $relativePath = 'my-app';
        $this->assertSame(getcwd().DIRECTORY_SEPARATOR.$relativePath, $command->getInstallationDirectory($relativePath));

        $this->assertSame('.', $command->getInstallationDirectory('.'));

        $finder = $this->createMock(ExecutableFinder::class);
        $finder->method('find')->with('composer')->willReturn('/usr/bin/composer');

        $seenDirectory = null;
        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command) use (&$seenDirectory): Process {
                $seenDirectory = $command[3] ?? null;

                return new Process([PHP_BINARY, '-r', 'exit(0);']);
            },
        );

        $trailingName = 'nested/app/';
        $tester = $this->commandTester($creator);
        $status = $tester->execute(['name' => $trailingName], ['interactive' => false]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame(
            getcwd().DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'app',
            $seenDirectory,
        );
    }

    public function test_it_rejects_an_existing_target_before_running_composer(): void
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'scrapyard-installer-exists-'.bin2hex(random_bytes(4));
        mkdir($directory);

        $calls = 0;
        $creator = new ComposerProjectCreator(
            processFactory: function () use (&$calls): Process {
                $calls++;

                return new Process(['php', '-r', 'echo "should-not-run";']);
            },
        );

        $tester = $this->commandTester($creator);
        $status = $tester->execute(['name' => $directory], ['interactive' => false]);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertSame(0, $calls);
        $this->assertStringContainsString('Application already exists', $tester->getDisplay());

        rmdir($directory);
    }

    public function test_it_reports_missing_composer_with_an_actionable_error(): void
    {
        $finder = $this->createMock(ExecutableFinder::class);
        $finder->method('find')->with('composer')->willReturn(null);

        $tester = $this->commandTester(new ComposerProjectCreator($finder));
        $name = 'missing-composer-'.bin2hex(random_bytes(4));
        $status = $tester->execute(['name' => $name], ['interactive' => false]);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertStringContainsString('Composer could not be found', $tester->getDisplay());
        $this->assertStringContainsString('https://getcomposer.org/download/', $tester->getDisplay());
        $this->assertDirectoryDoesNotExist(getcwd().DIRECTORY_SEPARATOR.$name);
    }

    public function test_it_propagates_composer_process_failures(): void
    {
        $finder = $this->createMock(ExecutableFinder::class);
        $finder->method('find')->with('composer')->willReturn('/usr/bin/composer');

        $creator = new ComposerProjectCreator(
            $finder,
            static function (array $command): Process {
                return new Process([PHP_BINARY, '-r', 'fwrite(STDERR, "create-project failed\n"); exit(17);']);
            },
        );

        $tester = $this->commandTester($creator);
        $name = 'failed-create-'.bin2hex(random_bytes(4));
        $status = $tester->execute(['name' => $name], ['interactive' => false]);

        $this->assertSame(17, $status);
        $this->assertStringContainsString('create-project failed', $tester->getDisplay());
        $this->assertStringContainsString('Composer create-project failed', $tester->getDisplay());
    }

    public function test_it_runs_create_project_through_the_injectable_creator_on_success(): void
    {
        $finder = $this->createMock(ExecutableFinder::class);
        $finder->method('find')->with('composer')->willReturn('/usr/bin/composer');

        $seenCommand = null;

        $creator = new ComposerProjectCreator(
            $finder,
            function (array $command) use (&$seenCommand): Process {
                $seenCommand = $command;

                return new Process([PHP_BINARY, '-r', 'echo "installed\n"; exit(0);']);
            },
        );

        $tester = $this->commandTester($creator);
        $name = 'success-create-'.bin2hex(random_bytes(4));
        $directory = getcwd().DIRECTORY_SEPARATOR.$name;
        $status = $tester->execute(['name' => $name], ['interactive' => false]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame(
            [
                '/usr/bin/composer',
                'create-project',
                'scrapyard-io/scrapyard-io',
                $directory,
                '--remove-vcs',
                '--prefer-dist',
            ],
            $seenCommand,
        );
        $this->assertStringContainsString('Application ready', $tester->getDisplay());
    }

    public function test_it_rejects_sdl3_and_glfw_together(): void
    {
        $tester = $this->commandTester(new ComposerProjectCreator);
        $status = $tester->execute([
            'name' => 'both-backends-'.bin2hex(random_bytes(4)),
            '--sdl3' => true,
            '--glfw' => true,
        ], ['interactive' => false]);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertStringContainsString('Choose either --sdl3 or --glfw', $tester->getDisplay());
    }

    public function test_it_runs_windowed_setup_after_successful_create_project(): void
    {
        $finder = $this->createMock(ExecutableFinder::class);
        $finder->method('find')->with('composer')->willReturn('/usr/bin/composer');

        $order = [];

        $creator = new ComposerProjectCreator(
            $finder,
            function () use (&$order): Process {
                $order[] = 'create';

                return new Process([PHP_BINARY, '-r', 'exit(0);']);
            },
        );

        $setup = $this->createMock(WindowedDisplaySetup::class);
        $setup->expects($this->once())
            ->method('setup')
            ->with(
                $this->stringContains('windowed-create-'),
                WindowedDisplayBackend::SDL3,
                $this->isInstanceOf(OutputInterface::class),
                false,
            )
            ->willReturnCallback(function () use (&$order): void {
                $order[] = 'setup';
            });

        $tester = $this->commandTester($creator, $setup);
        $status = $tester->execute([
            'name' => 'windowed-create-'.bin2hex(random_bytes(4)),
            '--sdl3' => true,
        ], ['interactive' => false]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame(['create', 'setup'], $order);
    }

    private function commandTester(
        ComposerProjectCreator $creator,
        ?WindowedDisplaySetup $windowedSetup = null,
    ): CommandTester {
        $application = new Application('ScrapyardIO Installer', '0.6.0');
        $command = new NewCommand($creator, null, null, $windowedSetup);

        if (method_exists($application, 'addCommand')) {
            $application->addCommand($command);
        } else {
            $application->add($command);
        }

        return new CommandTester($application->find('new'));
    }
}
