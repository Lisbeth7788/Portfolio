const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert');

async function main() {
  const status = { dataset: { contactsLatest: '2', messagesLatest: '3' }, hidden: true, textContent: '' };
  const contacts = { hidden: false, textContent: '1' };
  const messages = { hidden: true, textContent: '0' };
  const dashboardContacts = { textContent: '1' };
  const dashboardMessages = { textContent: '0' };
  const total = { textContent: '1', hidden: false };
  let interval;
  let result = { contacts: { count: 1, latest: 2 }, messages: { count: 0, latest: 0 } };
  let calls = 0;
  let cleared = false;
  let responseStatus = 200;
  let visibilityChange;
  let timeout;
  let hang = false;
  let fail = false;
  const document = {
    hidden: false,
    getElementById: () => status,
    querySelector: (selector) => ({
      '[data-inbox-contacts]': contacts, '[data-inbox-messages]': messages,
      '[data-dashboard-contacts]': dashboardContacts, '[data-dashboard-messages]': dashboardMessages,
      '[data-inbox-total]': total
    })[selector] || null,
    addEventListener(event, callback) { if (event === 'visibilitychange') visibilityChange = callback; }
  };
  const context = {
    document,
    window: { setInterval(fn, delay) { assert.strictEqual(delay, 60000); interval = fn; return 1; }, clearInterval() { cleared = true; }, setTimeout(fn, delay) { assert.strictEqual(delay, 15000); timeout = fn; return 1; }, clearTimeout() {} },
    fetch: async (url, options) => {
      calls++;
      if (fail) throw new Error('network');
      if (hang) return new Promise((resolve, reject) => options.signal.addEventListener('abort', () => reject(new Error('timeout'))));
      return { status: responseStatus, ok: responseStatus === 200, json: async () => result };
    },
    console: { error() {} },
    Number, Math, AbortController
  };
  vm.runInNewContext(fs.readFileSync('espace-client/admin-inbox.js', 'utf8'), context);
  await new Promise((resolve) => setImmediate(resolve));
  assert.strictEqual(status.hidden, true);
  result = { contacts: { count: 1, latest: 4 }, messages: { count: 1, latest: 7 } };
  await interval();
  assert.strictEqual(messages.textContent, '1');
  assert.strictEqual(dashboardContacts.textContent, '1');
  assert.strictEqual(dashboardMessages.textContent, '1');
  assert.strictEqual(total.textContent, '2');
  assert.strictEqual(messages.hidden, false);
  assert.match(status.textContent, /nouvelle demande ou un nouveau message/);
  assert.strictEqual(status.hidden, false);
  fail = true;
  await interval();
  assert.match(status.textContent, /indisponible/);
  fail = false;
  await interval();
  assert.match(status.textContent, /nouvelle demande ou un nouveau message/);
  hang = true;
  const pending = interval();
  const during = calls;
  await interval();
  assert.strictEqual(calls, during);
  timeout();
  await pending;
  assert.match(status.textContent, /indisponible/);
  hang = false;
  await interval();
  assert.match(status.textContent, /nouvelle demande ou un nouveau message/);
  result = { contacts: { count: 0, latest: 0 }, messages: { count: 0, latest: 0 } };
  await interval();
  assert.strictEqual(contacts.hidden, true);
  assert.strictEqual(messages.hidden, true);
  assert.strictEqual(total.hidden, true);
  assert.strictEqual(status.hidden, true);
  document.hidden = true;
  const before = calls;
  await interval();
  assert.strictEqual(calls, before);
  document.hidden = false;
  responseStatus = 401;
  await interval();
  assert.strictEqual(cleared, true);
  assert.match(status.textContent, /Reconnectez-vous/);
  const afterExpiry = calls;
  visibilityChange();
  assert.strictEqual(calls, afterExpiry);
  console.log('Admin inbox notification tests passed.');
}

main().catch((error) => { console.error(error); process.exitCode = 1; });
