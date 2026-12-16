<?php

declare(strict_types=1);

namespace TranslationChecker;

enum Check: string
{
    case Missing = 'missing';
    case Extra = 'extra';
    case Empty = 'empty';
    case Untranslated = 'untranslated';
    case Placeholders = 'placeholders';
    case Unused = 'unused';

    /**
     * Every check except "unused": it scans application code, so it can report false
     * positives and has to be requested explicitly.
     *
     * @return list<self>
     */
    public static function all(): array
    {
        return array_values(array_filter(self::cases(), fn (self $check) => $check !== self::Unused));
    }
}
