<?php

declare(strict_types=1);

namespace TranslationChecker\Tests;

class CheckMissingTranslationsCommandTest extends TestCase
{
    public function test_succeeds_when_nothing_is_missing(): void
    {
        $this->writeLang('en', 'auth.php', ['k' => 'x']);
        $this->writeLang('tr', 'auth.php', ['k' => 'y']);

        $this->artisan('lang:check-missing', ['--path' => $this->langPath])
            ->expectsOutput('No missing translations found.')
            ->assertExitCode(0);
    }

    public function test_fails_and_prints_summary_when_keys_are_missing(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'x', 'b' => 'x']);
        $this->writeLang('tr', 'auth.php', ['a' => 'y']);

        $this->artisan('lang:check-missing', ['--path' => $this->langPath])
            ->expectsOutputToContain('Missing translations in [tr]:')
            ->expectsOutputToContain('- [tr]: 1 missing key(s)')
            ->assertExitCode(1);
    }

    public function test_json_format(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'x']);
        $this->writeLang('tr', 'auth.php', []);

        $this->artisan('lang:check-missing', ['--path' => $this->langPath, '--format' => 'json'])
            ->expectsOutputToContain('"missing_keys"')
            ->assertExitCode(1);
    }

    public function test_unknown_default_language_fails(): void
    {
        $this->artisan('lang:check-missing', ['--path' => $this->langPath, '--default' => 'xx'])
            ->assertExitCode(1);
    }

    public function test_invalid_format_is_rejected(): void
    {
        $this->artisan('lang:check-missing', ['--path' => $this->langPath, '--format' => 'xml'])
            ->assertExitCode(2);
    }
}
