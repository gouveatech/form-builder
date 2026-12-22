<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/** Time of day "HH:MM" (or "HH:MM:SS" with withSeconds()), 24-hour clock. */
final class TimeField extends AbstractTemporalField
{
    private bool $seconds = false;

    public function type(): string
    {
        return 'time';
    }

    public function inputType(): string
    {
        return 'time';
    }

    public function withSeconds(bool $seconds = true): static
    {
        if ($this->minimum() !== null || $this->maximum() !== null) {
            throw new InvalidDefinitionException('Call withSeconds() before min() and max().');
        }
        $copy = clone $this;
        $copy->seconds = $seconds;

        return $copy;
    }

    public function hasSeconds(): bool
    {
        return $this->seconds;
    }

    protected function parse(string $text): ?string
    {
        if (preg_match('/\A([0-9]{2}):([0-9]{2})(?::([0-9]{2}))?\z/D', $text, $m) !== 1 || !self::validTime($m[1], $m[2], $m[3] ?? null)) {
            return null;
        }
        $second = ($m[3] ?? '') === '' ? '00' : $m[3];
        if (!$this->seconds && $second !== '00') {
            return null;
        }

        return $m[1] . ':' . $m[2] . ($this->seconds ? ':' . $second : '');
    }

    protected function errorCode(): string
    {
        return 'invalid_time';
    }

    protected function fromDateTime(\DateTimeInterface $value): string
    {
        return $value->format($this->seconds ? 'H:i:s' : 'H:i');
    }
}