const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert');

const total = { textContent: '' };
let selected = [];
const form = {
  querySelectorAll: () => selected,
  addEventListener(type, handler) { this.update = handler; }
};
vm.runInNewContext(fs.readFileSync('espace-client/tarifs.js', 'utf8'), {
  document: { getElementById: (id) => id === 'composer' ? form : total },
  Intl
});

function check(prices, expected) {
  selected = prices.map((price) => ({ dataset: { price } }));
  form.update();
  assert.strictEqual(total.textContent, expected);
}
check(['0'], 'Sur devis');
check(['100', '25.50'], new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(125.5));
check(['100', ''], 'Sur devis');
check(['', '0'], 'Sur devis');
check(['100', '0'], new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(100));
console.log('Estimate display tests passed.');
