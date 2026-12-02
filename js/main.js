// ============================================================
//  DEPÓSITO MANAGER — JavaScript Principal
// ============================================================

// ── TEMA CLARO / ESCURO (aplica antes de renderizar) ─────
(function initTheme() {
  const saved = localStorage.getItem('dm_theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
})();

function toggleTheme() {
  const current = document.documentElement.getAttribute('data-theme') || 'light';
  const next    = current === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme', next);
  localStorage.setItem('dm_theme', next);
  showToast(next === 'dark' ? '🌙 Tema escuro ativado' : '☀️ Tema claro ativado', 'info');
}

// ── RELÓGIO AO VIVO — Fuso Brasil (America/Sao_Paulo) ────
function startClock() {
  const el = document.getElementById('liveClock');
  if (!el) return;
  function tick() {
    el.textContent = new Date().toLocaleString('pt-BR', {
      timeZone: 'America/Sao_Paulo',
      day:      '2-digit', month:   '2-digit', year:   'numeric',
      hour:     '2-digit', minute:  '2-digit', second: '2-digit',
    });
  }
  tick();
  setInterval(tick, 1000);
}

// ── TOAST NOTIFICATIONS ──────────────────────────────────
function showToast(message, type = 'info') {
  let wrap = document.getElementById('toastWrap');
  if (!wrap) {
    wrap = document.createElement('div');
    wrap.id = 'toastWrap';
    wrap.className = 'toast-wrap';
    document.body.appendChild(wrap);
  }
  const icons = {
    success: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    error:   '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
    info:    '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
  };
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.innerHTML = (icons[type] || '') + `<span>${message}</span>`;
  wrap.appendChild(t);
  setTimeout(() => {
    t.style.opacity = '0'; t.style.transform = 'translateY(8px)'; t.style.transition = '.3s';
    setTimeout(() => t.remove(), 300);
  }, 3200);
}

// ── MODALS ───────────────────────────────────────────────
function openModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.add('open'); document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.remove('open'); document.body.style.overflow = ''; }
}
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
    document.body.style.overflow = '';
  }
});

// ── DOMContentLoaded ─────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  startClock();

  // Sidebar mobile
  const toggle  = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', e => {
      if (sidebar.classList.contains('open') &&
          !sidebar.contains(e.target) && e.target !== toggle) {
        sidebar.classList.remove('open');
      }
    });
  }

  // Auto-dismiss alerts
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(a => {
    setTimeout(() => {
      a.style.opacity = '0'; a.style.transition = '.4s';
      setTimeout(() => a.remove(), 400);
    }, parseInt(a.dataset.autoDismiss) || 4000);
  });

  // Stock bars
  document.querySelectorAll('.stock-bar-fill').forEach(bar => {
    const pct = parseFloat(bar.dataset.pct || 0);
    bar.style.width = Math.min(pct, 100) + '%';
    bar.style.background = pct < 25 ? '#ef4444' : pct < 60 ? '#f59e0b' : '#22c55e';
  });
});

// ── CONFIRM DELETE ───────────────────────────────────────
function confirmDelete(url, name) {
  if (confirm(`Tem certeza que deseja excluir "${name}"?\nEsta ação não pode ser desfeita.`)) {
    // Envia via POST com CSRF para evitar ações destrutivas por GET
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    const csrf = document.createElement('input');
    csrf.type  = 'hidden';
    csrf.name  = 'csrf_token';
    csrf.value = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const action = document.createElement('input');
    action.type  = 'hidden';
    action.name  = '_delete_confirm';
    action.value = '1';
    form.appendChild(csrf);
    form.appendChild(action);
    document.body.appendChild(form);
    form.submit();
  }
}

// ── FORMAT CURRENCY ──────────────────────────────────────
function formatBRL(v) {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v);
}

// ── CALCULATE TOTAL IN PURCHASE FORM ────────────────────
function calcTotal() {
  const qty   = parseFloat(document.getElementById('qty')?.value || 0);
  const price = parseFloat(document.getElementById('unit_price')?.value || 0);
  const total = document.getElementById('total_display');
  const input = document.getElementById('total_price');
  if (!isNaN(qty) && !isNaN(price)) {
    const v = qty * price;
    if (total) total.textContent = formatBRL(v);
    if (input) input.value = v.toFixed(2);
  }
}

// ── SEARCH TABLE ─────────────────────────────────────────
function searchTable(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;
  input.addEventListener('input', () => {
    const q = input.value.toLowerCase();
    table.querySelectorAll('tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}
