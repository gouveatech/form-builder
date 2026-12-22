<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/**
 * Outcome of normalizing one submitted value.
 *
 * - value: the typed server value placed in the validated result (string, int, bool, list, UploadedFile...);
 * - display: what is shown back in the control when the form is redisplayed (never used for sensitive fields);
 * - error: a stable code ("invalid_cpf", "too_long"...) with message parameters, when the value is unusable.
 *
 * The display of an invalid value is the cleaned text the user typed, so they can correct it.
 */
final class Normalized
{
    /**
     * @param string|list<string>|bool|null $display
     * @param array<string, string|int> $parameters
     */
    private function __construct(
        public readonly bool $empty,
        public readonly mixed $value,
        public readonly string|array|bool|null $display,
        public readonly ?string $error,
        public readonly array $parameters,
    ) {
    }

    /** @param string|list<string>|bool|null $display */
    public static function empty(string|array|bool|null $display = null): self
    {
        return new self(true, null, $display, null, []);
    }

    /** @param string|list<string>|bool|null $display */
    public static function value(mixed $value, string|array|bool|null $display): self
    {
        return new self(false, $value, $display, null, []);
    }

    /**
     * @param string|list<string>|bool|null $display
     * @param array<string, string|int> $parameters
     */
    public static function invalid(string $code, string|array|bool|null $display, array $parameters = []): self
    {
        if (preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D', $code) !== 1) {
            throw new \GouveaTech\FormBuilder\Exception\InvalidDefinitionException('Error codes are lowercase words.');
        }

        return new self(false, null, $display, $code, $parameters);
    }

    public function isValid(): bool
    {
        return $this->error === null;
    }
}
