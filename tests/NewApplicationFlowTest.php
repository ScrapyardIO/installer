<?php

namespace ScrapyardIO\Installer\Tests;

use PHPUnit\Framework\TestCase;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\Enums\InstallActionType;
use ScrapyardIO\Installer\Enums\SkeletonPackage;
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
            },
        );

        $cwd = getcwd();
        chdir($tmp);

        try {
            $shared = [
                'name' => $targetName,
                'actions' => [],
            ];

            (new NewApplicationFlow(new Filesystem, $creator))->run($shared);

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

            $shared = ['name' => 'taken', 'actions' => []];
            (new NewApplicationFlow)->run($shared);
        } finally {
            chdir($cwd ?: __DIR__);
            @rmdir($existing);
            @rmdir($tmp);
        }
    }
}
