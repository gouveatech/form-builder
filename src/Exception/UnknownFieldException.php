<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Exception;

/** A validated value was read for a field that is not part of the result. */
final class UnknownFieldException extends \OutOfBoundsException implements FormBuilderException
{
}
