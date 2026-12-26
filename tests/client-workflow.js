const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');

const base = new URL(process.env.WORKFLOW_BASE_URL || '');
const allowedLocalHosts = new Set(['127.0.0.1', 'localhost', '[::1]']);
const client = process.env.WORKFLOW_CLIENT;
const otherClient = process.env.WORKFLOW_OTHER_CLIENT;
const admin = process.env.WORKFLOW_ADMIN;
const password = process.env.WORKFLOW_PASSWORD;
const offerId = process.env.WORKFLOW_OFFER_ID;
const offerTitle = process.env.WORKFLOW_OFFER_TITLE;
const clientId = process.env.WORKFLOW_CLIENT_ID;
function isNumericId(value) {
  return typeof value === 'string' && value.length > 0
    && [...value].every((character) => character >= '0' && character <= '9');
}

if (!allowedLocalHosts.has(base.hostname)
    || ![client, otherClient, admin].every((email) => email && email.endsWith('@example.invalid'))
    || !password || !isNumericId(offerId) || !isNumericId(clientId) || !offerTitle) {
  throw new Error('Use an isolated local server, three @example.invalid accounts, and a test offer.');
}

async function request(path, cookie, form) {
  const body = new URLSearchParams();
  for (const [key, value] of Object.entries(form || {})) {
    for (const item of Array.isArray(value) ? value : [value]) body.append(key, item);
  }
  const response = await fetch(new URL(path, base), {
    redirect: 'manual',
    headers: {
      ...(cookie ? { cookie } : {}),
      ...(form ? { 'content-type': 'application/x-www-form-urlencoded' } : {})
    },
    ...(form ? { method: 'POST', body } : {})
  });
  return {
    status: response.status,
    location: response.headers.get('location'),
    cookie: response.headers.get('set-cookie')?.split(';')[0],
    text: await response.text()
  };
}

function csrf(html) {
  const match = /name="csrf" value="([^"]+)"/.exec(html);
  assert.ok(match, 'Missing CSRF token');
  return match[1];
}

