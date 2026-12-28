# GouveaTech Form Builder

Declarative, server-validated, accessible PHP forms for the GouveaTech PHP Framework. You describe a form
once; the package renders it with the official [gouveatech/ui](https://github.com/gouveatech/ui) components,
validates every submission on the server with [gouveatech/validator](https://github.com/gouveatech/validator),
protects it with the CSRF protector of [gouveatech/security](https://github.com/gouveatech/security), and
returns only the fields you declared, already normalized and typed.

- PHP `>=8.1 <8.6`, source-available ([LICENSE](LICENSE)), PSR-4 (`GouveaTech\FormBuilder\`).
- Required: `gouveatech/ui ^0.1.1 || ^0.2.0`, `gouveatech/validator ^0.1.0 || ^0.2.1`, `gouveatech/security ^0.1.0 || ^0.2.0`.
- No Node.js, npm, React, Vue or Tailwind. Optional ES modules, compatible with a strict CSP.
- Works without JavaScript: the server re-evaluates every rule and condition.

Published on [Packagist](https://packagist.org/packages/gouveatech/form-builder) (stable **v0.1.1**; see the
[changelog](CHANGELOG.md)).

## Installation

```bash
composer require gouveatech/form-builder:^0.2
# optional integrations
composer require gouveatech/brazilian-data   # CPF, CNPJ, CEP and Brazilian phone fields
composer require gouveatech/money            # ValidatedData::money() returns GouveaTech\Money\Money
composer require gouveatech/i18n             # translated labels and messages
composer require gouveatech/assets           # hashed publication of the CSS and ES modules
composer require psr/http-message            # Input::fromServerRequest() for PSR-7 requests
```

`ext-intl` is never required.

## Quick start

The complete, runnable version is [examples/quickstart.php](examples/quickstart.php) (`php examples/quickstart.php`).

```php
use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Render\FormRenderer;
use GouveaTech\FormBuilder\Render\RenderOptions;
use GouveaTech\FormBuilder\Submission\FormProcessor;
use GouveaTech\FormBuilder\Submission\ProcessOptions;
use GouveaTech\FormBuilder\Submission\SubmissionStatus;
use GouveaTech\Security\Csrf\CsrfProtector;
use GouveaTech\Security\Csrf\NativeSessionCsrfTokenStore;
use GouveaTech\Ui\Ui;

$form = Form::post('contato')
    ->title('Fale conosco')
    ->add(
        Field::text('nome')->label('Nome')->required()->maxLength(80)->columns(6),
        Field::email('email')->label('E-mail')->required()->columns(6),
        Field::textarea('mensagem')->label('Mensagem')->required()->maxLength(500)->withCounter(),
    )
    ->submit('enviar', 'Enviar')
    ->build();

session_start();
$csrf = new CsrfProtector(new NativeSessionCsrfTokenStore());
$result = (new FormProcessor($csrf))->process($form, Input::fromGlobals(), ProcessOptions::defaults()->withLocale('pt_BR'));

if ($result->isValid()) {
    $data = $result->data();          // only declared, editable, visible fields
    save($data->string('nome'), $data->string('email'), $data->string('mensagem'));
    // redirect (Post/Redirect/Get)
}

http_response_code($result->rejection()?->httpStatus() ?? ($result->status() === SubmissionStatus::Invalid ? 422 : 200));
echo (new FormRenderer())->render($form, Ui::create()->scope(), $result->state(),
    RenderOptions::defaults()->withLocale('pt_BR')->withCsrfToken($csrf->issueToken()));
```

Serve the stylesheets in this order: `UiResources::foundation()`, `UiResources::stylesheet()`, then
`FormBuilderResources::stylesheet()`. The optional modules are `resources/js/form.mjs`, `mask.mjs` and
`repeater.mjs` (`<script type="module" src="...">`); the dialog wrapper also uses the UI `dialog` module.

## Concepts

| Piece | Class | Responsibility |
|---|---|---|
| Definition | `Definition\Form` → `Definition\FormDefinition` | Fluent builder; `build()` checks the whole form and returns an immutable definition. |
| Fields | `Field` factory, `Field\*Field`, `Field\FieldInterface` | Declaration, normalization of raw input, display value. |
| Layout | `Layout\Section`, `Fieldset`, `Group`, `Repeater` | Structure on the 12-column `gt-ui-form-grid`. |
| Rendering | `Render\FormRenderer`, `FieldRendererRegistry`, `FieldRendererInterface` | Escaped HTML from gouveatech/ui; custom renderers per type. |
| Input | `Http\Input`, `Http\UploadedFile` | Request data from superglobals, a raw body, arrays or PSR-7. |
| Processing | `Submission\FormProcessor`, `ProcessOptions` | CSRF, limits, method override, normalization, validation. |
| State | `Submission\FormState`, `ErrorBag`, `FieldError` | Values safe to redisplay and errors per field. |
| Result | `Submission\SubmissionResult`, `ValidatedData` | Status, typed data, the action pressed. |
| Access | `Security\FieldAccessInterface`, `FieldAccess` | Which fields a user may see and change (server-enforced). |
| Configuration | `Config\FormConfig`, `FieldTypeRegistry` | The same forms from plain arrays (JSON, YAML, database). |

### The grid inside flex rows

`gt-ui-form-grid` and its fields are size containers (`container-type: inline-size`) so that the columns follow
the width of the form, not the viewport. A size container has no intrinsic width: placed as an item of a flex
row (for example a compact form in a header toolbar), it shrinks to zero and its fields overflow. Give the grid
an explicit size in that case, and keep it from growing past the row:

```css
.toolbar form { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .5rem; max-width: 100%; }
.toolbar form > .gt-ui-form-grid { flex: 0 0 auto; inline-size: 12rem; max-inline-size: 100%; }
```

A form in normal block flow (page, card, dialog) needs nothing: the grid takes the available width.

## Fields

`Field::text`, `email`, `password`, `telephone`, `url`, `number`, `integer`, `decimal`, `money`, `date`,
`time`, `dateTime`, `textarea`, `select`, `multiSelect`, `checkbox`, `checkboxGroup`, `radioGroup`, `switch`,
`hidden`, `file`, `files`, `range`, `color`, and, with gouveatech/brazilian-data, `cpf`, `cnpj`, `cep` and
`brazilianPhone`.

Every field accepts: `label`, `hint`, `placeholder`, `initial`, `required`, `readonly`, `disabled`,
`sensitive`, `hideLabel`, `autocomplete`, `attributes` (an allowlist: `class`, `title`, `lang`, `dir`,
`translate`, `hidden`, descriptive `aria-*` and `data-*` except reserved prefixes), `message(code, text)`,
`rules(...)` and `validatorRules(...)` (gouveatech/validator rules), `columns(1..12)` and `visibleWhen(Condition)`.

`rules()` keeps its Form Builder 0.1.0 signature and accepts rule strings (`'max:40'`, `'regex:/^[A-Z]+$/'`) and
`Rule` objects, including `Rules::callback()`. Opaque values from `Rules::regex()`, `Rules::in()`,
`Rules::notIn()` and `Rules::dateFormat()` use the additive `validatorRules()` method. `Form::rule()` accepts both
forms. Use opaque `Rules` values when an argument contains `|` or `,`, which a rule string cannot express. Any
other object is refused when the field or form is declared. Presence is declared with `required()`, never with a
rule.

```php
use GouveaTech\Validator\Rules;

Field::text('sku')->rules('max:20')->validatorRules(Rules::regex('/^(AB|CD)-[0-9]{4}$/'))->message('regex', 'Use AB-0000 or CD-0000.');
Field::hidden('plano')->validatorRules(Rules::in(['basico', 'pro, anual']));
```

Normalized values:

| Field | Value in `ValidatedData` |
|---|---|
| text, email, url, telephone, textarea, hidden, color, select, radio | trimmed `string` |
| integer, range | `int` |
| number, decimal | canonical decimal `string` (`"1234.50"`), never a float |
| money | decimal `string`; `money()` returns `GouveaTech\Money\Money` when gouveatech/money is installed |
| date / time / dateTime | `Y-m-d` / `H:i` (or `H:i:s` with seconds) / `Y-m-d\TH:i` strings |
| checkbox, switch | `bool` |
| multiSelect, checkboxGroup | `list<string>` |
| file / files | `UploadedFile` / `list<UploadedFile>` with the detected type |
| cpf, cnpj, cep | digits (CNPJ also accepts the alphanumeric format), shown masked |
| brazilianPhone | E.164 (`+5511987654321`) |

Masks only help typing: the server always parses and validates the value.

## Layout

```php
Form::post('empresa')->add(
    Section::titled('Dados', Field::text('razao')->columns(8), Field::cnpj('cnpj')->columns(4)),
    Fieldset::legend('Endereço', Field::cep('cep')->columns(3), Field::text('rua')->columns(9)),
    Repeater::of('contatos', 'Contatos', 5, Field::text('nome'), Field::email('email'))->min(1),
);
```

Spans collapse with container queries (short spans become half width under 48rem and full width under
30rem), so forms never scroll horizontally, including inside cards, dialogs and nested repeaters.
`FormRenderer::renderInCard()` and `renderInDialog()` wrap a form in the UI card and dialog. Themes (light,
dark, auto) and tenant themes come from the gouveatech/ui `RenderScope`; the package adds no colours of its
own, only Design System tokens.

## Submission

`FormProcessor::process()` returns a `SubmissionResult` whose status is one of:

| Status | Meaning | Suggested HTTP status |
|---|---|---|
| `NotSubmitted` | The request is not a submission of this form (no `_fb` marker, other method). | 200 |
| `Rejected` | Refused: CSRF, method, limits, malformed input, unknown action. After a CSRF failure the safe values are redisplayed so the user can send again; after any other rejection nothing is. | `rejection()->httpStatus()` (400, 403, 405, 413) |
| `Invalid` | Errors per field; safe values are redisplayed. | 422 |
| `Action` | A repeater add/remove button was pressed (works without JavaScript). | 200 |
| `Valid` | `data()` holds the validated, typed values. | redirect |

What the processor guarantees:

- only declared fields are returned; anything else in the request is ignored (no mass assignment);
- readonly, disabled and access-restricted fields are never taken from the request: their value comes from
  `ProcessOptions::withInitialData()`;
- conditional fields are re-evaluated on the server; a hidden field is neither validated nor returned;
- duplicate keys and scalar/array mixing are rejected when the raw URL-encoded input is available: `fromGlobals()`
  reads the raw query and URL-encoded body, and `fromUrlEncoded()` parses supplied raw strings strictly. PHP
  multipart and already parsed PSR-7 bodies may have collapsed repeated scalar keys; reject duplicates in the
  request parser before building `Input` if strict detection is required;
- passwords and fields marked `sensitive()` are never redisplayed;
- uploads are checked for size, count and content signature plus extension; the browser's MIME type is
  ignored, and nothing is moved or stored;
- `_method` override is accepted only when it matches the form (PUT, PATCH, DELETE over POST).

CSRF tokens protect against cross-site request forgery; they do not provide one-time submission or replay protection.
Use application-level idempotency or duplicate-action controls for operations that must not run twice.

## Structured configuration

```php
$form = FormConfig::fromArray([
    'name' => 'cliente',
    'elements' => [
        ['field' => 'text', 'name' => 'nome', 'label' => 'Nome', 'required' => true, 'maxLength' => 80],
        ['field' => 'radio_group', 'name' => 'tipo', 'options' => ['pf' => 'PF', 'pj' => 'PJ']],
        ['field' => 'cnpj', 'name' => 'cnpj', 'visibleWhen' => ['field' => 'tipo', 'equals' => ['pj']]],
        ['repeater' => 'contatos', 'label' => 'Contatos', 'max' => 3, 'elements' => [['field' => 'email', 'name' => 'email']]],
    ],
]);
```

Configuration is inert data: unknown keys, objects, closures, floats and class names are refused, field types
come from a `FieldTypeRegistry` you control (`FieldTypeRegistry::defaults()->with('rating', fn ...)`), and
nothing in a configuration can execute code.

## Extending

- **Custom renderer:** implement `Render\FieldRendererInterface` and register it with
  `FieldRendererRegistry::defaults()->with('text', $renderer)`; pass the registry to `new FormRenderer($registry)`.
- **Custom field:** extend `Field\AbstractField` (or implement `Field\FieldInterface`) and register a renderer
  for its `type()`.
- **Form-level rules:** `Form::validateWith(fn (ValidatedData $data): array => [...])` returns
  `path => message` for rules that relate several fields.
- **Translations:** `Integration\I18n\I18nTextResolver` wraps a gouveatech/i18n translator; pass it to the
  renderer and the processor. Texts can be literal strings or `Text::key('app.key', [...], 'Fallback')`.
- **Assets:** `Integration\Assets\FormBuilderAssets::catalog()` describes the CSS and modules for gouveatech/assets.

## Catalogue and examples

```bash
php -S 127.0.0.1:8080 examples/Catalog/router.php
# or, from a Composer project:
php -S 127.0.0.1:8080 vendor/gouveatech/form-builder/examples/Catalog/router.php
```

The catalogue shows every field and state, card and dialog forms, two tenants side by side and ten complete
examples (customer, employee, company, product, account settings, financial entry, document upload,
repeatable items, validation errors and multitenant), all with fictitious data. Nothing is stored. It needs
`gouveatech/brazilian-data` and `gouveatech/money` for the Brazilian and money fields, and serves every page
with a strict Content-Security-Policy.

## Testing levels

| Level | What it proves | Command |
|---|---|---|
| Unit | Fields, definition, configuration, processing, rendering, adversarial input | `composer test` |
| Integration | i18n, Assets, PSR-7, uploads, Brazilian data, money, catalogue routes | `composer test` |
| Distribution | Install from `git archive` with Packagist dependencies; catalogue served from `vendor/` | `composer consumer` |
| Minimal install | Only the required packages; optional features fail with `MissingIntegrationException` | `composer minimal` |
| End to end | Real Chrome: widths, themes, tenants, contrast, keyboard, no-JS, CSP, reduced motion, forced colours | `composer browser` |

`composer check` runs metadata validation, lint, tests, PHPStan (level max, no baseline) and `composer audit`.

## Documentation

- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md): components, processing order, extension points.
- [docs/THREAT-MODEL.md](docs/THREAT-MODEL.md): trust boundaries, threats and the consumer's responsibilities.
- [docs/ACCESSIBILITY.md](docs/ACCESSIBILITY.md): what is implemented and what was verified.
- [SECURITY.md](SECURITY.md): guarantees and how to report a vulnerability.
- [CHANGELOG.md](CHANGELOG.md).

## License

Starting with `v0.2.0`, this package is source-available under the MIT License, Commons Clause 1.0 and
GouveaTech Commercial Integration and Attribution Addendum 1.0. It permits free use, modification and
integration into commercial software and SaaS, and restricts selling or hosting the package itself or a
substantially equivalent derivative. The published `v0.1.0` and `v0.1.1` releases remain under their original MIT terms. This is not an
OSI-approved open source license. See [LICENSE](LICENSE).
