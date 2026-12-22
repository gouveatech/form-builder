<?php

declare(strict_types=1);

/*
 * Real-browser homologation of the form catalogue, driven from PHP over the Chrome DevTools Protocol (no
 * Node.js). Serves examples/Catalog on loopback and checks:
 *   - 8 widths (1920 ... 320) x light/dark colour schemes x auto/pinned themes x base and two tenants, on the
 *     catalogue, the tenants page, the card/dialog page and every example: no horizontal overflow, page,
 *     text and action colours equal to the design-system (or tenant) values, WCAG text and control-boundary
 *     contrast computed from the rendered colours, zero CSP violations, console errors or exceptions;
 *   - a positive CSP control proving that violations are detected;
 *   - error states (summary focused, aria-invalid, contrast), long values, keyboard navigation with real key
 *     events and visible focus rings, conditional fields, masks, repeaters and the dialog with JavaScript;
 *   - submission, validation and repeater actions with JavaScript disabled;
 *   - reduced motion and forced colours.
 * Exit code 0 only when every check passes. Report: build/browser/report.json; screenshots alongside.
 */

use GouveaTech\DesignSystem\Mode;
use GouveaTech\DesignSystem\ThemeSet;
use GouveaTech\FormBuilder\Examples\Catalog\CatalogApp;
use GouveaTech\FormBuilder\Examples\ExampleForms;
use GouveaTech\FormBuilder\Tests\Browser\Chrome;
use GouveaTech\FormBuilder\Tests\Browser\DevTools;
use GouveaTech\FormBuilder\Tests\Browser\Probes;
use GouveaTech\Ui\Theme\TenantThemes;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

const WIDTHS = [1920, 1440, 1366, 1280, 1024, 768, 390, 320];

$configuredOutput = getenv('GT_FB_BROWSER_OUTPUT_DIR');
$output = is_string($configuredOutput) && $configuredOutput !== '' ? $configuredOutput : $root . '/build/browser';
if (!is_dir($output) && !mkdir($output, 0777, true) && !is_dir($output)) {
    fwrite(STDERR, "Cannot create the browser output directory\n");
    exit(2);
}
/** @var list<string> $failures */
$failures = [];
/** @var array<string, mixed> $checks */
$checks = [];
$fail = static function (string $check, string $detail) use (&$failures): void {
    $failures[] = $check . ': ' . $detail;
};
$record = static function (string $check, mixed $data) use (&$checks): void {
    $checks[$check] = $data;
};
/** @return array<string, mixed> */
$asArray = static function (mixed $value): array {
    $result = [];
    if (is_array($value)) {
        foreach ($value as $key => $item) {
            $result[(string) $key] = $item;
        }
    }

    return $result;
};
$list = static fn (mixed $value): array => is_array($value) ? array_values($value) : [];
/** @return list<string> */
$strings = static fn (mixed $value): array => is_array($value) ? array_values(array_map(static fn (mixed $item): string => is_scalar($item) ? (string) $item : '', $value)) : [];
$string = static fn (mixed $value): string => is_scalar($value) ? (string) $value : '';

$base = ThemeSet::defaults();
$tenantThemes = TenantThemes::fromConfig(CatalogApp::TENANTS);
$expected = static function (?string $tenant, Mode $mode, string $token) use ($base, $tenantThemes): string {
    $color = ($tenant === null ? $base : $tenantThemes->get($tenant)->themes)->theme($mode)->color($token);

    return 'rgb(' . $color->red . ', ' . $color->green . ', ' . $color->blue . ')';
};

