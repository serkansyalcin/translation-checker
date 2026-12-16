<?php

declare(strict_types=1);

namespace TranslationChecker\Console\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Symfony\Component\Console\Output\OutputInterface;
use TranslationChecker\Check;
use TranslationChecker\Fix;
use TranslationChecker\GithubAnnotationFormatter;
use TranslationChecker\MissingTranslationChecker;
use TranslationChecker\Report;
use TranslationChecker\TranslationFixer;
use TranslationChecker\UnusedKeyFinder;

class CheckMissingTranslations extends Command
{
    protected $signature = 'lang:check-missing
        {--default= : Default language to compare against (config: default_language, fallback "en")}
        {--lang=* : Only check these languages (repeatable)}
        {--path= : Path of the lang directory (defaults to the application lang path)}
        {--skip-vendor : Do not check package overrides in lang/vendor}
        {--check=* : Checks to run: missing, extra, empty, untranslated, placeholders, unused or all (repeatable, default: missing)}
        {--scan=* : Directories scanned by the unused check (default: app, resources, routes, config, modules)}
        {--ignore=* : Keys the unused check should skip, as patterns like "messages.*" (repeatable)}
        {--fix : Add missing files and keys using the default language as source}
        {--dry-run : Show what --fix would change without writing files}
        {--fill=default : Value used by --fix: "default" copies the default language text, "empty" adds empty strings}
        {--format=text : Output format: text, json or github (GitHub Actions annotations)}';

    protected $description = 'Checks for missing translations in all language files.';

    public function handle(MissingTranslationChecker $checker, TranslationFixer $fixer, UnusedKeyFinder $unusedFinder): int
    {
        $format = (string) $this->option('format');

        if (! in_array($format, ['text', 'json', 'github'], true)) {
            $this->error("Unsupported format [$format]. Use \"text\", \"json\" or \"github\".");

            return self::INVALID;
        }

        $fill = (string) $this->option('fill');

        if (! in_array($fill, ['default', 'empty'], true)) {
            $this->error("Unsupported fill mode [$fill]. Use \"default\" or \"empty\".");

            return self::INVALID;
        }

        try {
            $checks = $this->checks();
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::INVALID;
        }

        $dryRun = (bool) $this->option('dry-run');
        $fix = $dryRun || $this->option('fix');

        if ($fix && ! in_array(Check::Missing, $checks, true)) {
            $this->error('--fix and --dry-run need the "missing" check.');

            return self::INVALID;
        }

        $langPath = (string) ($this->option('path') ?: config('translation-checker.lang_path') ?: $this->laravel->langPath());

        $defaultLanguage = (string) ($this->option('default') ?: config('translation-checker.default_language', 'en'));
        $languages = $this->option('lang') ?: (array) config('translation-checker.languages', []);
        $includeVendor = ! $this->option('skip-vendor') && config('translation-checker.vendor', true);
        $ignore = [...(array) config('translation-checker.ignore', []), ...(array) $this->option('ignore')];

        $runCheck = function () use ($checker, $unusedFinder, $checks, $langPath, $defaultLanguage, $languages, $includeVendor, $ignore): Report {
            $report = $checker->check(
                $langPath,
                $defaultLanguage,
                $languages ?: null,
                (bool) $includeVendor,
                $checks,
            );

            if (in_array(Check::Unused, $checks, true)) {
                $unused = $unusedFinder->find($langPath, $defaultLanguage, $this->scanPaths(), $ignore);

                foreach ($unused as $file => $keys) {
                    $report->addKeyIssues(Report::UNUSED_KEYS, $defaultLanguage, $file, $keys);
                }
            }

            return $report;
        };

        try {
            $report = $runCheck();

            $fixes = null;

            if ($fix) {
                $fixes = $fixer->fix($report, $fill === 'empty', $dryRun);

                if (! $dryRun) {
                    $report = $runCheck();
                }
            }
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($format === 'json') {
            $data = $fixes === null
                ? $report->toArray()
                : ['fixes' => array_map(fn (Fix $fix) => $fix->toArray(), $fixes), 'report' => $report->toArray()];

            $this->line((string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } else {
            if ($fixes !== null) {
                $this->renderFixes($fixes, $dryRun);
            }

            if ($format === 'github') {
                foreach ((new GithubAnnotationFormatter())->format($report, base_path()) as $annotation) {
                    $this->output->writeln($annotation, OutputInterface::OUTPUT_RAW);
                }
            }

            $this->renderText($report);
        }

        return $report->isEmpty() ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param list<Fix> $fixes
     */
    private function renderFixes(array $fixes, bool $dryRun): void
    {
        if ($fixes === []) {
            $this->line('Nothing to fix.');
            $this->newLine();

            return;
        }

        $this->info($dryRun ? 'Dry run, no files were changed:' : 'Fixed translations:');

        foreach ($fixes as $fix) {
            $line = match ($fix->action) {
                Fix::CREATED => ($dryRun ? 'Would create' : 'Created') . " [{$fix->language}] {$fix->file} ({$fix->added} entries)",
                Fix::UPDATED => ($dryRun ? 'Would update' : 'Updated') . " [{$fix->language}] {$fix->file} (+{$fix->added} entries)",
                default => "Skipped [{$fix->language}] {$fix->file}: {$fix->reason}",
            };

            $this->line("- $line");
        }

        $this->newLine();
    }

    /**
     * @return list<string>
     */
    private function scanPaths(): array
    {
        $paths = (array) $this->option('scan') ?: (array) config('translation-checker.scan', []);

        return array_map(fn ($path) => is_dir(base_path((string) $path)) ? base_path((string) $path) : (string) $path, $paths);
    }

    /**
     * @return list<Check>
     */
    private function checks(): array
    {
        $names = [];

        foreach ((array) ($this->option('check') ?: config('translation-checker.checks', [])) as $value) {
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
                ?? throw new InvalidArgumentException("Unknown check [$name]. Use missing, extra, empty, untranslated, placeholders, unused or all."),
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
