<?php

declare(strict_types=1);

namespace TranslationChecker;

final class Usage
{
    /**
     * @param array<string, true> $keys     Keys used literally, e.g. "auth.failed" or "Welcome".
     * @param array<string, true> $prefixes Start of keys built dynamically, e.g. "status." for __('status.' . $x).
     */
    public function __construct(
        private readonly array $keys = [],
        private readonly array $prefixes = [],
    ) {
    }

    /**
     * A key counts as used when it is referenced directly, when one of its parents is
     * referenced (e.g. __('auth') returns the whole group) or when a dynamic prefix matches it.
     */
    public function isUsed(string $key): bool
    {
        if (isset($this->keys[$key])) {
            return true;
        }

        $parts = explode('.', $key);

        for ($length = count($parts) - 1; $length > 0; $length--) {
            if (isset($this->keys[implode('.', array_slice($parts, 0, $length))])) {
                return true;
            }
        }

        foreach ($this->prefixes as $prefix => $_) {
            if (str_starts_with($key, (string) $prefix)) {
                return true;
            }
        }

        return false;
    }
}
