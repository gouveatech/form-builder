<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Text\Text;

/**
 * Field whose values must be among declared options. A value that is not an enabled option is refused
 * ("invalid_option"): a forged request cannot pick a hidden, disabled or unlisted choice.
 */
abstract class AbstractChoiceField extends AbstractField
{
    /** @var list<Option> */
    private array $choices;

    /** @param array<int|string, string|Text|Option> $options value => label map or Option objects */
    public function __construct(string $name, array $options)
    {
        parent::__construct($name);
        $this->choices = Option::list($options, $this->maxOptions());
    }

    /** @return list<Option> */
    public function choices(): array
    {
        return $this->choices;
    }

    public function hasEnabledOption(string $value): bool
    {
        foreach ($this->choices as $option) {
            if ($option->value === $value) {
                return !$option->disabled;
            }
        }

        return false;
    }

    /** @param array<int|string, string|Text|Option> $options */
    public function withChoices(array $options): static
    {
        $copy = clone $this;
        $copy->choices = Option::list($options, $this->maxOptions());

        return $copy;
    }

    protected function maxOptions(): int
    {
        return 2000;
    }

}
