<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Flow;
use ScrapyardIO\Installer\ComposerPackageInstaller;
use ScrapyardIO\Installer\ComposerProjectCreator;
use ScrapyardIO\Installer\CudaToolkitDetector;
use ScrapyardIO\Installer\DarwinHostEnvironment;
use ScrapyardIO\Installer\Enums\TubesGraphicsProvider;
use ScrapyardIO\Installer\HerdExtensionInstaller;
use ScrapyardIO\Installer\LinuxHostEnvironment;
use ScrapyardIO\Installer\NativeDependencyInstaller;
use ScrapyardIO\Installer\PieExtensionInstaller;
use ScrapyardIO\Installer\ProcessRunner;
use ScrapyardIO\Installer\TubesConfigWriter;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\ExecutableFinder;

class NewApplicationFlow
{
    /**
     * @param  callable(string, string): void|null  $outputCallback
     * @param  callable(): bool|null  $tubesConfirmCallback
     * @param  callable(array<string, string>, \ScrapyardIO\Installer\Enums\OperatingSystemFamily, bool): string|null  $tubesProviderSelectCallback
     * @param  callable(string): bool|null  $extensionLoadedCallback
     * @param  callable(): bool|null  $tubesAddonsConfirmCallback
     * @param  callable(array<string, string>): list<string>|null  $tubesAddonsSelectCallback
     * @param  callable(): bool|null  $gpioConfirmCallback
     * @param  callable(array<string, string>, \ScrapyardIO\Installer\Enums\OperatingSystemFamily, \ScrapyardIO\Installer\Enums\CpuArchitecture): list<string>|null  $gpioImplementationsSelectCallback
     * @param  callable(array<string, string>): list<string>|null  $gpioPosixProtocolsSelectCallback
     * @param  callable(array<string, string>): string|null  $gpioFtdiProtocolSelectCallback
     */
    public function __construct(
        private ?Filesystem $filesystem = null,
        private ?ComposerProjectCreator $projectCreator = null,
        private $outputCallback = null,
        private $tubesConfirmCallback = null,
        private $tubesProviderSelectCallback = null,
        private $extensionLoadedCallback = null,
        private ?ProcessRunner $processRunner = null,
        private ?ExecutableFinder $executableFinder = null,
        private ?NativeDependencyInstaller $nativeDependencies = null,
        private $tubesAddonsConfirmCallback = null,
        private $tubesAddonsSelectCallback = null,
        private ?DarwinHostEnvironment $darwinHost = null,
        private ?HerdExtensionInstaller $herdExtensions = null,
        private ?LinuxHostEnvironment $linuxHost = null,
        private ?CudaToolkitDetector $cudaToolkitDetector = null,
        private $gpioConfirmCallback = null,
        private $gpioImplementationsSelectCallback = null,
        private $gpioPosixProtocolsSelectCallback = null,
        private $gpioFtdiProtocolSelectCallback = null,
    ) {
        $this->filesystem ??= new Filesystem;
        $this->projectCreator ??= new ComposerProjectCreator;
        $this->processRunner ??= new ProcessRunner;
        $this->executableFinder ??= new ExecutableFinder;
        $this->cudaToolkitDetector ??= new CudaToolkitDetector;
    }

