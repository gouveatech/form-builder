/*! GouveaTech Form Builder 0.1.0 | MIT | form.mjs
 * Optional usability layer for server-rendered forms (.gt-fb). Without it every form still works: the server
 * validates everything and re-evaluates every condition. It adds: focus on the error summary, summary links
 * that focus their control, character counters, live range values and client-side conditional fields.
 * No inline code, no eval, no dependency: compatible with a strict Content Security Policy.
 */

function controllerValues(controller) {
  if (controller instanceof HTMLFieldSetElement) {
    return Array.from(controller.querySelectorAll('input:checked')).map((input) => input.value);
  }
  if (controller instanceof HTMLInputElement && (controller.type === 'checkbox' || controller.type === 'radio')) {
    return controller.checked ? [controller.value] : [];
  }
  if (controller instanceof HTMLSelectElement) {
    return Array.from(controller.selectedOptions).map((option) => option.value).filter((value) => value !== '');
  }
  if ('value' in controller) {
    const value = String(controller.value).trim();
    return value === '' ? [] : [value];
  }
  return [];
}

function wrapperOf(element) {
  return element.closest('[data-fb-field]');
}

function evaluate(form) {
  const wrappers = Array.from(form.querySelectorAll('[data-fb-conditional]'));
  // Two passes settle chains (a field depending on a field that is itself conditional).
  for (let pass = 0; pass < 2; pass++) {
    for (const wrapper of wrappers) {
      const control = wrapper.querySelector('[data-fb-when]');
      if (!control) continue;
      const controller = document.getElementById(control.getAttribute('data-fb-when') || '');
      let visible = false;
      if (controller) {
        const controllerWrapper = wrapperOf(controller);
        const controllerVisible = !controllerWrapper || !controllerWrapper.hidden;
        const values = controllerValues(controller);
        const mode = control.getAttribute('data-fb-when-mode');
        if (!controllerVisible) {
          visible = false;
        } else if (mode === 'checked') {
          visible = controller instanceof HTMLInputElement ? controller.checked : values.length > 0;
        } else if (mode === 'filled') {
          visible = values.length > 0;
        } else {
          const expected = (control.getAttribute('data-fb-when-values') || '').split('|');
          visible = values.some((value) => expected.includes(value));
        }
      }
      wrapper.hidden = !visible;
    }
  }
}

function updateCounter(counter) {
  const target = document.getElementById(counter.getAttribute('data-fb-counter-for') || '');
  if (!(target instanceof HTMLTextAreaElement) || target.maxLength < 1) return;
  const left = Math.max(0, target.maxLength - Array.from(target.value).length);
  counter.textContent = (counter.getAttribute('data-fb-counter-text') || '{count}').replace('{count}', String(left));
  counter.hidden = false;
}

function updateRange(output) {
  const input = document.getElementById(output.getAttribute('data-fb-range-output') || '');
  if (input instanceof HTMLInputElement) output.textContent = input.value;
}

function refresh(form) {
  evaluate(form);
  for (const counter of form.querySelectorAll('[data-fb-counter-for]')) updateCounter(counter);
  for (const output of form.querySelectorAll('[data-fb-range-output]')) updateRange(output);
}

function setup(form) {
  form.setAttribute('data-fb-enhanced', 'true');
  const onChange = () => refresh(form);
  form.addEventListener('input', onChange);
  form.addEventListener('change', onChange);
  form.addEventListener('fb:items', onChange);

  const summary = form.querySelector('[data-fb-summary]');
  if (summary instanceof HTMLElement) {
    for (const link of summary.querySelectorAll('a[href^="#"]')) {
      link.addEventListener('click', (event) => {
        const target = document.getElementById(link.getAttribute('href').slice(1));
        if (!(target instanceof HTMLElement)) return;
        event.preventDefault();
        target.focus();
        target.scrollIntoView({ block: 'center' });
      });
    }
    summary.focus();
  }
  refresh(form);
}

export function enhanceForms(root = document) {
  for (const form of root.querySelectorAll('form.gt-fb:not([data-fb-enhanced])')) setup(form);
}

enhanceForms();