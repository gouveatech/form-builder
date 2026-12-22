# Security policy

## Reporting

Report vulnerabilities privately through GitHub's "Report a vulnerability"
(https://github.com/gouveatech/form-builder/security/advisories/new). Do not open a public issue.

## Supported versions

| Version | Supported |
|---|---|
| 0.1.x | yes; security fixes target the latest published stable release |

## Guarantees

- **Server-side validation, always.** Every submitted value is normalized and validated on the server.
  Masks, `required` attributes, conditional fields and repeaters in the browser are conveniences only.
- **Declared fields only.** The result never contains a field that is not declared, editable and visible
  for the current user. Readonly, disabled and access-restricted fields are not read from the request.
- **CSRF.** Every form that changes state requires a valid token from gouveatech/security. A form can be
  exempted only with an explicit written reason, and a processor without a protector refuses protected
  forms with an exception.
- **Strict input.** Duplicate keys and scalar/array mixing are rejected when raw URL-encoded input is available;
  `Input::fromGlobals()` reads the raw query and URL-encoded body. PHP or PSR-7 parsed multipart bodies can lose
  duplicate-key information before this library receives them; PSR-7 parsed URL-encoded bodies can also lose it.
  Consumers must reject duplicates in an upstream parser whenever the request has already been parsed. Unknown
  actions, method override mismatches and input above the
  configured limits are rejected before any field is read.
- **Replay.** CSRF tokens are reusable until the configured Security token store expires or invalidates them. They
  do not make an operation idempotent; consumers must protect actions that cannot safely run twice.
- **Uploads.** Size, count, content signature and extension are checked; the browser's media type is
  ignored. Non-seekable PSR-7 upload streams are rejected without being consumed. Files are never moved, renamed
  into place, stored or executed by this package.
- **No secrets redisplayed.** Passwords and fields marked `sensitive()` are never sent back to the browser.
- **Escaping.** Every label, value, option, hint and message is escaped by gouveatech/ui. Application
  attributes go through an allowlist; event handlers, `style`, `formaction` and attributes that change a
  control's identity (`name`, `id`, `type`, `value`) are refused.
- **Inert configuration.** `FormConfig` accepts plain data only and cannot execute code.
- **No external calls.** No network request is ever made (no CEP or CNPJ lookups).
- **No global state.** Definitions, options, states and results are immutable; nothing leaks between
  requests, tenants or render scopes.
- **CSP.** No inline script, style or handler; the ES modules use no `eval`, `Function` or HTML strings.

## Your responsibilities

See [docs/THREAT-MODEL.md](docs/THREAT-MODEL.md#consumer-responsibilities): record-level authorization,
persistence with parameterized queries, storage and scanning of uploads, secure sessions, HTTPS and CSP,
Post/Redirect/Get, rate limiting, and never rendering user HTML as trusted markup.