    /**
     * @param  array<string, mixed>  $shared
     * @return array<string, mixed>
     */
    public function run(array &$shared): array
    {
        $shared['actions'] ??= [];
        $shared['additional_packages'] ??= [];
        $shared['interactive'] ??= true;
        $shared['uses_herd'] ??= false;

        $native = $this->nativeDependencies ?? new NativeDependencyInstaller(
            $this->processRunner,
            $this->executableFinder,
            PHP_OS_FAMILY,
            $this->outputCallback,
        );

        $darwinHost = $this->darwinHost ?? new DarwinHostEnvironment(
            $this->processRunner,
            $this->executableFinder,
            $this->outputCallback,
        );
        $linuxHost = $this->linuxHost ?? new LinuxHostEnvironment(
            null,
            $this->executableFinder,
            $this->processRunner,
            $this->outputCallback,
        );

        $resolve = new ResolveDirectoryNode($this->filesystem);
        $detectOs = new DetectOsNode;
        $ensureDarwinHost = new EnsureDarwinHostToolsNode($darwinHost);
        $ensureLinuxHost = new EnsureLinuxHostToolsNode($linuxHost);
        $promptGpio = new PromptIntegratedCircuitsNode($this->gpioConfirmCallback);
        $selectGpioImplementations = new SelectGpioImplementationsNode($this->gpioImplementationsSelectCallback);
        $ensurePosi = new EnsurePosiExtensionNode($this->extensionLoadedCallback);
        $selectPosixProtocols = new SelectPosixGpioProtocolsNode($this->gpioPosixProtocolsSelectCallback);
        $ensureFtdi = new EnsureFtdiExtensionNode($this->extensionLoadedCallback);
        $selectFtdiProtocol = new SelectFtdiProtocolNode($this->gpioFtdiProtocolSelectCallback);
        $queueGpio = new QueueGpioPackagesNode;
        $detectCuda = new DetectCudaToolkitNode($this->cudaToolkitDetector);
        $promptTubes = new PromptTubesPackageNode($this->tubesConfirmCallback);
        $promptProvider = new PromptTubesProviderNode($this->tubesProviderSelectCallback);
        $ensureMetal = new EnsureMetalExtensionNode($this->extensionLoadedCallback);
        $ensureSdl3Library = new EnsureSdl3LibraryNode($native);
        $ensureSdl3Extension = new EnsureSdl3ExtensionNode($this->extensionLoadedCallback);
        $ensureOpenGlLibrary = new EnsureOpenGlLibraryNode($native);
        $ensureOpenGlGlfwLibrary = new EnsureGlfwLibraryNode($native);
        $ensureOpenGlExtension = new EnsureOpenGlExtensionNode($this->extensionLoadedCallback);
        $ensureOpenGlGlfwExtension = new EnsureGlfwExtensionNode($this->extensionLoadedCallback);
        $ensureVulkanLibrary = new EnsureVulkanLibraryNode($native);
        $ensureVulkanGlfwLibrary = new EnsureGlfwLibraryNode($native);
        $ensureVulkanExtension = new EnsureVulkanExtensionNode($this->extensionLoadedCallback);
        $ensureVulkanGlfwExtension = new EnsureGlfwExtensionNode($this->extensionLoadedCallback);
        $ensureCudaGlfwLibrary = new EnsureGlfwLibraryNode($native);
        $ensureCudaExtension = new EnsureCudaExtensionNode($this->extensionLoadedCallback);
        $ensureCudaGlfwExtension = new EnsureGlfwExtensionNode($this->extensionLoadedCallback);
        $queuePackages = new QueueTubesPackagesNode;
        $promptAddons = new PromptTubesAddonsNode($this->tubesAddonsConfirmCallback);
        $selectAddons = new SelectTubesAddonsNode($this->tubesAddonsSelectCallback);
        $plan = new PlanCreateProjectNode;
        $planPackages = new PlanAdditionalPackagesNode;
        $planTubesDefaults = new PlanConfigureTubesDefaultsNode;

        $pie = new PieExtensionInstaller(
            $this->processRunner,
            $this->executableFinder,
            $this->outputCallback,
        );
        $herdExtensions = $this->herdExtensions ?? new HerdExtensionInstaller(
            $this->processRunner,
            $this->executableFinder,
            $this->outputCallback,
        );
        $composerPackages = new ComposerPackageInstaller(
            $this->processRunner,
            $this->projectCreator,
            $this->outputCallback,
        );
        $execute = new ExecuteActionsNode(
            $this->projectCreator,
            $pie,
            $composerPackages,
            $native,
            new TubesConfigWriter($this->filesystem),
            $this->outputCallback,
            $herdExtensions,
        );

        $resolve->next($detectOs)->next($ensureDarwinHost)->next($ensureLinuxHost)->next($promptGpio);

        $promptGpio->on('skip')->next($detectCuda);
        $promptGpio->on('configure')
            ->next($selectGpioImplementations)
            ->next($ensurePosi)
            ->next($selectPosixProtocols)
            ->next($ensureFtdi)
            ->next($selectFtdiProtocol)
            ->next($queueGpio)
            ->next($detectCuda);

        $detectCuda->next($promptTubes);

        $promptTubes->on('skip')->next($plan);
        $promptTubes->on('configure')->next($promptProvider);

        $promptProvider->on(TubesGraphicsProvider::METAL->value)->next($ensureMetal);
        $promptProvider->on(TubesGraphicsProvider::SDL3->value)->next($ensureSdl3Library);
        $promptProvider->on(TubesGraphicsProvider::OPEN_GL->value)->next($ensureOpenGlLibrary);
        $promptProvider->on(TubesGraphicsProvider::VULKAN->value)->next($ensureVulkanLibrary);
        $promptProvider->on(TubesGraphicsProvider::CUDA->value)->next($ensureCudaGlfwLibrary);

        $ensureMetal->next($queuePackages);
        $ensureSdl3Library
            ->next($ensureSdl3Extension)
            ->next($queuePackages);
        $ensureOpenGlLibrary
            ->next($ensureOpenGlGlfwLibrary)
            ->next($ensureOpenGlExtension)
            ->next($ensureOpenGlGlfwExtension)
            ->next($queuePackages);
        $ensureVulkanLibrary
            ->next($ensureVulkanGlfwLibrary)
            ->next($ensureVulkanExtension)
            ->next($ensureVulkanGlfwExtension)
            ->next($queuePackages);
        $ensureCudaGlfwLibrary
            ->next($ensureCudaExtension)
            ->next($ensureCudaGlfwExtension)
            ->next($queuePackages);

        // After Tubes (+ gfx) packages are queued — optional autopen / ux add-ons.
        $queuePackages->next($promptAddons);
        $promptAddons->on('skip')->next($plan);
        $promptAddons->on('configure')->next($selectAddons)->next($plan);

        $plan->next($planPackages)->next($planTubesDefaults)->next($execute);

        (new Flow($resolve))->run($shared);

        return $shared;
    }
}
