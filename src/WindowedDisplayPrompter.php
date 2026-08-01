<?php

namespace ScrapyardIO\Installer;

use ScrapyardIO\Installer\Enums\WindowedDisplayBackend;
use Symfony\Component\Console\Input\InputInterface;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;

class WindowedDisplayPrompter
{
    /**
     * @param  callable(): bool|null  $confirmCallback
     * @param  callable(array<string, string>): string|null  $selectCallback
     */
    public function __construct(
        private $confirmCallback = null,
        private $selectCallback = null,
    ) {
        $this->confirmCallback ??= static fn (): bool => confirm(
            label: 'Do you want to use Windowed Displays?',
            default: false,
        );

        $this->selectCallback ??= static fn (array $options): string => select(
            label: 'Which windowed display driver should be installed?',
            options: $options,
            default: WindowedDisplayBackend::SDL3->value,
        );
    }

    public function choose(InputInterface $input): ?WindowedDisplayBackend
    {
        if ($input->getOption('sdl3')) {
            return WindowedDisplayBackend::SDL3;
        }

        if ($input->getOption('glfw')) {
            return WindowedDisplayBackend::GLFW;
        }

        if ($input->getOption('no-windowed') || ! $input->isInteractive()) {
            return null;
        }

        if (! ($this->confirmCallback)()) {
            return null;
        }

        $selected = ($this->selectCallback)([
            WindowedDisplayBackend::SDL3->value => WindowedDisplayBackend::SDL3->label(),
            WindowedDisplayBackend::GLFW->value => WindowedDisplayBackend::GLFW->label(),
        ]);

        return WindowedDisplayBackend::from($selected);
    }
}
