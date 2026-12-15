const fs = require('node:fs');
const assert = require('node:assert');

const home = fs.readFileSync('index.html', 'utf8');
const contact = fs.readFileSync('contact.html', 'utf8');
const pricing = fs.readFileSync('espace-client/tarifs.php', 'utf8');
const login = fs.readFileSync('espace-client/inc/login_form.php', 'utf8');
const bootstrap = fs.readFileSync('espace-client/inc/bootstrap.php', 'utf8');
const endpoint = fs.readFileSync('espace-client/contact-public.php', 'utf8');
const pages = ['index.html', 'contact.html', 'mentions-legales.html', 'confidentialite.html', 'cgv.html'];
const oldDomain = 'flexible-olive-ostrich-40.hostingersite.com';

for (const path of [...pages, 'script.js', 'espace-client/inc/bootstrap.php', 'espace-client/contact-public.php']) {
  assert.ok(!fs.readFileSync(path, 'utf8').includes(oldDomain), `${path} still uses the former domain`);
}
assert.ok(home.includes('href="https://ducdev.fr/espace-client/tarifs.php"'));
assert.ok(pricing.includes("redirect('login.php?next=tarifs')"));
assert.ok(login.includes("$returnDestination = 'tarifs.php'"));
assert.ok(contact.includes('action="https://ducdev.fr/espace-client/contact-public.php"'));
assert.ok(bootstrap.includes("const BASE_URL = 'https://ducdev.fr/espace-client'"));
assert.ok(endpoint.includes("'https://ducdev.fr'"));
assert.ok(!home.includes('Témoignages clients reformulés'));
assert.ok(!home.includes('Avis client reformulé'));
assert.ok(!home.includes('id="avis"'));
assert.ok(!/prix (?:sont )?fictifs/i.test(home + pricing));
for (const path of pages) {
  assert.doesNotMatch(fs.readFileSync(path, 'utf8'), /(?:portfolio|site)(?: de| est (?:un|une)) démonstration/i, `${path} describes the portfolio as a demonstration`);
}
console.log('Public portfolio links and demonstration tests passed.');
