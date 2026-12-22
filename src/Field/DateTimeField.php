<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/** Local date and time "YYYY-MM-DDTHH:MM" (no time zone, like <input type="datetime-local">). */
final class DateTimeField extends AbstractTemporalField
{
    public function type(): string
    {
        return 'datetime';
    }

    public function inputType(): string
    {
        return 'datetime-local';
    }

    protected function parse(string $text): ?string
    {
        if (preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})[T ]([0-9]{2}):([0-9]{2})(?::(00))?\z/D', $text, $m) !== 1
            || !self::validDate($m[1], $m[2], $m[3])
            || !self::validTime($m[4], $m[5], null)
        ) {
            return null;
        }

        return $m[1] . '-' . $m[2] . '-' . $m[3] . 'T' . $m[4] . ':' . $m[5];
    }

    protected function errorCode(): string
    {
        return 'invalid_datetime';
    }

    protected function fromDateTime(\DateTimeInterface $value): string
    {
        return $value->format('Y-m-d\TH:i');
    }
}