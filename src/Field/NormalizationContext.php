<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Definition\Limits;

/** What a field may know while it normalizes a value: the request locale and the form limits. */
final class NormalizationContext
{
    public function __construct(
        public readonly string $locale,
        public readonly Limits $limits,
    ) {
    }
}
