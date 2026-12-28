const assert = require('node:assert/strict');
const fs = require('node:fs');
const { setImmediate: waitForImmediate } = require('node:timers/promises');
const vm = require('node:vm');

const source = fs.readFileSync('public-language.js', 'utf8');

function setup({ saved = null, storageBlocked = false, client = false, register = false, sync = false, syncError = false, url = 'https://ducdev.fr/espace-client/login.php', links = [] } = {}) {
  const node = (text, excluded = false, eligible = true) => ({
    nodeValue: text,
    parentElement: { closest: (query) => query === '[data-i18n]' ? eligible : excluded }
  });
  const heading = node(' Votre présence digitale doit ');
  const intro = node("Je vous accompagne dans la création de sites vitrines et d'applications web sur mesure, du cadrage stratégique à la mise en ligne. Chaque projet part de vos objectifs et de la réalité de votre activité.");
  const privateContent = node('Accueil', true);
  const unmarkedContent = node('Accueil', false, false);
  const navigation = { nodes: [node('Connexion')] };
  const feedback = { nodes: [] };
  const root = { nodes: [heading, intro, privateContent, unmarkedContent, ...navigation.nodes] };
  const attribute = {
    value: 'Navigation principale',
    closest(query) { return query === '[data-i18n]'; },
    getAttribute(name) { return name === 'aria-label' ? this.value : null; },
    setAttribute(name, value) { this.value = value; }
  };
  const selector = {
    value: 'fr',
    disabled: true,
    addEventListener(name, callback) { this.change = callback; }
  };
  const emailLanguage = register ? {
    value: 'fr',
    addEventListener(name, callback) { this.change = callback; }
  } : null;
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
    body: { dataset: { ...(client ? { clientLanguage: '' } : {}), ...(sync ? { syncLanguage: '' } : {}) } },
    documentElement: root,
    querySelector(query) {
      if (query === '[data-language-default]') return emailLanguage;
      return { '#home-language': selector, '#home-language-status': status, '.navigation': navigation }[query];
    },
    dispatchEvent() {},
    querySelectorAll(query) {
      if (query === 'a[href]') return links;
      if (query === '[data-i18n-rating]') return [];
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
    constructor(callback) { this.callback = callback; }
    observe() { observerCallbacks.push(this.callback); }
  }
  const history = { state: null, replaceState(state, title, target) { this.target = target; } };
  const savedLanguages = [];
  const fetch = async (target, options) => {
    if (syncError) throw new Error('Unavailable');
    if (options.method === 'POST') {
      savedLanguages.push(options.body.get('language'));
      return { ok: true, json: async () => ({ saved: true }) };
    }
    return { ok: true, json: async () => sync ? { connected: true, csrf: 'token' } : { connected: false } };
  };
  // NOSONAR: this runs only the repository-owned browser script inside an isolated test context.
  vm.runInNewContext(source, {
    document, localStorage, MutationObserver, NodeFilter: { SHOW_TEXT: 4 },
    console: { error() {} }, URL, URLSearchParams, Event, fetch, window: { location: { hostname: new URL(url).hostname, href: url } }, history
  });
  return { heading, intro, privateContent, unmarkedContent, navigation, feedback, attribute, selector, emailLanguage, status, data, root, node, history, savedLanguages, notify: () => observerCallbacks.forEach((callback) => callback()) };
}

