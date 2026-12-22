<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\MissingIntegrationException;

/**
 * Brazilian identifiers checked with gouveatech/brazilian-data (an optional dependency, required by these
 * fields only). The value is the canonical form (digits, or E.164 for phones); the display is the usual mask.
 *
 * The browser mask (data-fb-mask) is a typing aid: the server always re-validates. No external lookup is
 * made (no Receita Federal, no ViaCEP): a valid CPF or CEP is only structurally valid.
 */
abstract class AbstractBrazilianField extends AbstractTextField
{
    public function __construct(string $name)
    {
        if (!class_exists(\GouveaTech\BrazilianData\Cpf::class)) {
            throw new MissingIntegrationException('The ' . static::class . ' field needs gouveatech/brazilian-data: composer require gouveatech/brazilian-data.');
        }
        parent::__construct($name);
    }

    /** Mask name read by resources/js/mask.mjs. */
    abstract public function mask(): string;

    public function inputMode(): ?string
    {
        return 'numeric';
    }

    protected function defaultMaxLength(): int
    {
        return 32;
    }

    /** @return array{0: ?string, 1: ?string} canonical value and display, or [null, null] when invalid */
    abstract protected function check(string $text): array;

    abstract protected function errorCode(): string;

    protected function interpret(string $text): Normalized
    {
        [$value, $display] = $this->check($text);
        if ($value === null || $display === null) {
            return Normalized::invalid($this->errorCode(), $this->displayable($text));
        }

        return Normalized::value($value, $this->displayable($display));
    }

    public function displayValue(mixed $value, string $locale): string|array|bool|null
    {
        if (is_string($value) && $value !== '') {
            [, $display] = $this->check($value);

            return $display ?? $value;
        }

        return parent::displayValue($value, $locale);
    }
}