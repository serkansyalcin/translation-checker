<?php

declare(strict_types=1);

namespace TranslationChecker\Providers;

use Illuminate\Support\ServiceProvider;
use TranslationChecker\Console\Commands\CheckMissingTranslations;

class LangCheckerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckMissingTranslations::class,
            ]);
        }
    }
}
