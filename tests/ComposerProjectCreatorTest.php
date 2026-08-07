<?php

namespace ScrapyardIO\Installer\Tests;

use PHPUnit\Framework\TestCase;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\Enums\SkeletonPackage;
use Symfony\Component\Process\ExecutableFinder;

class ComposerProjectCreatorTest extends TestCase
{
    public function test_build_create_project_command_pins_skeleton_constraint(): void
    {
        $creator = new ComposerProjectCreator(new ExecutableFinder);

        $command = $creator->buildCreateProjectCommand('/usr/bin/composer', '/tmp/demo-app');

        $this->assertSame([
            '/usr/bin/composer',
            'create-project',
            SkeletonPackage::SCRAPYARD_IO->value,
            '/tmp/demo-app',
            '--remove-vcs',
            '--prefer-dist',
        ], $command);

        $this->assertSame('scrapyard-io/scrapyard-io:^0.7.0', SkeletonPackage::SCRAPYARD_IO->value);
    }
}
