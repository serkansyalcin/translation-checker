<?php

declare(strict_types=1);

namespace TranslationChecker;

use Illuminate\Filesystem\Filesystem;
use UnexpectedValueException;

class TranslationLoader
{
    public function __construct(private readonly Filesystem $files = new Filesystem())
    {
    }

    /**
     * Language codes found in the lang directory (the "vendor" folder is not a language).
     *
     * @return list<string>
     */
    public function languages(string $langPath): array
    {
        $languages = [];

        foreach ($this->files->directories($langPath) as $directory) {
            $name = basename($directory);

            if ($name !== 'vendor') {
                $languages[] = $name;
            }
        }

        sort($languages);

        return $languages;
    }

    /**
     * PHP translation files of a language, keyed by their relative path (e.g. "auth.php").
     *
     * @return array<string, string>
     */
    public function files(string $langPath, string $language): array
    {
        $directory = $langPath . DIRECTORY_SEPARATOR . $language;

        if (! $this->files->isDirectory($directory)) {
            return [];
        }

        $result = [];

        foreach ($this->files->allFiles($directory) as $file) {
            if ($file->getExtension() === 'php') {
                $result[str_replace('\\', '/', $file->getRelativePathname())] = $file->getRealPath();
            }
        }

        ksort($result);

        return $result;
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws UnexpectedValueException when the file does not return an array.
     */
    public function load(string $path): array
    {
        $content = (static fn () => require $path)();

        if (! is_array($content)) {
            throw new UnexpectedValueException("Translation file [$path] must return an array.");
        }

        return $content;
    }
}
