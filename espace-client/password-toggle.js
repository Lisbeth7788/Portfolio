const password = document.getElementById('login-password');
const passwordToggle = document.querySelector('.password-toggle');

passwordToggle.addEventListener('click', () => {
  const visible = password.type === 'password';
  password.type = visible ? 'text' : 'password';
  passwordToggle.setAttribute('aria-pressed', String(visible));
  passwordToggle.title = visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
});
passwordToggle.hidden = false;
