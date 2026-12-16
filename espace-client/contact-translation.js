'use strict';

async function waitForTranslation(promise, limit = 15000) {
  let timeout;
  try {
    return await Promise.race([
      promise,
      new Promise((resolve, reject) => {
        timeout = setTimeout(() => reject(new DOMException('Délai dépassé', 'TimeoutError')), limit);
      })
    ]);
  } finally {
    clearTimeout(timeout);
  }
}

document.querySelectorAll('[data-contact-translation]').forEach((container) => {
  const card = container.closest('.contact-card');
  const button = container.querySelector('[data-translate]');
  const language = container.querySelector('[data-translation-language]');
  const status = container.querySelector('[data-translation-status]');
  const result = container.querySelector('[data-translation-result]');
  const translatedTitle = container.querySelector('[data-translated-title]');
  const translatedMessage = container.querySelector('[data-translated-message]');
  const title = card.querySelector('.project-card-title').textContent.trim();
  const message = card.querySelector('[data-contact-message]').textContent.trim();
  let detectedLanguage = '';
  let hasTranslation = false;

  language.addEventListener('change', () => {
    detectedLanguage = '';
    hasTranslation = false;
    result.hidden = true;
    status.textContent = '';
    button.textContent = 'Traduire en français';
  });

  button.addEventListener('click', async () => {
    if (hasTranslation) {
      result.hidden = !result.hidden;
      button.textContent = result.hidden ? 'Afficher la traduction' : 'Masquer la traduction';
      return;
    }

    button.disabled = true;
    language.disabled = true;
    status.textContent = 'Préparation de la traduction locale…';
    let detector;
    let translator;
    const controller = new AbortController();
    try {
      if (!('Translator' in window)) {
        status.textContent = 'La traduction locale est indisponible. Utilisez une version récente de Chrome sur ordinateur.';
        return;
      }

      let source = language.value;
      if (source === 'auto') {
        if (!detectedLanguage) {
          if (!('LanguageDetector' in window) || await waitForTranslation(window.LanguageDetector.availability()) === 'unavailable') {
            status.textContent = 'La détection est indisponible. Choisissez la langue du message et réessayez.';
            return;
          }
          detector = await waitForTranslation(window.LanguageDetector.create({
            signal: controller.signal,
            monitor(monitor) {
              monitor.addEventListener('downloadprogress', () => {
                status.textContent = 'Téléchargement de la détection de langue…';
              });
            }
          }), 120000);
          status.textContent = 'Détection de la langue…';
          const matches = await waitForTranslation(detector.detect(message, { signal: controller.signal }), 10000);
          if (!matches.length || matches[0].confidence < 0.6 || !matches[0].detectedLanguage) {
            status.textContent = 'La langue est difficile à identifier. Choisissez-la si vous la connaissez, puis réessayez.';
            return;
          }
          const tag = matches[0].detectedLanguage;
          detectedLanguage = /^zh-hant/i.test(tag) ? 'zh-Hant' : tag.split('-')[0].toLowerCase();
        }
        source = detectedLanguage;
      }
      if (source === 'fr') {
        status.textContent = 'Ce message semble déjà être en français. Le texte original reste affiché.';
        return;
      }

      const options = { sourceLanguage: source, targetLanguage: 'fr' };
      if (await waitForTranslation(window.Translator.availability(options)) === 'unavailable') {
        status.textContent = 'La traduction de cette langue est indisponible sur cet appareil.';
        return;
      }
      translator = await waitForTranslation(window.Translator.create({
        ...options,
        signal: controller.signal,
        monitor(monitor) {
          monitor.addEventListener('downloadprogress', (event) => {
            status.textContent = 'Téléchargement du modèle de traduction : ' + Math.round(event.loaded * 100) + ' %.';
          });
        }
      }), 120000);
      status.textContent = 'Traduction en cours…';
      const titleText = await waitForTranslation(translator.translate(title, { signal: controller.signal }), 60000);
      const messageText = await waitForTranslation(translator.translate(message, { signal: controller.signal }), 60000);
      translatedTitle.textContent = 'Objet : ' + titleText;
      translatedMessage.textContent = messageText;
      result.hidden = false;
      hasTranslation = true;
      button.textContent = 'Masquer la traduction';
      status.textContent = 'Traduction automatique : vérifiez les détails importants avec le client.';
    } catch (error) {
      console.error('Traduction locale impossible :', error.name);
      status.textContent = error.name === 'NotAllowedError'
        ? 'Cliquez à nouveau sur « Traduire en français » pour autoriser la suite.'
        : error.name === 'NotSupportedError'
          ? 'La traduction locale est indisponible sur cet appareil ou pour cette langue.'
        : error.name === 'TimeoutError' || error.name === 'AbortError'
          ? 'La traduction prend trop de temps. Choisissez la langue si vous la connaissez, puis réessayez.'
        : 'La traduction locale a échoué. Vérifiez la connexion et l’espace disponible, puis réessayez.';
    } finally {
      controller.abort();
      if (detector) detector.destroy();
      if (translator) translator.destroy();
      button.disabled = false;
      language.disabled = false;
    }
  });
});
