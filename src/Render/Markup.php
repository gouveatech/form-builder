<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Render;

use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;

/**
 * Field markup for controls that gouveatech/ui has no component for (multi-select, checkbox group, switch,
 * file, range, colour), with the same classes and accessibility wiring as the UI fields: label "for", hint
 * and error referenced by aria-describedby, aria-invalid, required mark hidden from assistive technology.
 */
final class Markup
{
    private function __construct()
    {
    }

    /** @return array{hint: TrustedHtml, error: TrustedHtml, describedBy: ?string} */
    public static function parts(FieldView $view, RenderContext $context, ?string $extraHint = null): array
    {
        $describedBy = [];
        $hints = [];
        foreach ([$view->hint, $extraHint] as $text) {
            if ($text !== null && $text !== '') {
                $id = $context->scope->id('hint');
                $describedBy[] = $id;
                $hints[] = Element::render('p', Attributes::of(['class' => 'gt-field__hint', 'id' => $id]), $text);
            }
        }
        $error = TrustedHtml::empty();
        if ($view->error !== null) {
            $id = $context->scope->id('error');
            $describedBy[] = $id;
            $error = self::error($id, $view->errorPrefix, $view->error);
        }

        return [
            'hint' => TrustedHtml::join(...$hints),
            'error' => $error,
            'describedBy' => $describedBy === [] ? null : implode(' ', $describedBy),
        ];
    }

    public static function label(FieldView $view, string $for, string $class = 'gt-field__label'): TrustedHtml
    {
        $attributes = Attributes::of(['for' => $for])->withClass($class);
        if ($view->hideLabel) {
            $attributes = $attributes->withClass('gt-visually-hidden');
        }

        return Element::render('label', $attributes, self::labelText($view));
    }

    public static function labelText(FieldView $view): TrustedHtml
    {
        $content = [TrustedHtml::text($view->label)];
        if ($view->required) {
            $content[] = TrustedHtml::fromTrustedSource(' ');
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-ui-required', 'aria-hidden' => 'true']), '*');
        }

        return TrustedHtml::join(...$content);
    }

    public static function error(string $id, string $prefix, string $message): TrustedHtml
    {
        return Element::render('p', Attributes::of(['class' => 'gt-ui-field-error', 'id' => $id]), TrustedHtml::join(
            Element::render('span', Attributes::of(['class' => 'gt-visually-hidden']), $prefix . ' '),
            $message,
        ));
    }

    /** The .gt-field wrapper used by gouveatech/ui fields. */
    public static function field(TrustedHtml $content, string ...$classes): TrustedHtml
    {
        return Element::render('div', Attributes::none()->withClass('gt-field', 'gt-ui-field', 'gt-ui-col-12', ...$classes), $content);
    }

    /** @param array<string, string|int|bool|null> $attributes */
    public static function control(string $tag, array $attributes, FieldView $view, TrustedHtml|string|null $content = null): TrustedHtml
    {
        return Element::render($tag, Attributes::of($attributes)->merge(Attributes::fromUser($view->attributes))->merge(Attributes::of($view->data)), $content);
    }
}