<?php

declare(strict_types=1);

namespace TranslationChecker;

use Illuminate\Filesystem\Filesystem;
use Throwable;

/**
 * Adds the files and keys reported as missing, using the default language as source.
 *
 * Rewritten PHP files are regenerated from their data, so comments and custom formatting are lost.
 * Files that contain code (not just a plain array) are never touched.
 */
class TranslationFixer
{
    public function __construct(
        private readonly TranslationLoader $loader = new TranslationLoader(),
        private readonly Filesystem $files = new Filesystem(),
    ) {
    }

    /**
     * @param bool $emptyValues Add empty strings instead of copying the default language's text.
     * @param bool $dryRun      Only compute the result, do not write anything.
     *
     * @return list<Fix>
     */
    public function fix(Report $report, bool $emptyValues = false, bool $dryRun = false): array
    {
        $fixes = [];

        foreach ($report->fixPlans() as $plan) {
            $isJson = $plan['format'] === 'json';

            try {
                $default = $isJson ? $this->loader->loadJson($plan['source']) : $this->loader->load($plan['source']);

                if ($plan['create']) {
                    $content = $emptyValues ? self::blank($default) : $default;
                    $added = self::countLeaves($content);
                    $action = Fix::CREATED;
                } else {
                    if (! $isJson && ! self::isPlainArrayFile($this->files->get($plan['target']))) {
                        $fixes[] = new Fix($plan['language'], $plan['file'], Fix::SKIPPED, 0, 'File contains code or unsupported syntax; add the keys manually.');

                        continue;
                    }

                    $current = $isJson ? $this->loader->loadJson($plan['target']) : $this->loader->load($plan['target']);

                    [$content, $added] = self::merge($default, $current, $emptyValues);
                    $action = Fix::UPDATED;

                    if ($added === 0) {
                        continue;
                    }
                }

                if (! $dryRun) {
                    $this->files->ensureDirectoryExists(dirname($plan['target']));
                    $this->files->put($plan['target'], $isJson ? self::exportJson($content) : self::exportPhp($content));
                }

                $fixes[] = new Fix($plan['language'], $plan['file'], $action, $added);
            } catch (Throwable $e) {
                $fixes[] = new Fix($plan['language'], $plan['file'], Fix::SKIPPED, 0, $e->getMessage());
            }
        }

        return $fixes;
    }

    /**
     * Appends keys that exist in $default but not in $current, keeping the existing order and values.
     *
     * @param array<array-key, mixed> $default
     * @param array<array-key, mixed> $current
     *
     * @return array{0: array<array-key, mixed>, 1: int} Merged array and number of added entries.
     */
    private static function merge(array $default, array $current, bool $emptyValues): array
    {
        $added = 0;

        foreach ($default as $key => $value) {
            if (! array_key_exists($key, $current)) {
                $current[$key] = $emptyValues ? self::blank($value) : $value;
                $added += is_array($value) ? self::countLeaves($value) : 1;
            } elseif (is_array($value) && is_array($current[$key])) {
                [$current[$key], $count] = self::merge($value, $current[$key], $emptyValues);
                $added += $count;
            }
        }

        return [$current, $added];
    }

    private static function blank(mixed $value): mixed
    {
        return is_array($value) ? array_map(self::blank(...), $value) : '';
    }

    /**
     * @param array<array-key, mixed> $array
     */
    private static function countLeaves(array $array): int
    {
        $count = 0;

        foreach ($array as $value) {
            $count += is_array($value) ? self::countLeaves($value) : 1;
        }

        return $count;
    }

    /**
     * True when the file only contains `return [ ...literals... ];` (comments are allowed).
     */
    private static function isPlainArrayFile(string $code): bool
    {
        $allowedTokens = [
            T_OPEN_TAG, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_RETURN, T_ARRAY, T_DOUBLE_ARROW,
            T_CONSTANT_ENCAPSED_STRING, T_LNUMBER, T_DNUMBER,
        ];

        foreach (token_get_all($code) as $token) {
            if (is_string($token)) {
                if (! str_contains('[](),;-+', $token)) {
                    return false;
                }

                continue;
            }

            if ($token[0] === T_STRING && in_array(strtolower($token[1]), ['true', 'false', 'null'], true)) {
                continue;
            }

            if (! in_array($token[0], $allowedTokens, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function exportPhp(array $data): string
    {
        return "<?php\n\nreturn " . self::exportArray($data, 0) . ";\n";
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function exportArray(array $data, int $depth): string
    {
        if ($data === []) {
            return '[]';
        }

        $indent = str_repeat('    ', $depth + 1);
        $isList = array_is_list($data);
        $lines = [];

        foreach ($data as $key => $value) {
            $exported = is_array($value) ? self::exportArray($value, $depth + 1) : var_export($value, true);

            $lines[] = $indent . ($isList ? '' : var_export($key, true) . ' => ') . $exported . ',';
        }

        return "[\n" . implode("\n", $lines) . "\n" . str_repeat('    ', $depth) . ']';
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function exportJson(array $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    }
}
