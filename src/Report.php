<?php

declare(strict_types=1);

namespace TranslationChecker;

class Report
{
    /** @var array<string, array<string, list<string>>> */
    private array $missingKeys = [];

    /** @var array<string, list<string>> */
    private array $missingFiles = [];

    /** @var array<string, array<string, string>> */
    private array $invalidFiles = [];

    public function addMissingFile(string $language, string $file): void
    {
        $this->missingFiles[$language][] = $file;
    }

    /**
     * @param list<string> $keys
     */
    public function addMissingKeys(string $language, string $file, array $keys): void
    {
        if ($keys !== []) {
            $this->missingKeys[$language][$file] = $keys;
        }
    }

    public function addInvalidFile(string $language, string $file, string $reason): void
    {
        $this->invalidFiles[$language][$file] = $reason;
    }

    public function isEmpty(): bool
    {
        return $this->missingKeys === [] && $this->missingFiles === [] && $this->invalidFiles === [];
    }

    /**
     * @return list<string>
     */
    public function languages(): array
    {
        $languages = array_unique([
            ...array_keys($this->missingKeys),
            ...array_keys($this->missingFiles),
            ...array_keys($this->invalidFiles),
        ]);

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
     * @return array<string, list<string>>
     */
    public function missingKeys(string $language): array
    {
        return $this->missingKeys[$language] ?? [];
    }

    /**
     * @return array<string, string>
     */
    public function invalidFiles(string $language): array
    {
        return $this->invalidFiles[$language] ?? [];
    }

    public function missingKeyCount(string $language): int
    {
        return array_sum(array_map('count', $this->missingKeys($language)));
    }

    /**
     * @return array<string, array{missing_files: list<string>, missing_keys: array<string, list<string>>, invalid_files: array<string, string>}>
     */
    public function toArray(): array
    {
        $result = [];

        foreach ($this->languages() as $language) {
            $result[$language] = [
                'missing_files' => $this->missingFiles($language),
                'missing_keys' => $this->missingKeys($language),
                'invalid_files' => $this->invalidFiles($language),
            ];
        }

        return $result;
    }
}
