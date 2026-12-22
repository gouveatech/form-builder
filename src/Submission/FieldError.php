<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

/** One error of one field, with its message already resolved in the request locale. */
final class FieldError
{
    /** @param array<string, string|int> $parameters */
    public function __construct(
        /** Concrete path ("email", "contatos.1.email"); "" for errors of the whole form. */
        public readonly string $path,
        /** Stable code ("required", "invalid_cpf", a Validator rule such as "email"...). */
        public readonly string $code,
        public readonly string $message,
        public readonly array $parameters = [],
    ) {
    }
}