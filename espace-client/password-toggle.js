const password = document.getElementById('login-password');
const passwordToggle = document.querySelector('.password-toggle');

function updatePasswordToggleLabel() {
  const labels = {
    fr: ['Afficher le mot de passe', 'Masquer le mot de passe'],
    en: ['Show password', 'Hide password'],
    es: ['Mostrar contraseña', 'Ocultar contraseña']
  };
  const language = document.documentElement.lang;
  const label = (labels[language] || labels.fr)[password.type === 'text' ? 1 : 0];
  passwordToggle.title = label;
  passwordToggle.setAttribute('aria-label', label);
}

passwordToggle.addEventListener('click', () => {
  const visible = password.type === 'password';
  password.type = visible ? 'text' : 'password';
  passwordToggle.setAttribute('aria-pressed', String(visible));
  updatePasswordToggleLabel();
});
document.addEventListener('ducdev-language-change', updatePasswordToggleLabel);
updatePasswordToggleLabel();
passwordToggle.hidden = false;
