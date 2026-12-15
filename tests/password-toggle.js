const assert = require('node:assert');
const fs = require('node:fs');
const vm = require('node:vm');

const password = { type: 'password', value: 'mot-de-passe-test' };
const button = {
  hidden: true,
  attributes: {},
  addEventListener(type, handler) {
    assert.strictEqual(type, 'click');
    this.click = handler;
  },
  setAttribute(name, value) { this.attributes[name] = value; }
};
const document = {
  documentElement: { lang: 'fr' },
  addEventListener(type, handler) {
    assert.strictEqual(type, 'ducdev-language-change');
    this.languageChanged = handler;
  },
  getElementById(id) {
    assert.strictEqual(id, 'login-password');
    return password;
  },
  querySelector(selector) {
    assert.strictEqual(selector, '.password-toggle');
    return button;
  }
};

vm.runInNewContext(fs.readFileSync('espace-client/password-toggle.js', 'utf8'), { document });
assert.strictEqual(button.hidden, false);
button.click();
assert.strictEqual(password.type, 'text');
assert.strictEqual(button.attributes['aria-pressed'], 'true');
assert.strictEqual(button.title, 'Masquer le mot de passe');
assert.strictEqual(password.value, 'mot-de-passe-test');
document.documentElement.lang = 'es';
document.languageChanged();
assert.strictEqual(button.title, 'Ocultar contraseña');
assert.strictEqual(button.attributes['aria-label'], 'Ocultar contraseña');
document.documentElement.lang = 'fr';
document.languageChanged();
button.click();
assert.strictEqual(password.type, 'password');
assert.strictEqual(button.attributes['aria-pressed'], 'false');
assert.strictEqual(button.title, 'Afficher le mot de passe');
assert.strictEqual(password.value, 'mot-de-passe-test');
console.log('Password visibility tests passed.');
