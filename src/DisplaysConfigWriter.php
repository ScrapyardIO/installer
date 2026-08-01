<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use ScrapyardIO\Installer\Enums\WindowedDisplayBackend;
use Symfony\Component\Filesystem\Filesystem;

class DisplaysConfigWriter
{
    public function __construct(
        private Filesystem $filesystem = new Filesystem,
    ) {}

    public function configure(string $projectDirectory, WindowedDisplayBackend $backend): void
    {
        $path = $projectDirectory.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'displays.php';

        if (! $this->filesystem->exists($path)) {
            throw new RuntimeException(sprintf('Missing configuration file [%s].', $path));
        }

        $keys = $backend->mainDisplayKeys();
        $entry = rtrim($backend->windowedEntrySnippet());
        $driver = $keys['driver'];

        $contents = <<<PHP
<?php

return [
    'main' => [
        'type' => 'windowed',
        'driver' => '{$keys['driver']}',
        'renderer' => '{$keys['renderer']}',
        'buffer' => '{$keys['buffer']}',
    ],
    'windowed' => [
{$entry}
    ],
];

PHP;

        $this->filesystem->dumpFile($path, $contents);

        if (! str_contains($contents, "'driver' => '{$driver}'")) {
            throw new RuntimeException('Failed to write windowed display configuration.');
        }
    }
}
