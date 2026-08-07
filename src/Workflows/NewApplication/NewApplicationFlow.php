<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Flow;
use ScrapyardIO\Installer\ComposerProjectCreator;
use Symfony\Component\Filesystem\Filesystem;

class NewApplicationFlow
{
    /**
     * @param  callable(string, string): void|null  $outputCallback
     */
    public function __construct(
        private ?Filesystem $filesystem = null,
        private ?ComposerProjectCreator $projectCreator = null,
        private $outputCallback = null,
    ) {
        $this->filesystem ??= new Filesystem;
        $this->projectCreator ??= new ComposerProjectCreator;
    }

    /**
     * @param  array<string, mixed>  $shared
     * @return array<string, mixed>
     */
    public function run(array &$shared): array
    {
        $resolve = new ResolveDirectoryNode($this->filesystem);
        $plan = new PlanCreateProjectNode;
        $execute = new ExecuteActionsNode($this->projectCreator, $this->outputCallback);

        $resolve->next($plan)->next($execute);

        (new Flow($resolve))->run($shared);

        return $shared;
    }
}
