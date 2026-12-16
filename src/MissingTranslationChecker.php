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
     * @param list<string>|null $only Restrict the check to these languages.
     *
     * @throws InvalidArgumentException when the default language has no translation files.
     */
    public function check(string $langPath, string $defaultLanguage, ?array $only = null, bool $includeVendor = true): Report
    {
        if ($this->loader->files($langPath, $defaultLanguage) === []
            && $this->loader->jsonPath($langPath, $defaultLanguage) === null
        ) {
            throw new InvalidArgumentException(
                "No translation files found for default language [$defaultLanguage] in [$langPath]."
            );
        }

        $report = new Report();

        $languages = $this->filter($this->loader->languages($langPath), $defaultLanguage, $only);

        $this->checkPhpFiles($report, $langPath, '', $defaultLanguage, $languages);
        $this->checkJsonFiles($report, $langPath, $defaultLanguage, $languages);

        if ($includeVendor) {
            foreach ($this->loader->vendorPackages($langPath) as $package) {
                $packagePath = $langPath . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . $package;

                $this->checkPhpFiles(
                    $report,
                    $packagePath,
                    "vendor/$package/",
                    $defaultLanguage,
                    $this->filter($this->loader->languageDirectories($packagePath), $defaultLanguage, $only),
                );
            }
        }

        return $report;
    }

    /**
     * @param list<string> $languages
     */
    private function checkPhpFiles(Report $report, string $basePath, string $labelPrefix, string $defaultLanguage, array $languages): void
    {
        foreach ($this->loader->files($basePath, $defaultLanguage) as $relativePath => $defaultPath) {
            $label = $labelPrefix . $relativePath;

            try {
                $default = $this->loader->load($defaultPath);
            } catch (Throwable $e) {
                $report->addInvalidFile($defaultLanguage, $label, $e->getMessage());

                continue;
            }

            foreach ($languages as $language) {
                $path = $basePath . DIRECTORY_SEPARATOR . $language . DIRECTORY_SEPARATOR . $relativePath;

                if (! is_file($path)) {
                    $report->addMissingFile($language, $label);

                    continue;
                }

                try {
                    $translated = $this->loader->load($path);
                } catch (Throwable $e) {
                    $report->addInvalidFile($language, $label, $e->getMessage());

                    continue;
                }

                $report->addMissingKeys($language, $label, self::findMissingKeys($default, $translated));
            }
        }
    }

    /**
     * @param list<string> $languages
     */
    private function checkJsonFiles(Report $report, string $langPath, string $defaultLanguage, array $languages): void
    {
        $defaultPath = $this->loader->jsonPath($langPath, $defaultLanguage);

        if ($defaultPath === null) {
            return;
        }

        try {
            $default = $this->loader->loadJson($defaultPath);
        } catch (Throwable $e) {
            $report->addInvalidFile($defaultLanguage, "$defaultLanguage.json", $e->getMessage());

            return;
        }

        foreach ($languages as $language) {
            $path = $this->loader->jsonPath($langPath, $language);

            if ($path === null) {
                $report->addMissingFile($language, "$language.json");

                continue;
            }

            try {
                $translated = $this->loader->loadJson($path);
            } catch (Throwable $e) {
                $report->addInvalidFile($language, "$language.json", $e->getMessage());

                continue;
            }

            // JSON keys are full sentences or literal dotted strings, so they are never treated as nested.
            $report->addMissingKeys(
                $language,
                "$language.json",
                array_map('strval', array_keys(array_diff_key($default, $translated))),
            );
        }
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
    public static function findMissingKeys(array $reference, array $target, string $prefix = ''): array
    {
        $missing = [];

        foreach ($reference as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : "$prefix.$key";

            if (is_array($value)) {
                $nested = isset($target[$key]) && is_array($target[$key]) ? $target[$key] : [];

                array_push($missing, ...self::findMissingKeys($value, $nested, $fullKey));
            } elseif (! array_key_exists($key, $target)) {
                $missing[] = $fullKey;
            }
        }

        return $missing;
    }
}
