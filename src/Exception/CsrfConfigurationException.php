<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Exception;

/** A state-changing form is rendered or processed without the CSRF protection it requires. */
final class CsrfConfigurationException extends \LogicException implements FormBuilderException
{
}
