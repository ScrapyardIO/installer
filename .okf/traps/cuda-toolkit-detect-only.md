---
type: TrapType
title: CUDA option hidden without Toolkit 12+
description: Installer never installs CUDA; CUDA Tubes provider is omitted unless Toolkit headers + libcudart >= 12 are present.
resource: src/CudaToolkitDetector.php
tags: [trap, linux, cuda]
generated: { by: cursor-agent/grok-4.5, at: "2026-08-10T17:55:00Z" }
verified: { by: null, at: null }
status: draft
sources:
  - id: detector
    resource: src/CudaToolkitDetector.php
    title: CudaToolkitDetector
  - id: enum
    resource: src/Enums/CudaToolkitVersion.php
    title: CudaToolkitVersion::MINIMUM
---

# Symptom

User expects a CUDA provider on every Linux box. Without NVIDIA CUDA Toolkit **>= 12** (`cuda_runtime.h`, `cuda.h`, `cuda_gl_interop.h`, `libcudart`), the option must not appear.

# Rule

Metal-style: **detect only, never install** the CUDA Toolkit. Probe `CUDA_HOME` / `CUDA_PATH` / `/usr/local/cuda` + `version.json` / `version.txt`. Selecting CUDA still may ensure **GLFW** for `cuda-gfx` windows — that is not installing CUDA.

`NativeLibrary::CUDA_TOOLKIT` (`cuda-toolkit`) is listed with other native libraries for catalog / `isPresent()` via `CudaToolkitDetector`. `NativeDependencyInstaller::ensure(CUDA_TOOLKIT)` always throws — no auto-install path.
