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
button.click();
assert.strictEqual(password.type, 'password');
assert.strictEqual(button.attributes['aria-pressed'], 'false');
assert.strictEqual(button.title, 'Afficher le mot de passe');
assert.strictEqual(password.value, 'mot-de-passe-test');
console.log('Password visibility tests passed.');
