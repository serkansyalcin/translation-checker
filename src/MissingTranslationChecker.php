<?php

declare(strict_types=1);

namespace TranslationChecker;

use InvalidArgumentException;
use Throwable;

class MissingTranslationChecker
{
    public function __construct(private readonly TranslationLoader $loader = new TranslationLoader())
    {
    }

    /**
     * Compares every language against the default one.
     *
     * Covers PHP files (lang/en/auth.php), JSON files (lang/en.json) and
     * package overrides (lang/vendor/{package}/en/messages.php).
     *
     * @param list<string>|null $only   Restrict the check to these languages.
     * @param list<Check>       $checks Which problems to look for.
     *
     * @throws InvalidArgumentException when the default language has no translation files.
     */
    public function check(
        string $langPath,
        string $defaultLanguage,
        ?array $only = null,
        bool $includeVendor = true,
        array $checks = [Check::Missing],
    ): Report {
        if ($this->loader->files($langPath, $defaultLanguage) === []
            && $this->loader->jsonPath($langPath, $defaultLanguage) === null
        ) {
            throw new InvalidArgumentException(
                "No translation files found for default language [$defaultLanguage] in [$langPath]."
            );
        }

        $report = new Report();

        $languages = $this->filter($this->loader->languages($langPath), $defaultLanguage, $only);

        $this->checkPhpFiles($report, $langPath, '', $defaultLanguage, $languages, $checks);
        $this->checkJsonFiles($report, $langPath, $defaultLanguage, $languages, $checks);

        if ($includeVendor) {
            foreach ($this->loader->vendorPackages($langPath) as $package) {
                $packagePath = $langPath . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . $package;

                $this->checkPhpFiles(
                    $report,
                    $packagePath,
                    "vendor/$package/",
                    $defaultLanguage,
                    $this->filter($this->loader->languageDirectories($packagePath), $defaultLanguage, $only),
                    $checks,
                );
            }
        }

        return $report;
    }

    /**
     * @param list<string> $languages
     * @param list<Check>  $checks
     */
    private function checkPhpFiles(
        Report $report,
        string $basePath,
        string $labelPrefix,
        string $defaultLanguage,
        array $languages,
        array $checks,
    ): void {
        $defaultFiles = $this->loader->files($basePath, $defaultLanguage);

        foreach ($defaultFiles as $relativePath => $defaultPath) {
            $label = $labelPrefix . $relativePath;
            $report->setPath($defaultLanguage, $label, $defaultPath);

            try {
                $default = $this->loader->load($defaultPath);
            } catch (Throwable $e) {
                $report->addInvalidFile($defaultLanguage, $label, $e->getMessage());

                continue;
            }

            foreach ($languages as $language) {
                $path = $basePath . DIRECTORY_SEPARATOR . $language . DIRECTORY_SEPARATOR . $relativePath;

                if (! is_file($path)) {
                    if (in_array(Check::Missing, $checks, true)) {
                        $report->addMissingFile($language, $label);
                        $report->addFixPlan($language, $label, 'php', $defaultPath, $path, true);
                    }

                    continue;
                }

                $report->setPath($language, $label, $path);

                try {
                    $translated = $this->loader->load($path);
                } catch (Throwable $e) {
                    $report->addInvalidFile($language, $label, $e->getMessage());

                    continue;
                }

                if ($this->compare($report, $language, $label, $default, $translated, $checks) > 0) {
                    $report->addFixPlan($language, $label, 'php', $defaultPath, $path, false);
                }
            }
        }

        if (in_array(Check::Extra, $checks, true)) {
            foreach ($languages as $language) {
                foreach (array_diff_key($this->loader->files($basePath, $language), $defaultFiles) as $relativePath => $path) {
                    $report->addExtraFile($language, $labelPrefix . $relativePath);
                    $report->setPath($language, $labelPrefix . $relativePath, $path);
                }
            }
        }
    }

    /**
     * @param list<string> $languages
     * @param list<Check>  $checks
     */
    private function checkJsonFiles(Report $report, string $langPath, string $defaultLanguage, array $languages, array $checks): void
    {
        $defaultPath = $this->loader->jsonPath($langPath, $defaultLanguage);

        if ($defaultPath === null) {
            return;
        }

        $report->setPath($defaultLanguage, "$defaultLanguage.json", $defaultPath);

        try {
            $default = $this->loader->loadJson($defaultPath);
        } catch (Throwable $e) {
            $report->addInvalidFile($defaultLanguage, "$defaultLanguage.json", $e->getMessage());

            return;
        }

        foreach ($languages as $language) {
            $path = $this->loader->jsonPath($langPath, $language);

            if ($path === null) {
                if (in_array(Check::Missing, $checks, true)) {
                    $report->addMissingFile($language, "$language.json");
                    $report->addFixPlan($language, "$language.json", 'json', $defaultPath, $langPath . DIRECTORY_SEPARATOR . "$language.json", true);
                }

                continue;
            }

            $report->setPath($language, "$language.json", $path);

            try {
                $translated = $this->loader->loadJson($path);
            } catch (Throwable $e) {
                $report->addInvalidFile($language, "$language.json", $e->getMessage());

                continue;
            }

            if ($this->compare($report, $language, "$language.json", $default, $translated, $checks) > 0) {
                $report->addFixPlan($language, "$language.json", 'json', $defaultPath, $path, false);
            }
        }
    }

