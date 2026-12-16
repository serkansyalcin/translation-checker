<?php

declare(strict_types=1);

namespace TranslationChecker\Console\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use TranslationChecker\MissingTranslationChecker;
use TranslationChecker\Report;

class CheckMissingTranslations extends Command
{
    protected $signature = 'lang:check-missing
        {--default=en : Default language to compare against}
        {--lang=* : Only check these languages (repeatable)}
        {--path= : Path of the lang directory (defaults to the application lang path)}
        {--skip-vendor : Do not check package overrides in lang/vendor}
        {--format=text : Output format: text or json}';

    protected $description = 'Checks for missing translations in all language files.';

    public function handle(MissingTranslationChecker $checker): int
    {
        $format = (string) $this->option('format');

        if (! in_array($format, ['text', 'json'], true)) {
            $this->error("Unsupported format [$format]. Use \"text\" or \"json\".");

            return self::INVALID;
        }

        $langPath = $this->option('path') ?: $this->laravel->langPath();

        try {
            $report = $checker->check(
                (string) $langPath,
                (string) $this->option('default'),
                $this->option('lang') ?: null,
                ! $this->option('skip-vendor'),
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

    private function renderText(Report $report): void
    {
        if ($report->isEmpty()) {
            $this->info('No missing translations found.');

            return;
        }

        foreach ($report->languages() as $language) {
            $this->warn("Missing translations in [$language]:");

            foreach ($report->missingFiles($language) as $file) {
                $this->line("- $file: File is missing.");
            }

            foreach ($report->invalidFiles($language) as $file => $reason) {
                $this->line("- $file: $reason");
            }

            foreach ($report->missingKeys($language) as $file => $keys) {
                $this->line("- $file:");

                foreach ($keys as $key) {
                    $this->line("  - $key");
                }
            }

            $this->newLine();
        }

        $this->line('Summary:');

        foreach ($report->languages() as $language) {
            $parts = [];

            if (($count = $report->missingKeyCount($language)) > 0) {
                $parts[] = "$count missing key(s)";
            }

            if (($count = count($report->missingFiles($language))) > 0) {
                $parts[] = "$count missing file(s)";
            }

            if (($count = count($report->invalidFiles($language))) > 0) {
                $parts[] = "$count invalid file(s)";
            }

            $this->line("- [$language]: " . implode(', ', $parts));
        }
    }
}
