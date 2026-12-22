<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Definition;

/**
 * Method of a form. Browsers send only GET and POST: PUT, PATCH and DELETE are sent as POST with a "_method"
 * field, accepted by the processor only for the method the form declares (controlled method override).
 */
enum HttpMethod: string
{
    case Get = 'GET';
    case Post = 'POST';
    case Put = 'PUT';
    case Patch = 'PATCH';
    case Delete = 'DELETE';

    /** Method actually used on the wire. */
    public function transport(): string
    {
        return $this === self::Get ? 'GET' : 'POST';
    }

    public function isOverridden(): bool
    {
        return $this !== self::Get && $this !== self::Post;
    }

    /** GET does not change state: it never carries CSRF tokens or files. */
    public function isSafe(): bool
    {
        return $this === self::Get;
    }
}