/* ============================================================
   FILE: project/assets/js/script.js
   KostKu-Management — JavaScript Utama
   ============================================================ */

'use strict';

/* ── SIDEBAR TOGGLE (Mobile) ──────────────────────────── */
(function () {
  const toggle   = document.querySelector('.menu-toggle');
  const sidebar  = document.querySelector('.sidebar');
  const overlay  = document.getElementById('sidebar-overlay');

  if (toggle && sidebar) {
    toggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      if (overlay) overlay.classList.toggle('active');
    });
  }
  if (overlay) {
    overlay.addEventListener('click', () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('active');
    });
  }
})();

/* ── NAVBAR MOBILE TOGGLE (Guest) ────────────────────── */
(function () {
  const btn = document.querySelector('.navbar-toggle');
  const nav = document.querySelector('.mobile-nav');
  if (btn && nav) {
    btn.addEventListener('click', () => nav.classList.toggle('open'));
  }
})();

/* ── MODAL HELPERS ────────────────────────────────────── */
function openModal(id) {
  const overlay = document.getElementById(id);
  if (overlay) {
    overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  }
}
function closeModal(id) {
  const overlay = document.getElementById(id);
  if (overlay) {
    overlay.classList.remove('active');
    document.body.style.overflow = '';
  }
}

// Close modal when clicking overlay background
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => {
    if (e.target === overlay) closeModal(overlay.id);
  });
});

// Close on ESC key
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.active').forEach(m => closeModal(m.id));
  }
});

/* ── AUTO-DISMISS ALERTS ──────────────────────────────── */
(function () {
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(alert => {
    const delay = parseInt(alert.dataset.autoDismiss) || 4000;
    setTimeout(() => {
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-8px)';
      alert.style.transition = 'opacity .4s, transform .4s';
      setTimeout(() => alert.remove(), 400);
    }, delay);
  });
})();

/* ── CONFIRM DELETE ───────────────────────────────────── */
function confirmDelete(msg) {
  return confirm(msg || 'Apakah Anda yakin ingin menghapus data ini?');
}

/* ── FORM VALIDATION ──────────────────────────────────── */
function validateForm(formEl) {
  let valid = true;
  formEl.querySelectorAll('[required]').forEach(field => {
    field.style.borderColor = '';
    if (!field.value.trim()) {
      field.style.borderColor = 'var(--danger)';
      valid = false;
    }
  });
  return valid;
}

// Attach to all forms with data-validate
document.querySelectorAll('form[data-validate]').forEach(form => {
  form.addEventListener('submit', function (e) {
    if (!validateForm(this)) {
      e.preventDefault();
      showToast('Mohon lengkapi semua field yang wajib diisi.', 'danger');
    }
  });
});

/* ── TOAST NOTIFICATION ───────────────────────────────── */
function showToast(message, type = 'info', duration = 3500) {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = 'position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;display:flex;flex-direction:column;gap:.5rem;';
    document.body.appendChild(container);
  }

  const colors = { success: 'var(--success)', danger: 'var(--danger)', warning: 'var(--warning)', info: 'var(--primary)' };
  const icons  = { success: '✓', danger: '✕', warning: '⚠', info: 'ℹ' };

  const toast = document.createElement('div');
  toast.style.cssText = `background:var(--surface);border-left:4px solid ${colors[type] || colors.info};
    border-radius:8px;padding:.75rem 1rem;box-shadow:0 4px 20px rgba(0,0,0,.15);
    display:flex;align-items:center;gap:.6rem;font-size:.88rem;font-weight:600;
    color:var(--text);min-width:240px;max-width:320px;
    transform:translateX(100%);transition:transform .3s ease;`;
  toast.innerHTML = `<span style="color:${colors[type]};font-size:1rem">${icons[type]||icons.info}</span>${message}`;
  container.appendChild(toast);

  requestAnimationFrame(() => { toast.style.transform = 'translateX(0)'; });
  setTimeout(() => {
    toast.style.transform = 'translateX(120%)';
    setTimeout(() => toast.remove(), 300);
  }, duration);
}

/* ── SEARCH / FILTER TABLE ────────────────────────────── */
(function () {
  const inputs = document.querySelectorAll('[data-table-search]');
  inputs.forEach(input => {
    const targetId = input.dataset.tableSearch;
    const table    = document.getElementById(targetId);
    if (!table) return;
    input.addEventListener('input', function () {
      const q = this.value.toLowerCase().trim();
      table.querySelectorAll('tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  });
})();

/* ── PRINT HELPER ─────────────────────────────────────── */
function printArea(id) {
  const el = document.getElementById(id);
  if (!el) return;
  const orig = document.body.innerHTML;
  document.body.innerHTML = el.innerHTML;
  window.print();
  document.body.innerHTML = orig;
  location.reload();
}

/* ── DUE DATE COUNTDOWN ───────────────────────────────── */
(function () {
  document.querySelectorAll('[data-due-date]').forEach(el => {
    const due  = new Date(el.dataset.dueDate);
    const now  = new Date();
    const diff = Math.ceil((due - now) / (1000 * 60 * 60 * 24));
    if (isNaN(diff)) return;
    if (diff < 0)       el.textContent += ` (${Math.abs(diff)} hari menunggak)`;
    else if (diff <= 3) el.textContent += ` (H-${diff})`;
    else                el.textContent += ` (${diff} hari lagi)`;
  });
})();


/* ── ACTIVE NAV LINK HIGHLIGHT ────────────────────────── */
(function () {
  const path = window.location.pathname;
  document.querySelectorAll('.sidebar-nav a, .navbar-links a').forEach(a => {
    if (a.getAttribute('href') && path.endsWith(a.getAttribute('href').replace(/^.*\//, ''))) {
      a.classList.add('active');
    }
  });
})();

/* ── SIDEBAR OVERLAY ELEMENT ─────────────────────────── */
(function () {
  if (!document.getElementById('sidebar-overlay') && document.querySelector('.sidebar')) {
    const ov = document.createElement('div');
    ov.id = 'sidebar-overlay';
    ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:199;display:none;transition:opacity .25s;';
    ov.addEventListener('click', () => {
      document.querySelector('.sidebar').classList.remove('open');
      ov.classList.remove('active');
    });
    // show/hide via class
    const observer = new MutationObserver(() => {
      ov.style.display = document.querySelector('.sidebar.open') ? 'block' : 'none';
    });
    const sb = document.querySelector('.sidebar');
    if (sb) observer.observe(sb, { attributes: true, attributeFilter: ['class'] });
    document.body.appendChild(ov);
  }
})();
