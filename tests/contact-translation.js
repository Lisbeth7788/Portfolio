const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');

async function fixture({ match = { detectedLanguage: 'en', confidence: 0.99 }, translatorAvailable = true, failOnce = false, detectionHangs = false } = {}) {
  function element(value = '') {
    return {
      value, textContent: '', hidden: false, disabled: false, handlers: {},
      addEventListener(type, handler) { this.handlers[type] = handler; }
    };
  }
  const button = element();
  const language = element('auto');
  const status = element();
  const result = element();
  const titleResult = element();
  const messageResult = element();
  const title = { textContent: 'Website request' };
  const message = { textContent: 'Hello, I would like a new website.\nThank you.' };
  const card = { querySelector: (selector) => selector === '.project-card-title' ? title : message };
  const elements = {
    '[data-translate]': button,
    '[data-translation-language]': language,
    '[data-translation-status]': status,
    '[data-translation-result]': result,
    '[data-translated-title]': titleResult,
    '[data-translated-message]': messageResult
  };
  const container = { closest: () => card, querySelector: (selector) => elements[selector] };
  let detected = 0;
  const calls = [];
  const window = {
    LanguageDetector: {
      availability: async () => 'available',
      create: async () => ({
        detect: async () => { detected++; return detectionHangs ? new Promise(() => {}) : (match ? [match] : []); },
        destroy() {}
      })
    }
  };
  if (translatorAvailable) {
    window.Translator = {
      availability: async () => 'available',
      create: async (options) => {
        calls.push(options.sourceLanguage);
        if (failOnce) {
          failOnce = false;
          throw Object.assign(new Error('activation'), { name: 'NotAllowedError' });
        }
        return {
          translate: async (text) => 'FR: ' + text,
          destroy() {}
        };
      }
    };
  }
  vm.runInNewContext(fs.readFileSync('espace-client/contact-translation.js', 'utf8'), {
    document: { querySelectorAll: () => [container] }, window, console: { error() {} },
    Math, setTimeout: (callback, delay) => setTimeout(callback, detectionHangs && delay === 10000 ? 0 : delay),
    clearTimeout, AbortController, DOMException
  });
  return { button, language, status, result, titleResult, messageResult, message, calls, getDetected: () => detected };
}

(async () => {
  const normal = await fixture();
  await normal.button.handlers.click();
  assert.equal(normal.calls[0], 'en');
  assert.equal(normal.result.hidden, false);
  assert.equal(normal.messageResult.textContent, 'FR: ' + normal.message.textContent);
  assert.equal(normal.message.textContent, 'Hello, I would like a new website.\nThank you.');
  assert.match(normal.titleResult.textContent, /Website request/);
  await normal.button.handlers.click();
  assert.equal(normal.result.hidden, true);
  await normal.button.handlers.click();
  assert.equal(normal.result.hidden, false);
  assert.equal(normal.calls.length, 1);

  const uncertain = await fixture({ match: { detectedLanguage: 'en', confidence: 0.3 } });
  await uncertain.button.handlers.click();
  assert.match(uncertain.status.textContent, /difficile à identifier/);
  assert.equal(uncertain.calls.length, 0);
  uncertain.language.value = 'es';
  uncertain.language.handlers.change();
  await uncertain.button.handlers.click();
  assert.equal(uncertain.calls[0], 'es');

  const french = await fixture({ match: { detectedLanguage: 'fr', confidence: 0.99 } });
  await french.button.handlers.click();
  assert.match(french.status.textContent, /déjà être en français/);
  assert.equal(french.calls.length, 0);

  const unsupported = await fixture({ translatorAvailable: false });
  await unsupported.button.handlers.click();
  assert.match(unsupported.status.textContent, /indisponible/);
  assert.equal(unsupported.button.disabled, false);

  const stalled = await fixture({ detectionHangs: true });
  await stalled.button.handlers.click();
  assert.match(stalled.status.textContent, /prend trop de temps/);
  assert.equal(stalled.button.disabled, false);
  stalled.language.value = 'en';
  stalled.language.handlers.change();
  await stalled.button.handlers.click();
  assert.equal(stalled.result.hidden, false);

  const retry = await fixture({ failOnce: true });
  await retry.button.handlers.click();
  assert.match(retry.status.textContent, /Cliquez à nouveau/);
  await retry.button.handlers.click();
  assert.equal(retry.getDetected(), 1);
  assert.equal(retry.result.hidden, false);
  console.log('Contact translation tests passed.');
})().catch((error) => { console.error(error); process.exitCode = 1; });
