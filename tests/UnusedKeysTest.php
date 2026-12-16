<?php

declare(strict_types=1);

namespace TranslationChecker\Tests;

use TranslationChecker\UnusedKeyFinder;
use TranslationChecker\UsageScanner;

class UnusedKeysTest extends TestCase
{
    public function test_extracts_literal_and_dynamic_keys(): void
    {
        $code = <<<'CODE'
        {{ __('messages.welcome') }}
        @lang("messages.bye")
        trans_choice('items.count', 2)
        \Lang::get('auth.failed')
        __('status.' . $status)
        __("role.$role.label")
        trans(`js.${name}`)
        __('pkg::file.key')
        $this->translator->trans('ignored.method')
        my__('ignored.suffix')
        __($dynamic)
        __('it\'s.key')
        CODE;

        $found = (new UsageScanner())->extract($code);

        $this->assertSame([
            ['messages.welcome', false],
            ['messages.bye', false],
            ['items.count', false],
            ['auth.failed', false],
            ['status.', true],
            ['role.', true],
            ['js.', true],
            ["it's.key", false],
        ], $found);
    }

    public function test_finds_unused_php_and_json_keys(): void
    {
        $this->writeLang('en', 'messages.php', [
            'used' => 'x',
            'unused' => 'x',
            'group' => ['a' => 'x'],
            'status' => ['active' => 'x'],
        ]);
        $this->writeLang('en', 'validation.php', ['required' => 'x']);
        file_put_contents("{$this->langPath}/en.json", json_encode(['Used text' => 'x', 'Unused text' => 'x']));

        $code = "{$this->langPath}/../code-" . basename($this->langPath);
        mkdir($code);
        file_put_contents("$code/view.blade.php", "{{ __('messages.used') }} {{ __('Used text') }} {{ __('messages.group') }} {{ __('messages.status.' . \$s) }}");

        try {
            $unused = (new UnusedKeyFinder())->find($this->langPath, 'en', [$code]);
        } finally {
            unlink("$code/view.blade.php");
            rmdir($code);
        }

        $this->assertSame(['messages.php' => ['unused'], 'en.json' => ['Unused text']], $unused);
    }

    public function test_ignore_patterns_are_applied(): void
    {
        $this->writeLang('en', 'messages.php', ['unused' => 'x']);
        $code = sys_get_temp_dir() . '/code-' . basename($this->langPath);
        mkdir($code);

        try {
            $unused = (new UnusedKeyFinder())->find($this->langPath, 'en', [$code], ['messages.*']);
        } finally {
            rmdir($code);
        }

        $this->assertSame([], $unused);
    }

    public function test_command_reports_unused_keys(): void
    {
        $this->writeLang('en', 'messages.php', ['unused' => 'x']);
        $code = sys_get_temp_dir() . '/code-' . basename($this->langPath);
        mkdir($code);

        try {
            $this->artisan('lang:check-missing', ['--path' => $this->langPath, '--check' => ['unused'], '--scan' => [$code]])
                ->expectsOutputToContain('Unused keys (not found in code):')
                ->expectsOutputToContain('- unused')
                ->assertExitCode(1);
        } finally {
            rmdir($code);
        }
    }
}
