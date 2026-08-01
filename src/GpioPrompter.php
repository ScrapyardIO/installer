<?php

namespace ScrapyardIO\Installer;

use ScrapyardIO\Installer\Enums\GpioTransport;
use ScrapyardIO\Installer\Enums\PosixIoBinding;
use Symfony\Component\Console\Input\InputInterface;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\multiselect;

class GpioPrompter
{
    /**
     * @param  callable(): bool|null  $confirmCallback
     * @param  callable(array<string, string>, list<string>): list<string>|null  $multiselectCallback
     */
    public function __construct(
        private PlatformDetector $platform = new PlatformDetector,
        private $confirmCallback = null,
        private $multiselectCallback = null,
    ) {
        $this->confirmCallback ??= static fn (): bool => confirm(
            label: 'Do you want to use GPIO?',
            default: false,
        );

        $this->multiselectCallback ??= static fn (array $options, array $default): array => multiselect(
            label: 'Which native POSIX IO bindings should be installed?',
            options: $options,
            default: $default,
            scroll: 5,
            required: false,
            hint: 'All options are selected by default. Use the space bar to toggle.',
        );
    }

    public function choose(InputInterface $input): ?GpioSelection
    {
        if ($input->getOption('no-gpio')) {
            return null;
        }

        $wantsGpio = (bool) $input->getOption('gpio');

        if (! $wantsGpio) {
            if (! $input->isInteractive()) {
                return null;
            }

            if (! ($this->confirmCallback)()) {
                return null;
            }
        }

        $transport = $this->platform->gpioTransport();

        if ($transport === GpioTransport::FTDI) {
            return new GpioSelection($transport);
        }

        $bindings = $this->resolvePosixBindings($input);

        return new GpioSelection($transport, $bindings);
    }

    /**
     * @return list<PosixIoBinding>
     */
    protected function resolvePosixBindings(InputInterface $input): array
    {
        if (! $input->isInteractive() || $input->getOption('gpio')) {
            return PosixIoBinding::cases();
        }

        $selected = ($this->multiselectCallback)(
            PosixIoBinding::promptOptions(),
            PosixIoBinding::defaultValues(),
        );

        return array_values(array_filter(array_map(
            static fn (string $value): ?PosixIoBinding => PosixIoBinding::tryFrom($value),
            $selected,
        )));
    }
}
