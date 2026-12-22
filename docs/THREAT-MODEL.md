# Threat model

## Assets and trust boundaries

| Source | Trust | Handling |
|---|---|---|
| Form definitions and configuration written by the application | trusted code / trusted data | validated when built; configuration is inert data |
| Request body, query, files, headers (the browser) | **untrusted** | only declared fields are read; everything is normalized and validated on the server |
| Values the application passes as initial data | trusted | escaped when rendered |
| Labels, hints and options from a database | untrusted text | escaped (never interpreted as HTML) |
| Uploaded file contents and names | **untrusted** | size, count, signature and extension checked; never executed, moved or stored |
| JavaScript modules | convenience only | every decision is repeated by the server |

## Threats and mitigations

| Threat | Mitigation | Tests |
|---|---|---|
| XSS through labels, values, options, errors, attributes | gouveatech/ui escaping; attribute allowlist; no `TrustedHtml` from input | `RendererTest::testLabelsValuesAndOptionsAreEscaped`, `testUnsafeAttributesAreRefused` |
| Attribute injection (`on*`, `style`, `formaction`, `name`, `id`, `type`, `value`, reserved `data-gt-*`/`data-fb-*`) | refused at definition time | `RendererTest::forbiddenAttributes` |
| Dangerous URLs in actions and links | gouveatech/ui URL policy (`javascript:`, `data:`, protocol-relative, credentials...) | `DefinitionTest` |
| Duplicate ids | ids claimed in the `RenderScope`; duplicates throw | `RendererTest::testSameFormTwiceInOneScopeIsRefused` |
| CSRF | gouveatech/security `CsrfProtector`, required for every non-GET form; exemption only with a written reason; a missing protector is an exception | `ProcessorTest::testCsrfIsRequiredAndVerified`, catalogue 403 |
| Mass assignment, undeclared fields | the result contains only declared fields; `ValidatedData` refuses others | `ProcessorTest::testValidSubmissionReturnsOnlyDeclaredFields` |
| Tampering with hidden, readonly or disabled fields | readonly/disabled values come from initial data; hidden fields are validated like any other | `testReadonlyDisabledAndHiddenAccessAreIgnored`, `testHiddenFieldTamperingIsValidated` |
| Field-level authorization bypass | `FieldAccessInterface` enforced in processing and rendering | same, catalogue multitenant test |
| Bypassing conditional fields | conditions re-evaluated on the server | `testConditionalFieldsAreReevaluatedOnServer` |
| Parameter pollution, scalar/array confusion | strict parser; duplicate or mixed keys rejected; arrays in scalar fields invalid | `testParameterPollutionIsRejected`, `testScalarArrayConfusion` |
| Oversized input (variables, depth, strings, files, bytes, repeater items) | `Limits`, checked before the walk | `testOversizedInputIsRejected`, `testTooManyUploadsInRequestIsRejected` |
| Malicious uploads (disguised type, wrong extension, HTML as image, empty, partial) | signature **and** extension; browser MIME ignored; no automatic storage | `IntegrationTest::testPsr7RequestWithUploads`, `testUploadLimits` |
| Password and secret exposure | password and `sensitive()` fields never redisplayed; rejected requests redisplay nothing (CSRF failures only safe values) | `testInvalidSubmissionKeepsSafeValuesAndDropsSecrets` |
| Tenant leakage | no global state; field access and themes per render scope; ids unique per scope | `CatalogAppTest`, browser tenants check |
| Code execution through configuration | no callables, objects or class names in configuration; types from a registry in code | `DefinitionTest::invalidConfigurations` |
| Float rounding in money | decimals are strings end to end; `Money` from gouveatech/money | `FieldsTest`, `IntegrationTest::testBrazilianFieldsAndMoney` |
| External lookups (CEP, CNPJ) leaking data | none are made | code review; no network code |

## Consumer responsibilities

- **Authorization.** The Form Builder enforces field-level access you declare, not whether the user may
  submit the form or own the record. Check that in your controller before processing.
- **Persistence.** `ValidatedData` is validated input, not a database command. Use parameterized queries
  (gouveatech/persistence or PDO prepared statements) and your own uniqueness checks.
- **Storage of uploads.** Files stay in PHP's temporary directory. Move them with your storage layer
  (gouveatech/storage), under names you generate, outside the web root, and scan them if your threat model
  requires it. Signature detection identifies a format; it is not malware scanning.
- **Sessions.** Use secure session cookies (HttpOnly, SameSite, Secure over HTTPS) for the CSRF store.
- **Parsed request bodies and replay.** PHP multipart and PSR-7 parsed bodies can lose duplicate scalar keys before
  this package receives them; reject duplicates in the request parser when raw input is no longer available. CSRF
  tokens are reusable until expiry/invalidation and do not prevent replay; add application-level idempotency for
  actions that must not run twice.
- **Content-Security-Policy and HTTPS.** Send a CSP without `unsafe-inline`/`unsafe-eval` and serve over HTTPS.
- **Post/Redirect/Get.** Redirect after a valid submission to avoid resubmission.
- **Rate limiting.** Limit submissions of public forms (gouveatech/rate-limiter).
- **Rich text.** The package escapes; it does not sanitize HTML. Do not render user HTML as trusted markup.
- **Tenant data.** Supply initial data and options of the current tenant only; the package cannot know
  which records belong to whom.
