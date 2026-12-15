document.querySelectorAll('form[data-turnstile-action]').forEach(async (form) => {
  const button = form.querySelector('button[type="submit"]');
  const status = form.querySelector('[data-turnstile-status]');
  button.disabled = true;
  try {
    const configUrl = new URL('turnstile-config.php', form.action);
    const response = await fetch(configUrl, { cache: 'no-store', credentials: 'omit' });
    if (!response.ok) throw new Error('Configuration indisponible');
    const config = await response.json();
    if (config.enabled) {
      if (!config.siteKey) throw new Error('Clé de site manquante');
      const script = document.createElement('script');
      script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
      await new Promise((resolve, reject) => {
        script.onload = resolve;
        script.onerror = reject;
        document.head.appendChild(script);
      });
      form.turnstileWidget = window.turnstile.render(form.querySelector('[data-turnstile-widget]'), {
        sitekey: config.siteKey,
        action: form.dataset.turnstileAction
      });
    }
    button.disabled = false;
  } catch (error) {
    console.error('Protection antibot indisponible.', error);
    status.textContent = 'La vérification de sécurité est indisponible. Réessayez plus tard.';
  }
});
