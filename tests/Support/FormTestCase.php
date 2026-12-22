<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Tests\Support;

use GouveaTech\FormBuilder\Definition\FormDefinition;
use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\FormBuilder\Field\NormalizationContext;
use GouveaTech\FormBuilder\Field\Normalized;
use GouveaTech\FormBuilder\Definition\Limits;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Render\FormRenderer;
use GouveaTech\FormBuilder\Render\RenderOptions;
use GouveaTech\FormBuilder\Submission\FormProcessor;
use GouveaTech\FormBuilder\Submission\FormState;
use GouveaTech\FormBuilder\Submission\ProcessOptions;
use GouveaTech\FormBuilder\Submission\SubmissionResult;
use GouveaTech\Security\Csrf\CsrfProtector;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;
use PHPUnit\Framework\TestCase;

/** Helpers shared by the tests; every test gets its own CSRF store and render scope. */
abstract class FormTestCase extends TestCase
{
    protected CsrfProtector $csrf;

    protected function setUp(): void
    {
        $this->csrf = new CsrfProtector(new InMemoryCsrfStore());
    }

    protected static function normalize(FieldInterface $field, mixed $raw, string $locale = 'en'): Normalized
    {
        return $field->normalize($raw, new NormalizationContext($locale, Limits::defaults()));
    }

    /**
     * @param array<mixed> $body
     * @param array<mixed> $files
     */
    protected function submit(FormDefinition $form, array $body, array $files = [], ?ProcessOptions $options = null, bool $withToken = true): SubmissionResult
    {
        $body = ['_fb' => $form->name()] + $body;
        if ($withToken && $form->requiresCsrf() && !array_key_exists('_token', $body)) {
            $body['_token'] = $this->csrf->issueToken();
        }

        return (new FormProcessor($this->csrf))->process($form, Input::fromArrays($form->method()->transport(), $form->method()->isSafe() ? $body : [], $form->method()->isSafe() ? [] : $body, $files), $options);
    }

    protected function render(FormDefinition $form, ?FormState $state = null, ?RenderOptions $options = null): string
    {
        $options ??= RenderOptions::defaults();
        if ($form->requiresCsrf() && $options->csrfToken === null) {
            $options = $options->withCsrfToken($this->csrf->issueToken());
        }

        return (new FormRenderer())->render($form, Ui::create()->scope(ThemeMode::Light), $state, $options)->toString();
    }
}