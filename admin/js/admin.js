'use strict';

const API_BASE = '/backend/php/';

async function adminGuard() {
  try {
    const res  = await fetch(API_BASE + 'admin_auth.php?action=check');
    const data = await res.json();
    if (!data.success) {
      window.location.href = '/admin/index.html';
      return null;
    }
    window._adminRole = data.role;

    const nameEl = document.getElementById('sidebar-admin-name');
    const roleEl = document.getElementById('sidebar-admin-role');
    if (nameEl) nameEl.textContent = data.name;
    if (roleEl) roleEl.textContent = data.role === 'superadmin' ? 'Super Admin' : 'Admin';

    const av = document.getElementById('sidebar-avatar');
    if (av) av.textContent = data.name.charAt(0).toUpperCase();

    applySuperadminVisibility();

    return data;
  } catch {
    window.location.href = '/admin/index.html';
    return null;
  }
}

function isSuperAdmin() {
  return window._adminRole === 'superadmin';
}

function applySuperadminVisibility() {
  document.querySelectorAll('[data-superadmin-only]').forEach(el => {
    el.style.display = isSuperAdmin() ? '' : 'none';
  });
}

async function adminLogout() {
  await apiFetch('admin_auth.php?action=logout', 'POST');
  window.location.href = '/admin/index.html';
}

function setSidebarActive() {
  const page = window.location.pathname.split('/').pop();
  document.querySelectorAll('.sidebar-nav a').forEach(a => {
    const href = a.getAttribute('href')?.split('/').pop();
    const isActive = href === page;
    a.classList.toggle('active', isActive);
    if (isActive) {
      a.setAttribute('aria-current', 'page');
    } else {
      a.removeAttribute('aria-current');
    }
  });
}

async function apiFetch(endpoint, method = 'GET', body = null) {
  const opts = { method, credentials: 'same-origin' };
  if (body) {
    if (body instanceof FormData) {
      opts.body = body;
    } else {
      opts.body = new URLSearchParams(body);
      opts.headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
    }
  }
  const res  = await fetch(API_BASE + endpoint, opts);
  const data = await res.json();
  if (data.redirect) { window.location.href = data.redirect; return null; }
  return data;
}

function toast(message, type = 'success', duration = 3200) {
  let el = document.getElementById('toast');
  if (!el) { el = document.createElement('div'); el.id = 'toast'; document.body.appendChild(el); }
  const iconName = { success: 'check-circle', error: 'x-circle', info: 'info' }[type] || 'check-circle';
  const icon = document.createElement('span');
  icon.innerHTML = siteIcon(iconName);
  const text = document.createElement('span');
  text.textContent = message;
  el.replaceChildren(icon, text);
  el.className = `show ${type}`;
  clearTimeout(el._t);
  el._t = setTimeout(() => el.classList.remove('show'), duration);
}

function openModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;
  modal.classList.add('open');
  document.body.style.overflow = 'hidden';
  const firstFocusable = modal.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
  firstFocusable?.focus();
}

function closeModal(id) {
  document.getElementById(id)?.classList.remove('open');
  document.body.style.overflow = '';
}

document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
    document.body.style.overflow = '';
  }
});

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => {
      m.classList.remove('open');
      document.body.style.overflow = '';
    });
  }
});

