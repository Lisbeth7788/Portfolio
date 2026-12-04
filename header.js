const menuButton = document.querySelector('.menu-toggle');
const headerNavigation = document.querySelector('.navigation');

function closeMenu() {
  menuButton.setAttribute('aria-expanded', 'false');
  headerNavigation.classList.remove('is-open');
  document.body.classList.remove('menu-open');
}

menuButton.addEventListener('click', () => {
  const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
  menuButton.setAttribute('aria-expanded', String(!isOpen));
  headerNavigation.classList.toggle('is-open', !isOpen);
  document.body.classList.toggle('menu-open', !isOpen);
});

headerNavigation.addEventListener('click', (event) => {
  if (event.target.closest('a')) closeMenu();
});

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') {
    closeMenu();
    menuButton.focus();
  }
});

window.matchMedia('(min-width: 1051px)').addEventListener('change', (event) => {
  if (event.matches) closeMenu();
});

function showAuthNotice(type, name = '') {
  const messages = {
    connected: ['Connexion réussie', name ? `Bienvenue, ${name} !` : 'Bienvenue !'],
    disconnected: ['Déconnexion réussie', 'À bientôt !'],
    error: ['Déconnexion impossible', 'Veuillez réessayer.']
  };
  if (!Object.prototype.hasOwnProperty.call(messages, type)) {
    throw new Error('Type de notification de connexion invalide.');
  }
  document.querySelector('.auth-notice')?.remove();
  const notice = document.createElement('div');
  notice.className = `auth-notice${type === 'error' ? ' auth-notice--error' : ''}`;
  notice.setAttribute('role', type === 'error' ? 'alert' : 'status');
  const icon = document.createElement('span');
  icon.className = 'auth-notice__icon';
  icon.setAttribute('aria-hidden', 'true');
  icon.textContent = type === 'error' ? '!' : '✓';
  const content = document.createElement('div');
  content.className = 'auth-notice__content';
  const title = document.createElement('strong');
  title.textContent = messages[type][0];
  const message = document.createElement('span');
  message.textContent = messages[type][1];
  content.append(title, message);
  const close = document.createElement('button');
  close.className = 'auth-notice__close';
  close.type = 'button';
  close.setAttribute('aria-label', 'Fermer la notification');
  close.textContent = '×';
  close.addEventListener('click', () => notice.remove());
  notice.append(icon, content, close);
  document.body.prepend(notice);
  window.setTimeout(() => notice.remove(), 8000);
}

const pendingAuthNotice = document.querySelector('[data-auth-notice]');
if (pendingAuthNotice) {
  showAuthNotice('connected', pendingAuthNotice.dataset.authName);
  pendingAuthNotice.remove();
}

const currentUrl = new URL(window.location.href);
if (currentUrl.searchParams.get('deconnexion') === '1') {
  currentUrl.searchParams.delete('deconnexion');
  history.replaceState(history.state, '', currentUrl.href);
  showAuthNotice('disconnected');
}
