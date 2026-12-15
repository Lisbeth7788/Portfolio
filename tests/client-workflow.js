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
  assert.ok(dashboard.text.indexOf('name="marketing"') > dashboard.text.indexOf('id="messages"'));

  assert.equal((await request(saved.location, second)).status, 404);
  assert.equal((await request(saved.location, first, {
    csrf: 'invalid', action: 'send_estimate', id, description: 'invalid'
  })).status, 403);
  const otherDashboard = await request('dashboard.php?conversation=general', second);
  const unauthorized = await request(saved.location, second, {
    csrf: csrf(otherDashboard.text), action: 'send_estimate', id, description: 'unauthorized'
  });
  assert.ok(unauthorized.status === 404 || unauthorized.text.includes('ne peut pas'));

  const sent = await request(saved.location, first, {
    csrf: token, action: 'send_estimate', id, description: 'Site de photographie, couleurs bleues.'
  });
  assert.equal(sent.status, 302);
  const sentPage = await request(sent.location, first);
  assert.ok(sentPage.text.includes('Site de photographie, couleurs bleues.'));
  assert.ok(!sentPage.text.includes('value="send_estimate"'));
  const duplicate = await request(saved.location, first, {
    csrf: token, action: 'send_estimate', id, description: 'duplicate'
  });
  assert.ok(duplicate.text.includes('ne peut pas'));

  const message = await request(saved.location, first, {
    csrf: token, action: 'send_message', id, body: 'Autre precision du projet.'
  });
  assert.equal(message.status, 302);
  const general = await request('dashboard.php?conversation=general', first, {
    csrf: token, action: 'send_message', id: 0, body: 'Message general.'
  });
  assert.equal(general.status, 302);
  const generalPage = await request('dashboard.php?conversation=general', first);
  assert.ok(generalPage.text.includes('Message general.'));
  assert.ok(!generalPage.text.includes('Autre precision du projet.'));
  const adminProject = await request('admin.php?tab=projet&id=' + id, administrator);
  assert.ok(adminProject.text.includes(offerTitle));
  assert.ok(adminProject.text.includes('(SEO)'));
  assert.ok(adminProject.text.includes('Site de photographie, couleurs bleues.'));
  const adminPath = 'messages.php?client=' + clientId + '&projet=' + id;
  const adminThread = await request(adminPath, administrator);
  assert.ok(adminThread.text.includes('Autre precision du projet.'));
  assert.equal((await request(adminPath, administrator, {
    csrf: csrf(adminThread.text), body: 'Reponse administrative.'
  })).status, 302);
  assert.ok((await request(saved.location, first)).text.includes('Reponse administrative.'));
  assert.equal((await request('messages.php?projet=' + id, first)).status, 302);

  const empty = await request('tarifs.php', first, { csrf: token, offer_id: offerId });
  const emptyId = Number(empty.location.split('=')[1]);
  assert.equal((await request(empty.location, first, {
    csrf: token, action: 'send_estimate', id: emptyId, description: ''
  })).status, 302);
  console.log('Client workflow tests passed.');
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
