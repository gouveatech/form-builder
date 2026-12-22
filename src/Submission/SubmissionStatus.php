<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

enum SubmissionStatus: string
{
    /** The request does not carry this form: show it (initial values). */
    case NotSubmitted = 'not_submitted';
    /** Every declared, visible and editable field is valid: data() is available. */
    case Valid = 'valid';
    /** Some values are invalid: show the form again with state() and errors(). */
    case Invalid = 'invalid';
    /** The request as a whole was refused (CSRF, method, size, malformed data): see rejection(). */
    case Rejected = 'rejected';
    /** A repeater item was added or removed without JavaScript: show the form again with state(). */
    case Action = 'action';
}