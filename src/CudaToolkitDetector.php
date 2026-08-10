<?php

namespace ScrapyardIO\Installer;

use ScrapyardIO\Installer\Enums\CudaToolkitVersion;

/**
 * Detect-only probe for an existing NVIDIA CUDA Toolkit >= 12.
 * Never installs toolkit packages — Metal-style host capability gate.
 */
class CudaToolkitDetector
{
    /**
     * @param  callable(string): bool|null  $fileExists
     * @param  callable(string): string|false|null  $fileGetContents
     */
    public function __construct(
        private string $osFamily = PHP_OS_FAMILY,
        private $fileExists = null,
        private $fileGetContents = null,
    ) {
        $this->fileExists ??= static fn (string $path): bool => is_file($path);
        $this->fileGetContents ??= static fn (string $path): string|false => file_get_contents($path);
    }

    public function isAvailable(): bool
    {
        if ($this->osFamily !== 'Linux') {
            return false;
        }

        $home = $this->resolveHome();

        if (is_null($home)) {
            return false;
        }

        if (! $this->hasRequiredHeaders($home) || ! $this->hasCudartLibrary($home)) {
            return false;
        }

        $version = $this->detectVersion($home);

        if (is_null($version)) {
            return false;
        }

        return version_compare($version, CudaToolkitVersion::MINIMUM->value, '>=');
    }

    public function resolveHome(): ?string
    {
        foreach ([
            getenv('CUDA_HOME') ?: null,
            getenv('CUDA_PATH') ?: null,
            '/usr/local/cuda',
        ] as $candidate) {
            if (is_string($candidate) && $candidate !== '' && ($this->fileExists)($candidate.'/include/cuda_runtime.h')) {
                return rtrim($candidate, DIRECTORY_SEPARATOR);
            }
        }

        return null;
    }

    public function detectVersion(?string $home = null): ?string
    {
        $home ??= $this->resolveHome();

        if (is_null($home)) {
            return null;
        }

        $fromJson = $this->versionFromJson($home.'/version.json');

        if (! is_null($fromJson)) {
            return $fromJson;
        }

        return $this->versionFromTxt($home.'/version.txt');
    }

    protected function hasRequiredHeaders(string $home): bool
    {
        foreach (['cuda_runtime.h', 'cuda.h', 'cuda_gl_interop.h'] as $header) {
            if (! ($this->fileExists)($home.'/include/'.$header)) {
                return false;
            }
        }

        return true;
    }

    protected function hasCudartLibrary(string $home): bool
    {
        $libDirs = [
            $home.'/lib64',
            $home.'/lib',
            $home.'/targets/aarch64-linux/lib',
            $home.'/targets/x86_64-linux/lib',
        ];

        $names = [
            'libcudart.so',
            'libcudart.so.12',
            'libcudart.so.13',
        ];

        foreach ($libDirs as $dir) {
            foreach ($names as $name) {
                if (($this->fileExists)($dir.'/'.$name)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function versionFromJson(string $path): ?string
    {
        if (! ($this->fileExists)($path)) {
            return null;
        }

        $raw = ($this->fileGetContents)($path);

        if ($raw === false || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return null;
        }

        $candidates = [
            $decoded['cuda_nvcc']['version'] ?? null,
            $decoded['cuda_cudart']['version'] ?? null,
            $decoded['cuda']['cuda_nvcc']['version'] ?? null,
            $decoded['cuda']['cuda_cudart']['version'] ?? null,
            $decoded['cuda']['version'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            $normalized = $this->normalizeVersion(is_string($candidate) ? $candidate : null);

            if (! is_null($normalized)) {
                return $normalized;
            }
        }

        return null;
    }

    protected function versionFromTxt(string $path): ?string
    {
        if (! ($this->fileExists)($path)) {
            return null;
        }

        $raw = ($this->fileGetContents)($path);

        if ($raw === false || $raw === '') {
            return null;
        }

        if (preg_match('/CUDA\s+Version\s+([0-9]+(?:\.[0-9]+){0,2})/i', $raw, $matches) !== 1) {
            return null;
        }

        return $this->normalizeVersion($matches[1]);
    }

    protected function normalizeVersion(?string $version): ?string
    {
        if (is_null($version) || $version === '') {
            return null;
        }

        if (preg_match('/^([0-9]+)(?:\.([0-9]+))?(?:\.([0-9]+))?/', $version, $matches) !== 1) {
            return null;
        }

        $major = $matches[1];
        $minor = $matches[2] ?? '0';
        $patch = $matches[3] ?? '0';

        return sprintf('%s.%s.%s', $major, $minor, $patch);
    }
}
