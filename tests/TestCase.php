<?php

declare(strict_types=1);

namespace TranslationChecker\Tests;

use Illuminate\Filesystem\Filesystem;
use Orchestra\Testbench\TestCase as Orchestra;
use TranslationChecker\Providers\LangCheckerServiceProvider;

abstract class TestCase extends Orchestra
{
    protected string $langPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->langPath = sys_get_temp_dir() . '/translation-checker-' . uniqid();
        mkdir($this->langPath, 0777, true);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->langPath);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [LangCheckerServiceProvider::class];
    }

    /**
     * @param array<array-key, mixed>|string $content Array is exported as a PHP file, string is written as-is.
     */
    protected function writeLang(string $language, string $file, array|string $content): void
    {
        $path = "{$this->langPath}/$language/$file";

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents($path, is_array($content) ? '<?php return ' . var_export($content, true) . ';' : $content);
    }
}
