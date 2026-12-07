/**
 * auth.js — Register & login form handling
 */
'use strict';

/* ── Register ───────────────────────────────────────────────── */
function setupRegisterForm() {
  const form = document.getElementById('register-form');
  if (!form) return;
  const returnTo = getSafeReturnPath();
  const loginLink = document.querySelector('.auth-form-footer a');
  if (returnTo && loginLink) {
    loginLink.href = `login.html?return_to=${encodeURIComponent(returnTo)}`;
  }

  // Blur validation
  ['full_name','email','phone','password','confirm_password'].forEach(name => {
    form[name]?.addEventListener('blur', () => validateField(form[name], form));
  });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    let valid = true;
    ['full_name','email','phone','password','confirm_password'].forEach(name => {
      if (form[name] && !validateField(form[name], form)) valid = false;
    });
    if (!valid) return;

    const btn   = form.querySelector('.form-submit');
    const alert = document.getElementById('form-alert');
    const orig  = btn.textContent;
    btn.textContent = 'Creating account…';
    btn.disabled    = true;
    hideAlert(alert);

    try {
      const res  = await fetch('../backend/php/register.php', { method:'POST', body: new FormData(form) });
      const data = await res.json();
      if (data.success) {
        showAlert(alert, data.message, 'success');
        form.reset();
        setTimeout(() => { window.location.href = returnTo || data.redirect || '/index.html'; }, 1500);
      } else {
        showAlert(alert, data.message, 'error');
      }
    } catch {
      showAlert(alert, 'Server error. Please try again.', 'error');
    } finally {
      btn.textContent = orig;
      btn.disabled    = false;
    }
  });
}

/* ── Login ──────────────────────────────────────────────────── */
function setupLoginForm() {
  const form = document.getElementById('login-form');
  if (!form) return;
  const returnTo = getSafeReturnPath();
  const registerLink = document.querySelector('.auth-form-footer a');
  if (returnTo && registerLink) {
    registerLink.href = `register.html?return_to=${encodeURIComponent(returnTo)}`;
  }

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const alert = document.getElementById('form-alert');
    hideAlert(alert);

    const email    = form.email?.value.trim();
    const password = form.password?.value;
    if (!email || !password) {
      showAlert(alert, 'Please enter your email and password.', 'error'); return;
    }

    const btn  = form.querySelector('.form-submit');
    const orig = btn.textContent;
    btn.textContent = 'Signing in…';
    btn.disabled    = true;

    try {
      const res  = await fetch('../backend/php/login.php', { method:'POST', body: new FormData(form) });
      const data = await res.json();
      if (data.success) {
        showAlert(alert, data.message, 'success');
        setTimeout(() => { window.location.href = returnTo || data.redirect || '/index.html'; }, 1000);
      } else {
        showAlert(alert, data.message, 'error');
      }
    } catch {
      showAlert(alert, 'Server error. Please try again.', 'error');
    } finally {
      btn.textContent = orig;
      btn.disabled    = false;
    }
  });
}

function getSafeReturnPath() {
  const path = new URLSearchParams(window.location.search).get('return_to');
  if (!path || !path.startsWith('/')) return '';
  try {
    const url = new URL(path, window.location.origin);
    return url.origin === window.location.origin ? `${url.pathname}${url.search}${url.hash}` : '';
  } catch {
    return '';
  }
}

/* ── Field validators ───────────────────────────────────────── */
function validateField(el, form) {
  const name  = el.name;
  const value = el.value.trim();
  let   msg   = '';

  switch (name) {
    case 'full_name':
      if (!value)          msg = 'Full name is required.';
      else if (value.length < 2) msg = 'Name must be at least 2 characters.';
      break;
    case 'email':
      if (!value)          msg = 'Email is required.';
      else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) msg = 'Enter a valid email address.';
      break;
    case 'phone':
      if (!value)          msg = 'Phone number is required.';
      else if (!/^(\+254|0)[17]\d{8}$/.test(value)) msg = 'Enter a valid Kenyan number (e.g. 0712345678).';
      break;
    case 'password':
      if (!value)          msg = 'Password is required.';
      else if (value.length < 8) msg = 'Password must be at least 8 characters.';
      else if (!/[A-Z]/.test(value)) msg = 'Include at least one uppercase letter.';
      else if (!/\d/.test(value))    msg = 'Include at least one number.';
      break;
    case 'confirm_password':
      if (!value)          msg = 'Please confirm your password.';
      else if (form && value !== form.password?.value) msg = 'Passwords do not match.';
      break;
  }

  const errEl = document.getElementById(`err-${name.replace('_','-').replace('_','-')}`);
  if (errEl) { errEl.textContent = msg; errEl.classList.toggle('show', !!msg); }
  el.classList.toggle('error', !!msg);
  return !msg;
}

/* ── Alert helpers ──────────────────────────────────────────── */
function showAlert(el, msg, type) {
  if (!el) return;
  el.textContent = msg;
  el.className   = `alert alert-${type} show`;
}
function hideAlert(el) { if (el) el.className = 'alert'; }

/* ── Init ───────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  setupRegisterForm();
  setupLoginForm();
});