const page = setup({ saved: 'en' });
assert.equal(page.heading.nodeValue, ' Your digital presence should ');
assert.equal(page.intro.nodeValue, 'I guide you through creating custom business websites and web applications, from strategic planning to launch. Every project starts with your goals and the realities of your business.');
page.feedback.nodes.push(page.node('Voir les tarifs détaillés.'));
page.notify();
assert.equal(page.feedback.nodes[0].nodeValue, 'See detailed prices.');
page.feedback.nodes.shift();
page.feedback.nodes.push(page.node('Détails du projet'));
page.notify();
assert.equal(page.feedback.nodes[0].nodeValue, 'Project details');
assert.equal(page.privateContent.nodeValue, 'Accueil');
assert.equal(page.attribute.value, 'Main navigation');
assert.equal(page.root.lang, 'en');
assert.equal(page.selector.disabled, false);
assert.equal(page.status.hidden, true);
assert.equal(page.status.textContent, '');
page.selector.value = 'es';
page.selector.change();
assert.equal(page.feedback.nodes[0].nodeValue, 'Detalles del proyecto');
page.feedback.nodes.push(page.node('Voir les tarifs détaillés.'));
page.notify();
assert.equal(page.feedback.nodes.at(-1).nodeValue, 'Ver los precios detallados.');
page.feedback.nodes.pop();
assert.equal(page.heading.nodeValue, ' Su presencia digital debe ');
assert.equal(page.intro.nodeValue, 'Le acompaño en la creación de sitios web y aplicaciones web a medida, desde la planificación estratégica hasta la publicación. Cada proyecto parte de sus objetivos y de la realidad de su actividad.');
assert.equal(page.data.get('ducdev-public-language'), 'es');
assert.equal(page.attribute.value, 'Navegación principal');
assert.equal(page.status.hidden, true);
assert.equal(page.status.textContent, '');
page.navigation.nodes.push(page.node('Déconnexion'));
page.notify();
assert.equal(page.navigation.nodes.at(-1).nodeValue, 'Cerrar sesión');
page.feedback.nodes.shift();
page.feedback.nodes.push(page.node('Votre demande a bien été enregistrée. Nous vous répondrons par e-mail.'));
page.notify();
assert.equal(page.feedback.nodes[0].nodeValue, 'Su solicitud se ha registrado correctamente. Le responderemos por correo electrónico.');
page.feedback.nodes.push(page.node("Historique d'activité du compte : 12 mois, puis suppression lors d'une connexion ultérieure."));
page.notify();
assert.equal(page.feedback.nodes[1].nodeValue, 'Historial de actividad de la cuenta: 12 meses y eliminación durante un inicio de sesión posterior.');
page.selector.value = 'en';
page.selector.change();
assert.equal(page.feedback.nodes[1].nodeValue, 'Account activity history: 12 months, then deletion during a later sign-in.');
page.selector.value = 'fr';
page.selector.change();
assert.equal(page.heading.nodeValue, ' Votre présence digitale doit ');
assert.equal(page.navigation.nodes.at(-1).nodeValue, 'Déconnexion');
assert.equal(page.status.hidden, true);

const blocked = setup({ storageBlocked: true });
assert.ok(blocked.status.textContent.includes('ne peut pas être mémorisée'));
assert.equal(blocked.status.hidden, false);
blocked.selector.value = 'en';
blocked.selector.change();
assert.equal(blocked.heading.nodeValue, ' Your digital presence should ');
assert.ok(blocked.status.textContent.includes('cannot be saved'));

const client = setup({ client: true, url: 'https://ducdev.fr/espace-client/login.php?next=tarifs&site_lang=es#form' });
assert.equal(client.heading.nodeValue, ' Su presencia digital debe ');
assert.equal(client.unmarkedContent.nodeValue, 'Accueil');
assert.equal(client.data.get('ducdev-public-language'), 'es');
assert.equal(client.history.target, 'https://ducdev.fr/espace-client/login.php?next=tarifs#form');
client.feedback.nodes.push(client.node('Payé (test, sans paiement réel)'), client.node('En cours (paiement à vérifier)'));
client.notify();
assert.equal(client.feedback.nodes[0].nodeValue, 'Pagado (prueba, sin pago real)');
assert.equal(client.feedback.nodes[1].nodeValue, 'En curso (pago pendiente de verificación)');
client.selector.value = 'en';
client.selector.change();
assert.equal(client.feedback.nodes[0].nodeValue, 'Paid (test, no real payment)');
assert.equal(client.feedback.nodes[1].nodeValue, 'In progress (payment to be verified)');
client.feedback.nodes.push(client.node('Date de création :'));
client.notify();
assert.equal(client.feedback.nodes.at(-1).nodeValue, 'Created on:');
const registration = setup({ client: true, register: true, saved: 'es' });
assert.equal(registration.emailLanguage.value, 'es');
registration.selector.value = 'en';
registration.selector.change();
assert.equal(registration.emailLanguage.value, 'en');
const links = [
  { href: 'https://ducdev.fr/espace-client/tarifs.php?next=tarifs#details' },
  { href: 'https://example.test/espace-client/login.php' }
];
setup({ saved: 'es', url: 'https://lisbeth7788.github.io/Portfolio/index.html', links });
assert.equal(links[0].href, 'https://ducdev.fr/espace-client/tarifs.php?next=tarifs&site_lang=es#details');
assert.equal(links[1].href, 'https://example.test/espace-client/login.php');

(async () => {
  const synced = setup({ client: true, sync: true, saved: 'es' });
  synced.selector.value = 'en';
  synced.selector.change();
  synced.selector.value = 'fr';
  synced.selector.change();
  await waitForImmediate();
  assert.deepEqual(synced.savedLanguages, ['es', 'en', 'fr']);
  const failed = setup({ client: true, sync: true, syncError: true, saved: 'en' });
  await waitForImmediate();
  assert.equal(failed.status.hidden, false);
  assert.ok(failed.status.textContent.includes('email language could not be saved'));
  console.log('Home language selection tests passed.');
})().catch((error) => { console.error(error); process.exitCode = 1; });
