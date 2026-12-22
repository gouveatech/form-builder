<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

use GouveaTech\FormBuilder\Definition\FormDefinition;
use GouveaTech\FormBuilder\Definition\Limits;
use GouveaTech\FormBuilder\Exception\CsrfConfigurationException;
use GouveaTech\FormBuilder\Field\AbstractToggleField;
use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\FormBuilder\Field\InputShape;
use GouveaTech\FormBuilder\Field\NormalizationContext;
use GouveaTech\FormBuilder\Field\Normalized;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Http\UploadedFile;
use GouveaTech\FormBuilder\Layout\AbstractContainer;
use GouveaTech\FormBuilder\Layout\ElementInterface;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Support\Names;
use GouveaTech\FormBuilder\Text\DefaultTextResolver;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\FormBuilder\Text\TextResolverInterface;
use GouveaTech\Security\Csrf\CsrfProtector;
use GouveaTech\Validator\Options;
use GouveaTech\Validator\Schema;

/**
 * Server-side processing of a submission. Order of the checks, each one stopping the processing:
 *
 * 1. the request carries this form ("_fb") with the form transport, otherwise NotSubmitted;
 * 2. parameter pollution, size, depth and leaf types of the request part (Rejected);
 * 3. method override: "_method" only, and exactly, for PUT/PATCH/DELETE forms (Rejected);
 * 4. CSRF token, verified with gouveatech/security (Rejected);
 * 5. repeater add/remove buttons (Action) and the submit action name (Rejected when unknown);
 * 6. normalization of the declared, visible and editable fields, required checks, Validator rules and the
 *    form validators (Invalid or Valid).
 *
 * Undeclared request keys are ignored, never returned. Stateless: one processor serves any number of forms.
 */
final class FormProcessor
{
    private readonly TextResolverInterface $texts;

    public function __construct(private readonly ?CsrfProtector $csrf = null, ?TextResolverInterface $texts = null)
    {
        $this->texts = $texts ?? new DefaultTextResolver();
    }

    public function process(FormDefinition $form, Input $input, ?ProcessOptions $options = null): SubmissionResult
    {
        $options ??= ProcessOptions::defaults();
        if ($form->requiresCsrf() && $this->csrf === null) {
            throw new CsrfConfigurationException('The form "' . $form->name() . '" changes state and needs a CsrfProtector (or Form::withoutCsrf() with a documented reason).');
        }
        $transport = $form->method()->transport();
        if ($input->method() !== $transport) {
            return SubmissionResult::notSubmitted();
        }
        $source = $transport === 'GET' ? $input->query() : $input->body();
        if (($source[Names::FORM_FIELD] ?? null) !== $form->name()) {
            return SubmissionResult::notSubmitted();
        }
        $limits = $form->limits();
        $files = $form->isMultipart() ? $input->files() : [];
        if ($input->hasParameterPollution()) {
            return $this->reject($form, Rejection::MalformedInput, $options);
        }
        $structure = self::checkStructure($source, $limits) ?? self::checkFiles($files, $limits);
        if ($structure !== null) {
            return $this->reject($form, $structure, $options);
        }
        $override = $source[Names::METHOD_FIELD] ?? null;
        if ($form->method()->isOverridden() ? $override !== $form->method()->value : $override !== null) {
            return $this->reject($form, Rejection::MethodNotAllowed, $options);
        }

        $run = new Run($form, $options, new NormalizationContext($options->locale, $limits));
        $run->walk($form->elements(), '', '', $source, $files);
        $hadFiles = $run->filesReceived();

        if ($form->requiresCsrf() && ($this->csrf === null || !$this->csrf->verify($source[Names::TOKEN_FIELD] ?? null))) {
            return SubmissionResult::rejected(Rejection::CsrfTokenInvalid, $run->state(ErrorBag::none(), $hadFiles, Text::key(Rejection::CsrfTokenInvalid->messageKey())));
        }

        $repeaterAction = $source[Names::ACTION_FIELD] ?? null;
        if ($repeaterAction !== null) {
            $action = is_string($repeaterAction) ? $run->repeaterAction($repeaterAction) : null;
            if ($action === null) {
                return SubmissionResult::rejected(Rejection::UnknownAction, $run->state(ErrorBag::none(), $hadFiles, Text::key(Rejection::UnknownAction->messageKey())));
            }

            return SubmissionResult::repeaterAction($action, $run->state(ErrorBag::none(), $hadFiles, null));
        }
        $submit = $source[Names::SUBMIT_FIELD] ?? null;
        if ($submit === null) {
            $actionName = $form->defaultSubmitAction()->name;
        } elseif (is_string($submit) && $form->submitAction($submit) !== null) {
            $actionName = $submit;
        } else {
            return SubmissionResult::rejected(Rejection::UnknownAction, $run->state(ErrorBag::none(), $hadFiles, Text::key(Rejection::UnknownAction->messageKey())));
        }

        $errors = $this->errors($run, $options);
        if ($errors->isEmpty()) {
            $data = new ValidatedData($form, $run->data());
            foreach ($form->validators() as $validator) {
                $found = $validator($data);
                if (!is_array($found)) {
                    throw new \GouveaTech\FormBuilder\Exception\InvalidStateException('Form validators must return an array of path => message.');
                }
                foreach ($found as $path => $message) {
                    if (!is_string($message) && !$message instanceof Text) {
                        throw new \GouveaTech\FormBuilder\Exception\InvalidStateException('Form validator messages must be strings or Text objects.');
                    }
                    $path = (string) $path;
                    if ($path !== '' && !$run->hasConcretePath($path)) {
                        $path = '';
                    }
                    $text = Text::from($message);
                    $errors = $errors->with(new FieldError($path, 'invalid', $this->texts->resolve($text, $options->locale)));
                }
            }
            if ($errors->isEmpty()) {
                return SubmissionResult::valid($run->state($errors, false, null), $data, $actionName);
            }
        }

        return SubmissionResult::invalid($run->state($errors, $hadFiles, null), $actionName);
    }