    /**
     * @param array<array-key, mixed> $default
     * @param array<array-key, mixed> $translated
     * @param list<Check>             $checks
     *
     * @return int Number of missing keys reported (0 when the missing check is disabled).
     */
    private function compare(Report $report, string $language, string $file, array $default, array $translated, array $checks): int
    {
        $default = self::flatten($default);
        $translated = self::flatten($translated);
        $missingCount = 0;

        if (in_array(Check::Missing, $checks, true)) {
            $missing = self::keys(array_diff_key($default, $translated));
            $missingCount = count($missing);

            $report->addKeyIssues(Report::MISSING_KEYS, $language, $file, $missing);
        }

        if (in_array(Check::Extra, $checks, true)) {
            $report->addKeyIssues(Report::EXTRA_KEYS, $language, $file, self::keys(array_diff_key($translated, $default)));
        }

        $empty = [];
        $untranslated = [];
        $placeholders = [];

        foreach (array_intersect_key($default, $translated) as $key => $source) {
            $target = $translated[$key];

            if (self::isBlank($target) && ! self::isBlank($source)) {
                $empty[] = (string) $key;

                continue;
            }

            if (! is_string($source) || ! is_string($target)) {
                continue;
            }

            if ($source === $target && self::hasWords($source)) {
                $untranslated[] = (string) $key;
            }

            if ($problem = self::placeholderProblem($source, $target)) {
                $placeholders[] = "$key ($problem)";
            }
        }

        if (in_array(Check::Empty, $checks, true)) {
            $report->addKeyIssues(Report::EMPTY_VALUES, $language, $file, $empty);
        }

        if (in_array(Check::Untranslated, $checks, true)) {
            $report->addKeyIssues(Report::UNTRANSLATED, $language, $file, $untranslated);
        }

        if (in_array(Check::Placeholders, $checks, true)) {
            $report->addKeyIssues(Report::PLACEHOLDER_MISMATCH, $language, $file, $placeholders);
        }

        return $missingCount;
    }

    /**
     * @param list<string>      $languages
     * @param list<string>|null $only
     *
     * @return list<string>
     */
    private function filter(array $languages, string $defaultLanguage, ?array $only): array
    {
        $languages = array_diff($languages, [$defaultLanguage]);

        if ($only !== null) {
            $languages = array_intersect($languages, $only);
        }

        return array_values($languages);
    }

    /**
     * Dot-notated keys that exist in $reference but not in $target.
     *
     * @param array<array-key, mixed> $reference
     * @param array<array-key, mixed> $target
     *
     * @return list<string>
     */
    public static function findMissingKeys(array $reference, array $target): array
    {
        return self::keys(array_diff_key(self::flatten($reference), self::flatten($target)));
    }

    /**
     * Flattens nested arrays into dot-notated keys.
     *
     * @param array<array-key, mixed> $array
     *
     * @return array<array-key, mixed>
     */
    public static function flatten(array $array, string $prefix = ''): array
    {
        $result = [];

        foreach ($array as $key => $value) {
            $fullKey = $prefix === '' ? $key : "$prefix.$key";

            if (is_array($value)) {
                $result += self::flatten($value, (string) $fullKey);
            } else {
                $result[$fullKey] = $value;
            }
        }

        return $result;
    }

    /**
     * @param array<array-key, mixed> $array
     *
     * @return list<string>
     */
    private static function keys(array $array): array
    {
        return array_map('strval', array_keys($array));
    }

    private static function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    /** Values made only of placeholders, numbers or symbols (e.g. ":count") can legitimately be identical. */
    private static function hasWords(string $value): bool
    {
        return preg_match('/\p{L}/u', (string) preg_replace('/:[A-Za-z_]\w*/', '', $value)) === 1;
    }

    private static function placeholders(string $value): array
    {
        preg_match_all('/(?<![\w:]):([A-Za-z_]\w*)/', $value, $matches);

        $names = array_unique($matches[1]);
        sort($names);

        return $names;
    }

    private static function placeholderProblem(string $source, string $target): ?string
    {
        $expected = self::placeholders($source);
        $found = self::placeholders($target);

        $missing = array_diff($expected, $found);
        $unexpected = array_diff($found, $expected);

        if ($missing === [] && $unexpected === []) {
            return null;
        }

        $parts = [];

        if ($missing !== []) {
            $parts[] = 'missing ' . implode(', ', array_map(fn ($p) => ":$p", $missing));
        }

        if ($unexpected !== []) {
            $parts[] = 'unexpected ' . implode(', ', array_map(fn ($p) => ":$p", $unexpected));
        }

        return implode('; ', $parts);
    }
}
