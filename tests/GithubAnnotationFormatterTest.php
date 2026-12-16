<?php

declare(strict_types=1);

namespace TranslationChecker\Tests;

use TranslationChecker\Check;
use TranslationChecker\GithubAnnotationFormatter;
use TranslationChecker\MissingTranslationChecker;

class GithubAnnotationFormatterTest extends TestCase
{
    public function test_formats_annotations_with_relative_paths_and_escaping(): void
    {
        $this->writeLang('en', 'auth.php', ['a' => 'A', 'b' => 'B', 'c' => 'Hello :name', 'd' => 'x']);
        $this->writeLang('en', 'only.php', ['k' => 'v']);
        $this->writeLang('tr', 'auth.php', ['c' => 'Merhaba', 'd' => '', 'extra' => 'x']);

        $report = (new MissingTranslationChecker())->check($this->langPath, 'en', checks: Check::all());

        $lines = (new GithubAnnotationFormatter())->format($report, $this->langPath);

        $this->assertContains('::error file=en/only.php,title=Missing translation file::[tr] only.php does not exist (it exists in the default language).', $lines);
        $this->assertContains('::error file=tr/auth.php,title=Missing keys::[tr] auth.php: a, b', $lines);
        $this->assertContains('::error file=tr/auth.php,title=Placeholder mismatch::[tr] auth.php: c (missing :name)', $lines);
        $this->assertContains('::warning file=tr/auth.php,title=Empty values::[tr] auth.php: d', $lines);
        $this->assertContains('::warning file=tr/auth.php,title=Extra keys (not in default language)::[tr] auth.php: extra', $lines);
    }

    public function test_long_lists_are_truncated_and_special_characters_escaped(): void
    {
        $keys = [];
        foreach (range(1, 25) as $i) {
            $keys["k$i"] = 'v';
        }

        $this->writeLang('en', 'auth.php', $keys);
        $this->writeLang('tr', 'auth.php', []);
        $this->writeLang('de', 'we:ird,name.php', ['a' => 'x']);
        $this->writeLang('en', 'we:ird,name.php', ['a' => 'x', 'b' => "line\nbreak 100%"]);

        $lines = (new GithubAnnotationFormatter())->format((new MissingTranslationChecker())->check($this->langPath, 'en'));
        $output = implode("\n", $lines);

        $this->assertStringContainsString('k20 ... and 5 more', $output);
        $this->assertStringNotContainsString('k21,', $output);
        $this->assertStringContainsString('we%3Aird%2Cname.php', $output);
    }
}
