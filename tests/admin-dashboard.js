const fs = require('fs');
const vm = require('vm');
const assert = require('assert');

async function run(result) {
  const value = { textContent: '' };
  const container = { hidden: true };
  const retry = { disabled: false, addEventListener(type, fn) { this.handler = fn; } };
  const error = { hidden: true, textContent: '' };
  const widget = {
    dataset: { csrf: 'fixture' },
    querySelector(selector) {
      return {
        '[data-receipts-value]': value,
        '[data-receipts-retry-container]': container,
        '[data-receipts-retry]': retry
      }[selector];
    }
  };
  let request;
  const context = {
    document: {
      getElementById() { return widget; },
      querySelector() { return error; }
    },
    window: { setTimeout() { return 1; }, clearTimeout() {} },
    Intl, URLSearchParams, AbortController,
    console: { error() {} },
    fetch: async (url, options) => {
      request = { url, options };
      return { ok: true, headers: { get: () => 'application/json' }, json: async () => result };
    }
  };
  vm.runInNewContext(fs.readFileSync('espace-client/admin-dashboard.js', 'utf8'), context);
  await new Promise((resolve) => setImmediate(resolve));
  assert.strictEqual(request.options.body.get('action'), 'completed_receipts');
  assert.strictEqual(request.options.body.get('csrf'), 'fixture');
  assert.strictEqual(retry.disabled, false);
  assert.strictEqual(container.hidden, false);
  return { value, error };
}

(async () => {
  let state = await run({ status: 'ok', cents: 17500 });
  assert.match(state.value.textContent, /175,00/);
  assert.strictEqual(state.error.hidden, true);
  state = await run({ status: 'unconfigured' });
  assert.strictEqual(state.value.textContent, 'Indisponible');
  assert.strictEqual(state.error.hidden, false);
  state = await run({ status: 'unavailable', cents: 17500 });
  assert.strictEqual(state.value.textContent, 'Indisponible');
  assert.strictEqual(state.error.hidden, false);
  console.log('Dashboard receipt tests passed.');
})().catch((error) => { console.error(error); process.exitCode = 1; });
