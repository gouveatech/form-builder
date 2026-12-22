# gouveatech/form-builder v0.1.0

The first stable release provides declarative PHP forms with server-side validation, CSRF protection, accessible rendering, typed validated results, repeatable groups, conditional fields, and checked uploads. It depends on stable `gouveatech/ui`, `gouveatech/validator`, and `gouveatech/security` releases. Optional integrations are listed in the README.

Requirements: PHP `>=8.1 <8.6`, Composer 2, and MIT license. The package does not require Node.js or JavaScript to validate and submit forms.

Install after the owner registers the package on Packagist:

```sh
composer require gouveatech/form-builder:^0.1.0
```

Security note: when an upstream multipart parser has already discarded duplicate-key information, this package cannot reconstruct it. Consumers must reject duplicates in that parser. CSRF tokens are reusable until their configured store expires or invalidates them; they do not provide idempotency.
