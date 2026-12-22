<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Exception;

/** A form, field or layout definition is invalid. Thrown while the definition is built, never because of user input. */
final class InvalidDefinitionException extends \InvalidArgumentException implements FormBuilderException
{
}
