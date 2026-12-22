# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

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
