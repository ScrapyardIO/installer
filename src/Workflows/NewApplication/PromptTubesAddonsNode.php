<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\TubesPromptAction;

use function Laravel\Prompts\confirm;

class PromptTubesAddonsNode extends Node
{
    /**
     * @param  callable(): bool|null  $confirmCallback
     */
    public function __construct(
        private $confirmCallback = null,
    ) {
        parent::__construct();

        $this->confirmCallback ??= static fn (): bool => confirm(
            label: 'Would you like to add additional add-ons for the Tubes Framework?',
            default: false,
        );
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'want_tubes' => $shared['want_tubes'] ?? false,
            'want_tubes_addons' => $shared['want_tubes_addons'] ?? null,
            'interactive' => $shared['interactive'] ?? true,
            'additional_packages' => $shared['additional_packages'] ?? [],
        ];
    }

    public function exec(mixed $prep_res): mixed
    {
        if (($prep_res['want_tubes'] ?? false) !== true) {
            return TubesPromptAction::SKIP;
        }

        $packages = $prep_res['additional_packages'] ?? [];
        $hasTubesQueued = is_array($packages) && $this->packagesIncludeTubes($packages);

        if (! $hasTubesQueued) {
            return TubesPromptAction::SKIP;
        }

        $wantAddons = $prep_res['want_tubes_addons'] ?? null;

        if ($wantAddons === false) {
            return TubesPromptAction::SKIP;
        }

        if ($wantAddons === true) {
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
        $shared['want_tubes_addons'] = $exec_res === TubesPromptAction::CONFIGURE;

        return $exec_res->value;
    }

    /**
     * @param  list<mixed>  $packages
     */
    protected function packagesIncludeTubes(array $packages): bool
    {
        foreach ($packages as $package) {
            if (! is_string($package)) {
                continue;
            }

            if (str_starts_with($package, 'scrapyard-io/tubes')) {
                return true;
            }
        }

        return false;
    }
}
