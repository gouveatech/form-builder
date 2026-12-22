<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/**
 * Decimal number typed by a person, with the separators of the request locale ("1.234,56" in pt-BR,
 * "1,234.56" in English) or the one fixed by decimalSeparator(). Default scale: 2 decimals.
 */
final class DecimalField extends AbstractDecimalField
{
    public function type(): string
    {
        return 'decimal';
    }
}