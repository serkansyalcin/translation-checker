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
     * @param list<string>|null $only Restrict the check to these languages.
     *
     * @throws InvalidArgumentException when the default language has no translation files.
     */
    public function check(string $langPath, string $defaultLanguage, ?array $only = null): Report
    {
        $defaultFiles = $this->loader->files($langPath, $defaultLanguage);

        if ($defaultFiles === []) {
            throw new InvalidArgumentException(
                "No translation files found for default language [$defaultLanguage] in [$langPath]."
            );
        }

        $languages = array_values(array_diff($this->loader->languages($langPath), [$defaultLanguage]));

        if ($only !== null) {
            $languages = array_values(array_intersect($languages, $only));
        }

        $report = new Report();

        foreach ($defaultFiles as $relativePath => $defaultPath) {
            try {
                $default = $this->loader->load($defaultPath);
            } catch (Throwable $e) {
                $report->addInvalidFile($defaultLanguage, $relativePath, $e->getMessage());

                continue;
            }

            foreach ($languages as $language) {
                $path = $langPath . DIRECTORY_SEPARATOR . $language . DIRECTORY_SEPARATOR . $relativePath;

                if (! is_file($path)) {
                    $report->addMissingFile($language, $relativePath);

                    continue;
                }

                try {
                    $translated = $this->loader->load($path);
                } catch (Throwable $e) {
                    $report->addInvalidFile($language, $relativePath, $e->getMessage());

                    continue;
                }

                $report->addMissingKeys($language, $relativePath, self::findMissingKeys($default, $translated));
            }
        }

        return $report;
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
