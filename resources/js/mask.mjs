/*! GouveaTech Form Builder 0.1.0 | MIT | mask.mjs
 * Typing aids for Brazilian identifiers and money ([data-fb-mask]). A mask never replaces validation: the
 * server parses and validates every value again. The value is only reformatted while the caret is at the end,
 * so editing in the middle of a value is never disturbed.
 */

const formats = {
  cpf: (raw) => group(raw.replace(/\D/g, '').slice(0, 11), [[3, '.'], [6, '.'], [9, '-']]),
  cnpj: (raw) => group(raw.toUpperCase().replace(/[^0-9A-Z]/g, '').slice(0, 14), [[2, '.'], [5, '.'], [8, '/'], [12, '-']]),
  cep: (raw) => group(raw.replace(/\D/g, '').slice(0, 8), [[5, '-']]),
  'phone-br': (raw) => {
    if (raw.trim().startsWith('+')) return raw;
    const digits = raw.replace(/\D/g, '').slice(0, 11);
    if (digits.length <= 2) return digits.length ? '(' + digits : '';
    const local = digits.slice(2);
    const split = local.length > 8 ? 5 : 4;
    const head = local.slice(0, split);
    const tail = local.slice(split);
    return '(' + digits.slice(0, 2) + ') ' + head + (tail ? '-' + tail : '');
  },
  money: (raw) => raw.replace(/[^0-9.,-]/g, ''),
};

function group(value, separators) {
  let out = '';
  for (let index = 0; index < value.length; index++) {
    for (const [position, separator] of separators) {
      if (index === position) out += separator;
    }
    out += value[index];
  }
  return out;
}

function apply(input) {
  const format = formats[input.getAttribute('data-fb-mask') || ''];
  if (!format) return;
  const atEnd = input.selectionStart === null || input.selectionStart === input.value.length;
  if (!atEnd) return;
  const formatted = format(input.value);
  if (formatted !== input.value) input.value = formatted;
}

export function enhanceMasks(root = document) {
  if (root.documentElement && root.documentElement.hasAttribute('data-fb-mask-js')) return;
  if (root.documentElement) root.documentElement.setAttribute('data-fb-mask-js', 'true');
  root.addEventListener('input', (event) => {
    const target = event.target;
    if (target instanceof HTMLInputElement && target.hasAttribute('data-fb-mask')) apply(target);
  });
}

enhanceMasks();