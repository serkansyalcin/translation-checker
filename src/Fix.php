<?php

declare(strict_types=1);

namespace TranslationChecker;

final class Fix
{
    public const CREATED = 'created';
    public const UPDATED = 'updated';
    public const SKIPPED = 'skipped';

    /**
     * @param self::* $action
     * @param int     $added  Number of translation entries added.
     */
    public function __construct(
        public readonly string $language,
        public readonly string $file,
        public readonly string $action,
        public readonly int $added = 0,
        public readonly ?string $reason = null,
    ) {
    }

    /**
     * @return array{language: string, file: string, action: string, added: int, reason: ?string}
     */
    public function toArray(): array
    {
        return [
            'language' => $this->language,
            'file' => $this->file,
            'action' => $this->action,
            'added' => $this->added,
            'reason' => $this->reason,
        ];
    }
}
