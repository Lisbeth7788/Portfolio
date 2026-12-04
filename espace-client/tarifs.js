(() => {
  const notice = document.querySelector('.login-notice');
  if (notice) {
    notice.querySelector('button').addEventListener('click', () => notice.remove());
    window.setTimeout(() => notice.remove(), 8000);
  }

  const form = document.getElementById('composer');
  const total = document.getElementById('total');
  if (!form || !total) return;

  const format = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 });

  const update = () => {
    let sum = 0;
    form.querySelectorAll('input[type="radio"]:checked, input[type="checkbox"]:checked').forEach((input) => {
      sum += Number.parseFloat(input.dataset.price || '0') || 0;
    });
    total.textContent = format.format(sum);
  };

  form.addEventListener('change', update);
  update();
})();
