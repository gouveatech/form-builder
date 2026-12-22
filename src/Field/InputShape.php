<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/**
 * The shape a field accepts from the request. The processor enforces it before normalize() runs, so a field
 * never sees an array where it expects a string (or the reverse): that is reported as "invalid_type".
 */
enum InputShape: string
{
    /** One string, or nothing. */
    case Scalar = 'scalar';
    /** A list of strings ("name[]"), or nothing. */
    case List = 'list';
    /** One uploaded file, or nothing. */
    case File = 'file';
    /** A list of uploaded files ("name[]"), or nothing. */
    case Files = 'files';
}
