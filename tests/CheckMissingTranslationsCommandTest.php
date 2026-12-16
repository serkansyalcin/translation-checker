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
            ->expectsOutput('No translation problems found.')
            ->assertExitCode(0);
    }

    public function test_fails_and_prints_summary_when_keys_are_missing(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'x', 'b' => 'x']);
        $this->writeLang('tr', 'auth.php', ['a' => 'y']);

        $this->artisan('lang:check-missing', ['--path' => $this->langPath])
            ->expectsOutputToContain('Translation problems in [tr]:')
            ->expectsOutputToContain('- [tr]: missing keys: 1')
            ->assertExitCode(1);
    }

    public function test_extra_checks_are_opt_in(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'x']);
        $this->writeLang('tr', 'auth.php', ['a' => 'x', 'old' => 'y']);

        $this->artisan('lang:check-missing', ['--path' => $this->langPath])->assertExitCode(0);

        $this->artisan('lang:check-missing', ['--path' => $this->langPath, '--check' => ['extra']])
            ->expectsOutputToContain('- [tr]: extra keys: 1')
            ->assertExitCode(1);
    }

    public function test_unknown_check_is_rejected(): void
    {
        $this->artisan('lang:check-missing', ['--path' => $this->langPath, '--check' => ['nope']])
            ->assertExitCode(2);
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

    public function test_fix_adds_missing_keys_and_succeeds(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'x', 'b' => 'y']);
        $this->writeLang('tr', 'auth.php', ['a' => 'z']);

        $this->artisan('lang:check-missing', ['--path' => $this->langPath, '--fix' => true])
            ->expectsOutputToContain('Updated [tr] auth.php (+1 entries)')
            ->expectsOutput('No translation problems found.')
            ->assertExitCode(0);

        $this->assertSame(['a' => 'z', 'b' => 'y'], require "{$this->langPath}/tr/auth.php");
    }

    public function test_dry_run_leaves_files_untouched_and_fails(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'x', 'b' => 'y']);
        $this->writeLang('tr', 'auth.php', ['a' => 'z']);

        $this->artisan('lang:check-missing', ['--path' => $this->langPath, '--dry-run' => true])
            ->expectsOutputToContain('Would update [tr] auth.php (+1 entries)')
            ->assertExitCode(1);

        $this->assertSame(['a' => 'z'], require "{$this->langPath}/tr/auth.php");
    }

    public function test_fix_requires_missing_check(): void
    {
        $this->artisan('lang:check-missing', ['--path' => $this->langPath, '--fix' => true, '--check' => ['extra']])
            ->assertExitCode(2);
    }

    public function test_invalid_format_is_rejected(): void
    {
        $this->artisan('lang:check-missing', ['--path' => $this->langPath, '--format' => 'xml'])
            ->assertExitCode(2);
    }
}
