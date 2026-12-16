<?php

declare(strict_types=1);

namespace TranslationChecker\Console\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use TranslationChecker\Check;
use TranslationChecker\MissingTranslationChecker;
use TranslationChecker\Report;

class CheckMissingTranslations extends Command
{
    protected $signature = 'lang:check-missing
        {--default=en : Default language to compare against}
        {--lang=* : Only check these languages (repeatable)}
        {--path= : Path of the lang directory (defaults to the application lang path)}
        {--skip-vendor : Do not check package overrides in lang/vendor}
        {--check=* : Checks to run: missing, extra, empty, untranslated, placeholders or all (repeatable, default: missing)}
        {--format=text : Output format: text or json}';

    protected $description = 'Checks for missing translations in all language files.';

    public function handle(MissingTranslationChecker $checker): int
    {
        $format = (string) $this->option('format');

        if (! in_array($format, ['text', 'json'], true)) {
            $this->error("Unsupported format [$format]. Use \"text\" or \"json\".");

            return self::INVALID;
        }

        try {
            $checks = $this->checks();
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::INVALID;
        }

        $langPath = $this->option('path') ?: $this->laravel->langPath();

        try {
            $report = $checker->check(
                (string) $langPath,
                (string) $this->option('default'),
                $this->option('lang') ?: null,
                ! $this->option('skip-vendor'),
                $checks,
            );
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($format === 'json') {
            $this->line((string) json_encode($report->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } else {
            $this->renderText($report);
        }

        return $report->isEmpty() ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return list<Check>
     */
    private function checks(): array
    {
        $names = [];

        foreach ((array) $this->option('check') as $value) {
            array_push($names, ...array_filter(array_map('trim', explode(',', (string) $value))));
        }

        if ($names === []) {
            return [Check::Missing];
        }

        if (in_array('all', $names, true)) {
            return Check::all();
        }

        return array_map(
            fn (string $name) => Check::tryFrom($name)
                ?? throw new InvalidArgumentException("Unknown check [$name]. Use missing, extra, empty, untranslated, placeholders or all."),
            array_values(array_unique($names)),
        );
    }

    private function renderText(Report $report): void
    {
        if ($report->isEmpty()) {
            $this->info('No translation problems found.');

            return;
        }

        foreach ($report->languages() as $language) {
            $this->warn("Translation problems in [$language]:");

            foreach ($report->missingFiles($language) as $file) {
                $this->line("- $file: File is missing.");
            }

            foreach ($report->extraFiles($language) as $file) {
                $this->line("- $file: File does not exist in the default language.");
            }

            foreach ($report->invalidFiles($language) as $file => $reason) {
                $this->line("- $file: $reason");
            }

            $files = [];

            foreach (Report::KEY_ISSUES as $type => $label) {
                foreach ($report->keyIssues($type, $language) as $file => $entries) {
                    $files[$file][$label] = $entries;
                }
            }

            ksort($files);

            foreach ($files as $file => $groups) {
                $this->line("- $file:");

                foreach ($groups as $label => $entries) {
                    $this->line("  $label:");

                    foreach ($entries as $entry) {
                        $this->line("  - $entry");
                    }
                }
            }

            $this->newLine();
        }

        $this->line('Summary:');

        foreach ($report->languages() as $language) {
            $parts = [];

            foreach (Report::KEY_ISSUES as $type => $label) {
                if (($count = $report->keyIssueCount($type, $language)) > 0) {
                    $parts[] = strtolower(explode(' (', $label)[0]) . ": $count";
                }
            }

            foreach (['missing files' => $report->missingFiles($language), 'extra files' => $report->extraFiles($language), 'invalid files' => $report->invalidFiles($language)] as $label => $items) {
                if ($items !== []) {
                    $parts[] = "$label: " . count($items);
                }
            }

            $this->line("- [$language]: " . implode(', ', $parts));
        }
    }
}
