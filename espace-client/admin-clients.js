const clientList = document.getElementById('admin-client-list');

if (clientList) {
  const navLink = document.getElementById('admin-clients-link');
  const total = document.getElementById('project-unread-total');
  let queue = Promise.resolve();

  function updateCount(remaining) {
    total.textContent = `${remaining} nouveauté(s) à consulter.`;
    navLink.setAttribute('aria-label', `Clients et projets : ${remaining} nouveauté(s)`);
    let badge = navLink.querySelector('.badge');
    if (remaining === 0) {
      if (badge) badge.remove();
    } else {
      if (!badge) {
        badge = document.createElement('span');
        badge.className = 'badge';
        navLink.append(' ', badge);
      }
      badge.textContent = remaining;
    }
  }

  async function markSeen(client) {
    const error = client.querySelector('[data-seen-error]');
    error.hidden = true;
    try {
      const body = new URLSearchParams({
        csrf: clientList.dataset.csrf,
        action: 'mark_client_seen',
        id: client.dataset.clientId
      });
      const response = await fetch('admin.php?tab=clients', {
        method: 'POST',
        credentials: 'same-origin',
        body
      });
      if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) {
        throw new Error('Impossible de marquer les projets comme consultés.');
      }
      const result = await response.json();
      if (!Number.isInteger(result.remaining) || result.remaining < 0) {
        throw new Error('Réponse invalide.');
      }
      client.querySelectorAll('.admin-client-project .badge, .client-unseen-badge').forEach((badge) => badge.remove());
      updateCount(result.remaining);
    } catch (exception) {
      console.error('Marquage des projets impossible :', exception);
      error.textContent = 'Impossible de retirer la notification. Rechargez la page ou reconnectez-vous, puis réessayez.';
      error.hidden = false;
    }
  }

  clientList.querySelectorAll('details[data-client-id]').forEach((client) => {
    function onOpen() {
      if (client.open) queue = queue.then(() => markSeen(client));
    }
    client.addEventListener('toggle', onOpen);
    if (client.open) onOpen();
  });
}
