<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

/** A repeater item added or removed by a no-JavaScript submit button. */
final class RepeaterAction
{
    public const ADD = 'add';
    public const REMOVE = 'remove';

    public function __construct(
        public readonly string $operation,
        /** Concrete repeater path ("contatos", "contatos.0.telefones"). */
        public readonly string $repeater,
        /** Item removed, for REMOVE. */
        public readonly ?int $index,
    ) {
    }
}