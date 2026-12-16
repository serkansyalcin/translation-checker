<?php

declare(strict_types=1);

namespace TranslationChecker\Tests;

use InvalidArgumentException;
use TranslationChecker\MissingTranslationChecker;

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

    public function test_missing_default_language_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new MissingTranslationChecker())->check($this->langPath, 'en');
    }
}
