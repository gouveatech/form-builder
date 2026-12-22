<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Text;

/**
 * Turns a Text into the string shown to the user. Implementations must return plain text: the renderer escapes it.
 */
interface TextResolverInterface
{
    /** @param string $locale a BCP 47 or underscore locale such as "pt_BR", "pt-BR" or "en" */
    public function resolve(Text $text, string $locale): string;
}