// Loopback server with a private session directory.
$probe = stream_socket_server('tcp://127.0.0.1:0');
if ($probe === false) {
    fwrite(STDERR, "No free loopback port\n");
    exit(2);
}
$name = (string) stream_socket_get_name($probe, false);
fclose($probe);
$port = (int) substr($name, (int) strrpos($name, ':') + 1);
$sessions = $output . DIRECTORY_SEPARATOR . 'sessions';
if (!is_dir($sessions) && !mkdir($sessions, 0700, true) && !is_dir($sessions)) {
    fwrite(STDERR, "Cannot create the session directory\n");
    exit(2);
}
$null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
// Quoted: in an unquoted INI value ~ is an operator, and Windows short paths contain it (RUNNER~1).
$sessionPath = 'session.save_path="' . $sessions . '"';
$server = proc_open(
    [PHP_BINARY, '-d', $sessionPath, '-S', '127.0.0.1:' . $port, $root . '/examples/Catalog/router.php'],
    [0 => ['file', $null, 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $output . DIRECTORY_SEPARATOR . 'php-server.log', 'w']],
    $pipes,
    $root,
);
if (!is_resource($server)) {
    fwrite(STDERR, "Cannot start the PHP server\n");
    exit(2);
}
$baseUrl = 'http://127.0.0.1:' . $port;
$deadline = microtime(true) + 15;
while (@file_get_contents($baseUrl . '/favicon.ico') === false) {
    if (microtime(true) > $deadline) {
        proc_terminate($server);
        fwrite(STDERR, "The PHP server did not start\n");
        exit(2);
    }
    usleep(100_000);
}

/** @param list<array{name: string, value: string}> $extra */
$emulate = static function (DevTools $tools, int $width, string $scheme, bool $scripts = true, array $extra = []): void {
    $tools->call('Emulation.setDeviceMetricsOverride', ['width' => $width, 'height' => 900, 'deviceScaleFactor' => 1, 'mobile' => false]);
    $tools->call('Emulation.setEmulatedMedia', ['media' => 'screen', 'features' => array_merge([['name' => 'prefers-color-scheme', 'value' => $scheme]], $extra)]);
    $tools->scripts($scripts);
};
// An invalid submission answers 422 on purpose; Chrome logs every non-2xx document as a console error.
$problemsOf = static function (DevTools $tools, string $check, bool $expect422 = false) use ($fail): void {
    foreach ($tools->problems() as $problem) {
        if ($expect422 && $problem['kind'] === 'console' && str_contains($problem['text'], 'status of 422')) {
            continue;
        }
        $fail($check, $problem['kind'] . ' ' . substr($problem['text'], 0, 240));
    }
};
$js = static fn (string $value): string => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
/** Clicks the centre of an element with real mouse events; returns false when it is not visible. */
$click = static function (DevTools $tools, string $selector) use ($js): bool {
    $box = $tools->evaluate('(() => { const el = document.querySelector(' . $js($selector) . '); if (!el) return null; el.scrollIntoView({block: "center"}); const r = el.getClientRects()[0]; return r && r.width > 0 ? [r.left + r.width / 2, r.top + r.height / 2] : null; })()');
    if (!is_array($box) || !is_numeric($box[0] ?? null) || !is_numeric($box[1] ?? null)) {
        return false;
    }
    foreach (['mousePressed', 'mouseReleased'] as $type) {
        $tools->call('Input.dispatchMouseEvent', ['type' => $type, 'x' => (float) $box[0], 'y' => (float) $box[1], 'button' => 'left', 'clickCount' => 1]);
    }

    return true;
};
/** Clicks something that navigates, and waits for the new document. */
$clickAndLoad = static function (DevTools $tools, string $selector) use ($click): bool {
    if (!$click($tools, $selector)) {
        return false;
    }
    $tools->waitFor('Page.loadEventFired');
    $tools->settle();

    return true;
};
$screenshot = static function (DevTools $tools, string $file, bool $full = false) use ($output): void {
    $shot = $tools->call('Page.captureScreenshot', ['format' => 'png', 'captureBeyondViewport' => $full]);
    if (is_string($shot['data'] ?? null)) {
        file_put_contents($output . DIRECTORY_SEPARATOR . $file, base64_decode($shot['data']));
    }
};

