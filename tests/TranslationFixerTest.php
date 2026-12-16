<?php

declare(strict_types=1);

namespace TranslationChecker\Tests;

use TranslationChecker\Check;
use TranslationChecker\Fix;
use TranslationChecker\MissingTranslationChecker;
use TranslationChecker\TranslationFixer;

class TranslationFixerTest extends TestCase
{
    private function fix(bool $emptyValues = false, bool $dryRun = false): array
    {
        $report = (new MissingTranslationChecker())->check($this->langPath, 'en');

        return (new TranslationFixer())->fix($report, $emptyValues, $dryRun);
    }

    private function assertClean(): void
    {
        $this->assertTrue((new MissingTranslationChecker())->check($this->langPath, 'en')->isEmpty());
    }

    public function test_adds_missing_keys_and_keeps_existing_values(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'A', 'nested' => ['x' => 'X', 'y' => 'Y'], 'b' => 'B']);
        $this->writeLang('tr', 'auth.php', ['a' => 'Ae', 'nested' => ['x' => 'Xe']]);

        $fixes = $this->fix();

        $this->assertSame([Fix::UPDATED], array_map(fn (Fix $f) => $f->action, $fixes));
        $this->assertSame(2, $fixes[0]->added);
        $this->assertSame(
            ['a' => 'Ae', 'nested' => ['x' => 'Xe', 'y' => 'Y'], 'b' => 'B'],
            require "{$this->langPath}/tr/auth.php",
        );
        $this->assertClean();
    }

    public function test_creates_missing_php_json_and_vendor_files(): void
    {
        $this->writeLang('en', 'sub/deep.php', ['list' => ['one', 'two'], 'n' => 3]);
        $this->writeLang('tr', 'other.php', []);
        $this->writeLang('en', 'other.php', []);
        file_put_contents("{$this->langPath}/en.json", json_encode(['Hi' => 'Hi', 'ü' => 'ü/']));
        file_put_contents("{$this->langPath}/tr.json", json_encode(['Hi' => 'Selam']));
        $this->writeLang('vendor/pkg/en', 'm.php', ['k' => 'v']);
        $this->writeLang('vendor/pkg/tr', 'x.php', []);
        $this->writeLang('vendor/pkg/en', 'x.php', []);

        $this->fix();

        $this->assertSame(['list' => ['one', 'two'], 'n' => 3], require "{$this->langPath}/tr/sub/deep.php");
        $this->assertSame(['k' => 'v'], require "{$this->langPath}/vendor/pkg/tr/m.php");
        $this->assertSame(['Hi' => 'Selam', 'ü' => 'ü/'], json_decode(file_get_contents("{$this->langPath}/tr.json"), true));
        $this->assertStringContainsString('ü/', file_get_contents("{$this->langPath}/tr.json"));
        $this->assertClean();
    }

    public function test_empty_mode_adds_empty_strings(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'A', 'n' => ['x' => 'X']]);
        $this->writeLang('tr', 'auth.php', []);

        $this->fix(emptyValues: true);

        $this->assertSame(['a' => '', 'n' => ['x' => '']], require "{$this->langPath}/tr/auth.php");
    }

    public function test_dry_run_does_not_write(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'A']);
        $this->writeLang('tr', 'auth.php', []);
        $this->writeLang('de', 'auth.php', ['a' => 'x']);
        $this->writeLang('en', 'new.php', ['k' => 'v']);

        $fixes = $this->fix(dryRun: true);

        $this->assertNotEmpty($fixes);
        $this->assertSame([], require "{$this->langPath}/tr/auth.php");
        $this->assertFileDoesNotExist("{$this->langPath}/tr/new.php");
    }

    public function test_files_with_code_are_skipped(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'A', 'b' => 'B']);
        $code = "<?php return ['a' => strtoupper('x')];";
        $this->writeLang('tr', 'auth.php', $code);

        $fixes = $this->fix();

        $this->assertSame([Fix::SKIPPED], array_map(fn (Fix $f) => $f->action, $fixes));
        $this->assertSame($code, file_get_contents("{$this->langPath}/tr/auth.php"));
    }

    public function test_files_with_comments_are_still_fixed(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'A', 'b' => 'B']);
        $this->writeLang('tr', 'auth.php', "<?php\n\n// comment\nreturn [\n    'a' => \"Ae\",\n];\n");

        $this->fix();

        $this->assertSame(['a' => 'Ae', 'b' => 'B'], require "{$this->langPath}/tr/auth.php");
    }

    public function test_only_missing_check_is_fixable(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'A']);
        $this->writeLang('tr', 'auth.php', []);

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en', checks: [Check::Extra]);

        $this->assertSame([], (new TranslationFixer())->fix($report));
    }
}
