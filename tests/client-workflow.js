const assert = require('node:assert/strict');

const base = new URL(process.env.WORKFLOW_BASE_URL || '');
const client = process.env.WORKFLOW_CLIENT;
const otherClient = process.env.WORKFLOW_OTHER_CLIENT;
const admin = process.env.WORKFLOW_ADMIN;
const password = process.env.WORKFLOW_PASSWORD;
const offerId = process.env.WORKFLOW_OFFER_ID;
const offerTitle = process.env.WORKFLOW_OFFER_TITLE;
const clientId = process.env.WORKFLOW_CLIENT_ID;
if (!['127.0.0.1', 'localhost', '[::1]'].includes(base.hostname)
    || ![client, otherClient, admin].every((email) => email && email.endsWith('@example.invalid'))
    || !password || !/^\d+$/.test(offerId || '') || !/^\d+$/.test(clientId || '') || !offerTitle) {
  throw new Error('Use an isolated local server, three @example.invalid accounts, and a test offer.');
}

async function request(path, cookie, form) {
  const response = await fetch(new URL(path, base), {
    redirect: 'manual',
    headers: {
      ...(cookie ? { cookie } : {}),
      ...(form ? { 'content-type': 'application/x-www-form-urlencoded' } : {})
    },
    ...(form ? { method: 'POST', body: new URLSearchParams(form) } : {})
  });
  return {
    status: response.status,
    location: response.headers.get('location'),
    cookie: response.headers.get('set-cookie')?.split(';')[0],
    text: await response.text()
  };
}

function csrf(html) {
  const match = html.match(/name="csrf" value="([^"]+)"/);
  assert.ok(match, 'Missing CSRF token');
  return match[1];
}

async function login(email, isAdmin = false) {
  const path = isAdmin ? 'admin-login.php' : 'login.php';
  const page = await request(path);
  const result = await request(path, page.cookie, { csrf: csrf(page.text), email, password });
  assert.equal(result.status, 302);
  return result.cookie || page.cookie;
}

