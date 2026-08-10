<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use RuntimeException;
use ScrapyardIO\Installer\Enums\OperatingSystemFamily;
use ScrapyardIO\Installer\Enums\TubesGraphicsProvider;
use ScrapyardIO\Installer\Enums\TubesPromptAction;

use function Laravel\Prompts\confirm;

class PromptTubesPackageNode extends Node
{
    /**
     * @param  callable(): bool|null  $confirmCallback
     */
    public function __construct(
        private $confirmCallback = null,
    ) {
        parent::__construct();

        $this->confirmCallback ??= static fn (): bool => confirm(
            label: 'Install the Display Rendering Framework (scrapyard-io/tubes)?',
            default: false,
        );
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'os' => $shared['os'] ?? null,
            'want_tubes' => $shared['want_tubes'] ?? null,
            'interactive' => $shared['interactive'] ?? true,
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        $os = $prep_res['os'] ?? null;
        $wantTubes = $prep_res['want_tubes'] ?? null;
        $supportsTubes = $os instanceof OperatingSystemFamily && $os->supportsTubesPrompt();

        if (! $supportsTubes) {
            if ($wantTubes === true) {
                throw new RuntimeException(
                    'The Tubes display framework path is currently available on macOS and Linux only.'
                );
            }

            return TubesPromptAction::SKIP;
        }

        if ($wantTubes === false) {
            return TubesPromptAction::SKIP;
        }

        if ($wantTubes === true) {
            return TubesPromptAction::CONFIGURE;
        }

        if (($prep_res['interactive'] ?? true) !== true) {
            return TubesPromptAction::SKIP;
        }

        return ($this->confirmCallback)()
            ? TubesPromptAction::CONFIGURE
            : TubesPromptAction::SKIP;
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        /** @var TubesPromptAction $exec_res */
        $shared['want_tubes'] = $exec_res === TubesPromptAction::CONFIGURE;

        return $exec_res->value;
    }
}
