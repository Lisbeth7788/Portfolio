const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert');

async function run(response, scriptFails = false) {
  const button = { disabled: false };
  const status = { textContent: '' };
  const widget = {};
  const form = {
    action: 'https://ducdev.fr/espace-client/contact-public.php',
    dataset: { turnstileAction: 'contact' },
    querySelector(selector) {
      return selector === 'button[type="submit"]' ? button
        : selector === '[data-turnstile-status]' ? status : widget;
    }
  };
  let renderOptions;
  const context = {
    document: {
      querySelectorAll: () => [form],
      createElement: () => ({}),
      head: { appendChild(script) { scriptFails ? script.onerror() : script.onload(); } }
    },
    window: { turnstile: { render(element, options) { assert.strictEqual(element, widget); renderOptions = options; return 'widget'; } } },
    fetch: async () => response,
    console: { error() {} },
    URL
  };
  vm.runInNewContext(fs.readFileSync('espace-client/turnstile.js', 'utf8'), context);
  await new Promise((resolve) => setImmediate(resolve));
  return { button, status, form, renderOptions };
}

(async () => {
  let result = await run({ ok: true, json: async () => ({ enabled: false }) });
  assert.strictEqual(result.button.disabled, false);
  assert.strictEqual(result.renderOptions, undefined);
  result = await run({ ok: true, json: async () => ({ enabled: true, siteKey: 'key' }) });
  assert.strictEqual(result.button.disabled, false);
  assert.strictEqual(result.renderOptions.action, 'contact');
  assert.strictEqual(result.renderOptions.sitekey, 'key');
  result = await run({ ok: false });
  assert.strictEqual(result.button.disabled, true);
  assert.match(result.status.textContent, /indisponible/);
  result = await run({ ok: true, json: async () => ({ enabled: true, siteKey: 'key' }) }, true);
  assert.strictEqual(result.button.disabled, true);
  console.log('Turnstile interface tests passed.');
})().catch((error) => { console.error(error); process.exitCode = 1; });
