<?php

namespace ScrapyardIO\Installer\Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use ScrapyardIO\Installer\CudaToolkitDetector;
use ScrapyardIO\Installer\Enums\NativeLibrary;
use ScrapyardIO\Installer\NativeDependencyInstaller;

class CudaToolkitNativeLibraryTest extends TestCase
{
    public function test_ensure_cuda_toolkit_always_throws(): void
    {
        $installer = new NativeDependencyInstaller(
            osFamily: 'Linux',
            cudaToolkit: new CudaToolkitDetector(osFamily: 'Linux'),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('detect-only');

        $installer->ensure(NativeLibrary::CUDA_TOOLKIT);
    }

    public function test_is_present_delegates_to_detector(): void
    {
        $detector = new class extends CudaToolkitDetector
        {
            public function __construct()
            {
                parent::__construct(osFamily: 'Linux');
            }

            public function isAvailable(): bool
            {
                return true;
            }
        };

        $installer = new NativeDependencyInstaller(
            osFamily: 'Linux',
            cudaToolkit: $detector,
        );

        $this->assertTrue($installer->isPresent(NativeLibrary::CUDA_TOOLKIT));
    }
}
