(() => {
  const form = document.getElementById('composer');
  const total = document.getElementById('total');
  if (!form || !total) return;

  const format = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' });

  const update = () => {
    let sum = 0;
    let onRequest = false;
    form.querySelectorAll('input[type="radio"]:checked, input[type="checkbox"]:checked').forEach((input) => {
      if (input.dataset.price === '') {
        onRequest = true;
      } else {
        sum += Number(input.dataset.price);
      }
    });
    total.textContent = onRequest || sum <= 0 ? 'Sur devis' : format.format(sum);
  };

  form.addEventListener('change', update);
  update();
})();
