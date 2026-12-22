<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Support\Strings;

/**
 * A single string field: cleaned (UTF-8, control characters, trimming), bounded by length, then interpreted by
 * the concrete field.
 */
abstract class AbstractTextField extends AbstractField
{
    /** Upper bound of maxLength for one-line controls (gouveatech/ui caps input values at 10000 bytes). */
    public const MAX_LINE_LENGTH = 2500;
    /** Upper bound of maxLength for multi-line controls (gouveatech/ui caps textarea values at 100000 bytes). */
    public const MAX_TEXT_LENGTH = 25000;

    private int $maxLength;
    private int $minLength = 0;

    public function __construct(string $name)
    {
        parent::__construct($name);
        $this->maxLength = $this->defaultMaxLength();
    }

    /** Maximum length in characters (Unicode code points). */
    public function maxLength(int $characters): static
    {
        $upper = $this->isMultiline() ? self::MAX_TEXT_LENGTH : self::MAX_LINE_LENGTH;
        if ($characters < 1 || $characters > $upper || $characters < $this->minLength) {
            throw new InvalidDefinitionException(sprintf('maxLength must be between 1 and %d and not below minLength.', $upper));
        }
        $copy = clone $this;
        $copy->maxLength = $characters;

        return $copy;
    }

    public function minLength(int $characters): static
    {
        if ($characters < 0 || $characters > $this->maxLength) {
            throw new InvalidDefinitionException('minLength must be between 0 and maxLength.');
        }
        $copy = clone $this;
        $copy->minLength = $characters;

        return $copy;
    }

    public function maximumLength(): int
    {
        return $this->maxLength;
    }

    public function minimumLength(): int
    {
        return $this->minLength;
    }

    public function isMultiline(): bool
    {
        return false;
    }

    /** HTML input type of the control. */
    public function inputType(): string
    {
        return 'text';
    }

    /** Virtual keyboard hint, or null. */
    public function inputMode(): ?string
    {
        return null;
    }

    public function normalize(mixed $raw, NormalizationContext $context): Normalized
    {
        if ($raw === null) {
            return Normalized::empty();
        }
        if (!is_string($raw)) {
            return self::typeError();
        }
        [$clean, $error] = Strings::clean($raw, $this->trims(), $this->isMultiline());
        $display = $this->displayable(Strings::truncate($clean, $this->maxLength));
        if ($error !== null) {
            return Normalized::invalid($error, $display);
        }
        if ($clean === '') {
            return Normalized::empty($display);
        }
        $length = Strings::length($clean);
        if ($length > $this->maxLength) {
            return Normalized::invalid('too_long', $display, ['max' => $this->maxLength]);
        }
        if ($length < $this->minLength) {
            return Normalized::invalid('too_short', $display, ['min' => $this->minLength]);
        }

        return $this->interpret($clean);
    }

    /** Field-specific interpretation of a clean, non-empty, length-checked text. */
    protected function interpret(string $text): Normalized
    {
        return Normalized::value($text, $this->displayable($text));
    }

    protected function trims(): bool
    {
        return true;
    }

    protected function defaultMaxLength(): int
    {
        return 255;
    }

    /** Sensitive fields never carry a display value. */
    protected function displayable(string $text): ?string
    {
        return $this->options()->isSensitive() ? null : $text;
    }

    /**
     * Type rule given to the Validator, so that consumer rules such as min/max know what they measure.
     *
     * @return list<string>
     */
    protected function baseRules(): array
    {
        return ['string'];
    }
}
