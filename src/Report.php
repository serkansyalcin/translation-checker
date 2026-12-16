<?php

declare(strict_types=1);

namespace TranslationChecker;

class Report
{
    public const MISSING_KEYS = 'missing_keys';
    public const EXTRA_KEYS = 'extra_keys';
    public const EMPTY_VALUES = 'empty_values';
    public const UNTRANSLATED = 'untranslated';
    public const PLACEHOLDER_MISMATCH = 'placeholder_mismatch';
    public const UNUSED_KEYS = 'unused_keys';

    /** Key level issue types and their human readable labels. */
    public const KEY_ISSUES = [
        self::MISSING_KEYS => 'Missing keys',
        self::EXTRA_KEYS => 'Extra keys (not in default language)',
        self::EMPTY_VALUES => 'Empty values',
        self::UNTRANSLATED => 'Untranslated (same as default language)',
        self::PLACEHOLDER_MISMATCH => 'Placeholder mismatch',
        self::UNUSED_KEYS => 'Unused keys (not found in code)',
    ];

    /** @var array<string, array<string, array<string, list<string>>>> type => language => file => keys */
    private array $keyIssues = [];

    /** @var array<string, list<string>> */
    private array $missingFiles = [];

    /** @var array<string, list<string>> */
    private array $extraFiles = [];

    /** @var array<string, array<string, string>> */
    private array $invalidFiles = [];

    /** @var list<array{language: string, file: string, format: string, source: string, target: string, create: bool}> */
    private array $fixPlans = [];

    /** @var array<string, array<string, string>> language => file label => absolute path */
    private array $paths = [];

    public function setPath(string $language, string $file, string $path): void
    {
        $this->paths[$language][$file] = $path;
    }

    /**
     * Absolute path of a reported file, or of the default language file when the file itself is missing.
     */
    public function path(string $language, string $file): ?string
    {
        if (isset($this->paths[$language][$file])) {
            return $this->paths[$language][$file];
        }

        foreach ($this->fixPlans as $plan) {
            if ($plan['language'] === $language && $plan['file'] === $file) {
                return $plan['source'];
            }
        }

        return null;
    }

    /**
     * Remembers where a missing file/keys can be fixed from (used by --fix).
     */
    public function addFixPlan(string $language, string $file, string $format, string $source, string $target, bool $create): void
    {
        $this->fixPlans[] = [
            'language' => $language,
            'file' => $file,
            'format' => $format,
            'source' => $source,
            'target' => $target,
            'create' => $create,
        ];
    }

    /**
     * @return list<array{language: string, file: string, format: string, source: string, target: string, create: bool}>
     */
    public function fixPlans(): array
    {
        return $this->fixPlans;
    }

    public function addMissingFile(string $language, string $file): void
    {
        $this->missingFiles[$language][] = $file;
    }

    public function addExtraFile(string $language, string $file): void
    {
        $this->extraFiles[$language][] = $file;
    }

    /**
     * @param list<string> $keys
     */
    public function addMissingKeys(string $language, string $file, array $keys): void
    {
        $this->addKeyIssues(self::MISSING_KEYS, $language, $file, $keys);
    }

    /**
     * @param self::*      $type
     * @param list<string> $entries
     */
    public function addKeyIssues(string $type, string $language, string $file, array $entries): void
    {
        if ($entries !== []) {
            $this->keyIssues[$type][$language][$file] = $entries;
        }
    }

    public function addInvalidFile(string $language, string $file, string $reason): void
    {
        $this->invalidFiles[$language][$file] = $reason;
    }

    public function isEmpty(): bool
    {
        return $this->keyIssues === [] && $this->missingFiles === [] && $this->extraFiles === [] && $this->invalidFiles === [];
    }

    /**
     * @return list<string>
     */
    public function languages(): array
    {
        $languages = [
            ...array_keys($this->missingFiles),
            ...array_keys($this->extraFiles),
            ...array_keys($this->invalidFiles),
        ];

        foreach ($this->keyIssues as $byLanguage) {
            array_push($languages, ...array_keys($byLanguage));
        }

        $languages = array_values(array_unique($languages));
        sort($languages);

        return $languages;
    }

    /**
     * @return list<string>
     */
    public function missingFiles(string $language): array
    {
        return $this->missingFiles[$language] ?? [];
    }

    /**
     * @return list<string>
     */
    public function extraFiles(string $language): array
    {
        return $this->extraFiles[$language] ?? [];
    }

    /**
     * @return array<string, string>
     */
    public function invalidFiles(string $language): array
    {
        return $this->invalidFiles[$language] ?? [];
    }

    /**
     * @return array<string, list<string>>
     */
    public function keyIssues(string $type, string $language): array
    {
        return $this->keyIssues[$type][$language] ?? [];
    }

    /**
     * @return array<string, list<string>>
     */
    public function missingKeys(string $language): array
    {
        return $this->keyIssues(self::MISSING_KEYS, $language);
    }

    public function keyIssueCount(string $type, string $language): int
    {
        return array_sum(array_map('count', $this->keyIssues($type, $language)));
    }

    public function missingKeyCount(string $language): int
    {
        return $this->keyIssueCount(self::MISSING_KEYS, $language);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function toArray(): array
    {
        $result = [];

        foreach ($this->languages() as $language) {
            $entry = [
                'missing_files' => $this->missingFiles($language),
                'extra_files' => $this->extraFiles($language),
                'invalid_files' => $this->invalidFiles($language),
            ];

            foreach (array_keys(self::KEY_ISSUES) as $type) {
                $entry[$type] = $this->keyIssues($type, $language);
            }

            $result[$language] = $entry;
        }

        return $result;
    }
}
