<?php

namespace ScrapyardIO\Installer\Tests;

use PHPUnit\Framework\TestCase;
use ScrapyardIO\Installer\Enums\InstallerPackage;
use ScrapyardIO\Installer\ProcessRunner;
use ScrapyardIO\Installer\ReleaseChannel\PackagistReleaseWatcher;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Process\Process;

class PackagistReleaseWatcherTest extends TestCase
{
    private string $cacheDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheDir = sys_get_temp_dir().'/scrapyard-installer-watcher-'.uniqid('', true);
        mkdir($this->cacheDir, 0777, true);
        putenv(InstallerPackage::NO_UPDATE_CHECK_ENV->value);
    }

    protected function tearDown(): void
    {
        putenv(InstallerPackage::NO_UPDATE_CHECK_ENV->value);
        foreach (glob($this->cacheDir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->cacheDir);
        parent::tearDown();
    }

    public function test_skips_when_env_opt_out_set(): void
    {
        putenv(InstallerPackage::NO_UPDATE_CHECK_ENV->value.'=1');
        $httpCalls = 0;

        $watcher = $this->watcher(
            httpClient: function () use (&$httpCalls) {
                $httpCalls++;

                return false;
            },
            installedVersion: '0.7.0',
        );

        $watcher->maybeOfferUpdate($this->interactiveInput(), new BufferedOutput, ['scrapyard-io', 'new']);

        $this->assertSame(0, $httpCalls);
    }

    public function test_skips_when_non_interactive(): void
    {
        $httpCalls = 0;
        $watcher = $this->watcher(
            httpClient: function () use (&$httpCalls) {
                $httpCalls++;

                return false;
            },
            installedVersion: '0.7.0',
        );

        $input = new ArrayInput([]);
        $input->setInteractive(false);

        $watcher->maybeOfferUpdate($input, new BufferedOutput, ['scrapyard-io', 'new']);

        $this->assertSame(0, $httpCalls);
    }

    public function test_skips_dev_installed_version(): void
    {
        $httpCalls = 0;
        $watcher = $this->watcher(
            httpClient: function () use (&$httpCalls) {
                $httpCalls++;

                return false;
            },
            installedVersion: '0.7.0-dev',
        );

        $watcher->maybeOfferUpdate($this->interactiveInput(), new BufferedOutput, ['scrapyard-io', 'new']);

        $this->assertSame(0, $httpCalls);
    }

    public function test_skips_completion_command(): void
    {
        $httpCalls = 0;
        $watcher = $this->watcher(
            httpClient: function () use (&$httpCalls) {
                $httpCalls++;

                return false;
            },
            installedVersion: '0.7.0',
        );

        $watcher->maybeOfferUpdate(
            $this->interactiveInput(),
            new BufferedOutput,
            ['scrapyard-io', 'completion', 'bash'],
        );

        $this->assertSame(0, $httpCalls);
    }

    public function test_uses_fresh_cache_without_http(): void
    {
        $bodyPath = $this->cacheDir.'/'.InstallerPackage::CACHE_BODY_FILENAME->value;
        file_put_contents($bodyPath, $this->packagistJson('0.7.1'));
        touch($bodyPath, time());

        $httpCalls = 0;
        $confirmed = false;
        $watcher = $this->watcher(
            httpClient: function () use (&$httpCalls) {
                $httpCalls++;

                return false;
            },
            confirm: function () use (&$confirmed) {
                $confirmed = true;

                return false;
            },
            installedVersion: '0.7.0',
            clock: static fn (): int => time(),
        );

        $output = new BufferedOutput;
        $watcher->maybeOfferUpdate($this->interactiveInput(), $output, ['scrapyard-io', 'new']);
        $text = $output->fetch();

        $this->assertSame(0, $httpCalls);
        $this->assertTrue($confirmed);
        $this->assertStringContainsString('0.7.0', $text);
        $this->assertStringContainsString('0.7.1', $text);
    }

    public function test_up_to_date_does_not_prompt(): void
    {
        $confirmed = false;
        $watcher = $this->watcher(
            httpClient: fn () => [
                'status' => 200,
                'headers' => "HTTP/1.1 200 OK\r\nLast-Modified: Mon, 10 Aug 2026 00:00:00 GMT\r\n\r\n",
                'body' => $this->packagistJson('0.7.0'),
            ],
            confirm: function () use (&$confirmed) {
                $confirmed = true;

                return false;
            },
            installedVersion: '0.7.0',
        );

        $watcher->maybeOfferUpdate($this->interactiveInput(), new BufferedOutput, ['scrapyard-io', 'new']);

        $this->assertFalse($confirmed);
    }

    public function test_network_failure_is_silent(): void
    {
        $confirmed = false;
        $watcher = $this->watcher(
            httpClient: static fn () => false,
            confirm: function () use (&$confirmed) {
                $confirmed = true;

                return false;
            },
            installedVersion: '0.7.0',
        );

        $output = new BufferedOutput;
        $watcher->maybeOfferUpdate($this->interactiveInput(), $output, ['scrapyard-io', 'new']);

        $this->assertFalse($confirmed);
        $this->assertSame('', $output->fetch());
    }

    public function test_http_304_reuses_cache_and_touches_mtime(): void
    {
        $bodyPath = $this->cacheDir.'/'.InstallerPackage::CACHE_BODY_FILENAME->value;
        $lastModifiedPath = $this->cacheDir.'/'.InstallerPackage::CACHE_LAST_MODIFIED_FILENAME->value;
        file_put_contents($bodyPath, $this->packagistJson('0.8.0'));
        file_put_contents($lastModifiedPath, 'Mon, 01 Jan 2026 00:00:00 GMT');
        touch($bodyPath, time() - 100_000);

        $confirmed = false;
        $watcher = $this->watcher(
            httpClient: static fn () => [
                'status' => 304,
                'headers' => "HTTP/1.1 304 Not Modified\r\nLast-Modified: Mon, 01 Jan 2026 00:00:00 GMT\r\n\r\n",
                'body' => '',
            ],
            confirm: function () use (&$confirmed) {
                $confirmed = true;

                return false;
            },
            installedVersion: '0.7.0',
            clock: static fn (): int => time(),
        );

        $watcher->maybeOfferUpdate($this->interactiveInput(), new BufferedOutput, ['scrapyard-io', 'list']);

        $this->assertTrue($confirmed);
        $this->assertGreaterThan(time() - 5, filemtime($bodyPath));
    }

    public function test_confirm_yes_updates_and_reexecs(): void
    {
        $reExecCommands = [];
        $composerCommands = [];
        $terminated = null;

        $processRunner = new ProcessRunner(
            function (array $command, ?string $cwd = null) use (&$composerCommands): Process {
                $composerCommands[] = $command;

                return new Process(
                    [PHP_BINARY, '-r', 'exit(0);'],
                    $cwd,
                );
            },
        );

        $watcher = new PackagistReleaseWatcher(
            processRunner: $processRunner,
            httpClient: fn () => [
                'status' => 200,
                'headers' => "HTTP/1.1 200 OK\r\nLast-Modified: Mon, 10 Aug 2026 00:00:00 GMT\r\n\r\n",
                'body' => $this->packagistJson('0.7.5'),
            ],
            clock: static fn (): int => time(),
            cacheDirectory: $this->cacheDir,
            confirm: static fn (): bool => true,
            installedVersionResolver: static fn (): string => '0.7.0',
            reExec: function (array $command) use (&$reExecCommands): int {
                $reExecCommands[] = $command;

                return 42;
            },
            terminate: function (int $code) use (&$terminated): void {
                $terminated = $code;
            },
            composerFinder: static fn (): ?string => '/usr/bin/composer',
            binaryFinder: static fn (): ?string => '/usr/local/bin/scrapyard-io',
        );

        $watcher->maybeOfferUpdate(
            $this->interactiveInput(),
            new BufferedOutput,
            ['scrapyard-io', 'new', 'demo'],
        );

        $this->assertSame(42, $terminated);
        $this->assertSame([
            [
                '/usr/bin/composer',
                'global',
                'require',
                InstallerPackage::COMPOSER->value.':^0.7.5',
                '--with-all-dependencies',
                '--no-interaction',
            ],
        ], $composerCommands);
        $this->assertSame([
            ['/usr/local/bin/scrapyard-io', 'new', 'demo'],
        ], $reExecCommands);
    }

    public function test_fallback_version_used_when_resolver_empty(): void
    {
        $confirmed = false;
        $watcher = $this->watcher(
            httpClient: fn () => [
                'status' => 200,
                'headers' => "HTTP/1.1 200 OK\r\n\r\n",
                'body' => $this->packagistJson('0.7.2'),
            ],
            confirm: function () use (&$confirmed) {
                $confirmed = true;

                return false;
            },
            installedVersion: '',
        );

        $watcher->maybeOfferUpdate(
            $this->interactiveInput(),
            new BufferedOutput,
            ['scrapyard-io'],
            '0.7.0',
        );

        $this->assertTrue($confirmed);
    }

    /**
     * @param  callable(string, list<string>): (array{status: int, headers: string, body: string}|false)|null  $httpClient
     * @param  callable(string): bool|null  $confirm
     * @param  callable(): int|null  $clock
     */
    private function watcher(
        $httpClient = null,
        $confirm = null,
        string $installedVersion = '0.7.0',
        $clock = null,
    ): PackagistReleaseWatcher {
        return new PackagistReleaseWatcher(
            processRunner: new ProcessRunner,
            httpClient: $httpClient,
            clock: $clock ?? static fn (): int => time(),
            cacheDirectory: $this->cacheDir,
            confirm: $confirm ?? static fn (): bool => false,
            installedVersionResolver: static fn (): string => $installedVersion,
            reExec: static fn (): int => 0,
            terminate: static function (): void {},
            composerFinder: static fn (): ?string => '/usr/bin/composer',
            binaryFinder: static fn (): ?string => '/usr/local/bin/scrapyard-io',
        );
    }

    private function interactiveInput(): ArrayInput
    {
        $input = new ArrayInput([]);
        $input->setInteractive(true);

        return $input;
    }

    private function packagistJson(string $version): string
    {
        $package = InstallerPackage::COMPOSER->value;

        return json_encode([
            'packages' => [
                $package => [
                    ['version' => $version],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
    }
}