function confirmAction(message, onConfirm) {
  let overlay = document.getElementById('admin-confirm-modal');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'admin-confirm-modal';
    overlay.className = 'modal-overlay';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'admin-confirm-title');
    overlay.innerHTML = `
      <div class="modal">
        <div class="modal-header">
          <span class="modal-title" id="admin-confirm-title">Confirm action</span>
        </div>
        <div class="modal-body" id="admin-confirm-message" style="font-size:.9rem;"></div>
        <div class="modal-footer">
          <button class="btn btn-ghost" id="admin-confirm-cancel">Cancel</button>
          <button class="btn btn-danger" id="admin-confirm-ok">Confirm</button>
        </div>
      </div>`;
    document.body.appendChild(overlay);
  }

  document.getElementById('admin-confirm-message').textContent = message;
  overlay.classList.add('open');
  document.body.style.overflow = 'hidden';
  setTimeout(() => document.getElementById('admin-confirm-cancel')?.focus(), 50);

  const okBtn     = document.getElementById('admin-confirm-ok');
  const cancelBtn = document.getElementById('admin-confirm-cancel');

  function cleanup() {
    overlay.classList.remove('open');
    document.body.style.overflow = '';
    okBtn.replaceWith(okBtn.cloneNode(true));
    cancelBtn.replaceWith(cancelBtn.cloneNode(true));
  }

  document.getElementById('admin-confirm-ok').addEventListener('click', () => { cleanup(); onConfirm(); }, { once: true });
  document.getElementById('admin-confirm-cancel').addEventListener('click', cleanup, { once: true });
}

function fmtKES(n) {
  return 'KES ' + parseFloat(n || 0).toLocaleString('en-KE', { minimumFractionDigits: 2 });
}
function fmtDate(d) {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('en-KE', { day:'2-digit', month:'short', year:'numeric' });
}
function fmtDateTime(d) {
  if (!d) return '—';
  return new Date(d).toLocaleString('en-KE', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' });
}
function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = str ?? '';
  return d.innerHTML;
}
function roleBadge(role) {
  const map = { admin:'badge-brand', superadmin:'badge-purple', customer:'badge-grey' };
  return `<span class="badge ${map[role]||'badge-grey'}">${escHtml(role)}</span>`;
}
function orderStatusBadge(status) {
  const map = {
    pending:    ['badge-grey',    'dot-grey',   'clock'],
    confirmed:  ['badge-info',    'dot-blue',   'check-circle'],
    processing: ['badge-warning', 'dot-orange', 'settings'],
    dispatched: ['badge-purple',  'dot-purple', 'truck'],
    delivered:  ['badge-success', 'dot-green',  'package'],
    cancelled:  ['badge-danger',  'dot-red',    'x-circle'],
  };
  const [cls,,iconName] = map[status] || ['badge-grey','dot-grey','info'];
  return `<span class="badge ${cls}">${siteIcon(iconName)} ${escHtml(status)}</span>`;
}
function stockBadge(qty) {
  if (qty === 0)  return `<span class="badge badge-danger">Out of Stock</span>`;
  if (qty <= 15)  return `<span class="badge badge-warning">Low: ${qty}</span>`;
  return `<span class="badge badge-success">${qty} units</span>`;
}

function renderPagination(containerId, currentPage, totalPages, onPageClick) {
  const el = document.getElementById(containerId);
  if (!el) return;
  if (totalPages <= 1) { el.innerHTML = ''; return; }

  let html = `<button class="page-btn" ${currentPage===1?'disabled':''} onclick="(${onPageClick})(${currentPage-1})">&#8249;</button>`;
  for (let i = 1; i <= totalPages; i++) {
    if (i===1||i===totalPages||Math.abs(i-currentPage)<=1) {
      html += `<button class="page-btn ${i===currentPage?'active':''}" onclick="(${onPageClick})(${i})">${i}</button>`;
    } else if (Math.abs(i-currentPage)===2) {
      html += `<span style="padding:0 .2rem;color:var(--text-muted)">&#8230;</span>`;
    }
  }
  html += `<button class="page-btn" ${currentPage===totalPages?'disabled':''} onclick="(${onPageClick})(${currentPage+1})">&#8250;</button>`;
  el.innerHTML = html;
}

document.addEventListener('DOMContentLoaded', () => {
  setSidebarActive();

  document.getElementById('logout-btn')?.addEventListener('click', e => {
    e.preventDefault();
    confirmAction('Sign out of the admin panel?', adminLogout);
  });
});
