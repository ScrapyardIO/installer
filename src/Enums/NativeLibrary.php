<?php

namespace ScrapyardIO\Installer\Enums;

enum NativeLibrary: string
{
    case OPEN_GL = 'opengl';
    case GLFW = 'glfw';
    case SDL3 = 'sdl3';
    case VULKAN = 'vulkan';
    /** Detect-only; never installed by this CLI. */
    case CUDA_TOOLKIT = 'cuda-toolkit';
}
