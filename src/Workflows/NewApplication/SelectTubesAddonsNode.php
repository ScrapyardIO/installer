<?php

namespace ScrapyardIO\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Node;
use ScrapyardIO\Installer\Enums\TubesAddonPackage;

use function Laravel\Prompts\multiselect;

class SelectTubesAddonsNode extends Node
{
    /**
     * @param  callable(array<string, string>): list<string>|null  $multiselectCallback
     */
    public function __construct(
        private $multiselectCallback = null,
    ) {
        parent::__construct();

        $this->multiselectCallback ??= static fn (array $options): array => multiselect(
            label: 'Which Tubes Framework add-ons should be installed?',
            options: $options,
            default: [],
            required: false,
            hint: 'Space to toggle. Enter to continue (none is OK).',
        );
    }

    public function prep(mixed &$shared): mixed
    {
        return $shared['tubes_addons'] ?? null;
    }

    public function exec(mixed $prep_res): mixed
    {
        if (is_array($prep_res)) {
            return $this->normalizeAddons($prep_res);
        }

        $selected = ($this->multiselectCallback)(TubesAddonPackage::selectOptions());

        return $this->normalizeAddons(is_array($selected) ? $selected : []);
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        /** @var list<TubesAddonPackage> $exec_res */
        $shared['tubes_addons'] = $exec_res;
        $shared['additional_packages'] ??= [];

        foreach ($exec_res as $addon) {
            $package = $addon->composerPackage();

            if (! in_array($package, $shared['additional_packages'], true)) {
                $shared['additional_packages'][] = $package;
            }
        }

        return 'default';
    }

    /**
     * @param  list<mixed>  $values
     * @return list<TubesAddonPackage>
     */
    protected function normalizeAddons(array $values): array
    {
        $addons = [];

        foreach ($values as $value) {
            if ($value instanceof TubesAddonPackage) {
                $addons[$value->value] = $value;

                continue;
            }

            if (! is_string($value) || $value === '') {
                continue;
            }

            $addon = TubesAddonPackage::tryFrom($value);

            if (! is_null($addon)) {
                $addons[$addon->value] = $addon;
            }
        }

        return array_values($addons);
    }
}