function projectHtml(html, id) {
  const start = html.indexOf('<details class="project-card" id="projet-' + id + '"');
  assert.notEqual(start, -1);
  const next = html.indexOf('<details class="project-card"', start + 1);
  return html.slice(start, next === -1 ? html.indexOf('\n</div>', start) : next);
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
  const adminPreview = await login(admin);
  const reviewPage = await request('dashboard.php', second);
  assert.ok(reviewPage.text.includes('class="stack review-form"'));
  assert.ok(reviewPage.text.includes('name="rating" value="5" required'));
  assert.ok(reviewPage.text.includes('name="body" rows="2" maxlength="1000" required'));
  assert.ok(!reviewPage.text.includes('Votre avis sera transmis pour validation'));
  const reviewToken = csrf(reviewPage.text);
  const noCsrf = await request('dashboard.php', second, {
    csrf: 'invalid', action: 'review', rating: '4', body: 'Avis fictif'
  });
  assert.equal(noCsrf.status, 403);
  const invalidReview = await request('dashboard.php', second, {
    csrf: reviewToken, action: 'review', 'rating[]': ['1', '5'], body: 'Avis fictif conservé'
  });
  assert.ok(invalidReview.text.includes('Merci de choisir une note de 1 à 5'));
  assert.ok(invalidReview.text.includes('Avis fictif conservé'));
  const reviewText = 'Avis fictif sans paiement';
  const sentReview = await request('dashboard.php', second, {
    csrf: reviewToken, action: 'review', rating: '4', body: reviewText
  });
  assert.equal(sentReview.status, 302);
  assert.ok(sentReview.location.endsWith('avis_envoye=1#avis'));
  const reviewReceipt = await request(sentReview.location, second);
  assert.ok(reviewReceipt.text.includes('Merci ! Votre avis a été envoyé.'));
  assert.ok(reviewReceipt.text.includes(reviewText));
  assert.ok(reviewReceipt.text.includes('★★★★☆'));
  assert.ok(reviewReceipt.text.includes('À valider'));
  const publicReviews = await request('avis-publics.php');
  assert.equal(publicReviews.status, 200);
  assert.ok(!JSON.parse(publicReviews.text).reviews.some((review) => review.body === reviewText));
  const adminReviews = await request('messages.php?avis=attente', administrator);
  assert.ok(adminReviews.text.includes(reviewText));
  const reviewId = /name="id" value="(\d+)"/.exec(adminReviews.text.slice(adminReviews.text.indexOf(reviewText)));
  assert.ok(reviewId);
  const approvedReview = await request('messages.php', administrator, {
    csrf: csrf(adminReviews.text), action: 'review_publie', id: reviewId[1], filter: 'attente'
  });
  assert.equal(approvedReview.status, 302);
  const publishedReviews = await request('avis-publics.php');
  assert.ok(JSON.parse(publishedReviews.text).reviews.some((review) => review.body === reviewText && review.rating === 4));
  const adminPreviewPage = await request('dashboard.php', adminPreview);
  assert.ok(adminPreviewPage.text.includes('class="stack review-form"'));
  const adminReviewText = 'Avis administrateur fictif';
  const adminReview = await request('dashboard.php', adminPreview, {
    csrf: csrf(adminPreviewPage.text), action: 'review', rating: '5', body: adminReviewText
  });
  assert.equal(adminReview.status, 302);
  assert.ok(adminReview.location.endsWith('avis_envoye=1#avis'));
  const adminReviewReceipt = await request(adminReview.location, adminPreview);
  assert.ok(adminReviewReceipt.text.includes(adminReviewText));
  assert.ok(adminReviewReceipt.text.includes('À valider'));
  assert.ok((await request('messages.php?avis=attente', administrator)).text.includes(adminReviewText));
  assert.ok(!JSON.parse((await request('avis-publics.php')).text).reviews.some((review) => review.body === adminReviewText));
  const adminDashboard = await request('dashboard.php', administrator);
  assert.equal(adminDashboard.status, 302);
  assert.equal(adminDashboard.location, 'admin.php');
  assert.ok(reviewPage.text.includes('<section class="panel communication-preferences"'));
  const savedConsent = await request('dashboard.php', second, {
    csrf: reviewToken, action: 'preferences', marketing: 'yes'
  });
  assert.ok(savedConsent.text.includes('Préférences enregistrées.'));
  assert.ok(savedConsent.text.includes('name="marketing" value="yes" checked'));
  const removedConsent = await request('dashboard.php', second, {
    csrf: reviewToken, action: 'preferences'
  });
  assert.ok(removedConsent.text.includes('Préférences enregistrées.'));
  assert.ok(removedConsent.text.includes('name="marketing" value="yes">'));
  assert.ok((await request('dashboard.php', second)).text.includes('name="marketing" value="yes">'));
  const prices = await request('tarifs.php', first);
  const token = csrf(prices.text);
  assert.ok(!prices.text.includes('Me contacter via le formulaire'));
  assert.ok(prices.text.includes('name="options[]" value="maintenance"'));
  assert.ok(prices.text.includes('100 € / mois'));
  assert.ok(!prices.text.includes('name="offer_id" value="0"'));
  assert.ok(!prices.text.includes('name="options[]" value="seo"'));
  const invalidPackage = await request('tarifs.php', first, { csrf: token, offer_id: '0' });
  assert.ok(invalidPackage.text.includes('Vérifiez votre sélection'));
  const invalidLegacyOption = await request('tarifs.php', first, { csrf: token, offer_id: offerId, 'options[]': 'seo' });
  assert.ok(invalidLegacyOption.text.includes('Vérifiez votre sélection'));

  const saved = await request('tarifs.php', first, { csrf: token, offer_id: offerId, 'options[]': 'maintenance' });
  assert.equal(saved.status, 302);
  const savedUrl = new URL(saved.location, base);
  assert.equal(savedUrl.pathname, `${base.pathname}dashboard.php`);
  const savedProjectId = savedUrl.searchParams.get('projet');
  assert.ok(isNumericId(savedProjectId));
  const id = Number(savedProjectId);
  const dashboard = await request(saved.location, first);
  assert.ok(dashboard.text.includes(offerTitle));
  assert.ok(dashboard.text.includes('class="stack review-form"'));
  assert.ok(dashboard.text.includes('Maintenance et suivi'));
  assert.ok(projectHtml(dashboard.text, id).includes('100,00 €</span> / <span data-i18n>mois</span>'));
  const projectEstimate = projectHtml(dashboard.text, id);
  const oneOffPrice = /<table class="quote"[^>]*>\s*<tr><td>[^<]+<\/td><td><span data-i18n>([^<]+)<\/span>/.exec(projectEstimate);
  assert.ok(oneOffPrice, 'Le prix ponctuel doit être affiché');
  assert.ok(projectEstimate.includes(`Total ponctuel estimé</td><td>${oneOffPrice[1]}</td>`), 'La maintenance mensuelle ne doit pas être ajoutée au total ponctuel');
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
    const cardStart = multiple.text.indexOf(`<details class="project-card" id="projet-${projectId}"`);
    assert.notEqual(cardStart, -1, 'Each project should have its own card');
    const cardEnd = multiple.text.indexOf('>', cardStart);
    const cardOpeningTag = multiple.text.slice(cardStart, cardEnd + 1);
    assert.ok(!cardOpeningTag.includes(' open'), 'Project cards should be collapsed by default');
  }
  const selected = await request(saved.location, first);
  assert.ok(selected.text.includes('id="projet-' + id + '" open>'));
  assert.ok(selected.text.includes('id="projet-' + secondId + '">'));
  assert.ok(multiple.text.split('<time datetime="').length - 1 >= 2);
  const secondAdminPath = 'admin.php?tab=projet&id=' + secondId;
  assert.equal((await request('admin.php?tab=projet&id=' + id, administrator)).status, 200);
  assert.equal((await request(secondAdminPath, administrator)).status, 200);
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
  const adminClients = await request('admin.php?tab=clients', administrator);
  assert.ok(adminClients.text.includes('1 nouveauté(s) à consulter'));
  assert.ok(adminClients.text.includes('class="admin-client-grid"'));
  assert.ok(adminClients.text.includes('class="project-card admin-client-card" data-client-id="' + clientId + '"'));
  assert.ok(adminClients.text.includes('id="admin-project-' + secondId + '"'));
  assert.ok(adminClients.text.includes('Voir le projet et ses précisions'));
  assert.ok(adminClients.text.includes('Enregistrer le statut'));
  assert.ok(adminClients.text.includes('Confirmer la suppression'));
  const seen = await request('admin.php?tab=clients&status=brouillon', administrator, {
    csrf: csrf(adminClients.text), action: 'mark_client_seen', id: clientId
  });
  assert.equal(seen.status, 200);
  assert.equal(JSON.parse(seen.text).remaining, 0);
  assert.ok(!(await request('admin.php?tab=clients', administrator)).text.includes('client-unseen-badge'));
  const updatedAdminProject = await request(secondAdminPath, administrator);
  assert.ok(updatedAdminProject.text.includes('Boutique verte.'));
  assert.ok(!updatedAdminProject.text.includes('Site de photographie, couleurs bleues.'));
  await request(secondSaved.location, first, {
    csrf: token, action: 'details', id: secondId, description: 'Boutique bleue.'
  });
  assert.ok((await request('admin.php?tab=clients', administrator)).text.includes('1 nouveauté(s) à consulter'));
  const updatedAgain = await request(secondAdminPath, administrator);
  assert.ok(updatedAgain.text.includes('Boutique bleue.'));
  assert.ok(!updatedAgain.text.includes('Boutique verte.'));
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
  assert.ok(adminProject.text.includes('Maintenance et suivi'));
  assert.ok(adminProject.text.includes('Site de photographie, couleurs bleues.'));
  const adminHome = await request('admin.php', administrator);
  assert.ok(adminHome.text.includes('Contacts à traiter'));
  assert.ok(adminHome.text.includes('Messages non lus'));
  assert.ok(adminHome.text.includes('Avis à valider'));
  assert.ok(adminHome.text.includes('href="admin.php?tab=clients&amp;status=demande"'));
  assert.ok(adminHome.text.includes('href="messages.php?avis=attente#avis"'));
  assert.ok(adminHome.text.includes('class="project-grid admin-project-grid"'));
  assert.ok(adminHome.text.includes('class="admin-preview-grid"'));
  assert.ok(adminHome.text.includes('class="wrap admin-dashboard"'));
  assert.ok(adminHome.text.includes('aria-label="Retour à la page précédente"'));
  assert.ok(adminHome.text.includes('Créé le <time datetime='));
  assert.ok(adminHome.text.includes('Échéance :'));
  assert.ok(adminHome.text.includes('admin.php?tab=projet&amp;id=' + id));
  const adminOffers = await request('admin.php?tab=tarifs', administrator);
  assert.ok(adminOffers.text.includes('class="admin-offer-grid"'));
  assert.ok(adminOffers.text.includes('class="project-card admin-offer-card"'));
  assert.ok(adminOffers.text.includes('class="admin-offer-settings"'));
  const invalidPrices = await request('admin.php?tab=tarifs', administrator, {
    csrf: csrf(adminOffers.text), action: 'save_option_prices', 'opt[seo]': 'prix invalide'
  });
  assert.ok(invalidPrices.text.includes('<details class="panel" open>'));
  assert.ok(invalidPrices.text.includes('value="prix invalide"'));
  const invalidOffer = await request('admin.php?tab=tarifs', administrator, {
    csrf: csrf(adminOffers.text), action: 'save_offer', id: 0, title: 'Offre fictive',
    price_label: 'Sur devis', price_amount: 'invalide'
  });
  assert.ok(invalidOffer.text.includes('<details class="panel" open>'));
  assert.ok(invalidOffer.text.includes('value="Offre fictive"'));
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

  const optionsSaved = await request('tarifs.php', first, {
    csrf: token, offer_id: offerId, 'options[]': 'maintenance'
  });
  const optionsId = Number(optionsSaved.location.split('=')[1]);
  const submitted = await request(optionsSaved.location, first, {
    csrf: token, action: 'send_estimate', id: optionsId, description: ''
  });
  assert.equal(submitted.status, 302);
  const before = await request(optionsSaved.location, first);
  const version = /name="options_version" value="([^"]+)"/.exec(before.text)[1];
  const invalidOption = await request(optionsSaved.location, first, {
    csrf: token, action: 'remove_options', id: optionsId, options_version: version, 'options[]': 'reservation'
  });
  assert.ok(invalidOption.text.includes('Les options ne peuvent pas être modifiées.'));
  const foreignOption = await request('dashboard.php', second, {
    csrf: csrf(otherDashboard.text), action: 'remove_options', id: optionsId, options_version: version
  });
  assert.ok(foreignOption.text.includes('Les options ne peuvent pas être modifiées.'));
  const adminForm = await request('admin.php?tab=projet&id=' + optionsId, administrator);
  const adminVersion = /name="options_version" value="([^"]+)"/.exec(adminForm.text)[1];
  const removedOption = await request(optionsSaved.location, first, {
    csrf: token, action: 'remove_options', id: optionsId, options_version: version
  });
  assert.ok(removedOption.text.includes('Options mises à jour.'));
  assert.ok(!projectHtml(removedOption.text, optionsId).includes('Maintenance et suivi'));
  const staleClient = await request(optionsSaved.location, first, {
    csrf: token, action: 'remove_options', id: optionsId, options_version: version
  });
  assert.ok(staleClient.text.includes('Les options ne peuvent pas être modifiées.'));
  const adminUpdate = {
    csrf: csrf(adminForm.text), action: 'save_project', id: optionsId, title: offerTitle,
    user_id: clientId, description: '', description_version: createHash('sha256').update('').digest('hex'),
    service: '', budget: '', wanted_delay: '', status: 'demande', price: '680.00', delay_label: '',
    admin_note: '', options_version: adminVersion
  };
  const staleAdmin = await request('admin.php?tab=projet&id=' + optionsId, administrator, adminUpdate);
  assert.ok(staleAdmin.text.includes('Les options ont changé'));
  const refreshedAdmin = await request('admin.php?tab=projet&id=' + optionsId, administrator);
  adminUpdate.options_version = /name="options_version" value="([^"]+)"/.exec(refreshedAdmin.text)[1];
  adminUpdate.price = '390.00';
  const adminRemoved = await request('admin.php?tab=projet&id=' + optionsId, administrator, adminUpdate);
  assert.ok(adminRemoved.text.includes('Projet enregistré.'));
  const after = await request(optionsSaved.location, first);
  assert.ok(!projectHtml(after.text, optionsId).includes('Maintenance et suivi'));
  const statusChange = await request('admin.php?tab=clients', administrator, {
    csrf: csrf(adminHome.text), action: 'set_status', id: optionsId, status: 'refuse'
  });
  assert.ok(statusChange.text.includes('Refusé'));
  assert.ok(statusChange.text.includes('data-client-id="' + clientId + '" open>'));
  assert.ok(statusChange.text.includes('id="admin-project-' + optionsId + '" open>'));
  assert.ok(statusChange.text.includes('Remettre le devis à préparer'));
  const changedProject = await request('admin.php?tab=projet&id=' + optionsId, administrator);
  assert.ok(changedProject.text.includes('value="refuse" selected'));
  assert.ok(changedProject.text.includes('value="reopen_quote"'));
  assert.equal((await request('admin.php', administrator, {
    csrf: 'invalid', action: 'reopen_quote', id: optionsId
  })).status, 403);
  const reopenedQuote = await request('admin.php?tab=projet&id=' + optionsId, administrator, {
    csrf: csrf(changedProject.text), action: 'reopen_quote', id: optionsId
  });
  assert.ok(reopenedQuote.text.includes('value="demande" selected'));
  const staleQuote = await request('admin.php', administrator, {
    csrf: csrf(adminHome.text), action: 'reopen_quote', id: optionsId
  });
  assert.ok(staleQuote.text.includes('Ce devis ne peut pas être remis à préparer.'));
  adminUpdate.options_version = /name="options_version" value="([^"]+)"/.exec(reopenedQuote.text)[1];
  adminUpdate.price = '500.00';
  const pricedQuote = await request('admin.php?tab=projet&id=' + optionsId, administrator, adminUpdate);
  assert.ok(pricedQuote.text.includes('Projet enregistré.'));
  const transmitted = await request('admin.php', administrator, {
    csrf: csrf(adminHome.text), action: 'set_status', id: optionsId, status: 'apayer'
  });
  assert.ok(transmitted.text.includes('Statut mis à jour'));
  const transmittedProject = await request('admin.php?tab=projet&id=' + optionsId, administrator);
  assert.ok(transmittedProject.text.includes('value="reopen_quote"'));
  const backToQuote = await request('admin.php?tab=projet&id=' + optionsId, administrator, {
    csrf: csrf(adminHome.text), action: 'reopen_quote', id: optionsId
  });
  assert.ok(backToQuote.text.includes('value="demande" selected'));
  if (process.env.WORKFLOW_PROMO_TEST === '1') {
    assert.ok(!backToQuote.text.includes('Réservée à ce devis.'));
    assert.ok(backToQuote.text.includes('name="price"') && backToQuote.text.includes('value="500.00"'));
    await request('admin.php', administrator, {
      csrf: csrf(adminHome.text), action: 'set_status', id: optionsId, status: 'apayer'
    });
    const promoPage = await request('admin.php?tab=projet&id=' + optionsId, administrator);
    assert.ok(promoPage.text.includes('Réservée à ce devis.'));
    const promotionVersion = /name="promotion_version" value="([^"]+)"/.exec(promoPage.text);
    assert.ok(promotionVersion);
    const confirmed = await request('admin.php?tab=projet&id=' + optionsId, administrator, {
      csrf: csrf(promoPage.text), action: 'confirm_first_order', id: optionsId, promotion_version: promotionVersion[1]
    });
    assert.ok(confirmed.text.includes('Première commande confirmée.'));
    assert.ok(!confirmed.text.includes('value="reopen_quote"'));
    const blocked = await request('admin.php?tab=projet&id=' + optionsId, administrator, {
      csrf: csrf(promoPage.text), action: 'reopen_quote', id: optionsId
    });
    assert.ok(blocked.text.includes('Ce devis ne peut pas être remis à préparer.'));
    assert.ok(blocked.text.includes('value="apayer" selected'));
  }
  if (process.env.WORKFLOW_PAID_QUOTE_ID && process.env.WORKFLOW_CHECKOUT_QUOTE_ID) {
    const paidId = process.env.WORKFLOW_PAID_QUOTE_ID;
    const checkoutId = process.env.WORKFLOW_CHECKOUT_QUOTE_ID;
    assert.ok(isNumericId(paidId));
    assert.ok(isNumericId(checkoutId));
    const paidPage = await request('admin.php?tab=projet&id=' + paidId, administrator);
    assert.ok(!paidPage.text.includes('value="reopen_quote"'));
    const paidBlocked = await request('admin.php?tab=projet&id=' + paidId, administrator, {
      csrf: csrf(paidPage.text), action: 'reopen_quote', id: paidId
    });
    assert.ok(paidBlocked.text.includes('Ce devis ne peut pas être remis à préparer.'));
    assert.ok(paidBlocked.text.includes('value="refuse" selected'));
    const checkoutBlocked = await request('admin.php?tab=projet&id=' + checkoutId, administrator, {
      csrf: csrf(paidPage.text), action: 'reopen_quote', id: checkoutId
    });
    assert.ok(checkoutBlocked.text.includes('Impossible de vérifier le paiement en attente.'));
    assert.ok(checkoutBlocked.text.includes('value="apayer" selected'));
  }

  if (process.env.WORKFLOW_REVIEW_ID) {
    const reviewId = process.env.WORKFLOW_REVIEW_ID;
    assert.ok(isNumericId(reviewId));
    const messages = await request('messages.php?avis=attente', administrator);
    assert.ok(messages.text.includes('class="admin-message-grid"'));
    assert.ok(messages.text.includes('class="project-card admin-conversation-card"'));
    assert.ok(messages.text.includes('class="project-card admin-review-card"'));
    assert.ok(messages.text.includes('class="filters admin-review-filters"'));
    assert.ok(messages.text.includes('class="on" aria-current="page"'));
    assert.ok(messages.text.includes('class="admin-review-filter-count"'));
    assert.ok(messages.text.includes('Lire l’avis'));
    assert.ok(messages.text.includes('name="id" value="' + reviewId + '"'));
    const published = await request('messages.php', administrator, {
      csrf: csrf(messages.text), action: 'review_publie', id: reviewId, filter: 'attente'
    });
    assert.equal(published.status, 302);
    const publishedReviews = await request('messages.php?avis=publie', administrator);
    assert.ok(publishedReviews.text.includes('name="id" value="' + reviewId + '"'));
    assert.ok(publishedReviews.text.includes('Voir la conversation'));
    assert.ok(publishedReviews.text.includes('Confirmer la suppression'));
    const refused = await request('messages.php', administrator, {
      csrf: csrf(messages.text), action: 'review_refuse', id: reviewId, filter: 'publie'
    });
    assert.equal(refused.status, 302);
    assert.ok((await request('messages.php?avis=refuse', administrator)).text.includes('name="id" value="' + reviewId + '"'));
  }

  if (process.env.WORKFLOW_CONTACT_ID) {
    const contactId = process.env.WORKFLOW_CONTACT_ID;
    assert.ok(isNumericId(contactId));
    const contacts = await request('admin.php?tab=contacts', administrator);
    const cardStart = contacts.text.indexOf('id="contact-' + contactId + '"');
    assert.notEqual(cardStart, -1, 'The fixture contact must exist on the first page');
    const nextCard = contacts.text.indexOf('<details class="project-card contact-card"', cardStart);
    const card = contacts.text.slice(cardStart, nextCard === -1 ? undefined : nextCard);
    assert.ok(card.includes('mailto:') && card.includes('@example.invalid'));
    assert.ok(card.includes('Voir la demande'));
    assert.ok(card.includes('data-contact-translation'));
    assert.ok(card.includes('Traduire en français'));
    assert.ok(card.includes('Marquer comme traitée'));
    assert.ok(card.includes('Supprimer la demande'));
    assert.ok(card.includes('Confirmer la suppression'));
    const denied = await request('admin.php?tab=contacts', administrator, {
      csrf: 'invalid', action: 'contact_delete', id: contactId
    });
    assert.equal(denied.status, 403);
    const handled = await request('admin.php?tab=contacts', administrator, {
      csrf: csrf(contacts.text), action: 'contact_handled', id: contactId
    });
    assert.ok(handled.text.includes('id="contact-' + contactId + '" open>'));
    const handledStart = handled.text.indexOf('id="contact-' + contactId + '"');
    const handledNext = handled.text.indexOf('<details class="project-card contact-card"', handledStart);
    const handledCard = handled.text.slice(handledStart, handledNext === -1 ? undefined : handledNext);
    assert.ok(handledCard.includes('>Traitée</span>'));
    assert.ok(!handledCard.includes('Marquer comme traitée'));
    assert.ok(handledCard.includes('Remettre à traiter'));
    const reopened = await request('admin.php?tab=contacts', administrator, {
      csrf: csrf(contacts.text), action: 'contact_reopen', id: contactId
    });
    assert.ok(reopened.text.includes('Demande remise à traiter.'));
    assert.ok(reopened.text.includes('id="contact-' + contactId + '" open>'));
    const reopenedStart = reopened.text.indexOf('id="contact-' + contactId + '"');
    const reopenedNext = reopened.text.indexOf('<details class="project-card contact-card"', reopenedStart);
    const reopenedCard = reopened.text.slice(reopenedStart, reopenedNext === -1 ? undefined : reopenedNext);
    assert.ok(reopenedCard.includes('>À traiter</span>'));
    assert.ok(reopenedCard.includes('Marquer comme traitée'));
    const inbox = await request('admin-inbox-status.php', administrator);
    assert.ok(JSON.parse(inbox.text).contacts.count >= 1);
    const duplicate = await request('admin.php?tab=contacts', administrator, {
      csrf: csrf(contacts.text), action: 'contact_reopen', id: contactId
    });
    assert.ok(duplicate.text.includes('déjà à traiter ou introuvable'));
    const deleted = await request('admin.php?tab=contacts', administrator, {
      csrf: csrf(contacts.text), action: 'contact_delete', id: contactId
    });
    assert.ok(!deleted.text.includes('id="contact-' + contactId + '"'));
  }
  const savedOffer = await request('admin.php?tab=tarifs', administrator, {
    csrf: csrf(adminOffers.text), action: 'save_offer', id: offerId,
    title: offerTitle, description: 'Description fictive', price_label: 'Sur devis',
    price_amount: '1200.00', service: 'boutique', delay_label: '3 semaines',
    features: 'Fonction fictive', sort_order: '10'
  });
  assert.ok(savedOffer.text.includes('Tarif mis à jour.'));
  const savedOffersPage = await request('admin.php?tab=tarifs', administrator);
  assert.ok(savedOffersPage.text.includes('Description fictive'));
  assert.ok(savedOffersPage.text.includes('value="1200.00"'));
  console.log('Client workflow tests passed.');
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
