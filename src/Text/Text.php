<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Text;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/**
 * A user-facing text: either a literal string or a translation key with parameters and a fallback.
 *
 * Literal texts are shown as given (always HTML-escaped by the renderer). Keys are resolved by the
 * TextResolverInterface in use; without a translation the fallback, then the key, is shown.
 */
final class Text
{
    public const MAX_BYTES = 5000;
    private const KEY_PATTERN = '/\A[a-z0-9_]+(?:[.-][a-z0-9_]+){0,15}\z/D';

    /** @param array<string, string|int> $parameters */
    private function __construct(
        private readonly ?string $literal,
        private readonly ?string $key,
        private readonly array $parameters,
        private readonly ?string $fallback,
    ) {
    }

    public static function of(string $text): self
    {
        self::assertText($text);

        return new self($text, null, [], null);
    }

    /** @param array<mixed> $parameters name => string or integer */
    public static function key(string $key, array $parameters = [], ?string $fallback = null): self
    {
        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            throw new InvalidDefinitionException('Translation keys are dot-separated lowercase words.');
        }
        $checked = [];
        foreach ($parameters as $name => $value) {
            if (!is_string($name) || preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D', $name) !== 1) {
                throw new InvalidDefinitionException('Text parameter names are lowercase words.');
            }
            if (!is_string($value) && !is_int($value)) {
                throw new InvalidDefinitionException('Text parameters are strings or integers.');
            }
            if (is_string($value)) {
                self::assertText($value);
            }
            $checked[$name] = $value;
        }
        if ($fallback !== null) {
            self::assertText($fallback);
        }

        return new self(null, $key, $checked, $fallback);
    }

    public static function from(string|self $text): self
    {
        return $text instanceof self ? $text : self::of($text);
    }

    public function isKey(): bool
    {
        return $this->key !== null;
    }

    public function literal(): ?string
    {
        return $this->literal;
    }

    public function translationKey(): ?string
    {
        return $this->key;
    }

    /** @return array<string, string|int> */
    public function parameters(): array
    {
        return $this->parameters;
    }

    public function fallback(): ?string
    {
        return $this->fallback;
    }

    /** @param array<string, string|int> $parameters */
    public function withParameters(array $parameters): self
    {
        if ($this->key === null) {
            return new self(Placeholders::apply((string) $this->literal, $parameters), null, [], null);
        }

        return self::key($this->key, $parameters + $this->parameters, $this->fallback);
    }

    private static function assertText(string $text): void
    {
        if (strlen($text) > self::MAX_BYTES || preg_match('//u', $text) !== 1) {
            throw new InvalidDefinitionException('Texts must be valid UTF-8 of at most 5000 bytes.');
        }
        if (preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $text) === 1) {
            throw new InvalidDefinitionException('Texts cannot contain control characters.');
        }
    }
}
