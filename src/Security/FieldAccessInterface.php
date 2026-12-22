<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Security;

/**
 * Per-request decision on which fields the current user may see and change, by field path pattern
 * ("salario", "contatos.*.email"). The application implements it with its own authorization (gouveatech/
 * authorization policies, roles, tenant rules): the form builder only applies the answer.
 *
 * A field that cannot be viewed is neither rendered nor accepted. A field that can be viewed but not edited is
 * rendered read-only and its submitted value is ignored. Read-only rendering is presentation, never the control.
 */
interface FieldAccessInterface
{
    public function canView(string $pattern): bool;

    public function canEdit(string $pattern): bool;
}