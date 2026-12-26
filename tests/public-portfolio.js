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
assert.ok(home.includes('href="#tarifs">Découvrir les forfaits'));
assert.ok(home.includes('href="contact.html#formulaire-contact">Demander un devis sans engagement'));
assert.ok(pricing.includes("redirect('login.php?next=tarifs')"));
assert.ok(login.includes("$returnDestination = 'tarifs.php'"));
assert.ok(contact.includes('action="https://ducdev.fr/espace-client/contact-public.php"'));
assert.ok(bootstrap.includes("const BASE_URL = 'https://ducdev.fr/espace-client'"));
assert.ok(endpoint.includes("'https://ducdev.fr'"));
const websiteSchema = home.match(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/);
assert.ok(websiteSchema, 'Home page site name data is missing');
const site = JSON.parse(websiteSchema[1]);
assert.equal(site['@type'], 'WebSite');
assert.equal(site.name, 'DUC DEV');
assert.equal(site.url, 'https://ducdev.fr/');
const offersSection = home.match(/<section id="tarifs"[\s\S]*?<\/section>/)?.[0];
assert.ok(offersSection, 'Home page offer section is missing');
assert.equal((offersSection.match(/<article class="pricing-card/g) || []).length, 2);
for (const text of ['Site vitrine sur mesure', 'Site vitrine et application sur mesure', 'Tarif après connexion', 'Maintenance et suivi mensuel', '100 € / mois']) {
  assert.ok(offersSection.includes(text), `Missing offer information: ${text}`);
}
assert.ok(!offersSection.includes('1 500 €') && !offersSection.includes('3 000 €'));
assert.ok(offersSection.includes('href="https://ducdev.fr/espace-client/tarifs.php">Accéder à l’espace client pour les consulter.'));
assert.ok(pricing.includes("<?= e($o['price_label']) ?>"));
assert.ok(offersSection.includes('href="contact.html#formulaire-contact">Demander un devis'));
assert.ok(!offersSection.includes('compte requis'));
assert.ok(!offersSection.includes('<h3>Page unique</h3>') && !offersSection.includes('<h3>Boutique en ligne</h3>'));
for (const text of ['Jusqu’à 1 heure par mois : mises à jour techniques, vérification du fonctionnement et des sauvegardes disponibles, petites corrections de contenu. Temps non reportable ; pas de surveillance permanente.', 'Les nouvelles fonctionnalités ne sont pas incluses.', '400 € par journée de 7 heures', 'Accessible sans forfait ni maintenance mensuelle, après accord préalable.']) {
  assert.ok(home.includes(text) && pricing.includes(text), `Maintenance description differs or is missing: ${text}`);
}
assert.match(home, /<aside[^>]*aria-labelledby="titre-intervention"[\s\S]*?href="contact\.html#formulaire-contact">Demander une intervention/);
assert.match(pricing, /<\/form>\s*<section[^>]*aria-labelledby="titre-intervention"[\s\S]*?href="\.\.\/contact\.html#formulaire-contact">Demander une intervention/);
assert.match(home, /<details class="pricing-custom-details">[\s\S]*?Jusqu’à 1 heure par mois/);
assert.match(pricing, /<section class="pricing-extra" aria-labelledby="titre-maintenance">[\s\S]*?name="options\[\]" value="maintenance"[\s\S]*?<details[^>]*>[\s\S]*?Jusqu’à 1 heure par mois/);
assert.ok(!home.includes('Trello') && !pricing.includes('Trello'));
assert.ok(!pricing.includes('id="total"') && !pricing.includes('tarifs.js'));
assert.ok(!home.includes('Témoignages clients reformulés'));
assert.ok(!home.includes('Avis client reformulé'));
assert.ok(!home.includes('id="avis"'));
assert.ok(!/prix (?:sont )?fictifs/i.test(home + pricing));
for (const path of pages) {
  assert.doesNotMatch(fs.readFileSync(path, 'utf8'), /portfolio|portafolio/i, `${path} still labels DUC DEV as a portfolio`);
}
console.log('Public commercial-page tests passed.');
