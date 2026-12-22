<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

/** Why a whole submission was refused before any value was interpreted. */
enum Rejection: string
{
    case CsrfTokenInvalid = 'csrf_token_invalid';
    case MethodNotAllowed = 'method_not_allowed';
    case InputTooLarge = 'input_too_large';
    case MalformedInput = 'malformed_input';
    case UnknownAction = 'unknown_action';

    /** Key of the message shown above the form ("fb.ui.rejected_*"). */
    public function messageKey(): string
    {
        return match ($this) {
            self::CsrfTokenInvalid => 'fb.ui.rejected_csrf',
            self::MethodNotAllowed => 'fb.ui.rejected_method',
            self::InputTooLarge => 'fb.ui.rejected_too_large',
            self::MalformedInput => 'fb.ui.rejected_malformed',
            self::UnknownAction => 'fb.ui.rejected_action',
        };
    }

    /** Suggested HTTP status for the response. */
    public function httpStatus(): int
    {
        return match ($this) {
            self::CsrfTokenInvalid => 403,
            self::MethodNotAllowed => 405,
            self::InputTooLarge => 413,
            self::MalformedInput, self::UnknownAction => 400,
        };
    }
}