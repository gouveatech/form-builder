<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Support\Strings;

/** One choice among options. */
abstract class AbstractSingleChoiceField extends AbstractChoiceField
{
    public function normalize(mixed $raw, NormalizationContext $context): Normalized
    {
        if ($raw === null || $raw === '') {
            return Normalized::empty();
        }
        if (!is_string($raw)) {
            return self::typeError();
        }
        if (!$this->hasEnabledOption($raw)) {
            [$clean] = Strings::clean($raw);

            return Normalized::invalid('invalid_option', $this->hasEnabledOption($clean) ? $clean : null);
        }

        return Normalized::value($raw, $raw);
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
