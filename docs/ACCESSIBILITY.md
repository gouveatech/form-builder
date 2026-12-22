# Accessibility

This page lists what the package implements and what was verified, and where. It is **not** a claim of full
WCAG conformance: conformance depends on the whole page, your content and labels, and testing with assistive
technologies that has not been done here (see "Not verified").

## Implemented

| Need | Implementation |
|---|---|
| Label for every control | `<label for>` from gouveatech/ui; groups use `<fieldset>` + `<legend>`; hidden labels stay in the accessibility tree |
| Unique ids | `fb-{form}-{path}`, claimed in the render scope |
| Help and errors announced | `aria-describedby` points at the hint and the error; `aria-invalid="true"` on invalid controls |
| Errors not by colour alone | text message prefixed by a visually hidden "Erro:"/"Error:" and an icon; border change in addition |
| Error summary | `role="alert"`, focusable (`tabindex="-1"`), focused on load by `form.mjs`, links move focus to the first control of each field (radio and checkbox groups: the first option) |
| Required fields | `required` attribute, a visible asterisk hidden from screen readers and a legend explaining it |
| Grouping | sections with headings (configurable level), fieldsets with legends, repeater items with their own legends ("Item 2") |
| Keyboard | native controls only; repeater buttons are real buttons; the switch is a checkbox with `role="switch"` and a visible on/off text |
| Visible focus | Design System focus ring on every control, including date and time inputs (`:focus-within`), range, colour and file inputs and the summary |
| Touch targets | Design System `--gt-touch-target` minimum on controls and buttons |
| Reflow | 12-column grid with container queries; no horizontal scroll from 1920 to 320 CSS pixels |
| Reduced motion | transitions and animations removed under `prefers-reduced-motion: reduce` |
| Forced colours | borders, focus (`Highlight`) and error indicators use system colours under `forced-colors: active` |
| Language | messages in Brazilian Portuguese and English; `lang` comes from your page |
| Without JavaScript | every flow works: submission, validation, conditions (shown and ignored by the server), repeaters |

## Verified automatically (`composer browser`, real Chrome)

- 17 pages × 2 colour schemes × 8 widths (1920, 1440, 1366, 1280, 1024, 768, 390, 320): no horizontal
  overflow; computed text contrast ≥ 4.5:1 (3:1 for large text) and control boundary contrast ≥ 3:1 in light,
  dark, automatic and two tenant themes, including the error example.
- Error state: summary focused on load, summary link moves focus to its control, errors have text.
- Keyboard: 14 consecutive Tab stops through the customer form with a visible focus ring of contrast ≥ 3:1;
  arrow keys choose a radio option.
- Long unbroken values and labels at 320 pixels without overflow.
- Reduced motion (no transitions) and forced colours (visible invalid border, error text, no overflow).
- Submission and validation with JavaScript disabled.

Markup checks (`tests/Unit/RendererTest.php`): every visible control has a label, `aria-describedby` never
points at a missing id, ids are unique, the summary links resolve.

## Not verified

- Screen readers (NVDA, JAWS, VoiceOver, TalkBack) and voice control.
- Browsers other than Chromium-based ones (Chrome, Edge) and mobile browsers on real devices.
- 200%/400% browser zoom on real devices (reflow is approximated by the 320-pixel width).
- Your content: label wording, help texts, custom renderers and colours of your own CSS.
