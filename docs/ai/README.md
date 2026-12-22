# Guide for AI coding agents

Use this when generating or reviewing code that uses gouveatech/form-builder.

## Do

- Build forms with `Form::post('name')->add(...)->build()` or `FormConfig::fromArray([...])`. Form names are
  unique per page: they prefix every id (`fb-{form}-{path}`).
- Process every submission with `FormProcessor::process($form, Input::fromGlobals(), $options)` and read
  values only from `$result->data()` (`string`, `int`, `bool`, `decimal`, `money`, `list`, `file`, `files`,
  `items`).
- Pass the CSRF token to the renderer: `RenderOptions::defaults()->withCsrfToken($csrf->issueToken())`, and
  build the processor with the same `CsrfProtector`.
- Use the HTTP status from the result: `rejection()->httpStatus()` when rejected, 422 when invalid; redirect
  after a valid submission.
- Give readonly/disabled values to the processor with `ProcessOptions::withInitialData()`, and restrict
  fields per user with `FieldAccess::allowAll()->hide(...)->readOnly(...)` in both processor and renderer.
- Use `Field::money()` / `decimal()` for amounts: values are decimal strings; never cast to float.
- Use `Form::validateWith()` for rules across fields; `rules()` for rule strings, `Rule` objects and
  `Rules::callback()`. Use `validatorRules()` for the opaque `Rules::regex/in/notIn/dateFormat` values; `Form::rule()`
  accepts both forms. Prefer `Rules::regex()` when a pattern has `|` or `,`.
- In a flex row, give `.gt-ui-form-grid` an explicit `inline-size`: it is a size container with no intrinsic width.
- Move uploaded files yourself after a valid submission (gouveatech/storage), outside the web root.

## Do not

- Do not read `$_POST`, `$_GET` or `$_FILES` directly for a form handled by the processor.
- Do not trust hidden, readonly or disabled inputs, client-side conditions or masks.
- Do not call `withoutCsrf()` for forms that change state; it needs a real reason (10–500 bytes).
- Do not wrap user content in `TrustedHtml::fromTrustedSource()`.
- Do not add inline `<script>`, `<style>`, `style=` or `on*=` attributes; they are refused and break the CSP.
- Do not put callables, objects or class names in configuration arrays; register custom types in code.
- Do not render the same form twice in one `RenderScope` (duplicate ids throw).

## Contracts worth knowing

| Contract | Notes |
|---|---|
| `SubmissionStatus` | `NotSubmitted`, `Rejected`, `Invalid`, `Action`, `Valid` |
| `Rejection` | `CsrfTokenInvalid` 403, `MethodNotAllowed` 405, `InputTooLarge` 413, `MalformedInput` 400, `UnknownAction` 400 |
| `Limits::defaults()` | 1000 input variables, depth 8, 64 KiB per string, 500 fields, repeater depth 2, 50 items, 20 files, 50 MiB of uploads |
| Reserved names | `_fb`, `_token`, `_method`, `_fb_submit`, `_fb_action` |
| Exceptions | all implement `Exception\FormBuilderException`; `MissingIntegrationException` names the package to install |

## Verifying a change

`composer check` (validate, lint, PHPUnit, PHPStan max, audit), `composer browser` (real Chrome),
`composer consumer` and `composer minimal` (install from the committed archive). Use only fictitious data.
