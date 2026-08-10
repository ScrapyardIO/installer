<?php

namespace ScrapyardIO\Installer;

use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;

class TubesConfigWriter
{
    public function __construct(
        private Filesystem $filesystem = new Filesystem,
    ) {}

    /**
     * Publish app config/tubes.php with the selected window driver as the
     * MagicAlias default and canvas-window-demo profile driver.
     */
    public function configure(string $projectDirectory, string $windowDriver): void
    {
        if ($windowDriver === '') {
            throw new RuntimeException('Tubes window driver slug must be non-empty.');
        }

        $configDir = $projectDirectory.DIRECTORY_SEPARATOR.'config';
        $path = $configDir.DIRECTORY_SEPARATOR.'tubes.php';

        if (! $this->filesystem->exists($configDir)) {
            $this->filesystem->mkdir($configDir);
        }

        $contents = $this->buildConfig($windowDriver);
        $this->filesystem->dumpFile($path, $contents);

        if (! str_contains($contents, "'driver' => '{$windowDriver}'")) {
            throw new RuntimeException('Failed to write tubes canvas profile driver.');
        }

        $this->upsertEnvWindowDriver($projectDirectory, $windowDriver);
    }

    protected function buildConfig(string $windowDriver): string
    {
        return <<<PHP
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | MagicAlias default drivers
    |--------------------------------------------------------------------------
    |
    | Written by scrapyard-io/installer for the selected Tubes graphics provider.
    |
    */

    'defaults' => [
        'window' => env('WINDOW_DRIVER', '{$windowDriver}'),
        'framebuffer' => env('FRAMEBUFFER_DRIVER', 'full'),
        'font' => env('FONT_DRIVER', 'classic'),
    ],

    'canvas_profiles' => [

        'windows' => [

            'demo' => [
                'driver' => '{$windowDriver}',
                'title' => 'Tubes Demo',
                'width' => 800,
                'height' => 600,
            ],

            'canvas-window-demo' => [
                'driver' => '{$windowDriver}',
                'title' => 'Tubes Canvas',
                'width' => 800,
                'height' => 600,
            ],

            // BC alias — kept on metal for historical sketch invocations.
            'metal-canvas' => [
                'driver' => 'metal',
                'title' => 'Tubes Canvas',
                'width' => 800,
                'height' => 600,
            ],

        ],

        'panels' => [
        ],

    ],

];

PHP;
    }

    protected function upsertEnvWindowDriver(string $projectDirectory, string $windowDriver): void
    {
        $envPath = $projectDirectory.DIRECTORY_SEPARATOR.'.env';

        if (! $this->filesystem->exists($envPath)) {
            return;
        }

        $env = file_get_contents($envPath);

        if ($env === false) {
            throw new RuntimeException(sprintf('Unable to read [%s].', $envPath));
        }

        $line = 'WINDOW_DRIVER='.$windowDriver;

        if (preg_match('/^WINDOW_DRIVER=.*$/m', $env) === 1) {
            $env = preg_replace('/^WINDOW_DRIVER=.*$/m', $line, $env, 1);
        } else {
            $env = rtrim($env)."\n\n".$line."\n";
        }

        $this->filesystem->dumpFile($envPath, (string) $env);
    }
}