$chrome = null;
$report = ['browser' => null, 'checks' => &$checks, 'failures' => &$failures];
try {
    $chrome = Chrome::launch(Chrome::find(), $root . '/.gt-browser');
    $report['browser'] = $chrome->browserVersion();
    $tools = $chrome->tools;
    $tools->openPage();

    // 1. Width x scheme x theme x tenant matrix -------------------------------------------------------------
    $pages = [
        ['/', null, null], ['/?theme=light', 'light', null], ['/?theme=dark', 'dark', null],
        ['/?tenant=aurora', null, 'aurora'], ['/?tenant=boreal&theme=dark', 'dark', 'boreal'],
        ['/tenants', null, null], ['/janelas', null, null],
    ];
    foreach (array_keys(ExampleForms::EXAMPLES) as $slug) {
        $pages[] = ['/exemplos/' . $slug . ($slug === 'multitenant' ? '?tenant=boreal' : ''), null, $slug === 'multitenant' ? 'boreal' : null];
    }
    $rows = [];
    foreach ($pages as [$path, $pinned, $tenant]) {
        foreach (['light', 'dark'] as $scheme) {
            foreach (WIDTHS as $width) {
                $check = 'layout ' . $path . ' ' . $scheme . ' ' . $width;
                $emulate($tools, $width, $scheme);
                $tools->navigate($baseUrl . $path);
                $m = $asArray($tools->evaluate(Probes::measure()));
                $mode = ($pinned ?? $scheme) === 'dark' ? Mode::Dark : Mode::Light;
                $rows[] = ['page' => $path, 'scheme' => $scheme, 'width' => $width, 'scrollWidth' => $m['scrollWidth'] ?? null, 'contrastFailures' => count($list($m['contrast'] ?? null)), 'boundaryFailures' => count($list($m['boundaries'] ?? null))];
                if (($m['viewport'] ?? 0) !== $width) {
                    $fail($check, 'viewport is ' . json_encode($m['viewport'] ?? null));
                }
                if (($m['scrollWidth'] ?? PHP_INT_MAX) > ($m['viewport'] ?? 0)) {
                    $fail($check, 'horizontal overflow ' . json_encode($m['scrollWidth'] ?? null) . ' ' . json_encode($m['offenders'] ?? []));
                }
                if (($m['stylesheets'] ?? 0) < 3) {
                    $fail($check, 'stylesheets applied: ' . json_encode($m['stylesheets'] ?? null));
                }
                if (($m['bodyBackground'] ?? '') !== $expected($tenant, $mode, '--gt-color-page')) {
                    $fail($check, 'page colour ' . json_encode($m['bodyBackground'] ?? null));
                }
                if (($m['bodyColor'] ?? '') !== $expected($tenant, $mode, '--gt-color-text')) {
                    $fail($check, 'text colour ' . json_encode($m['bodyColor'] ?? null));
                }
                if ($path !== '/tenants' && ($m['buttonBackground'] ?? '') !== $expected($tenant, $mode, '--gt-color-action-bg')) {
                    $fail($check, 'action colour ' . json_encode($m['buttonBackground'] ?? null));
                }
                if (($m['colorScheme'] ?? '') !== $mode->value) {
                    $fail($check, 'color-scheme ' . json_encode($m['colorScheme'] ?? null));
                }
                foreach ($list($m['contrast'] ?? null) as $problem) {
                    $fail($check, 'text contrast ' . (is_string($problem) ? $problem : ''));
                }
                foreach ($list($m['boundaries'] ?? null) as $problem) {
                    $fail($check, 'control boundary contrast ' . (is_string($problem) ? $problem : ''));
                }
                $problemsOf($tools, $check, str_starts_with($path, '/exemplos/erros'));
                if (in_array($width, [1440, 390], true) && in_array($path, ['/', '/exemplos/erros', '/exemplos/repetiveis'], true)) {
                    $screenshot($tools, trim(str_replace('/', '-', $path), '-') . '-' . $scheme . '-' . $width . '.png', true);
                }
            }
        }
    }
    $record('matrix', ['navigations' => count($rows), 'widths' => WIDTHS, 'pages' => array_column($pages, 0), 'rows' => $rows]);

    // 2. Two independent tenants on one page -----------------------------------------------------------------
    foreach (['light', 'dark'] as $scheme) {
        $emulate($tools, 1440, $scheme);
        $tools->navigate($baseUrl . '/tenants');
        $samples = $asArray($tools->evaluate('(() => { const out = {}; for (const region of document.querySelectorAll("[data-gt-tenant]")) { const b = region.querySelector(".gt-button:not(.gt-button--secondary)"); out[region.getAttribute("data-gt-tenant")] = { button: b ? getComputedStyle(b).backgroundColor : null, ids: Array.from(region.querySelectorAll("[id]")).map((e) => e.id) }; } const all = Array.from(document.querySelectorAll("[id]")).map((e) => e.id); return { regions: out, duplicates: all.filter((id, i) => all.indexOf(id) !== i) }; })()'));
        $regions = $asArray($samples['regions'] ?? null);
        $mode = $scheme === 'dark' ? Mode::Dark : Mode::Light;
        foreach (['aurora', 'boreal'] as $tenant) {
            $region = $asArray($regions[$tenant] ?? null);
            if (($region['button'] ?? null) !== $expected($tenant, $mode, '--gt-color-action-bg')) {
                $fail('tenants ' . $scheme, $tenant . ' action colour ' . json_encode($region['button'] ?? null));
            }
        }
        if ($list($samples['duplicates'] ?? null) !== []) {
            $fail('tenants ' . $scheme, 'duplicate ids ' . json_encode($samples['duplicates']));
        }
        $record('tenants ' . $scheme, $samples);
        $problemsOf($tools, 'tenants ' . $scheme);
    }

    // 3. CSP positive control ---------------------------------------------------------------------------------
    $emulate($tools, 1280, 'light');
    $tools->navigate($baseUrl . '/csp-control');
    $control = array_values(array_filter($tools->problems(), static fn (array $p): bool => $p['kind'] === 'csp'));
    $record('csp-positive-control', ['violationsDetected' => count($control)]);
    if (count($control) < 2) {
        $fail('csp-positive-control', 'the deliberate inline style and script were not reported');
    }

    // 4. Error state: summary focused, linked, contrast in both schemes ----------------------------------------
    foreach (['light', 'dark'] as $scheme) {
        $emulate($tools, 390, $scheme);
        $tools->navigate($baseUrl . '/exemplos/erros');
        $state = $asArray($tools->evaluate('(() => { const s = document.querySelector("[data-fb-summary]"); return { focused: document.activeElement === s, links: s ? s.querySelectorAll("a[href^=\'#\']").length : 0, invalid: document.querySelectorAll("[aria-invalid=true]").length, errors: document.querySelectorAll(".gt-ui-field-error").length, iconOrText: Array.from(document.querySelectorAll(".gt-ui-field-error")).every((e) => e.textContent.trim().length > 0) }; })()'));
        $record('error-state ' . $scheme, $state);
        if (($state['focused'] ?? false) !== true || ($state['links'] ?? 0) < 3 || ($state['invalid'] ?? 0) < 3 || ($state['iconOrText'] ?? false) !== true) {
            $fail('error-state ' . $scheme, json_encode($state) ?: '');
        }
        // Following a summary link moves focus to the control.
        if ($click($tools, '[data-fb-summary] a[href="#fb-cliente-email"]')) {
            $tools->settle();
            $active = $asArray($tools->evaluate(Probes::active()));
            if (!str_contains((string) json_encode($active), 'fb-cliente-email')) {
                $fail('error-summary-link ' . $scheme, json_encode($active) ?: '');
            }
        } else {
            $fail('error-summary-link ' . $scheme, 'link to the e-mail field not found');
        }
        $m = $asArray($tools->evaluate(Probes::measure()));
        foreach ([...$list($m['contrast'] ?? null), ...$list($m['boundaries'] ?? null)] as $problem) {
            $fail('error-state contrast ' . $scheme, is_string($problem) ? $problem : '');
        }
        $problemsOf($tools, 'error-state ' . $scheme, true);
    }

    // 5. Long values and labels at the narrowest width ---------------------------------------------------------
    $emulate($tools, 320, 'light');
    $tools->navigate($baseUrl . '/');
    $long = str_repeat('Valor-muito-longo-sem-espacos-', 12);
    $tools->evaluate('(() => { for (const el of document.querySelectorAll("input[type=text], input[type=email], textarea")) { el.value = ' . $js($long) . '; } for (const l of document.querySelectorAll("label, legend")) { l.textContent += " " + ' . $js($long) . '; } return true; })()');
    $tools->settle();
    $m = $asArray($tools->evaluate(Probes::measure()));
    $record('long-values-320', ['scrollWidth' => $m['scrollWidth'] ?? null, 'viewport' => $m['viewport'] ?? null]);
    if (($m['scrollWidth'] ?? PHP_INT_MAX) > ($m['viewport'] ?? 0)) {
        $fail('long-values-320', 'horizontal overflow ' . json_encode($m['offenders'] ?? []));
    }
    $screenshot($tools, 'long-values-320.png', true);
    $problemsOf($tools, 'long-values-320');

    // 6. Keyboard: Tab order through the customer form, visible focus rings ------------------------------------
    foreach (['light', 'dark'] as $scheme) {
        $emulate($tools, 1440, $scheme);
        $tools->navigate($baseUrl . '/exemplos/cliente');
        $tools->evaluate(Probes::focus('#fb-cliente-nome'));
        $visited = [];
        for ($i = 0; $i < 14; $i++) {
            $active = $asArray($tools->evaluate(Probes::active()));
            $ring = $asArray($active['ring'] ?? null);
            $visited[] = ['element' => $active['description'] ?? '', 'ring' => $ring];
            if (($ring['visible'] ?? false) !== true || (float) (is_numeric($ring['contrast'] ?? null) ? $ring['contrast'] : 0) < 3) {
                $fail('keyboard-focus ' . $scheme, 'focus not visible on ' . json_encode($active['description'] ?? null) . ' ' . json_encode($ring));
            }
            $tools->press('Tab');
        }
        $record('keyboard-focus ' . $scheme, $visited);
        if (count(array_unique($strings(array_column($visited, 'element')))) < 10) {
            $fail('keyboard-focus ' . $scheme, 'Tab did not move through the form');
        }
        $problemsOf($tools, 'keyboard-focus ' . $scheme);
    }
    // Keyboard choice of a radio option with arrows, then the conditional field reacts.
    $emulate($tools, 1440, 'light');
    $tools->navigate($baseUrl . '/exemplos/cliente');
    $tools->evaluate(Probes::focus('#fb-cliente-tipo-0'));
    $tools->press('ArrowRight');
    $conditional = $asArray($tools->evaluate('(() => ({ pj: document.getElementById("fb-cliente-tipo-1").checked, cpfHidden: document.querySelector("[data-fb-field=cpf]").hidden, cnpjHidden: document.querySelector("[data-fb-field=cnpj]").hidden }))()'));
    $record('keyboard-radio-conditional', $conditional);
    if ($conditional !== ['pj' => true, 'cpfHidden' => true, 'cnpjHidden' => false]) {
        $fail('keyboard-radio-conditional', json_encode($conditional) ?: '');
    }

    // 7. Masks with real typing -----------------------------------------------------------------------------------
    $tools->evaluate(Probes::focus('#fb-cliente-cnpj'));
    $tools->type('11222333000181');
    $tools->settle();
    $tools->evaluate(Probes::focus('#fb-cliente-celular'));
    $tools->type('11987654321');
    $tools->settle();
    $masked = $asArray($tools->evaluate('(() => ({ cnpj: document.getElementById("fb-cliente-cnpj").value, phone: document.getElementById("fb-cliente-celular").value }))()'));
    $record('masks', $masked);
    if (($masked['cnpj'] ?? '') !== '11.222.333/0001-81' || ($masked['phone'] ?? '') !== '(11) 98765-4321') {
        $fail('masks', json_encode($masked) ?: '');
    }
    $problemsOf($tools, 'masks');

    // 8. Repeater with JavaScript (no round trip) and the dialog --------------------------------------------------
    $tools->navigate($baseUrl . '/exemplos/repetiveis');
    $count = static fn (): mixed => $tools->evaluate('document.querySelectorAll("[data-fb-repeater=itens] > * [data-fb-item], [data-fb-repeater=itens] [data-fb-item-index]").length');
    $before = $tools->evaluate('document.querySelectorAll("input[name$=\'[produto]\']").length');
    $click($tools, 'button[value="add:itens"]');
    $tools->settle();
    $after = $tools->evaluate('document.querySelectorAll("input[name$=\'[produto]\']").length');
    $ids = $strings($tools->evaluate('Array.from(document.querySelectorAll("[id]")).map((e) => e.id)'));
    $record('repeater-js', ['before' => $before, 'after' => $after]);
    if (!is_int($before) || $after !== $before + 1 || count($ids) !== count(array_unique($ids))) {
        $fail('repeater-js', json_encode(['before' => $before, 'after' => $after, 'duplicateIds' => array_diff_assoc($ids, array_unique($ids))]) ?: '');
    }
    $problemsOf($tools, 'repeater-js');
    unset($count);

    $tools->navigate($baseUrl . '/janelas');
    $click($tools, '[data-gt-dialog-open], .gt-ui-dialog__trigger, button[aria-haspopup="dialog"]');
    $tools->settle();
    $dialog = $asArray($tools->evaluate(Probes::active()));
    $tools->press('Escape');
    $closed = $tools->evaluate('document.querySelector("dialog[open]") === null');
    $record('dialog', ['active' => $dialog, 'closedWithEscape' => $closed]);
    if (($dialog['insideDialog'] ?? false) !== true || ($dialog['modalOpen'] ?? false) !== true || $closed !== true) {
        $fail('dialog', json_encode(['active' => $dialog, 'closed' => $closed]) ?: '');
    }
    $problemsOf($tools, 'dialog');

    // 9. Without JavaScript: invalid then valid submission, repeater action, dialog fallback ----------------------
    $emulate($tools, 390, 'light', false);
    $tools->navigate($baseUrl . '/exemplos/cliente');
    $clickAndLoad($tools, '.gt-fb-actions button[type=submit]');
    $invalid = $asArray($tools->evaluate('(() => ({ summary: !!document.querySelector("[data-fb-summary]"), invalid: document.querySelectorAll("[aria-invalid=true]").length }))()'));
    $tools->evaluate('(() => { const set = (id, v) => { document.getElementById(id).value = v; }; set("fb-cliente-nome", "Ana Exemplo"); document.getElementById("fb-cliente-tipo-0").checked = true; set("fb-cliente-cpf", "529.982.247-25"); set("fb-cliente-email", "ana@exemplo.test"); document.getElementById("fb-cliente-termos").checked = true; return true; })()');
    $clickAndLoad($tools, '.gt-fb-actions button[type=submit]');
    $valid = $asArray($tools->evaluate('(() => ({ text: document.querySelector("main").innerText, invalid: document.querySelectorAll("[aria-invalid=true]").length }))()'));
    $record('no-js-submission', ['invalid' => $invalid, 'validInvalidCount' => $valid['invalid'] ?? null]);
    if (($invalid['summary'] ?? false) !== true || ($invalid['invalid'] ?? 0) < 1 || !str_contains($string($valid['text'] ?? ''), '52998224725') || ($valid['invalid'] ?? 1) !== 0) {
        $fail('no-js-submission', json_encode(['invalid' => $invalid, 'valid' => substr($string($valid['text'] ?? ''), 0, 300)]) ?: '');
    }
    $tools->navigate($baseUrl . '/exemplos/repetiveis');
    $beforeNoJs = $tools->evaluate('document.querySelectorAll("input[name$=\'[produto]\']").length');
    $clickAndLoad($tools, 'button[value="add:itens"]');
    $afterNoJs = $tools->evaluate('document.querySelectorAll("input[name$=\'[produto]\']").length');
    $record('no-js-repeater', ['before' => $beforeNoJs, 'after' => $afterNoJs]);
    if (!is_int($beforeNoJs) || $afterNoJs !== $beforeNoJs + 1) {
        $fail('no-js-repeater', json_encode([$beforeNoJs, $afterNoJs]) ?: '');
    }
    $tools->navigate($baseUrl . '/exemplos/cliente');
    $conditionalNoJs = $tools->evaluate('document.querySelector("[data-fb-field=cnpj]").hidden');
    $record('no-js-conditional-visible', ['cnpjHidden' => $conditionalNoJs]);
    if ($conditionalNoJs !== false) {
        $fail('no-js-conditional-visible', 'conditional fields must stay visible without JavaScript');
    }
    $problemsOf($tools, 'no-js', true);

    // 10. Reduced motion and forced colours ------------------------------------------------------------------------
    $emulate($tools, 1280, 'light', true, [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]);
    $tools->navigate($baseUrl . '/');
    $motion = $tools->evaluate('Array.from(document.querySelectorAll(".gt-input, .gt-button, .gt-fb-field")).every((el) => { const s = getComputedStyle(el); return s.transitionDuration.split(",").every((d) => parseFloat(d) <= 0.01) && s.animationName === "none"; })');
    $record('reduced-motion', ['noTransitions' => $motion]);
    if ($motion !== true) {
        $fail('reduced-motion', 'transitions or animations remain with prefers-reduced-motion');
    }
    $emulate($tools, 390, 'light', true, [['name' => 'forced-colors', 'value' => 'active']]);
    $tools->navigate($baseUrl . '/exemplos/erros');
    $forced = $asArray($tools->evaluate('(() => { const root = document.documentElement; const invalid = document.querySelector("[aria-invalid=true]"); const s = invalid ? getComputedStyle(invalid) : null; return { overflow: Math.max(root.scrollWidth, document.body.scrollWidth) > root.clientWidth, invalidBorder: s ? s.borderTopStyle + " " + s.borderTopWidth : null, errorText: !!document.querySelector(".gt-ui-field-error .gt-visually-hidden") }; })()'));
    $record('forced-colors', $forced);
    if (($forced['overflow'] ?? true) !== false || !is_string($forced['invalidBorder'] ?? null) || str_starts_with((string) $forced['invalidBorder'], 'none') || ($forced['errorText'] ?? false) !== true) {
        $fail('forced-colors', json_encode($forced) ?: '');
    }
    $screenshot($tools, 'forced-colors-erros-390.png', true);
    $problemsOf($tools, 'forced-colors', true);
} catch (Throwable $error) {
    $fail('browser', get_class($error) . ': ' . $error->getMessage());
} finally {
    if ($chrome !== null) {
        try {
            $chrome->close();
        } catch (Throwable $error) {
            $fail('browser-cleanup', $error->getMessage());
        }
    }
    proc_terminate($server);
    proc_close($server);
    foreach (glob($sessions . DIRECTORY_SEPARATOR . 'sess_*') ?: [] as $session) {
        @unlink($session);
    }
    @rmdir($sessions);
}

file_put_contents($output . DIRECTORY_SEPARATOR . 'report.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo 'browser: ', is_string($report['browser']) ? $report['browser'] : 'not started', PHP_EOL;
echo 'navigations in the matrix: ', count($list($asArray($checks['matrix'] ?? null)['rows'] ?? null)), PHP_EOL;
foreach ($failures as $failure) {
    echo 'FAIL ', $failure, PHP_EOL;
}
echo $failures === [] ? "browser check passed\n" : count($failures) . " failure(s)\n";
exit($failures === [] ? 0 : 1);
