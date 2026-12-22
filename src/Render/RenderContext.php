<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Render;

use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\FormBuilder\Text\TextResolverInterface;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/** Render-time services for field renderers: the UI scope and text resolution in the request locale. */
final class RenderContext
{
    public function __construct(
        public readonly RenderScope $scope,
        private readonly TextResolverInterface $texts,
        public readonly string $locale,
    ) {
    }

    public function text(Text $text): string
    {
        return $this->texts->resolve($text, $this->locale);
    }

    /**
     * Built-in "fb.ui.*" text.
     *
     * @param array<string, string|int> $parameters
     */
    public function ui(string $name, array $parameters = []): string
    {
        return $this->text(Text::key('fb.ui.' . $name, $parameters));
    }

    /**
     * Render a gouveatech/ui component, leaving out null properties.
     *
     * @param array<string, mixed> $properties
     * @param array<string, TrustedHtml> $slots
     */
    public function component(string $name, array $properties, array $slots = []): TrustedHtml
    {
        return $this->scope->render($name, array_filter($properties, static fn (mixed $value): bool => $value !== null), $slots);
    }
}