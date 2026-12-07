'use strict';

const ordersApi = '../backend/php/orders.php';

function confirmFrontend(message, onConfirm) {
  let overlay = document.getElementById('frontend-confirm-modal');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'frontend-confirm-modal';
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;display:none;align-items:center;justify-content:center;padding:1rem;';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.innerHTML = `
      <div style="background:#fff;border-radius:12px;padding:1.5rem;max-width:400px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,.2);">
        <p id="frontend-confirm-msg" style="margin-bottom:1.2rem;color:#1E293B;font-size:.95rem;"></p>
        <div style="display:flex;justify-content:flex-end;gap:.6rem;">
          <button id="frontend-confirm-cancel" style="padding:.5rem 1.1rem;border-radius:8px;border:1.5px solid #E2E8F0;background:#F1F5F9;cursor:pointer;font-size:.82rem;font-weight:600;">Cancel</button>
          <button id="frontend-confirm-ok" style="padding:.5rem 1.1rem;border-radius:8px;border:1.5px solid transparent;background:#DC2626;color:#fff;cursor:pointer;font-size:.82rem;font-weight:600;">Confirm</button>
        </div>
      </div>`;
    document.body.appendChild(overlay);
  }
  document.getElementById('frontend-confirm-msg').textContent = message;
  overlay.style.display = 'flex';
  setTimeout(() => document.getElementById('frontend-confirm-cancel')?.focus(), 50);

  const okBtn     = document.getElementById('frontend-confirm-ok');
  const cancelBtn = document.getElementById('frontend-confirm-cancel');

  function cleanup() {
    overlay.style.display = 'none';
    okBtn.replaceWith(okBtn.cloneNode(true));
    cancelBtn.replaceWith(cancelBtn.cloneNode(true));
  }

  document.getElementById('frontend-confirm-ok').addEventListener('click', () => { cleanup(); onConfirm(); }, { once: true });
  document.getElementById('frontend-confirm-cancel').addEventListener('click', cleanup, { once: true });
}

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('close-detail').addEventListener('click', () => {
    document.getElementById('order-detail').hidden = true;
  });
  document.getElementById('customer-logout').addEventListener('click', async () => {
    await fetch('../backend/php/logout.php', { method: 'POST', credentials: 'same-origin' });
    window.location.href = '../index.html';
  });
  loadOrders();
});

async function orderRequest(url, options = {}) {
  const response = await fetch(url, { credentials: 'same-origin', ...options });
  const data = await response.json();
  if (response.status === 401 && data.redirect) {
    window.location.href = `${data.redirect}?return_to=${encodeURIComponent('/frontend/orders.html')}`;
    return null;
  }
  return data;
}

async function loadOrders() {
  const container = document.getElementById('orders-list');
  try {
    const data = await orderRequest(`${ordersApi}?action=list`);
    if (!data) return;
    if (!data.success) throw new Error(data.message || 'Could not load orders.');
    if (!data.orders.length) {
      container.innerHTML = `<div class="cart-panel-body cart-empty-state"><div class="empty-icon">${siteIcon('package')}</div><h2>No orders yet</h2><p>Your placed orders will appear here.</p><a class="btn btn-primary" href="../catalog.html">Browse parts</a></div>`;
      return;
    }
    container.innerHTML = `
      <div class="cart-panel-header"><h2>Order history</h2></div>
      <div class="cart-panel-body" style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:620px;">
          <thead><tr><th style="text-align:left;padding:.7rem;">Reference</th><th style="text-align:left;padding:.7rem;">Placed</th><th style="text-align:left;padding:.7rem;">Order status</th><th style="text-align:left;padding:.7rem;">Payment</th><th style="text-align:right;padding:.7rem;">Total</th><th></th></tr></thead>
          <tbody>${data.orders.map(order => `
            <tr>
              <td style="padding:.7rem;font-weight:700;">${escapeHtml(order.order_ref)}</td>
              <td style="padding:.7rem;">${escapeHtml(new Date(order.created_at).toLocaleDateString())}</td>
              <td style="padding:.7rem;">${statusLabel(order.status)}</td>
              <td style="padding:.7rem;">${escapeHtml(order.payment_status)} · ${escapeHtml(order.payment_method.replaceAll('_', ' '))}</td>
              <td style="padding:.7rem;text-align:right;font-weight:700;">${formatKes(order.total)}</td>
              <td style="padding:.7rem;text-align:right;"><button class="btn btn-ghost btn-sm" data-order="${Number(order.order_id)}">Track</button></td>
            </tr>`).join('')}</tbody>
        </table>
      </div>`;
    container.querySelectorAll('[data-order]').forEach(button => {
      button.addEventListener('click', () => showOrder(Number(button.dataset.order)));
    });
  } catch (error) {
    showOrdersError(error.message);
  }
}

async function showOrder(id) {
  try {
    const data = await orderRequest(`${ordersApi}?action=get&id=${encodeURIComponent(id)}`);
    if (!data) return;
    if (!data.success) throw new Error(data.message || 'Could not load this order.');
    const order = data.order;
    document.getElementById('detail-title').textContent = `Order ${order.order_ref}`;
    document.getElementById('detail-body').innerHTML = `
      <p><strong>Status:</strong> ${statusLabel(order.status)} &nbsp; <strong>Payment:</strong> ${escapeHtml(order.payment_status)}</p>
      <p><strong>Tracking code:</strong> ${escapeHtml(order.tracking_code || 'Not assigned yet')}</p>
      <p><strong>Delivery:</strong> ${order.delivery_type === 'pickup' ? 'Store pickup' : escapeHtml([order.address, order.city, order.county].filter(Boolean).join(', '))}</p>
      <h3 style="margin:1rem 0 .5rem;">Items</h3>
      <ul>${order.items.map(item => `<li>${escapeHtml(item.product_name)} (SKU ${escapeHtml(item.sku)}) × ${Number(item.qty)} — ${formatKes(item.line_total)}</li>`).join('')}</ul>
      <h3 style="margin:1rem 0 .5rem;">Progress</h3>
      <ol>${order.history.map(event => `<li>${statusLabel(event.status)} — ${escapeHtml(event.note || '')} <small>${escapeHtml(new Date(event.created_at).toLocaleString())}</small></li>`).join('')}</ol>
      ${order.status === 'pending' && order.payment_status !== 'paid' ? `<button id="cancel-order" class="btn btn-danger btn-sm" style="margin-top:1rem;">Cancel pending order</button>` : ''}`;
    document.getElementById('order-detail').hidden = false;
    document.getElementById('order-detail').scrollIntoView({ behavior: 'smooth' });
    document.getElementById('cancel-order')?.addEventListener('click', () => cancelOrder(order.order_id));
  } catch (error) {
    showOrdersError(error.message);
  }
}

async function cancelOrder(id) {
  confirmFrontend('Cancel this pending order? Its stock will be returned to inventory.', async () => {
    const form = new FormData();
    form.append('action', 'cancel');
    form.append('id', String(id));
    try {
      const data = await orderRequest(ordersApi, { method: 'POST', body: form });
      if (!data) return;
      if (!data.success) throw new Error(data.message || 'Could not cancel this order.');
      await loadOrders();
      document.getElementById('order-detail').hidden = true;
    } catch (error) {
      showOrdersError(error.message);
    }
  });
}

function showOrdersError(message) {
  const alert = document.getElementById('orders-alert');
  alert.textContent = message;
  alert.className = 'alert alert-error show';
}

function statusLabel(status) {
  return String(status || '').replaceAll('_', ' ').replace(/\b\w/g, char => char.toUpperCase());
}

function formatKes(value) {
  return `KES ${Number(value || 0).toLocaleString('en-KE', { minimumFractionDigits: 2 })}`;
}

function escapeHtml(value) {
  const element = document.createElement('span');
  element.textContent = value ?? '';
  return element.innerHTML;
}
