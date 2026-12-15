const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('public-language.js', 'utf8');

function setup({ saved = null, storageBlocked = false } = {}) {
  const node = (text, excluded = false) => ({
    nodeValue: text,
    parentElement: { closest: () => excluded }
  });
  const heading = node(' Votre présence digitale doit ');
  const privateContent = node('Accueil', true);
  const navigation = { nodes: [node('Connexion')] };
  const feedback = { nodes: [] };
  const root = { nodes: [heading, privateContent, ...navigation.nodes] };
  const attribute = {
    value: 'Navigation principale',
    getAttribute(name) { return name === 'aria-label' ? this.value : null; },
    setAttribute(name, value) { this.value = value; }
  };
  const selector = {
    value: 'fr',
    disabled: true,
    addEventListener(name, callback) { this.change = callback; }
  };
  const status = { textContent: '' };
  const data = new Map(saved ? [['ducdev-public-language', saved]] : []);
  const localStorage = {
    getItem(key) {
      if (storageBlocked) throw new Error('Storage unavailable');
      return data.get(key) ?? null;
    },
    setItem(key, value) {
      if (storageBlocked) throw new Error('Storage unavailable');
      data.set(key, value);
    }
  };
  const observerCallbacks = [];
  const document = {
    documentElement: root,
    querySelector(query) {
      return { '#home-language': selector, '#home-language-status': status, '.navigation': navigation }[query];
    },
    querySelectorAll(query) {
      return query.startsWith('[aria-label]') ? [attribute] : [navigation, feedback];
    },
    createTreeWalker(element) {
      let index = -1;
      return {
        nextNode() { index++; return index < element.nodes.length; },
        get currentNode() { return element.nodes[index]; }
      };
    }
  };
  class MutationObserver {
    constructor(callback) { observerCallbacks.push(callback); }
    observe() {}
  }
  vm.runInNewContext(source, {
    document, localStorage, MutationObserver, NodeFilter: { SHOW_TEXT: 4 },
    console: { error() {} }
  });
  return { heading, privateContent, navigation, feedback, attribute, selector, status, data, root, node, notify: () => observerCallbacks.forEach((callback) => callback()) };
}

const page = setup({ saved: 'en' });
assert.equal(page.heading.nodeValue, ' Your digital presence should ');
assert.equal(page.privateContent.nodeValue, 'Accueil');
assert.equal(page.attribute.value, 'Main navigation');
assert.equal(page.root.lang, 'en');
assert.equal(page.selector.disabled, false);
assert.equal(page.status.hidden, false);
assert.match(page.status.textContent, /other pages remain in French/);
page.selector.value = 'es';
page.selector.change();
assert.equal(page.heading.nodeValue, ' Su presencia digital debe ');
assert.equal(page.data.get('ducdev-public-language'), 'es');
assert.equal(page.attribute.value, 'Navegación principal');
page.navigation.nodes.push(page.node('Déconnexion'));
page.notify();
assert.equal(page.navigation.nodes.at(-1).nodeValue, 'Cerrar sesión');
page.feedback.nodes.push(page.node('Votre demande a bien été enregistrée. Nous vous répondrons par e-mail.'));
page.notify();
assert.equal(page.feedback.nodes[0].nodeValue, 'Su solicitud se ha registrado correctamente. Le responderemos por correo electrónico.');
page.selector.value = 'fr';
page.selector.change();
assert.equal(page.heading.nodeValue, ' Votre présence digitale doit ');
assert.equal(page.navigation.nodes.at(-1).nodeValue, 'Déconnexion');
assert.equal(page.status.hidden, true);

const blocked = setup({ storageBlocked: true });
assert.match(blocked.status.textContent, /ne peut pas être mémorisée/);
assert.equal(blocked.status.hidden, false);
blocked.selector.value = 'en';
blocked.selector.change();
assert.equal(blocked.heading.nodeValue, ' Your digital presence should ');
assert.match(blocked.status.textContent, /cannot be saved/);
console.log('Home language selection tests passed.');
