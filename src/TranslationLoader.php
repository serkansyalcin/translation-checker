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
     * Language codes that have a folder in the given directory (the "vendor" folder is not a language).
     *
     * @return list<string>
     */
    public function languageDirectories(string $langPath): array
    {
        if (! $this->files->isDirectory($langPath)) {
            return [];
        }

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
     * Language codes found either as a folder (en/) or as a JSON file (en.json).
     *
     * @return list<string>
     */
    public function languages(string $langPath): array
    {
        $languages = $this->languageDirectories($langPath);

        foreach ($this->files->isDirectory($langPath) ? $this->files->files($langPath) : [] as $file) {
            if ($file->getExtension() === 'json') {
                $languages[] = $file->getBasename('.json');
            }
        }

        $languages = array_values(array_unique($languages));
        sort($languages);

        return $languages;
    }

    /**
     * Installed package overrides live in lang/vendor/{package}.
     *
     * @return list<string>
     */
    public function vendorPackages(string $langPath): array
    {
        $vendorPath = $langPath . DIRECTORY_SEPARATOR . 'vendor';

        if (! $this->files->isDirectory($vendorPath)) {
            return [];
        }

        $packages = array_map('basename', $this->files->directories($vendorPath));
        sort($packages);

        return $packages;
    }

    public function jsonPath(string $langPath, string $language): ?string
    {
        $path = $langPath . DIRECTORY_SEPARATOR . $language . '.json';

        return $this->files->isFile($path) ? $path : null;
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

    /**
     * @return array<string, mixed>
     *
     * @throws UnexpectedValueException when the file is not a valid JSON object.
     */
    public function loadJson(string $path): array
    {
        $content = json_decode($this->files->get($path), true);

        if (! is_array($content)) {
            throw new UnexpectedValueException("Translation file [$path] must contain a valid JSON object.");
        }

        return $content;
    }
}
