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

    /**
     * @return list<self>
     */
    public static function all(): array
    {
        return self::cases();
    }
}
