<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Exception;

/** The validated data of a submission was requested although the submission is not valid. */
final class NotValidException extends \LogicException implements FormBuilderException
{
}
