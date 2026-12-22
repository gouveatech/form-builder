<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Integration\I18n;

use GouveaTech\FormBuilder\Text\DefaultTextResolver;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\FormBuilder\Text\TextResolverInterface;
use GouveaTech\I18n\Exception\MissingTranslationException;
use GouveaTech\I18n\Translation\TranslatorInterface;

/**
 * Resolves Text keys with a gouveatech/i18n translator (optional integration). Keys missing from the
 * application catalogs fall back to the built-in "fb.*" texts (English or Brazilian Portuguese) and then to
 * the Text fallback, so a partial catalog never shows raw keys. Works without ext-intl, as gouveatech/i18n does.
 */
final class I18nTextResolver implements TextResolverInterface
{
    private readonly TextResolverInterface $fallback;

    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly string $domain = 'forms',
        ?TextResolverInterface $fallback = null,
    ) {
        $this->fallback = $fallback ?? new DefaultTextResolver();
    }

    public function resolve(Text $text, string $locale): string
    {
        $key = $text->translationKey();
        if ($key === null) {
            return $this->fallback->resolve($text, $locale);
        }
        try {
            $translated = $this->translator->translate($key, $text->parameters(), $this->domain, $locale);
        } catch (MissingTranslationException) {
            return $this->fallback->resolve($text, $locale);
        }

        return $translated === $key ? $this->fallback->resolve($text, $locale) : $translated;
    }
}