<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Exception;

/** An optional integration was requested but its package is not installed. */
final class MissingIntegrationException extends \LogicException implements FormBuilderException
{
}
