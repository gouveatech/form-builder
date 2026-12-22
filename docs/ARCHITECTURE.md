# Architecture

## Layers

```
Definition (Form → FormDefinition)      what the form is: fields, layout, rules, actions, limits
   │
   ├── Render (FormRenderer + RenderRun)  FormDefinition + FormState + RenderScope → escaped HTML
   │      └── FieldRendererRegistry → BuiltinFieldRenderer | your FieldRendererInterface
   │
   └── Submission (FormProcessor + Run)   FormDefinition + Input → SubmissionResult
          ├── FieldInterface::normalize()   raw value → Normalized (value, display, error)
          ├── gouveatech/validator Schema   rules on the normalized values
          └── Form::validateWith closures   rules across fields
```

Each layer depends only on the ones above it. There is no static mutable state: definitions, options,
states, results and registries are immutable values; the per-request work lives in `Run` (processing) and
`RenderRun` (rendering), both `@internal` and discarded after use. Ids are claimed in the gouveatech/ui
`RenderScope`, so two renders in one scope cannot produce duplicate ids.

## Definition

`Form` is a fluent builder. `build()` walks the whole tree once and refuses, with
`InvalidDefinitionException`, anything inconsistent: duplicate names (also across sections and repeaters),
more fields than `Limits::maxFields`, uploads in a GET form, repeaters deeper than `maxRepeaterDepth` or with
a maximum above `maxRepeaterItems`, conditions that point outside their level or form cycles, `confirmed()`
passwords without a `<name>_confirmation` field, `rule()` paths that are not fields, duplicate action names,
unsafe URLs. The resulting `FormDefinition` indexes fields by pattern (`itens.*.produto`).

Field names are `[a-z][a-z0-9_]{0,63}`. Protocol fields are reserved: `_fb` (form marker), `_token` (CSRF),
`_method` (override), `_fb_submit` (action pressed), `_fb_action` (repeater add/remove). Element ids are
`fb-{form}-{path}` with dashes; form names must therefore be unique on a page.

## Processing order

`FormProcessor::process()`:

1. A form that requires CSRF and a processor built without a `CsrfProtector` throws
   `CsrfConfigurationException` (a configuration error, never a silent bypass).
2. The transport method must match (GET forms read the query, others the body) and `_fb` must equal the form
   name; otherwise `NotSubmitted`.
3. Parameter pollution flagged by `Input` (duplicate scalar keys, scalar/array mixing) → `Rejected(MalformedInput)`.
4. Structural limits: input variables, nesting depth, string bytes, file count and total upload bytes →
   `Rejected(InputTooLarge)`.
5. `_method` override must match a PUT/PATCH/DELETE form exactly → else `Rejected(MethodNotAllowed)`.
6. The walk (`Run`): for each level, field access (`canView`/`canEdit`), readonly/disabled and condition
   visibility are resolved; editable visible fields are normalized; others take their initial value. Required
   and type problems are collected. Repeater items are integer-keyed, reindexed and limited.
7. CSRF verification (`CsrfProtector::verify`) → `Rejected(CsrfTokenInvalid)`, keeping safe values.
8. `_fb_action` (repeater add/remove) → `Action`, with the new item count; or `Rejected(UnknownAction)`.
9. `_fb_submit` must name a declared submit action.
10. Validator rules (`optional` + the field's type rule + your rules) on the normalized values, then the
    form-level closures on a provisional `ValidatedData`. Any error → `Invalid`; else `Valid`.

Only declared fields are ever read from the request. `ValidatedData` refuses names that are not fields.

## Rendering

`RenderRun` emits: the `<form>` (method, `enctype` when there are uploads, `novalidate` unless
`browserValidation()`), hidden `_fb`, `_token`, `_method`; the header; rejection/notice alerts; the error
summary (`role="alert"`, `tabindex="-1"`, links to the first control of each field); the required-field
legend; the `gt-ui-form-grid` with sections, fieldsets, groups and repeaters; and the action buttons.
Field markup comes from `BuiltinFieldRenderer`, which uses the gouveatech/ui `input`, `select`, `textarea`,
`checkbox` and `radio-group` components and `Element::render` for the controls the UI does not provide
(multi-select, checkbox group, switch, range, colour, file). Every string is escaped by gouveatech/ui.

## Progressive enhancement

| Module | Adds | Without it |
|---|---|---|
| `form.mjs` | focus on the error summary, summary links focus the control, character counters, live range output, client-side conditional fields | conditional fields stay visible; the server ignores the ones whose condition is false |
| `mask.mjs` | CPF, CNPJ, CEP, phone and money masks while typing | the user types any format; the server parses it |
| `repeater.mjs` | add/remove items without a round trip | the add/remove buttons submit `_fb_action` and the server re-renders |

The modules attach to `data-fb-*` attributes, use no inline code, `eval`, `Function` or HTML strings, and
run under `script-src 'self'`.

## Integrations

| Package | Integration | Absent |
|---|---|---|
| gouveatech/brazilian-data | CPF, CNPJ, CEP, phone fields | constructing those fields throws `MissingIntegrationException` |
| gouveatech/money | `ValidatedData::money()` | `money()` throws; `decimal()` still works |
| gouveatech/i18n | `I18nTextResolver` | `DefaultTextResolver` (built-in English and Brazilian Portuguese) |
| gouveatech/assets | `FormBuilderAssets::catalog()` | serve `FormBuilderResources` files yourself |
| psr/http-message | `Input::fromServerRequest()`, PSR uploaded files | use `Input::fromGlobals()` or `fromArrays()` |

## Extension points

`FieldInterface` (custom fields), `FieldRendererInterface` + `FieldRendererRegistry` (custom markup),
`TextResolverInterface` (translations), `FieldAccessInterface` (authorization per field),
`FieldTypeRegistry` (types available to configuration), `FileType::custom()` (upload signatures),
`Form::validateWith()` (cross-field rules) and Validator rules: `rules()` keeps the 0.1.0 `string|Rule` contract for
custom-field compatibility, while `validatorRules()` accepts the opaque values of `Rules::regex/in/notIn/dateFormat`.
`Form::rule()` accepts both forms. Those opaque values are recognised through the Validator's public API (a one-field
`Schema::make()` at definition time), never through its internal classes; any other object is an
`InvalidDefinitionException`.
