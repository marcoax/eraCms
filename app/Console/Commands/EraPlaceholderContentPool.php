<?php

namespace App\Console\Commands;

use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentPool;
use App\eraCms\Translatable\TranslatedField;
use Faker\Factory;
use Illuminate\Console\Command;

/**
 * Writes the file of each asked locale in the pool the local Placeholder Content
 * provider draws from, with Faker's text. Faker is a dev dependency: the command
 * refuses to run without it, and the provider never uses it. Other locales are untouched.
 */
class EraPlaceholderContentPool extends Command
{
    /**
     * @var string
     */
    protected $signature = 'eracms:placeholder-content-pool {locales?* : Locales to generate, the active ones when omitted}';

    /**
     * @var string
     */
    protected $description = 'Generate the Placeholder Content pool of titles and paragraphs with Faker';

    private const int TITLES = 60;

    private const int PARAGRAPHS = 30;

    public function handle(PlaceholderContentPool $pool): int
    {
        if (! class_exists(Factory::class)) {
            $this->error('Faker is not installed: install the dev dependencies (composer install) to generate the pool.');

            return self::FAILURE;
        }

        $locales = $this->argument('locales') ?: array_keys(TranslatedField::locales());

        foreach ($locales as $locale) {
            if (! preg_match('/^[a-z]{2}$/', $locale)) {
                $this->error("Invalid locale [{$locale}]: use a two-letter code such as it or en.");

                return self::FAILURE;
            }
        }

        foreach ($locales as $locale) {
            $pool->write($locale, $this->generate($locale));
            $this->info("Placeholder Content pool generated for [{$locale}].");
        }

        return self::SUCCESS;
    }

    /**
     * Faker's text of `it_IT` for `it`; Faker falls back to its English texts for a locale it has none for.
     *
     * @return array{titles: list<string>, paragraphs: list<string>}
     */
    private function generate(string $locale): array
    {
        $faker = Factory::create($locale.'_'.strtoupper($locale));
        // Faker's books mark dialogue and emphasis with `--`, `_` and quotes: a title or paragraph reads better without them.
        $text = fn (int $min, int $max): string => trim((string) preg_replace(
            ['/--+|[_«»"()\[\]]/u', '/\s+([,.;:!?])/u', '/\s+/u'],
            [' ', '$1', ' '],
            $faker->realTextBetween($min, $max),
        ));

        return [
            'titles' => array_values(array_unique(array_map(fn (): string => rtrim($text(25, 60), ' .,;:!?'), range(1, self::TITLES)))),
            'paragraphs' => array_map(fn (): string => $text(300, 600), range(1, self::PARAGRAPHS)),
        ];
    }
}
