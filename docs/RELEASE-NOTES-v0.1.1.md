# gouveatech/form-builder v0.1.1

This additive patch release adds support for opaque rules returned by `gouveatech/validator` while preserving
the public `rules(string|Rule ...$rules): static` signature from v0.1.0. Existing custom fields that override
`rules()` with the v0.1.0 signature remain compatible.

- Adds `validatorRules(object ...$rules): static` for `Rules::regex()`, `Rules::in()`, `Rules::notIn()` and
  `Rules::dateFormat()` values.
- Keeps rule strings, `Rule` objects and `Rules::callback()` on `rules()`.
- Keeps `Form::rule()` compatible with both rule forms and validates opaque rules through the Validator's
  public `Schema::make()` API.
- Does not modify `gouveatech/validator`.

Requirements: PHP `>=8.1 <8.6`, Composer 2 and the stable runtime dependencies listed in `composer.json`.
The package is MIT licensed and does not require Node.js or JavaScript to validate and submit forms.

Install with Composer:

```sh
composer require gouveatech/form-builder:^0.1.1
```

See the README and changelog for API examples and release details.
