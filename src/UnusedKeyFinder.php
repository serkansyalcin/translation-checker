<?php

declare(strict_types=1);

namespace TranslationChecker;

use Throwable;

/**
 * Lists keys of the default language that no source file references.
 */
class UnusedKeyFinder
{
    /** Groups the framework reads on its own (validation rules, auth throttling, paginator, password broker). */
    public const FRAMEWORK_IGNORES = ['validation.*', 'auth.*', 'passwords.*', 'pagination.*'];

    public function __construct(
        private readonly TranslationLoader $loader = new TranslationLoader(),
        private readonly UsageScanner $scanner = new UsageScanner(),
    ) {
    }

    /**
     * @param list<string> $scanPaths Directories containing the application code.
     * @param list<string> $ignore    fnmatch patterns on the full key (e.g. "messages.*"), added to the framework ones.
     *
     * @return array<string, list<string>> File label => unused keys.
     */
    public function find(string $langPath, string $defaultLanguage, array $scanPaths, array $ignore = []): array
    {
        $usage = $this->scanner->scan($scanPaths, $langPath);
        $ignore = [...self::FRAMEWORK_IGNORES, ...$ignore];

        $result = [];

        foreach ($this->loader->files($langPath, $defaultLanguage) as $relativePath => $path) {
            try {
                $keys = array_keys(MissingTranslationChecker::flatten($this->loader->load($path)));
            } catch (Throwable) {
                continue;
            }

            $group = substr($relativePath, 0, -strlen('.php'));

            $result[$relativePath] = $this->unused($usage, $ignore, array_map(fn ($key) => [(string) $key, "$group.$key"], $keys));
        }

        $jsonPath = $this->loader->jsonPath($langPath, $defaultLanguage);

        if ($jsonPath !== null) {
            try {
                $keys = array_map('strval', array_keys($this->loader->loadJson($jsonPath)));

                $result["$defaultLanguage.json"] = $this->unused($usage, $ignore, array_map(fn ($key) => [$key, $key], $keys));
            } catch (Throwable) {
                // Invalid files are already reported by the main check.
            }
        }

        return array_filter($result);
    }

    /**
     * @param list<string>                      $ignore
     * @param list<array{0: string, 1: string}> $keys   Pairs of [displayed key, full key used in code].
     *
     * @return list<string>
     */
    private function unused(Usage $usage, array $ignore, array $keys): array
    {
        $unused = [];

        foreach ($keys as [$display, $full]) {
            if ($usage->isUsed($full) || $this->isIgnored($full, $ignore)) {
                continue;
            }

            $unused[] = $display;
        }

        return $unused;
    }

    /**
     * @param list<string> $patterns
     */
    private function isIgnored(string $key, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $key)) {
                return true;
            }
        }

        return false;
    }
}
