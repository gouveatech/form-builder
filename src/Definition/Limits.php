<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Definition;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/**
 * Hard bounds applied to a form definition and to each submission, before any value is interpreted.
 *
 * A submission over a bound is rejected as a whole (Rejection::InputTooLarge), never truncated.
 */
final class Limits
{
    public const ABSOLUTE_MAX_INPUT_VARS = 20_000;
    public const ABSOLUTE_MAX_STRING_BYTES = 1_048_576;
    public const ABSOLUTE_MAX_FIELDS = 2_000;
    public const ABSOLUTE_MAX_REPEATER_DEPTH = 4;
    public const ABSOLUTE_MAX_REPEATER_ITEMS = 200;
    public const ABSOLUTE_MAX_FILES = 100;

    private function __construct(
        /** Leaf values in the request part read by the form (query for GET, body for POST). */
        public readonly int $maxInputVars,
        /** Array nesting of the request part. */
        public readonly int $maxInputDepth,
        /** Bytes of any single submitted string, whatever the field. */
        public readonly int $maxStringBytes,
        /** Fields declared in one form, repeater children counted once. */
        public readonly int $maxFields,
        /** Repeaters nested inside repeaters. */
        public readonly int $maxRepeaterDepth,
        /** Upper bound for Repeater::max(). */
        public readonly int $maxRepeaterItems,
        /** Uploaded files in one submission. */
        public readonly int $maxFiles,
        /** Sum of the sizes of the uploaded files in one submission. */
        public readonly int $maxTotalUploadBytes,
    ) {
        self::assertRange('maxInputVars', $maxInputVars, 1, self::ABSOLUTE_MAX_INPUT_VARS);
        self::assertRange('maxInputDepth', $maxInputDepth, 1, 16);
        self::assertRange('maxStringBytes', $maxStringBytes, 1, self::ABSOLUTE_MAX_STRING_BYTES);
        self::assertRange('maxFields', $maxFields, 1, self::ABSOLUTE_MAX_FIELDS);
        self::assertRange('maxRepeaterDepth', $maxRepeaterDepth, 0, self::ABSOLUTE_MAX_REPEATER_DEPTH);
        self::assertRange('maxRepeaterItems', $maxRepeaterItems, 1, self::ABSOLUTE_MAX_REPEATER_ITEMS);
        self::assertRange('maxFiles', $maxFiles, 0, self::ABSOLUTE_MAX_FILES);
        self::assertRange('maxTotalUploadBytes', $maxTotalUploadBytes, 0, PHP_INT_MAX);
    }

    public static function defaults(): self
    {
        return new self(1_000, 8, 65_536, 500, 2, 50, 20, 52_428_800);
    }

    /**
     * Limits by name (maxInputVars, maxInputDepth, maxStringBytes, maxFields, maxRepeaterDepth, maxRepeaterItems,
     * maxFiles, maxTotalUploadBytes); unknown names and non-integer values are refused.
     *
     * @param array<mixed> $changes
     */
    public function with(array $changes): self
    {
        $known = ['maxInputVars', 'maxInputDepth', 'maxStringBytes', 'maxFields', 'maxRepeaterDepth', 'maxRepeaterItems', 'maxFiles', 'maxTotalUploadBytes'];
        foreach ($changes as $name => $value) {
            if (!in_array($name, $known, true) || !is_int($value)) {
                throw new InvalidDefinitionException('Unknown limit or non-integer value: ' . (is_string($name) ? $name : '?') . '.');
            }
        }

        $value = static fn (string $name, int $current): int => $changes[$name] ?? $current;

        return new self(
            $value('maxInputVars', $this->maxInputVars),
            $value('maxInputDepth', $this->maxInputDepth),
            $value('maxStringBytes', $this->maxStringBytes),
            $value('maxFields', $this->maxFields),
            $value('maxRepeaterDepth', $this->maxRepeaterDepth),
            $value('maxRepeaterItems', $this->maxRepeaterItems),
            $value('maxFiles', $this->maxFiles),
            $value('maxTotalUploadBytes', $this->maxTotalUploadBytes),
        );
    }

    private static function assertRange(string $name, int $value, int $min, int $max): void
    {
        if ($value < $min || $value > $max) {
            throw new InvalidDefinitionException(sprintf('The limit %s must be between %d and %d.', $name, $min, $max));
        }
    }
}
