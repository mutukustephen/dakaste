'use strict';
document.addEventListener('DOMContentLoaded', () => {
  const hamburger = document.querySelector('.hamburger');
  const navRow    = document.getElementById('nav-links-row');
  if (hamburger && navRow) {
    hamburger.addEventListener('click', () => {
      hamburger.classList.toggle('open');
      navRow.classList.toggle('open');
      hamburger.setAttribute('aria-expanded', hamburger.classList.contains('open'));
    });
  }
  
  const path = window.location.pathname + window.location.search;
  document.querySelectorAll('.nav-links-row a').forEach(a => {
    if (a.getAttribute('href') && path.includes(a.getAttribute('href').replace('../',''))) {
      a.classList.add('active');
    }
  });
  Cart.updateBadge();
  Wishlist.updateBadge();
  loadDeliverySettings();
  
  (async () => {
    try {
      const isInFrontend = window.location.pathname.includes('/frontend/');
      const apiBase      = isInFrontend ? '../backend/php/' : 'backend/php/';
      const res  = await fetch(apiBase + 'login.php?action=check', { credentials: 'same-origin' });
      const data = await res.json();
      if (data.success) {
        window._customerLoggedIn = true;
        const accountBtn = document.getElementById('account-nav-btn')
          || [...document.querySelectorAll('.nav-action-btn')].find(a => a.textContent.trim().startsWith('Account'));
        if (accountBtn) {
          accountBtn.href = isInFrontend ? 'account.html' : 'frontend/account.html';
        }
      }
    } catch {}
  })();
});
function populateNavCategories(categories) {
  const isInFrontend = window.location.pathname.includes('/frontend/');
  const catalogHref = isInFrontend ? '../catalog.html' : 'catalog.html';
  document.querySelectorAll('.nav-links-row .container').forEach(container => {
    container.querySelectorAll('a[href*="?category="], a[href*="&category="]').forEach(link => link.remove());
    (Array.isArray(categories) ? categories : []).slice(0, 7).forEach(item => {
      if (!item.category) return;
      const link = document.createElement('a');
      link.href = `${catalogHref}?category=${encodeURIComponent(item.category)}`;
      link.textContent = item.category;
      container.appendChild(link);
    });
  });
}
function showToast(message, type = 'success', duration = 3200) {
  let toast = document.getElementById('toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'toast';
    document.body.appendChild(toast);
  }
  const iconName = { success: 'check-circle', error: 'x-circle', info: 'info' }[type] || 'check-circle';
  const icon = document.createElement('span');
  icon.innerHTML = siteIcon(iconName);
  const text = document.createElement('span');
  text.textContent = message;
  toast.replaceChildren(icon, text);
  toast.className = `show ${type}`;
  clearTimeout(toast._timer);
  toast._timer = setTimeout(() => toast.classList.remove('show'), duration);
}
function productNeedsConfirmation(product) {
  const description = String(product?.description || '');
  return Boolean(product?.is_estimate || product?.stock_is_estimate
    || /\bestimate\s+only\b/i.test(description)
    || /\b(?:estimated?|indicative|approximate)\s+(?:retail\s+)?prices?\b|\bprices?\s+(?:are|is|may be)\s+(?:estimated?|approximate|indicative)\b|\bprice\s+(?:to|for)\s+confirmation\b/i.test(description)
    || /\bplaceholder(?:\s+\w+){0,3}\s+stock\b|\bstock(?:\s+\w+){0,3}\s+placeholder\b|\bstock\s+quantities?\s+(?:are\s+)?placeholders?\b|\bplaceholder\s+quantities?\b|\b(?:estimated?|indicative)\s+stock\b/i.test(description));
}
const Cart = (() => {
  const KEY             = 'speedparts_cart_v2';
  let DELIVERY_FEE      = 500;
  let FREE_DELIVERY     = 10000;
  function load()        { return JSON.parse(localStorage.getItem(KEY) || '[]'); }
  function save(items)   { localStorage.setItem(KEY, JSON.stringify(items)); updateBadge(); }
  function addItem(product, quantity = 1) {
    const stock = Number.parseInt(product.stock_qty, 10);
    if (productNeedsConfirmation(product) || !Number.isFinite(stock) || stock < 1) {
      showToast('Price or availability needs confirmation before this item can be added.', 'info');
      return;
    }
    const items    = load();
    const existing = items.find(i => i.product_id === product.product_id);
    const currentQty = existing ? Number(existing.qty) || 0 : 0;
    const requestedQty = Math.max(1, Number.parseInt(quantity, 10) || 1);
    const nextQty = Math.min(stock, 99, currentQty + requestedQty);
    if (nextQty <= currentQty) {
      showToast(`Only ${stock} unit${stock === 1 ? '' : 's'} available.`, 'info');
      return;
    }
    if (existing) {
      existing.qty = nextQty;
    } else {
      items.push({ ...product, qty: nextQty });
    }
    save(items);
    showToast(`"${product.name.substring(0,40)}" added to cart`);
  }
  function removeItem(productId) {
    save(load().filter(i => i.product_id !== productId));
  }
  function updateQty(productId, qty) {
    const items = load();
    const item  = items.find(i => i.product_id === productId);
    if (!item) return;
    if (qty < 1) { removeItem(productId); return; }
    const stock = Number.parseInt(item.stock_qty, 10);
    item.qty = Math.min(qty, 99, Number.isFinite(stock) && stock > 0 ? stock : 99);
    save(items);
  }
  function getItems()    { return load(); }
  function getCount()    { return load().reduce((s, i) => s + i.qty, 0); }
  function getSubtotal() { return load().reduce((s, i) => s + parseFloat(i.display_price || 0) * i.qty, 0); }
  function getDelivery(subtotal) { return (subtotal >= FREE_DELIVERY) ? 0 : DELIVERY_FEE; }
  function getTotal()    { const sub = getSubtotal(); return sub + getDelivery(sub); }
  function clear()       { localStorage.removeItem(KEY); updateBadge(); }
  function updateStoredItem(freshProduct) {
    const items = load();
    const item = items.find(i => i.product_id === freshProduct.product_id);
    if (!item) return;
    const qty = item.qty;
    Object.assign(item, freshProduct, { qty });
    const stock = Number.parseInt(freshProduct.stock_qty, 10);
    if (Number.isFinite(stock) && stock > 0) {
      item.qty = Math.min(qty, stock, 99);
    }
    save(items);
  }
  function updateBadge() {
    const count  = getCount();
    document.querySelectorAll('#cart-count').forEach(el => {
      el.textContent    = count;
      el.style.display  = count > 0 ? 'inline-flex' : 'none';
    });
  }
  return {
    addItem, removeItem, updateQty, updateStoredItem, getItems, getCount, getSubtotal, getDelivery, getTotal, clear, updateBadge,
    get DELIVERY_FEE()  { return DELIVERY_FEE; },
    set DELIVERY_FEE(v) { DELIVERY_FEE = v; },
    get FREE_DELIVERY()  { return FREE_DELIVERY; },
    set FREE_DELIVERY(v) { FREE_DELIVERY = v; },
  };
})();
const Wishlist = (() => {
  const KEY = 'speedparts_wishlist_v1';
  function load()      { try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch { return []; } }
  function save(items) { localStorage.setItem(KEY, JSON.stringify(items)); updateBadge(); }
  function addItem(product)   { const items = load(); if (!items.find(i => i.product_id === product.product_id)) { items.push({...product}); save(items); } }
  function removeItem(id)     { save(load().filter(i => i.product_id !== id)); }
  function getItems()         { return load(); }
  function getCount()         { return load().length; }
  function hasItem(id)        { return !!load().find(i => i.product_id === id); }
  function clear()            { localStorage.removeItem(KEY); updateBadge(); }
  function updateBadge() {
    const count = getCount();
    document.querySelectorAll('#wishlist-count').forEach(el => { el.textContent = count; el.style.display = count > 0 ? 'inline-flex' : 'none'; });
  }
  return { addItem, removeItem, getItems, getCount, hasItem, clear, updateBadge };
})();
async function loadDeliverySettings() {
  try {
    
    const isInFrontend = window.location.pathname.includes('/frontend/');
    const apiBase = isInFrontend ? '../backend/php/' : 'backend/php/';
    const res  = await fetch(apiBase + 'products.php?action=settings');
    const data = await res.json();
    if (data.success) {
      populateNavCategories(data.categories);
      if (data.delivery_fee >= 0)             Cart.DELIVERY_FEE  = data.delivery_fee;
      if (data.free_delivery_threshold >= 0)  Cart.FREE_DELIVERY = data.free_delivery_threshold;
      
      const topbarSpans = document.querySelectorAll('.topbar-inner span');
      topbarSpans.forEach(span => {
        if (span.textContent.includes('Free delivery') || span.textContent.includes('free delivery')) {
          const threshold = data.free_delivery_threshold;
          const formatted = 'KES ' + threshold.toLocaleString('en-KE');
          
          span.innerHTML = span.innerHTML.replace(
            /KES\s+[\d,]+/,
            formatted
          );
        }
      });
    }
  } catch (e) {
    
  }
}
function formatKES(n) {
  return 'KES ' + parseFloat(n).toLocaleString('en-KE', { minimumFractionDigits: 2 });
}
function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = str ?? '';
  return d.innerHTML;
}
function productImageNote(imageUrl) {
  return typeof imageUrl === 'string' && imageUrl.startsWith('frontend/images/auto_parts_dataset/')
    ? '<span class="product-image-note">Representative product photo - exact item may vary</span>'
    : '';
}
function starsHtml(rating = 4.5) {
  const full  = Math.floor(rating);
  const half  = rating % 1 >= 0.5 ? 1 : 0;
  const empty = 5 - full - half;
  return siteIcon('star', 'filled').repeat(full)
    + (half ? siteIcon('star-half') : '')
    + siteIcon('star').repeat(empty);
}
