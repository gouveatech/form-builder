<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Support;

/**
 * Cleaning of submitted text before any field-specific interpretation.
 *
 * @internal
 */
final class Strings
{
    private function __construct()
    {
    }

    /**
     * Valid UTF-8 only; control characters refused (tab always allowed, line feeds only when multiline, CRLF and
     * CR become LF); surrounding Unicode whitespace trimmed unless $trim is false.
     *
     * @return array{0: string, 1: ?string} the cleaned text (or a safe display text) and an error code or null
     */
    public static function clean(string $raw, bool $trim = true, bool $multiline = false): array
    {
        if (preg_match('//u', $raw) !== 1) {
            return ['', 'invalid_text'];
        }
        if ($multiline) {
            $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        }
        $forbidden = $multiline ? '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/' : '/[\x00-\x08\x0a-\x1f\x7f]/';
        if (preg_match($forbidden, $raw) === 1) {
            return [(string) preg_replace('/[\x00-\x08\x0a-\x1f\x7f]+/', ' ', $raw), 'invalid_text'];
        }
        if ($trim) {
            $raw = (string) preg_replace('/\A[\s\x{00A0}\x{FEFF}\x{2000}-\x{200B}\x{3000}]+|[\s\x{00A0}\x{FEFF}\x{2000}-\x{200B}\x{3000}]+\z/u', '', $raw);
        }

        return [$raw, null];
    }

    /** Number of Unicode characters (code points), with or without mbstring. */
    public static function length(string $text): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($text, 'UTF-8');
        }

        return (int) preg_match_all('/./us', $text);
    }

    /** At most $characters code points, never cutting a character in half. */
    /** Lowercase (mbstring when available, ASCII otherwise: never breaks UTF-8). */
    public static function lower(string $text): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    }

    public static function truncate(string $text, int $characters): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, $characters, 'UTF-8');
        }
        preg_match('/\A.{0,' . max(0, $characters) . '}/us', $text, $match);

        return $match[0] ?? '';
    }
}
