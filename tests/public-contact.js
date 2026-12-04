const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert');

async function run(response) {
  const classes = new Set();
  const feedback = {
    textContent: '',
    classList: { add: (value) => classes.add(value), remove: (value) => classes.delete(value) }
  };
  const button = { disabled: false };
  const form = {
    action: 'https://example.test/contact',
    reportValidity: () => true,
    addEventListener(type, handler) { this.handler = handler; },
    querySelector(selector) { return selector === '.form-feedback' ? feedback : button; },
    reset() { this.wasReset = true; }
  };
  let request;
  const context = {
    document: {
      querySelectorAll: () => [],
      querySelector(selector) {
        if (selector === '#formulaire-contact') return form;
        if (selector === '#annee') return {};
        return null;
      }
    },
    IntersectionObserver: class { observe() { /* No elements to observe in this test. */ } },
    window: { matchMedia: () => ({ matches: true }), location: { hash: '', hostname: 'example.test' } },
    FormData: class { constructor(value) { this.form = value; } },
    fetch: async (url, options) => {
      request = { url, options };
      if (response instanceof Error) throw response;
      return { ok: response.ok, json: async () => response };
    },
    console: { error() {} },
    Date
  };
  vm.runInNewContext(fs.readFileSync('script.js', 'utf8'), context);
  await form.handler({ preventDefault() {} });
  assert.strictEqual(button.disabled, false);
  assert.strictEqual(request.options.credentials, 'omit');
  return { form, feedback, classes };
}

(async () => {
  let state = await run({ ok: true, message: 'Transmis pour envoi.' });
  assert.strictEqual(state.form.wasReset, true);
  assert.strictEqual(state.feedback.textContent, 'Transmis pour envoi.');
  assert.strictEqual(state.classes.has('error'), false);
  state = await run({ ok: false, message: 'Envoi refusé.' });
  assert.strictEqual(state.form.wasReset, undefined);
  assert.strictEqual(state.feedback.textContent, 'Envoi refusé.');
  assert.strictEqual(state.classes.has('error'), true);
  state = await run({ ok: false });
  assert.match(state.feedback.textContent, /Réessayez plus tard/);
  assert.doesNotMatch(state.feedback.textContent, /directement par e-mail/);
  state = await run(new Error('Réseau indisponible'));
  assert.strictEqual(state.form.wasReset, undefined);
  assert.match(state.feedback.textContent, /n’a pas pu être confirmé/);
  assert.match(state.feedback.textContent, /peut-être été transmis/);
  assert.strictEqual(state.classes.has('error'), true);
  console.log('Public contact interface tests passed.');
})().catch((error) => { console.error(error); process.exitCode = 1; });
