<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Definition;

use Closure;
use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Layout\ElementInterface;
use GouveaTech\FormBuilder\Support\Names;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\Validator\Rule;

/**
 * Fluent builder of a form definition. The builder is mutable and short-lived; build() checks the whole
 * definition and returns an immutable FormDefinition, which is what renderers and processors use.
 *
 *     $form = Form::post('cliente')
 *         ->title('Cadastro de cliente')
 *         ->add(Field::text('nome')->required()->columns(8), Field::cpf('cpf')->columns(4))
 *         ->submit('salvar', 'Salvar')
 *         ->build();
 */
final class Form
{
    private ?Text $title = null;
    private ?Text $description = null;
    private ?string $action = null;
    /** @var list<ElementInterface> */
    private array $elements = [];
    /** @var list<Action> */
    private array $actions = [];
    private ?string $csrfExemption = null;
    private Limits $limits;
    /** @var array<string, list<string|Rule|object>> */
    private array $rules = [];
    /** @var list<Closure> */
    private array $validators = [];
    private bool $browserValidation = false;

    private function __construct(private readonly string $name, private readonly HttpMethod $method)
    {
        Names::assertForm($name);
        $this->limits = Limits::defaults();
    }

    public static function make(string $name, HttpMethod $method): self
    {
        return new self($name, $method);
    }

    /** A search or filter form: values travel in the query string, there is no CSRF token and no file. */
    public static function get(string $name): self
    {
        return new self($name, HttpMethod::Get);
    }

    public static function post(string $name): self
    {
        return new self($name, HttpMethod::Post);
    }

    public static function put(string $name): self
    {
        return new self($name, HttpMethod::Put);
    }

    public static function patch(string $name): self
    {
        return new self($name, HttpMethod::Patch);
    }

    public static function delete(string $name): self
    {
        return new self($name, HttpMethod::Delete);
    }

    public function title(string|Text|null $title): self
    {
        $this->title = $title === null ? null : Text::from($title);

        return $this;
    }

    public function description(string|Text|null $description): self
    {
        $this->description = $description === null ? null : Text::from($description);

        return $this;
    }

    /** Target URL ("action" attribute); null submits to the current URL. Checked by the UI URL policy. */
    public function action(?string $url): self
    {
        $this->action = $url;

        return $this;
    }

    public function add(ElementInterface ...$elements): self
    {
        $this->elements = [...$this->elements, ...array_values($elements)];

        return $this;
    }

    public function submit(string $name, string|Text $label): self
    {
        $this->actions[] = Action::submit($name, $label);

        return $this;
    }

    public function secondary(string $name, string|Text $label): self
    {
        $this->actions[] = Action::secondary($name, $label);

        return $this;
    }

    public function cancel(string|Text $label, string $href): self
    {
        $this->actions[] = Action::link('cancel', $label, $href);

        return $this;
    }

    /**
     * Turn off CSRF for a state-changing form, stating why (for example: the endpoint authenticates each request
     * with a bearer token and is not reachable by cookies). The reason is kept in the definition for reviews.
     */
    public function withoutCsrf(string $reason): self
    {
        $reason = trim($reason);
        if (strlen($reason) < 10 || strlen($reason) > 500) {
            throw new InvalidDefinitionException('Explain in 10 to 500 bytes why this form does not need CSRF protection.');
        }
        $this->csrfExemption = $reason;

        return $this;
    }

    public function limits(Limits $limits): self
    {
        $this->limits = $limits;

        return $this;
    }

    /**
     * Extra gouveatech/validator rules for a declared field path ("email", "contatos.*.email"), typically rules
     * that relate fields ("same:email", "different:cpf_titular"). Accepts rule strings, Rule objects and the values
     * of GouveaTech\Validator\Rules (in, notIn, regex, dateFormat, callback). Any other object is refused.
     *
     * @param string|Rule|object ...$rules
     */
    public function rule(string $path, string|object ...$rules): self
    {
        if ($rules === []) {
            throw new InvalidDefinitionException('rule() needs at least one rule.');
        }
        $this->rules[$path] = [...($this->rules[$path] ?? []), ...array_values($rules)];

        return $this;
    }

    /**
     * Cross-field check run after every field is valid. The callback receives the ValidatedData and returns
     * a map of field path => message (string or Text) for the problems found; an empty array means valid.
     * Callbacks are PHP code of the application: they cannot be declared by structured configuration.
     *
     * @param Closure(\GouveaTech\FormBuilder\Submission\ValidatedData): array<string, string|Text> $validator
     */
    public function validateWith(Closure $validator): self
    {
        if (count($this->validators) >= 32) {
            throw new InvalidDefinitionException('A form accepts at most 32 validators.');
        }
        $this->validators[] = $validator;

        return $this;
    }

    /**
     * Let the browser block submission on HTML constraints (required, type, min...). Off by default
     * ("novalidate"), so every error comes from the server, with the same messages and the error summary.
     */
    public function browserValidation(bool $enabled = true): self
    {
        $this->browserValidation = $enabled;

        return $this;
    }

    public function build(): FormDefinition
    {
        $actions = $this->actions;
        if (array_filter($actions, static fn (Action $a): bool => $a->isSubmit()) === []) {
            array_unshift($actions, Action::submit('submit', Text::key('fb.ui.submit', [], 'Send')));
        }

        return new FormDefinition(
            $this->name,
            $this->method,
            $this->title,
            $this->description,
            $this->action,
            $this->elements,
            $actions,
            $this->csrfExemption,
            $this->limits,
            $this->rules,
            $this->validators,
            $this->browserValidation,
        );
    }
}