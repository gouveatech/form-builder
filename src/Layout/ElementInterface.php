<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Layout;

/**
 * Anything placed in a form: a field, a section, a fieldset, a group or a repeater. Every element occupies
 * span() columns of the 12-column form grid of its container.
 */
interface ElementInterface
{
    public function span(): int;
}