(async () => {
  const first = await login(client);
  const second = await login(otherClient);
  const administrator = await login(admin, true);
  const prices = await request('tarifs.php', first);
  const token = csrf(prices.text);
  assert.ok(!prices.text.includes('Me contacter via le formulaire'));

  const saved = await request('tarifs.php', first, { csrf: token, offer_id: offerId, 'options[]': 'seo' });
  assert.equal(saved.status, 302);
  assert.match(saved.location, /^dashboard\.php\?projet=\d+$/);
  const id = Number(saved.location.split('=')[1]);
  const dashboard = await request(saved.location, first);
  assert.ok(dashboard.text.includes(offerTitle));
  assert.ok(dashboard.text.includes('(SEO)'));
  assert.ok(dashboard.text.includes('name="description"'));
  assert.ok(dashboard.text.includes('id="projet-' + id + '"'));
  assert.ok(dashboard.text.includes('id="projet-' + id + '" open>'), 'A newly saved estimate should be expanded');
  assert.match(dashboard.text, /<time datetime="\d{4}-\d{2}-\d{2}">\d{2}\/\d{2}\/\d{4}<\/time>/);
  assert.ok(!dashboard.text.includes('id="messages"'));
  assert.ok(!dashboard.text.includes('value="send_message"'));
  assert.ok(!dashboard.text.includes('<h2 data-i18n>Mes projets</h2>'));
  assert.ok(!dashboard.text.includes('>Voir les tarifs</a>'));
  assert.ok(dashboard.text.indexOf('name="marketing"') > dashboard.text.indexOf('id="projet-' + id + '"'));

  assert.equal((await request(saved.location, second)).status, 404);
  assert.equal((await request(saved.location, first, {
    csrf: 'invalid', action: 'send_estimate', id, description: 'invalid'
  })).status, 403);
  const otherDashboard = await request('dashboard.php?conversation=general', second);
  const unauthorized = await request(saved.location, second, {
    csrf: csrf(otherDashboard.text), action: 'send_estimate', id, description: 'unauthorized'
  });
  assert.ok(unauthorized.status === 404 || unauthorized.text.includes('ne peut pas'));

  const secondSaved = await request('tarifs.php', first, { csrf: token, offer_id: offerId });
  assert.equal(secondSaved.status, 302);
  const secondId = Number(secondSaved.location.split('=')[1]);
  const multiple = await request('dashboard.php', first);
  assert.ok(multiple.text.indexOf('id="projet-' + secondId + '"') < multiple.text.indexOf('id="projet-' + id + '"'));
  for (const projectId of [secondId, id]) {
    const card = multiple.text.match(new RegExp('<details class="project-card" id="projet-' + projectId + '"[^>]*>'));
    assert.ok(card, 'Each project should have its own card');
    assert.ok(!card[0].includes(' open'), 'Project cards should be collapsed by default');
  }
  const selected = await request(saved.location, first);
  assert.ok(selected.text.includes('id="projet-' + id + '" open>'));
  assert.ok(selected.text.includes('id="projet-' + secondId + '">'));
  assert.equal((multiple.text.match(/<time datetime="/g) || []).length >= 2, true);
  const savedDetails = await request(secondSaved.location, first, {
    csrf: token, action: 'details', id: secondId, description: 'Boutique verte.'
  });
  assert.equal(savedDetails.status, 200);
  assert.ok(savedDetails.text.includes('id="projet-' + secondId + '" open>'));
  assert.ok(savedDetails.text.includes('id="projet-' + id + '">'));
  const secondStart = savedDetails.text.indexOf('id="projet-' + secondId + '"');
  const firstStart = savedDetails.text.indexOf('id="projet-' + id + '"');
  assert.ok(savedDetails.text.slice(secondStart, firstStart).includes('Boutique verte.'));
  assert.ok(!savedDetails.text.slice(firstStart).includes('Boutique verte.'));
  const invalidDetails = await request(secondSaved.location, first, {
    csrf: token, action: 'details', id: secondId, description: 'x'.repeat(3001)
  });
  assert.ok(invalidDetails.text.includes('id="projet-' + secondId + '" open>'));
  assert.ok(invalidDetails.text.includes('x'.repeat(3001)));

  const sent = await request(saved.location, first, {
    csrf: token, action: 'send_estimate', id, description: 'Site de photographie, couleurs bleues.'
  });
  assert.equal(sent.status, 302);
  const sentPage = await request(sent.location, first);
  assert.ok(sentPage.text.includes('Site de photographie, couleurs bleues.'));
  const projectStart = sentPage.text.indexOf('id="projet-' + id + '"');
  const detailsEnd = sentPage.text.indexOf('</section>', sentPage.text.indexOf('</section>', projectStart) + 10);
  const sentProject = sentPage.text.slice(projectStart, detailsEnd);
  assert.ok(!sentProject.includes('value="send_estimate"'));
  const duplicate = await request(saved.location, first, {
    csrf: token, action: 'send_estimate', id, description: 'duplicate'
  });
  assert.ok(duplicate.text.includes('ne peut pas'));

  const message = await request(saved.location, first, {
    csrf: token, action: 'send_message', id, body: 'Autre precision du projet.'
  });
  assert.equal(message.status, 410);
  const adminProject = await request('admin.php?tab=projet&id=' + id, administrator);
  assert.ok(adminProject.text.includes(offerTitle));
  assert.ok(adminProject.text.includes('(SEO)'));
  assert.ok(adminProject.text.includes('Site de photographie, couleurs bleues.'));
  const adminPath = 'messages.php?client=' + clientId + '&projet=' + id;
  const adminThread = await request(adminPath, administrator);
  assert.ok(adminThread.text.includes('Site de photographie, couleurs bleues.'));
  assert.ok(adminThread.text.includes('mailto:'));
  assert.equal((await request(adminPath, administrator, {
    csrf: csrf(adminThread.text), body: 'Reponse administrative.'
  })).status, 410);
  assert.equal((await request('messages.php?projet=' + id, first)).status, 302);

  assert.equal((await request(secondSaved.location, first, {
    csrf: token, action: 'send_estimate', id: secondId, description: ''
  })).status, 302);
  const removed = await request('dashboard.php', first, { csrf: token, action: 'delete', id: secondId });
  assert.equal(removed.status, 200);
  assert.ok(!removed.text.includes('id="projet-' + secondId + '"'));
  assert.ok(removed.text.includes('id="projet-' + id + '"'));
  console.log('Client workflow tests passed.');
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
