document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile sidebar toggle
  const sidebar = document.getElementById('simhsSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const toggleBtn = document.getElementById('sidebarToggle');
  const closeBtn = document.getElementById('sidebarClose');

  function setSidebar(open) {
    if (!sidebar || !backdrop) return;
    sidebar.classList.toggle('open', open);
    backdrop.classList.toggle('open', open);
  }

  if (toggleBtn) toggleBtn.addEventListener('click', () => setSidebar(true));
  if (closeBtn) closeBtn.addEventListener('click', () => setSidebar(false));
  if (backdrop) backdrop.addEventListener('click', () => setSidebar(false));

  // 2. Client-side Bootstrap 5 form validation + confirm password check
  document.querySelectorAll('form.needs-validation').forEach(form => {
    form.addEventListener('submit', event => {
      const pass = form.querySelector('[data-match-source]');
      const confirm = form.querySelector('[data-match-target]');
      if (pass && confirm) {
        if (pass.value !== confirm.value) {
          confirm.setCustomValidity('Konfirmasi password tidak cocok.');
        } else {
          confirm.setCustomValidity('');
        }
      }
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  });

  // 3. Delete confirmation modal (replaces native confirm())
  const deleteModalEl = document.getElementById('confirmDeleteModal');
  if (deleteModalEl && window.bootstrap) {
    const deleteModal = new bootstrap.Modal(deleteModalEl);
    const msgEl = document.getElementById('confirmDeleteMsg');
    let pendingForm = null;

    document.querySelectorAll('[data-confirm-delete]').forEach(btn => {
      btn.addEventListener('click', event => {
        event.preventDefault();
        pendingForm = btn.closest('form');
        if (msgEl) msgEl.textContent = btn.getAttribute('data-confirm-delete') || 'Yakin ingin menghapus data ini?';
        deleteModal.show();
      });
    });

    const confirmBtn = document.getElementById('confirmDeleteBtn');
    if (confirmBtn) {
      confirmBtn.addEventListener('click', () => {
        if (pendingForm) pendingForm.submit();
      });
    }
  }

  // 4. Quick demo login autofill buttons
  document.querySelectorAll('[data-demo-user]').forEach(btn => {
    btn.addEventListener('click', () => {
      const u = document.getElementById('loginUsername');
      const p = document.getElementById('loginPassword');
      if (u && p) {
        u.value = btn.getAttribute('data-demo-user');
        p.value = btn.getAttribute('data-demo-pass');
        u.closest('form').submit();
      }
    });
  });

  // 5. Auto-dismiss flash alerts after 4.5s
  document.querySelectorAll('.alert-autodismiss').forEach(el => {
    setTimeout(() => {
      el.classList.add('fade');
      setTimeout(() => el.remove(), 350);
    }, 4500);
  });

  // 6. Live SKS counter on Mahasiswa KRS page
  const krsChecks = document.querySelectorAll('.krs-checkbox');
  const sksTotalEl = document.getElementById('krsTotalSks');
  if (krsChecks.length && sksTotalEl) {
    const updateSks = () => {
      let total = 0;
      krsChecks.forEach(cb => {
        if (cb.checked) total += parseInt(cb.dataset.sks || '0', 10);
      });
      sksTotalEl.textContent = total + ' / 24 SKS';
      sksTotalEl.classList.toggle('text-danger', total > 24);
    };
    krsChecks.forEach(cb => cb.addEventListener('change', updateSks));
    updateSks();
  }
});
