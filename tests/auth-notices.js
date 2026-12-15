const fs = require('fs');
const vm = require('vm');
const assert = require('assert');

class Element {
  constructor() {
    this.children = [];
    this.attributes = {};
    this.dataset = {};
    this.classList = { add() {}, remove() {}, toggle() {} };
  }
  setAttribute(name, value) { this.attributes[name] = value; }
  getAttribute(name) { return this.attributes[name]; }
  addEventListener(name, callback) { this[name] = callback; }
  append(...children) { this.children.push(...children); }
  prepend(child) { this.children.unshift(child); }
  remove() { this.removed = true; }
  before(element) { this.inserted = element; }
  cloneNode() { return new Element(); }
}

function setup({ url = 'https://ducdev.fr/', pendingName, status, logout } = {}) {
  const menu = new Element();
  const navigation = new Element();
  const account = status ? new Element() : null;
  const pending = pendingName ? new Element() : null;
  if (pending) pending.dataset.authName = pendingName;
  const body = new Element();
  const timers = [];
  let destination;
  let replacedUrl;
  const location = {
    href: url,
    hostname: new URL(url).hostname,
    hash: new URL(url).hash,
    assign(value) { destination = value; }
  };
  const context = {
    URL, URLSearchParams, console: { error() {} },
    document: {
      body,
      documentElement: { lang: 'fr' },
      createElement: () => new Element(),
      querySelector(selector) {
        if (selector === '.menu-toggle') return menu;
        if (selector === '.navigation') return navigation;
        if (selector === '[data-auth-notice]') return pending;
        if (selector === '.auth-notice') return body.children.find((element) => !element.removed) || null;
        if (selector === '.navigation a[href$="espace-client/login.php"]') return account;
        if (selector === '#annee') return {};
        return null;
      },
      querySelectorAll: () => [],
      addEventListener(name, callback) { this[name] = callback; },
      removeEventListener(name, callback) { if (this[name] === callback) delete this[name]; }
    },
    history: { state: null, replaceState(_state, _title, value) { replacedUrl = value; } },
    window: {
      location,
      matchMedia: () => ({ matches: true, addEventListener() {} }),
      setTimeout(callback, delay) { timers.push({ callback, delay }); }
    },
    IntersectionObserver: class { observe() {} },
    fetch: async (target) => {
      if (target === '/espace-client/statut.php') return { ok: true, json: async () => status };
      if (target === '/espace-client/logout.php') {
        if (logout instanceof Error) throw logout;
        return logout;
      }
      throw new Error('Requête inattendue');
    }
  };
  vm.createContext(context);
  vm.runInContext(fs.readFileSync('header.js', 'utf8'), context);
  return { context, body, timers, account, pending, get destination() { return destination; }, get replacedUrl() { return replacedUrl; } };
}

function noticeText(notice) {
  return notice.children[1].children.map((child) => child.textContent);
}

async function main() {
  let state = setup({ pendingName: '<Client>' });
  let notice = state.body.children[0];
  assert.deepStrictEqual(noticeText(notice), ['Connexion réussie', 'Bienvenue, <Client> !']);
  assert.strictEqual(notice.children[1].children[1].children.length, 0);
  assert.strictEqual(notice.attributes.role, 'status');
  state.context.document.documentElement.lang = 'es';
  state.context.document['ducdev-language-change']();
  assert.deepStrictEqual(noticeText(notice), ['Sesión iniciada correctamente', '¡Bienvenido/a, <Client>!']);
  assert.strictEqual(notice.children[2].attributes['aria-label'], 'Cerrar notificación');
  assert.strictEqual(state.pending.removed, true);
  assert.strictEqual(state.timers[0].delay, 8000);
  state.timers[0].callback();
  assert.strictEqual(notice.removed, true);

  state = setup({ url: 'https://ducdev.fr/contact.html?deconnexion=1&x=2#contact' });
  notice = state.body.children[0];
  assert.deepStrictEqual(noticeText(notice), ['Déconnexion réussie', 'À bientôt !']);
  assert.strictEqual(state.replacedUrl, 'https://ducdev.fr/contact.html?x=2#contact');
  assert.strictEqual(notice.className, 'auth-notice');
  notice.children[2].click();
  assert.strictEqual(notice.removed, true);

  for (const [logout, succeeded] of [
    [{ ok: true, redirected: true, url: 'https://ducdev.fr/espace-client/login.php?deconnexion=1' }, true],
    [{ ok: true, redirected: false, url: 'https://ducdev.fr/espace-client/logout.php' }, false],
    [{ ok: true, redirected: true, url: 'https://ducdev.fr/erreur.php' }, false],
    [{ ok: false, redirected: false, url: 'https://ducdev.fr/espace-client/logout.php' }, false],
    [new Error('Réseau indisponible'), false]
  ]) {
    state = setup({
      url: 'https://ducdev.fr/index.html?x=2#tarifs',
      status: { connected: true, name: 'Client', mode: 'client', csrf: 'token', justConnected: true },
      logout
    });
    vm.runInContext(fs.readFileSync('script.js', 'utf8'), state.context);
    await new Promise((resolve) => setImmediate(resolve));
    assert.deepStrictEqual(noticeText(state.body.children[0]), ['Connexion réussie', 'Bienvenue, Client !']);
    await state.account.click({ preventDefault() {} });
    if (succeeded) {
      assert.strictEqual(state.destination, 'https://ducdev.fr/index.html?x=2&deconnexion=1#tarifs');
    } else {
      assert.strictEqual(state.destination, undefined);
      assert.strictEqual(state.body.children[0].attributes.role, 'alert');
      assert.deepStrictEqual(noticeText(state.body.children[0]), ['Déconnexion impossible', 'Veuillez réessayer.']);
    }
  }
  console.log('Authentication notice tests passed.');
}

main().catch((error) => { console.error(error); process.exitCode = 1; });
