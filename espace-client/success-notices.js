document.querySelectorAll('.alert.ok[role="status"]:not(.login-notice)').forEach((notice) => {
  window.setTimeout(() => notice.remove(), 8000);
});
