<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\GpioPromptAction;

use function Laravel\Prompts\confirm;

class PromptIntegratedCircuitsNode extends Node
{
    /**
     * @param  callable(): bool|null  $confirmCallback
     */
    public function __construct(
        private $confirmCallback = null,
    ) {
        parent::__construct();

        $this->confirmCallback ??= static fn (): bool => confirm(
            label: 'Will this project use Integrated Circuits (sensors, displays, LEDs, etc.)?',
            default: false,
        );
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'want_gpio' => $shared['want_gpio'] ?? null,
            'interactive' => $shared['interactive'] ?? true,
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $wantGpio = $prep_res['want_gpio'] ?? null;

        if ($wantGpio === false) {
            return GpioPromptAction::SKIP;
        }

        if ($wantGpio === true) {
            return GpioPromptAction::CONFIGURE;
        }

        if (($prep_res['interactive'] ?? true) !== true) {
            return GpioPromptAction::SKIP;
        }

        return ($this->confirmCallback)()
            ? GpioPromptAction::CONFIGURE
            : GpioPromptAction::SKIP;
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        /** @var GpioPromptAction $exec_res */
        $shared['want_gpio'] = $exec_res === GpioPromptAction::CONFIGURE;

        return $exec_res->value;
    }
}
