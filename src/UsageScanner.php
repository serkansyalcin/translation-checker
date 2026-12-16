<?php

declare(strict_types=1);

namespace TranslationChecker;

use Symfony\Component\Finder\Finder;

/**
 * Finds translation keys referenced in source code: __(), trans(), trans_choice(), Lang::get(), @lang, @choice.
 *
 * Only string literals can be detected. Keys built at runtime are matched by their static prefix
 * (__('status.' . $x) or __("status.$x") use "status."); fully dynamic calls like __($key) are invisible.
 */
class UsageScanner
{
    private const PATTERN = <<<'REGEX'
    /(?<![\w$>:])(?:__|trans_choice|trans|Lang::(?:get|has|choice|hasForLocale)|@lang|@choice)\s*\(\s*(?<q>['"`])(?<key>(?:\\.|(?!\k<q>)[^\\\r\n])*)\k<q>(?<concat>\s*\.)?/
    REGEX;

    private const EXTENSIONS = ['*.php', '*.js', '*.jsx', '*.ts', '*.tsx', '*.vue'];

    /**
     * @param list<string> $paths   Directories to scan (missing ones are skipped).
     * @param string|null  $exclude Directory that is never scanned (the lang directory).
     */
    public function scan(array $paths, ?string $exclude = null): Usage
    {
        $paths = array_values(array_filter($paths, 'is_dir'));

        if ($paths === []) {
            return new Usage();
        }

        $exclude = $exclude !== null ? realpath($exclude) : false;

        $finder = (new Finder())
            ->files()
            ->in($paths)
            ->name(self::EXTENSIONS)
            ->exclude(['vendor', 'node_modules', 'storage'])
            ->size('< 1000K')
            ->filter(fn (\SplFileInfo $file) => $exclude === false || ! str_starts_with((string) $file->getRealPath(), $exclude . DIRECTORY_SEPARATOR));

        $keys = [];
        $prefixes = [];

        foreach ($finder as $file) {
            foreach ($this->extract($file->getContents()) as [$key, $dynamic]) {
                if ($dynamic) {
                    $prefixes[$key] = true;
                } else {
                    $keys[$key] = true;
                }
            }
        }

        return new Usage($keys, $prefixes);
    }

    /**
     * @return list<array{0: string, 1: bool}> Key (or dynamic prefix) and whether it is a prefix.
     */
    public function extract(string $code): array
    {
        if (preg_match_all(self::PATTERN, $code, $matches, PREG_SET_ORDER) === 0) {
            return [];
        }

        $result = [];

        foreach ($matches as $match) {
            $key = str_replace(['\\\'', '\\"', '\\`'], ['\'', '"', '`'], $match['key']);
            $dynamic = ($match['concat'] ?? '') !== '';

            if ($match['q'] !== '\'' && preg_match('/\$\{|\{\$|\$[A-Za-z_]/', $key, $m, PREG_OFFSET_CAPTURE)) {
                $key = substr($key, 0, $m[0][1]);
                $dynamic = true;
            }

            // Namespaced package keys (vendor::file.key) are not part of the application's lang files.
            if ($key === '' || str_contains($key, '::')) {
                continue;
            }

            $result[] = [$key, $dynamic];
        }

        return $result;
    }
}
