<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Text;

/**
 * Resolves literals as given and keys from an in-memory catalog: application texts first, then the built-in
 * "fb.*" texts in English or Brazilian Portuguese. Needs no extension and no other package.
 */
final class DefaultTextResolver implements TextResolverInterface
{
    /** @param array<string, array<string, string>> $catalogs locale => key => text, e.g. ['pt_BR' => [...]] */
    public function __construct(private readonly array $catalogs = [])
    {
    }

    public function resolve(Text $text, string $locale): string
    {
        $literal = $text->literal();
        if ($literal !== null) {
            return $literal;
        }
        $key = (string) $text->translationKey();
        $message = $this->lookup($key, $locale) ?? $text->fallback() ?? $key;

        return Placeholders::apply($message, $text->parameters());
    }

    private function lookup(string $key, string $locale): ?string
    {
        foreach ([$locale, str_replace('-', '_', $locale), strtok(str_replace('-', '_', $locale), '_')] as $candidate) {
            if (is_string($candidate) && isset($this->catalogs[$candidate][$key])) {
                return $this->catalogs[$candidate][$key];
            }
        }

        return Messages::for($locale)[$key] ?? null;
    }
}
