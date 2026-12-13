document.addEventListener('DOMContentLoaded', () => {
  const backLinks = document.querySelectorAll('.back-link');
  let previousScrollY = window.scrollY;

  window.addEventListener('scroll', () => {
    const currentScrollY = window.scrollY;

    backLinks.forEach((link) => {
      if (currentScrollY <= 8 || currentScrollY < previousScrollY) {
        link.classList.remove('is-scroll-hidden');
      } else if (currentScrollY > previousScrollY) {
        link.classList.add('is-scroll-hidden');
      }
    });

    previousScrollY = currentScrollY;
  }, { passive: true });

  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (event) => {
      if (!window.confirm(el.dataset.confirm || 'Are you sure?')) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => {
      const dialog = document.getElementById(button.dataset.dialogOpen);
      if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
    });
  });

  document.querySelectorAll('[data-dialog-close]').forEach((button) => {
    button.addEventListener('click', () => {
      const dialog = button.closest('dialog');
      if (dialog && typeof dialog.close === 'function') dialog.close();
    });
  });

  document.querySelectorAll('[data-auto-refresh]').forEach((container) => {
    const interval = Number(container.dataset.autoRefresh);
    if (!Number.isFinite(interval) || interval < 1000) return;

    window.setInterval(() => {
      if (!document.hidden) window.location.reload();
    }, interval);
  });
});
