<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/** Calendar date "YYYY-MM-DD"; impossible dates (2026-02-30) are refused. */
final class DateField extends AbstractTemporalField
{
    public function type(): string
    {
        return 'date';
    }

    public function inputType(): string
    {
        return 'date';
    }

    protected function parse(string $text): ?string
    {
        if (preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/D', $text, $m) !== 1 || !self::validDate($m[1], $m[2], $m[3])) {
            return null;
        }

        return $text;
    }

    protected function errorCode(): string
    {
        return 'invalid_date';
    }

    protected function fromDateTime(\DateTimeInterface $value): string
    {
        return $value->format('Y-m-d');
    }
}