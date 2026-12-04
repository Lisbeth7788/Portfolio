const fs = require('fs');
const vm = require('vm');
const assert = require('assert');

let callback;
let delay;
let removed = false;
const context = {
  document: {
    querySelectorAll(selector) {
      assert.strictEqual(selector, '.alert.ok[role="status"]:not(.login-notice)');
      return [{ remove() { removed = true; } }];
    }
  },
  window: { setTimeout(fn, ms) { callback = fn; delay = ms; } }
};
vm.runInNewContext(fs.readFileSync('espace-client/success-notices.js', 'utf8'), context);
assert.strictEqual(delay, 8000);
assert.strictEqual(removed, false);
callback();
assert.strictEqual(removed, true);
console.log('Success notice tests passed.');
