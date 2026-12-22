<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Exception;

/** Initial values or a form state do not match the form definition. */
final class InvalidStateException extends \InvalidArgumentException implements FormBuilderException
{
}
