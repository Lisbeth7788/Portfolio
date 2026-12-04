const navigationLinks = [...document.querySelectorAll('.navigation a')];

const observedSections = [...document.querySelectorAll('main section[id]')];
const sectionObserver = new IntersectionObserver((entries) => {
  entries.forEach((entry) => {
    if (!entry.isIntersecting) return;

    navigationLinks.forEach((link) => {
      const isCurrent = link.getAttribute('href') === `#${entry.target.id}`;
      link.classList.toggle('active', isCurrent);
      if (isCurrent) {
        link.setAttribute('aria-current', 'location');
      } else {
        link.removeAttribute('aria-current');
      }
    });
  });
}, { rootMargin: '-35% 0px -55%', threshold: 0 });

observedSections.forEach((section) => sectionObserver.observe(section));

const revealItems = [...document.querySelectorAll('.reveal')];
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (reducedMotion || !('IntersectionObserver' in window)) {
  revealItems.forEach((item) => item.classList.add('is-visible'));
} else {
  const revealObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      observer.unobserve(entry.target);
    });
  }, { threshold: 0.12 });

  revealItems.forEach((item) => revealObserver.observe(item));
}

const copyButton = document.querySelector('[data-copy-email]');
const copyFeedback = document.querySelector('.copy-feedback');

copyButton?.addEventListener('click', async () => {
  const email = copyButton.dataset.copyEmail;

  try {
    await navigator.clipboard.writeText(email);
    copyFeedback.textContent = 'Adresse copiée dans le presse-papiers.';
    copyButton.querySelector('span').textContent = 'Adresse copiée';
  } catch {
    copyFeedback.textContent = `Copie impossible. Adresse : ${email}`;
  }
});

const contactForm = document.querySelector('#formulaire-contact');
const formFeedback = contactForm?.querySelector('.form-feedback');

contactForm?.addEventListener('submit', async (event) => {
  event.preventDefault();

  if (!contactForm.reportValidity()) {
    formFeedback.textContent = 'Merci de compléter les champs requis.';
    formFeedback.classList.add('error');
    return;
  }

  const button = contactForm.querySelector('button[type="submit"]');
  button.disabled = true;
  formFeedback.classList.remove('error');
  formFeedback.textContent = 'Envoi en cours…';
  try {
    const response = await fetch(contactForm.action, {
      method: 'POST',
      body: new FormData(contactForm),
      headers: { Accept: 'application/json' },
      credentials: 'omit'
    });
    const result = await response.json();
    if (!response.ok || result.ok !== true) {
      formFeedback.classList.add('error');
      formFeedback.textContent = result.message || 'L’envoi a échoué. Écrivez-nous directement par e-mail.';
      return;
    }
    contactForm.reset();
    formFeedback.textContent = result.message;
  } catch (error) {
    console.error('Erreur lors de l’envoi du formulaire de contact.', error);
    formFeedback.classList.add('error');
    formFeedback.textContent = 'L’envoi n’a pas pu être confirmé. Écrivez-nous directement par e-mail.';
  } finally {
    button.disabled = false;
  }
});

document.querySelector('#annee').textContent = new Date().getFullYear();

if (window.location.hash === '#formulaire-contact') {
  window.requestAnimationFrame(() => {
    window.requestAnimationFrame(() => {
      document.querySelector('#formulaire-contact')?.scrollIntoView({ block: 'start' });
    });
  });
}

const reviewsList = document.querySelector('#liste-avis');

if (reviewsList) {
  const reviewsStatus = document.querySelector('#avis-statut');
  const reviewsTitle = document.querySelector('#avis-publies-titre');
  fetch('https://flexible-olive-ostrich-40.hostingersite.com/espace-client/avis-publics.php', { credentials: 'omit' })
    .then((response) => {
      if (!response.ok) throw new Error('Avis indisponibles');
      return response.json();
    })
    .then(({ reviews }) => {
      if (!Array.isArray(reviews)) throw new Error('Réponse des avis invalide');
      if (!reviews.length) {
        reviewsStatus.textContent = 'Aucun avis publié depuis l’espace client pour le moment.';
        return;
      }
      reviewsTitle.hidden = false;
      reviewsStatus.textContent = '';
      reviewsList.replaceChildren(...reviews.map((review) => {
        const card = document.createElement('figure');
        card.className = 'review-card';
        const stars = document.createElement('div');
        stars.className = 'review-stars';
        stars.setAttribute('role', 'img');
        stars.setAttribute('aria-label', `Note ${review.rating} sur 5`);
        stars.textContent = '★'.repeat(review.rating) + '☆'.repeat(5 - review.rating);
        const quote = document.createElement('blockquote');
        quote.textContent = review.body;
        const author = document.createElement('figcaption');
        author.textContent = review.name;
        card.append(stars, quote, author);
        return card;
      }));
    })
    .catch((error) => {
      console.error('Impossible de charger les avis publiés.', error);
      reviewsStatus.textContent = 'Les avis publiés sont momentanément indisponibles.';
    });
}

const accountLink = document.querySelector('.navigation a[href$="espace-client/login.php"]');

if (accountLink && window.location.hostname.endsWith('hostingersite.com')) {
  fetch('/espace-client/statut.php', { credentials: 'same-origin', cache: 'no-store' })
    .then((response) => (response.ok ? response.json() : { connected: false }))
    .then((status) => {
      if (!status.connected) return;

      const reviewActions = document.querySelector('#avis-actions');
      if (reviewActions) {
        const reviewLink = document.createElement('a');
        reviewLink.className = 'button button-primary';
        reviewLink.href = '/espace-client/messages.php#avis';
        reviewLink.textContent = 'Donner mon avis';
        reviewActions.replaceChildren(reviewLink);
      }

      const spaceLink = accountLink.cloneNode();
      spaceLink.href = '/espace-client/index.php';
      spaceLink.textContent = status.mode === 'admin' ? 'Administration' : 'Mon espace';
      accountLink.before(spaceLink);

      if (status.mode !== 'admin') {
        document.querySelectorAll('a[href$="#tarifs"]').forEach((link) => {
          link.href = '/espace-client/tarifs.php';
        });
      }

      accountLink.textContent = 'Déconnexion';
      accountLink.href = '#';
      accountLink.addEventListener('click', async (event) => {
        event.preventDefault();
        const body = new URLSearchParams({ csrf: status.csrf });
        await fetch('/espace-client/logout.php', { method: 'POST', body, credentials: 'same-origin' }).catch(() => {});
        window.location.reload();
      });

      if (status.justConnected) {
        const notice = document.createElement('div');
        notice.className = 'login-notice';
        notice.setAttribute('role', 'status');
        const text = document.createElement('span');
        text.textContent = `Vous êtes connecté(e), ${status.name}.`;
        const close = document.createElement('button');
        close.type = 'button';
        close.textContent = 'Fermer';
        close.addEventListener('click', () => notice.remove());
        notice.append(text, close);
        document.body.prepend(notice);
        window.setTimeout(() => notice.remove(), 8000);
      }
    })
    .catch(() => {});
}
