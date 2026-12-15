document.querySelectorAll('[data-options-form]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    const card = form.closest('.project-card');
    const description = card.querySelector('[data-project-description]');
    const warning = form.querySelector('[data-unsaved-warning]');
    if (description && (description.hasAttribute('data-unsaved') || description.value !== description.defaultValue)
        && !window.confirm(warning.textContent)) {
      event.preventDefault();
    }
  });
});
