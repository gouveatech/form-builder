<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Text\Text;

/** One choice of a select, multi-select, radio group or checkbox group. */
final class Option
{
    public readonly Text $label;

    public function __construct(
        public readonly string $value,
        string|Text $label,
        public readonly bool $disabled = false,
        public readonly ?Text $hint = null,
    ) {
        if ($value === '' || strlen($value) > 1000 || preg_match('//u', $value) !== 1 || preg_match('/[\x00-\x1f\x7f]/', $value) === 1) {
            throw new InvalidDefinitionException('Option values are non-empty UTF-8 texts of at most 1000 bytes without control characters.');
        }
        $this->label = Text::from($label);
    }

    /**
     * Options from a value => label map or a list of Option objects. Values must be unique.
     *
     * @param array<int|string, string|Text|Option> $options
     * @return list<self>
     */
    public static function list(array $options, int $max = 2000): array
    {
        $list = [];
        $seen = [];
        foreach ($options as $value => $label) {
            $option = $label instanceof self ? $label : new self((string) $value, $label);
            if (isset($seen[$option->value])) {
                throw new InvalidDefinitionException('Option values must be unique.');
            }
            $seen[$option->value] = true;
            $list[] = $option;
        }
        if ($list === [] || count($list) > $max) {
            throw new InvalidDefinitionException(sprintf('A choice field needs between 1 and %d options.', $max));
        }

        return $list;
    }
}
