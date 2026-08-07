<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;

class ResolveDirectoryNode extends Node
{
    public function __construct(
        private Filesystem $filesystem = new Filesystem,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return $shared['name'] ?? null;
    }

    public function exec(mixed $prep_res): mixed
    {
        if (! is_string($prep_res) || $prep_res === '') {
            throw new RuntimeException('Application name is required.');
        }

        $name = rtrim($prep_res, '/\\');
        $directory = $this->resolveDirectory($name);
        $this->verifyApplicationDoesntExist($directory);

        return $directory;
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared['directory'] = $exec_res;
        $shared['actions'] ??= [];

        return 'default';
    }

    public function resolveDirectory(string $name): string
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

    public function verifyApplicationDoesntExist(string $directory): void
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
