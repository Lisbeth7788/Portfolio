(() => {
  const widget = document.getElementById('completed-receipts');
  if (!widget) return;

  const value = widget.querySelector('[data-receipts-value]');
  const retryContainer = widget.querySelector('[data-receipts-retry-container]');
  const retry = widget.querySelector('[data-receipts-retry]');
  const error = document.querySelector('[data-receipts-error]');
  const format = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' });

  async function loadReceipts() {
    value.textContent = 'Vérification…';
    error.hidden = true;
    retryContainer.hidden = false;
    retry.disabled = true;
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 30000);
    try {
      const body = new URLSearchParams({ csrf: widget.dataset.csrf, action: 'completed_receipts' });
      const response = await fetch('admin.php', {
        method: 'POST',
        credentials: 'same-origin',
        body,
        signal: controller.signal
      });
      if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) {
        throw new Error('Réponse indisponible.');
      }
      const result = await response.json();
      if (result.status === 'unconfigured') {
        value.textContent = 'Indisponible';
        error.textContent = 'Les paiements réels ne peuvent pas être vérifiés : Stripe live ou l’extension cURL n’est pas configuré.';
        error.hidden = false;
        return;
      }
      if (result.status !== 'ok' || !Number.isSafeInteger(result.cents) || result.cents < 0) {
        throw new Error('Vérification Stripe incomplète.');
      }
      value.textContent = format.format(result.cents / 100);
    } catch (exception) {
      console.error('Vérification des encaissements impossible :', exception);
      value.textContent = 'Indisponible';
      error.textContent = 'Impossible de vérifier tous les paiements Stripe (connexion, contestation ou réponse incomplète). Réessayez ou consultez Stripe.';
      error.hidden = false;
    } finally {
      window.clearTimeout(timeout);
      retry.disabled = false;
    }
  }

  retry.addEventListener('click', loadReceipts);
  loadReceipts();
})();
