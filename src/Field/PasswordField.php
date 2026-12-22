<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/**
 * Password: never trimmed, always sensitive (never shown back, never in the redisplayed state) and rendered with
 * autocomplete "current-password" unless newPassword() is used.
 */
final class PasswordField extends AbstractTextField
{
    private bool $confirmed = false;

    public function type(): string
    {
        return 'password';
    }

    public function inputType(): string
    {
        return 'password';
    }

    /** A password being chosen: autocomplete "new-password". */
    public function newPassword(): static
    {
        return $this->withOptions($this->options()->withAutocomplete('new-password'));
    }

    /**
     * Require an identical "<name>_confirmation" field, declared next to this one with
     * Field::password('<name>_confirmation').
     */
    public function confirmed(): static
    {
        $copy = clone $this;
        $copy->confirmed = true;

        return $copy;
    }

    public function confirmationName(): ?string
    {
        return $this->confirmed ? $this->name() . '_confirmation' : null;
    }

    protected function defaults(FieldOptions $options): FieldOptions
    {
        return $options->withSensitive(true)->withAutocomplete('current-password');
    }

    /** @return list<string> */
    protected function baseRules(): array
    {
        return $this->confirmed ? ['string', 'confirmed'] : ['string'];
    }

    protected function trims(): bool
    {
        return false;
    }

    protected function defaultMaxLength(): int
    {
        return 1024;
    }
}
