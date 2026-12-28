# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.2.0] - 2026-12-28

- The license is now source-available under MIT + Commons Clause 1.0 + GouveaTech Commercial Integration and
  Attribution Addendum 1.0. The published `v0.1.0` and `v0.1.1` releases remain under their original MIT terms.
- Composer requirements now accept the source-available releases of: `gouveatech/security` ^0.1.0 || ^0.2.0, `gouveatech/ui` ^0.1.1 || ^0.2.0, `gouveatech/validator` ^0.1.0 || ^0.2.1.
- PHP code, APIs and behavior are unchanged.

## [0.1.1] - 2026-12-23

### Fixed

- `Form::rule()` and `FieldOptions::withRules()` accept the values returned by
  `GouveaTech\Validator\Rules::regex()`, `in()`, `notIn()` and `dateFormat()`. Fields accept those opaque values
  through the additive `Field::validatorRules()` method. The values are recognised through the Validator's public
  API (a one-field `Schema::make()` at definition time); any other object is refused with
  `InvalidDefinitionException`. `Field::rules()` retains its 0.1.0 signature and continues to accept rule strings,
  `Rule` objects and `Rules::callback()`.
- README: the obsolete "Packagist registration is pending" notice is replaced by the published status (finding L3).

### Documentation

- README, architecture and AI guide document the compatible `rules()` contract and additive `validatorRules()`
  method, with an example of `Rules::regex()` for patterns containing `|` or `,`.
- README explains that `gt-ui-form-grid` is a size container with no intrinsic width, and how to size it
  explicitly inside a flex row.
- The product example uses `Rules::regex()` for the SKU.

### Compatibility

- `AbstractField::rules()` keeps the exact native `string|Rule` parameter contract from 0.1.0, so custom fields
  that override it remain loadable. `AbstractField::validatorRules(object ...$rules)` is the additive entry point
  for opaque Validator rule values. `Form::rule()` is final and accepts both forms.
- `FieldInterface::validationRules()` is documented as `list<string|Rule|object>`; it returns opaque `Rules` values
  only when the form declares them.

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
