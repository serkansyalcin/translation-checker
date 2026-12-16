<?php

declare(strict_types=1);

namespace TranslationChecker\Tests;

use InvalidArgumentException;
use TranslationChecker\Check;
use TranslationChecker\MissingTranslationChecker;
use TranslationChecker\Report;

class MissingTranslationCheckerTest extends TestCase
{
    public function test_finds_nested_missing_keys(): void
    {
        $missing = MissingTranslationChecker::findMissingKeys(
            ['a' => 'A', 'b' => ['c' => 'C', 'd' => ['e' => 'E']]],
            ['b' => ['c' => 'C']],
        );

        $this->assertSame(['a', 'b.d.e'], $missing);
    }

    public function test_string_in_place_of_array_does_not_crash(): void
    {
        $missing = MissingTranslationChecker::findMissingKeys(['b' => ['c' => 'C']], ['b' => 'oops']);

        $this->assertSame(['b.c'], $missing);
    }

    public function test_reports_missing_files_keys_and_ignores_vendor_directory(): void
    {
        $this->writeLang('en', 'auth.php', ['failed' => 'x', 'nested' => ['a' => 'x']]);
        $this->writeLang('en', 'sub/deep.php', ['k' => 'x']);
        $this->writeLang('tr', 'auth.php', ['failed' => 'x', 'nested' => []]);
        $this->writeLang('vendor', 'pkg/en/messages.php', ['k' => 'x']);

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en');

        $this->assertSame(['tr'], $report->languages());
        $this->assertSame(['sub/deep.php'], $report->missingFiles('tr'));
        $this->assertSame(['auth.php' => ['nested.a']], $report->missingKeys('tr'));
    }

    public function test_invalid_translation_file_is_reported(): void
    {
        $this->writeLang('en', 'auth.php', ['k' => 'x']);
        $this->writeLang('tr', 'auth.php', '<?php return "nope";');

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en');

        $this->assertArrayHasKey('auth.php', $report->invalidFiles('tr'));
    }

    public function test_only_option_limits_languages(): void
    {
        $this->writeLang('en', 'auth.php', ['k' => 'x']);
        $this->writeLang('tr', 'auth.php', []);
        $this->writeLang('de', 'auth.php', []);

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en', ['de']);

        $this->assertSame(['de'], $report->languages());
    }

    public function test_compares_json_files(): void
    {
        $this->writeLang('en', 'auth.php', ['k' => 'x']);
        $this->writeLang('tr', 'auth.php', ['k' => 'x']);
        file_put_contents("{$this->langPath}/en.json", json_encode(['Welcome' => 'Welcome', 'Hi, :name.' => 'Hi']));
        file_put_contents("{$this->langPath}/tr.json", json_encode(['Welcome' => 'Hoş geldin']));
        file_put_contents("{$this->langPath}/de.json", '{broken');

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en');

        $this->assertSame(['tr.json' => ['Hi, :name.']], $report->missingKeys('tr'));
        $this->assertArrayHasKey('de.json', $report->invalidFiles('de'));
        $this->assertSame(['auth.php'], $report->missingFiles('de'));
    }

    public function test_json_only_default_language_is_supported(): void
    {
        file_put_contents("{$this->langPath}/en.json", json_encode(['A' => 'A']));

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en');

        $this->assertTrue($report->isEmpty());
    }

    public function test_json_language_missing_file_is_reported(): void
    {
        file_put_contents("{$this->langPath}/en.json", json_encode(['A' => 'A']));
        $this->writeLang('tr', 'auth.php', ['k' => 'x']);

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en');

        $this->assertSame(['tr.json'], $report->missingFiles('tr'));
    }

    public function test_checks_vendor_package_overrides(): void
    {
        $this->writeLang('en', 'auth.php', ['k' => 'x']);
        $this->writeLang('vendor/pkg/en', 'messages.php', ['a' => 'x', 'b' => 'x']);
        $this->writeLang('vendor/pkg/tr', 'messages.php', ['a' => 'x']);
        $this->writeLang('vendor/other/en', 'messages.php', ['a' => 'x']);

        $checker = new MissingTranslationChecker();

        $report = $checker->check($this->langPath, 'en');
        $this->assertSame(['vendor/pkg/messages.php' => ['b']], $report->missingKeys('tr'));
        $this->assertSame(['tr'], $report->languages());

        $this->assertTrue($checker->check($this->langPath, 'en', null, false)->isEmpty());
    }

    public function test_extra_keys_and_files_are_reported_only_when_requested(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'x']);
        $this->writeLang('tr', 'auth.php', ['a' => 'x', 'nested' => ['old' => 'y']]);
        $this->writeLang('tr', 'legacy.php', ['k' => 'x']);

        $checker = new MissingTranslationChecker();

        $this->assertTrue($checker->check($this->langPath, 'en')->isEmpty());

        $report = $checker->check($this->langPath, 'en', checks: [Check::Extra]);

        $this->assertSame(['auth.php' => ['nested.old']], $report->keyIssues(Report::EXTRA_KEYS, 'tr'));
        $this->assertSame(['legacy.php'], $report->extraFiles('tr'));
    }

    public function test_reports_empty_values(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'x', 'b' => '']);
        $this->writeLang('tr', 'auth.php', ['a' => '  ', 'b' => '']);

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en', checks: [Check::Empty]);

        $this->assertSame(['auth.php' => ['a']], $report->keyIssues(Report::EMPTY_VALUES, 'tr'));
    }

    public function test_reports_untranslated_values_but_ignores_placeholder_only_values(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'Hello', 'b' => ':count', 'c' => '404', 'd' => 'Hi']);
        $this->writeLang('tr', 'auth.php', ['a' => 'Hello', 'b' => ':count', 'c' => '404', 'd' => 'Selam']);

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en', checks: [Check::Untranslated]);

        $this->assertSame(['auth.php' => ['a']], $report->keyIssues(Report::UNTRANSLATED, 'tr'));
    }

    public function test_reports_placeholder_mismatch(): void
    {
        $this->writeLang('en', 'auth.php', [
            'ok' => 'Hello :name, you have :count',
            'lost' => 'Hello :name',
            'renamed' => 'Total :count at 10:30',
        ]);
        $this->writeLang('tr', 'auth.php', [
            'ok' => ':count var, merhaba :name',
            'lost' => 'Merhaba',
            'renamed' => 'Toplam :total 10:30',
        ]);

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en', checks: [Check::Placeholders]);

        $this->assertSame(
            ['auth.php' => ['lost (missing :name)', 'renamed (missing :count; unexpected :total)']],
            $report->keyIssues(Report::PLACEHOLDER_MISMATCH, 'tr'),
        );
    }

    public function test_missing_default_language_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new MissingTranslationChecker())->check($this->langPath, 'en');
    }
}
