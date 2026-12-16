<?php

declare(strict_types=1);

namespace TranslationChecker;

/**
 * Turns a report into GitHub Actions workflow commands (::error / ::warning),
 * which GitHub shows as annotations on the pull request.
 *
 * @see https://docs.github.com/en/actions/using-workflows/workflow-commands-for-github-actions
 */
class GithubAnnotationFormatter
{
    private const MAX_ENTRIES = 20;

    /** Issue types that make the build fail are errors, the rest are warnings. */
    private const ERRORS = [Report::MISSING_KEYS, Report::PLACEHOLDER_MISMATCH];

    /**
     * @param string|null $basePath Project root; paths are printed relative to it as GitHub expects.
     *
     * @return list<string>
     */
    public function format(Report $report, ?string $basePath = null): array
    {
        $lines = [];

        foreach ($report->languages() as $language) {
            foreach ($report->missingFiles($language) as $file) {
                $lines[] = $this->command('error', $report->path($language, $file), $basePath, 'Missing translation file', "[$language] $file does not exist (it exists in the default language).");
            }

            foreach ($report->extraFiles($language) as $file) {
                $lines[] = $this->command('warning', $report->path($language, $file), $basePath, 'Extra translation file', "[$language] $file does not exist in the default language.");
            }

            foreach ($report->invalidFiles($language) as $file => $reason) {
                $lines[] = $this->command('error', $report->path($language, $file), $basePath, 'Invalid translation file', "[$language] $file: $reason");
            }

            foreach (Report::KEY_ISSUES as $type => $title) {
                foreach ($report->keyIssues($type, $language) as $file => $entries) {
                    $shown = array_slice($entries, 0, self::MAX_ENTRIES);
                    $more = count($entries) - count($shown);

                    $message = "[$language] $file: " . implode(', ', $shown) . ($more > 0 ? " ... and $more more" : '');

                    $lines[] = $this->command(
                        in_array($type, self::ERRORS, true) ? 'error' : 'warning',
                        $report->path($language, $file),
                        $basePath,
                        $title,
                        $message,
                    );
                }
            }
        }

        return $lines;
    }

    private function command(string $level, ?string $path, ?string $basePath, string $title, string $message): string
    {
        $properties = [];

        if ($path !== null) {
            if ($basePath !== null && str_starts_with($path, rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR)) {
                $path = substr($path, strlen(rtrim($basePath, '/\\')) + 1);
            }

            $properties[] = 'file=' . $this->escape(str_replace('\\', '/', $path), true);
        }

        $properties[] = 'title=' . $this->escape($title, true);

        return "::$level " . implode(',', $properties) . '::' . $this->escape($message);
    }

    private function escape(string $value, bool $property = false): string
    {
        $value = str_replace(['%', "\r", "\n"], ['%25', '%0D', '%0A'], $value);

        return $property ? str_replace([':', ','], ['%3A', '%2C'], $value) : $value;
    }
}
