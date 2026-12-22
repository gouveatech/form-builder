# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.1] - candidate

### Fixed

- `Field::rules()`, `Form::rule()` and `FieldOptions::withRules()` now accept the values returned by
  `GouveaTech\Validator\Rules::regex()`, `in()`, `notIn()` and `dateFormat()`. The Validator types them as
  opaque `object`s and its schema accepts them, but 0.1.0 declared `string|Rule`, so
  `Field::text('x')->rules(Rules::regex('/a/'))` threw a `TypeError` (finding L2 of the I1 integration). The
  values are recognised through the Validator's public API (a one-field `Schema::make()` at definition time);
  any other object is refused with `InvalidDefinitionException`. Rule strings, `Rule` objects,
  `Rules::callback()`, custom messages and translations behave as before.
- README: the obsolete "Packagist registration is pending" notice is replaced by the published status (finding L3).

### Documentation

- README, architecture and AI guide list every accepted rule kind, with an example of `Rules::regex()` for
  patterns containing `|` or `,`.
- README explains that `gt-ui-form-grid` is a size container with no intrinsic width, and how to size it
  explicitly inside a flex row.
- The product example uses `Rules::regex()` for the SKU.

### Compatibility

- The native parameter type of `AbstractField::rules()` and `Form::rule()` widened from `string|Rule` to
  `string|object` (the docblock lists `string|Rule|object`). Callers are unaffected. A custom field that
  overrides `rules()` with the old narrower signature must widen it.
- `FieldInterface::validationRules()` is documented as `list<string|Rule|object>`; it returns `Rules` values only
  when the form declares them.

## [0.1.0] - 2026-12-22

### Added

- Declarative form definitions (`Form` builder → immutable `FormDefinition`) validated when built, and the
  same forms from plain arrays (`FormConfig::fromArray()`) through a code-controlled `FieldTypeRegistry`.
- 24 field types: text, email, password, telephone, URL, number, integer, decimal, money, date, time,
  date-time, textarea, select, multi-select, checkbox, checkbox group, radio group, switch, hidden, file,
  multiple files, range and colour; plus CPF, CNPJ (including alphanumeric), CEP and Brazilian phone with
  gouveatech/brazilian-data.
- Layout on the gouveatech/ui 12-column form grid: sections, fieldsets, groups, repeatable groups with
  explicit limits (items, depth), spans 1–12 with container queries, card and dialog wrappers.
- `FormProcessor`: CSRF (gouveatech/security), strict input limits, parameter-pollution rejection, controlled
  method override, server-side conditions, field-level access, normalization, gouveatech/validator rules,
  cross-field validators, repeater add/remove without JavaScript, typed `ValidatedData`.
- Upload checks by size, count, content signature and extension, without storing files.
- Accessible rendering: labels, fieldsets and legends, `aria-describedby`, `aria-invalid`, navigable error
  summary, required-field legend, visible focus, reduced motion and forced colours.
- Optional ES modules (`form.mjs`, `mask.mjs`, `repeater.mjs`) compatible with a strict CSP.
- Messages in English and Brazilian Portuguese; optional gouveatech/i18n and gouveatech/assets integrations;
  PSR-7 input.
- Executable catalogue with every field and state, two tenants and ten example forms with fictitious data,
  runnable from `vendor/`.
