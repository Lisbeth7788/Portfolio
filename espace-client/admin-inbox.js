(() => {
  const status = document.getElementById('admin-inbox-status');
  const contacts = document.querySelector('[data-inbox-contacts]');
  const messages = document.querySelector('[data-inbox-messages]');
  const dashboardContacts = document.querySelector('[data-dashboard-contacts]');
  const dashboardMessages = document.querySelector('[data-dashboard-messages]');
  const total = document.querySelector('[data-inbox-total]');
  if (!status || !contacts || !messages) return;

  let latestContacts = Number(status.dataset.contactsLatest);
  let latestMessages = Number(status.dataset.messagesLatest);
  let timer;
  let busy = false;
  let stopped = false;
  let hasNew = false;

  async function refresh() {
    if (busy || stopped || document.hidden) return;
    busy = true;
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 15000);
    try {
      const response = await fetch('admin-inbox-status.php', { credentials: 'same-origin', cache: 'no-store', signal: controller.signal });
      if (response.status === 401 || response.status === 403) {
        stopped = true;
        window.clearInterval(timer);
        status.textContent = 'Session expirée ou accès indisponible. Reconnectez-vous pour suivre les messages.';
        status.hidden = false;
        return;
      }
      if (!response.ok) throw new Error('Actualisation indisponible.');
      const result = await response.json();
      for (const item of [result.contacts, result.messages]) {
        if (!item || !Number.isSafeInteger(item.count) || item.count < 0 ||
            !Number.isSafeInteger(item.latest) || item.latest < 0) {
          throw new Error('Réponse invalide.');
        }
      }
      contacts.textContent = String(result.contacts.count);
      contacts.hidden = result.contacts.count === 0;
      messages.textContent = String(result.messages.count);
      messages.hidden = result.messages.count === 0;
      if (dashboardContacts) dashboardContacts.textContent = String(result.contacts.count);
      if (dashboardMessages) dashboardMessages.textContent = String(result.messages.count);
      if (total) {
        total.textContent = String(result.contacts.count + result.messages.count);
        total.hidden = result.contacts.count + result.messages.count === 0;
      }
      if (result.contacts.latest > latestContacts || result.messages.latest > latestMessages) {
        hasNew = true;
      } else if (result.contacts.count === 0 && result.messages.count === 0) {
        hasNew = false;
      }
      if (hasNew) {
        status.textContent = 'Une nouvelle demande ou un nouveau message est arrivé. Consultez les compteurs ci-dessus ; rechargez le tableau de bord pour actualiser les aperçus.';
        status.hidden = false;
      } else {
        status.hidden = true;
      }
      latestContacts = Math.max(latestContacts, result.contacts.latest);
      latestMessages = Math.max(latestMessages, result.messages.latest);
    } catch (error) {
      console.error('Actualisation des messages impossible :', error);
      status.textContent = 'Actualisation des messages indisponible. Rechargez la page pour vérifier les demandes.';
      status.hidden = false;
    } finally {
      window.clearTimeout(timeout);
      busy = false;
    }
  }

  timer = window.setInterval(refresh, 60000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
  refresh();
})();
