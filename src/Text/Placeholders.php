<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Text;

/**
 * Single-pass ":name" placeholder replacement: a replacement value is never scanned again, so a value such as
 * ":attribute" typed by a user cannot expand into something else.
 *
 * @internal
 */
final class Placeholders
{
    private function __construct()
    {
    }

    /** @param array<string, string|int> $parameters */
    public static function apply(string $text, array $parameters): string
    {
        if ($parameters === []) {
            return $text;
        }
        $pairs = [];
        foreach ($parameters as $name => $value) {
            $pairs[':' . $name] = (string) $value;
        }
        // strtr() replaces longest keys first and never rescans replaced text.
        return strtr($text, $pairs);
    }
}
