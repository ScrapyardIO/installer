<?php

namespace ScrapyardIO\Installer;

use ScrapyardIO\Installer\Enums\OptionalScrapyardPackage;
use Symfony\Component\Console\Input\InputInterface;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\multiselect;

class OptionalPackagesPrompter
{
    /**
     * @param  callable(): bool|null  $confirmCallback
     * @param  callable(array<string, string>): list<string>|null  $multiselectCallback
     */
    public function __construct(
        private $confirmCallback = null,
        private $multiselectCallback = null,
    ) {
        $this->confirmCallback ??= static fn (): bool => confirm(
            label: 'Do you want additional ScrapyardIO packages?',
            default: false,
        );

        $this->multiselectCallback ??= static fn (array $options): array => multiselect(
            label: 'Which additional ScrapyardIO packages should be installed?',
            options: $options,
            default: [],
            scroll: 5,
            required: false,
            hint: 'Use the space bar to select options.',
        );
    }

    /**
     * @return list<OptionalScrapyardPackage>
     */
    public function choose(InputInterface $input): array
    {
        if ($input->getOption('no-extras')) {
            return [];
        }

        $extras = $input->getOption('extras');

        if (is_string($extras) && $extras !== '') {
            return $this->packagesFromCsv($extras);
        }

        if (! $input->isInteractive()) {
            return [];
        }

        if (! ($this->confirmCallback)()) {
            return [];
        }

        $selected = ($this->multiselectCallback)(OptionalScrapyardPackage::promptOptions());

        return array_values(array_filter(array_map(
            static fn (string $value): ?OptionalScrapyardPackage => OptionalScrapyardPackage::tryFrom($value),
            $selected,
        )));
    }

    /**
     * @return list<OptionalScrapyardPackage>
     */
    protected function packagesFromCsv(string $extras): array
    {
        $values = array_values(array_filter(array_map(
            static fn (string $value): string => strtolower(trim($value)),
            explode(',', $extras),
        )));

        $packages = [];

        foreach ($values as $value) {
            $package = OptionalScrapyardPackage::tryFrom($value);

            if (! is_null($package)) {
                $packages[] = $package;
            }
        }

        return $packages;
    }
}
