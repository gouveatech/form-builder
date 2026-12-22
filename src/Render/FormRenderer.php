<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Render;

use GouveaTech\FormBuilder\Definition\FormDefinition;
use GouveaTech\FormBuilder\Exception\CsrfConfigurationException;
use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\FormBuilder\Field\HiddenField;
use GouveaTech\FormBuilder\Layout\AbstractContainer;
use GouveaTech\FormBuilder\Layout\ElementInterface;
use GouveaTech\FormBuilder\Layout\Fieldset;
use GouveaTech\FormBuilder\Layout\Group;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Layout\Section;
use GouveaTech\FormBuilder\Submission\FieldError;
use GouveaTech\FormBuilder\Submission\FormState;
use GouveaTech\FormBuilder\Support\Names;
use GouveaTech\FormBuilder\Text\DefaultTextResolver;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\FormBuilder\Text\TextResolverInterface;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/**
 * Renders a FormDefinition with a FormState into gouveatech/ui markup: a <form> with the protocol fields,
 * notice and error summary, a 12-column .gt-ui-form-grid of fields, and the action buttons.
 *
 * Works without JavaScript; resources/js/*.mjs only add masks, counters, conditional fields and client-side
 * repeaters. No inline script, no inline style, no event handler attribute: compatible with a strict CSP.
 */
final class FormRenderer
{
    private readonly FieldRendererRegistry $renderers;
    private readonly TextResolverInterface $texts;

    public function __construct(?FieldRendererRegistry $renderers = null, ?TextResolverInterface $texts = null)
    {
        $this->renderers = $renderers ?? FieldRendererRegistry::defaults();
        $this->texts = $texts ?? new DefaultTextResolver();
    }

    public function render(FormDefinition $form, RenderScope $scope, ?FormState $state = null, ?RenderOptions $options = null): TrustedHtml
    {
        $state ??= FormState::empty();
        $options ??= RenderOptions::defaults();
        if ($form->requiresCsrf() && $options->csrfToken === null) {
            throw new CsrfConfigurationException('The form "' . $form->name() . '" changes state: pass RenderOptions::withCsrfToken($csrf->issueToken()).');
        }
        $run = new RenderRun($form, $state, $options, new RenderContext($scope, $this->texts, $options->locale), $this->renderers);

        return $run->form();
    }

    /** The form inside a gouveatech/ui card titled with the form title. */
    public function renderInCard(FormDefinition $form, RenderScope $scope, ?FormState $state = null, ?RenderOptions $options = null): TrustedHtml
    {
        $options ??= RenderOptions::defaults();
        $context = new RenderContext($scope, $this->texts, $options->locale);
        $description = $form->description();
        $content = TrustedHtml::join(
            $description === null ? TrustedHtml::empty() : Element::render('p', Attributes::of(['class' => 'gt-fb-description']), $context->text($description)),
            $this->render($form, $scope, $state, $options->withoutHeader()),
        );

        return $context->component('card', [
            'title' => $form->title() === null ? null : $context->text($form->title()),
            'headingLevel' => max(2, $options->headingLevel),
            'tag' => 'section',
        ], ['content' => $content]);
    }

    /**
     * The form inside a gouveatech/ui dialog opened by a trigger link. Without JavaScript the dialog is reached
     * by its anchor; it opens by itself when the state has errors, so they are never hidden.
     */
    public function renderInDialog(FormDefinition $form, RenderScope $scope, string|Text $triggerLabel, ?FormState $state = null, ?RenderOptions $options = null): TrustedHtml
    {
        $options ??= RenderOptions::defaults();
        $state ??= FormState::empty();
        $context = new RenderContext($scope, $this->texts, $options->locale);
        $title = $form->title() ?? Text::from($triggerLabel);

        return $context->component('dialog', [
            'title' => $context->text($title),
            'triggerLabel' => $context->text(Text::from($triggerLabel)),
            'closeLabel' => $context->ui('close'),
            'open' => !$state->errors()->isEmpty() || $state->notice() !== null,
        ], ['content' => $this->render($form, $scope, $state, $options->withoutHeader())]);
    }
}
