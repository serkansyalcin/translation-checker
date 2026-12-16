<?php

declare(strict_types=1);

namespace TranslationChecker\Providers;

use Illuminate\Support\ServiceProvider;
use TranslationChecker\Console\Commands\CheckMissingTranslations;

class LangCheckerServiceProvider extends ServiceProvider
{
    private const CONFIG = __DIR__ . '/../../config/translation-checker.php';

    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG, 'translation-checker');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([self::CONFIG => $this->app->configPath('translation-checker.php')], 'translation-checker-config');

            $this->commands([
                CheckMissingTranslations::class,
            ]);
        }
    }
}