    private function reject(FormDefinition $form, Rejection $rejection, ProcessOptions $options): SubmissionResult
    {
        // Nothing of a refused request is shown back.
        return SubmissionResult::rejected($rejection, FormState::afterSubmission([], ErrorBag::none(), [], false, Text::key($rejection->messageKey())));
    }

    private function errors(Run $run, ProcessOptions $options): ErrorBag
    {
        $errors = ErrorBag::none();
        $byPath = [];
        foreach ($run->problems() as [$path, $field, $code, $parameters]) {
            $byPath[$path] = $this->message($field, $code, $parameters, $options->locale, $path);
        }
        // Validator rules on the values that are present and valid.
        $rules = [];
        $messages = $options->validatorMessages;
        $attributes = [];
        foreach ($run->validatable() as $pattern => $field) {
            $fieldRules = $field->validationRules();
            if ($fieldRules === []) {
                continue;
            }
            $rules[$pattern] = ['optional', ...$fieldRules];
            $attributes[$pattern] = $this->texts->resolve($field->options()->label(), $options->locale);
            $custom = isset($messages[$pattern]) && is_array($messages[$pattern]) ? $messages[$pattern] : [];
            foreach ($field->options()->messages() as $code => $text) {
                $custom[$code] = $this->texts->resolve($text, $options->locale);
            }
            if ($custom !== []) {
                $messages[$pattern] = $custom;
            }
        }
        if ($rules !== []) {
            $result = Schema::make($rules, $messages, $attributes)->validate($run->validatorData(), new Options(\GouveaTech\FormBuilder\Text\Messages::validatorLocale($options->locale)));
            foreach ($result->errors() as $violation) {
                $byPath[$violation->field()] ??= new FieldError($violation->field(), $violation->rule(), $violation->message());
            }
        }
        foreach ($run->order() as $path) {
            if (isset($byPath[$path])) {
                $errors = $errors->with($byPath[$path]);
                unset($byPath[$path]);
            }
        }
        foreach ($byPath as $error) {
            $errors = $errors->with($error);
        }

        return $errors;
    }

    /** @param array<string, string|int> $parameters */
    private function message(FieldInterface|Repeater $element, string $code, array $parameters, string $locale, string $path): FieldError
    {
        $label = $element instanceof Repeater ? $element->label() : $element->options()->label();
        $parameters['attribute'] = $this->texts->resolve($label, $locale);
        $custom = $element instanceof FieldInterface ? ($element->options()->messages()[$code] ?? null) : null;
        $text = $custom ?? Text::key('fb.error.' . $code, [], (string) (\GouveaTech\FormBuilder\Text\Messages::EN['fb.error.invalid']));

        return new FieldError($path, $code, $this->texts->resolve($text->withParameters($parameters), $locale), $parameters);
    }

    /** @param array<mixed> $source */
    private static function checkStructure(array $source, Limits $limits): ?Rejection
    {
        $leaves = 0;
        $stack = [[$source, 1]];
        while ($stack !== []) {
            [$node, $depth] = array_pop($stack);
            if ($depth > $limits->maxInputDepth) {
                return Rejection::InputTooLarge;
            }
            foreach ($node as $key => $value) {
                if (is_string($key) && strlen($key) > 256) {
                    return Rejection::MalformedInput;
                }
                if (is_array($value)) {
                    $stack[] = [$value, $depth + 1];
                    continue;
                }
                if (!is_string($value)) {
                    return Rejection::MalformedInput;
                }
                if (++$leaves > $limits->maxInputVars || strlen($value) > $limits->maxStringBytes) {
                    return Rejection::InputTooLarge;
                }
            }
        }

        return null;
    }

    /** @param array<mixed> $files */
    private static function checkFiles(array $files, Limits $limits): ?Rejection
    {
        $count = 0;
        $bytes = 0;
        $stack = [[$files, 1]];
        while ($stack !== []) {
            [$node, $depth] = array_pop($stack);
            if ($depth > $limits->maxInputDepth) {
                return Rejection::InputTooLarge;
            }
            foreach ($node as $value) {
                if (is_array($value)) {
                    $stack[] = [$value, $depth + 1];
                    continue;
                }
                if (!$value instanceof UploadedFile) {
                    return Rejection::MalformedInput;
                }
                if ($value->isMissing()) {
                    continue;
                }
                $bytes += $value->size();
                if (++$count > $limits->maxFiles || $bytes > $limits->maxTotalUploadBytes) {
                    return Rejection::InputTooLarge;
                }
            }
        }

        return null;
    }
}
