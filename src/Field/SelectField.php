<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Text\Text;

/** Drop-down list (<select>) with an optional empty first option. */
final class SelectField extends AbstractSingleChoiceField
{
    private ?Text $emptyOption = null;

    public function type(): string
    {
        return 'select';
    }

    /** Label of an empty first option ("Selecione..."); choosing it leaves the field empty. */
    public function emptyOption(string|Text|null $label): static
    {
        $copy = clone $this;
        $copy->emptyOption = $label === null ? null : Text::from($label);

        return $copy;
    }

    public function emptyOptionLabel(): ?Text
    {
        return $this->emptyOption;
    }
}