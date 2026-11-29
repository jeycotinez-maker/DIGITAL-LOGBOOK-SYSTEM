document.addEventListener('DOMContentLoaded', () => {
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
