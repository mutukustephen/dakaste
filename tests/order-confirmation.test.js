'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const elements = new Map();
const payload = {
  ref: 'SPK-TEST',
  delivery: { method: 'pickup', name: 'Checkout Test' },
  payment: { method: 'cash_on_delivery' },
  confirmSubtotal: 100,
  confirmDelivery: 0,
  confirmTotal: 100,
  confirmDiscount: 0,
  confirmItems: [
    { image_url: 'frontend/images/placeholder.svg', name: 'No photo part', qty: 1, display_price: 50 },
    { image_url: 'frontend/images/test-part.jpg', name: 'Part with photo', qty: 1, display_price: 50 },
  ],
};

const document = {
  addEventListener(event, handler) {
    if (event === 'DOMContentLoaded') this.ready = handler;
  },
  getElementById(id) {
    if (!elements.has(id)) elements.set(id, { textContent: '', innerHTML: '', hidden: true });
    return elements.get(id);
  },
};

const context = vm.createContext({
  document,
  sessionStorage: {
    getItem() { return JSON.stringify(payload); },
    removeItem() {},
  },
  window: { location: { href: '' } },
});

vm.runInContext(fs.readFileSync('frontend/js/order-confirmation.js', 'utf8'), context);
document.ready();

const renderedItems = elements.get('conf-items').innerHTML;
assert.match(renderedItems, /Part with photo/);
assert.match(renderedItems, /src="\/frontend\/images\/test-part\.jpg"/);
assert.match(renderedItems, /class="conf-item no-image"/);
const noImageItem = renderedItems.split('</div>')[0];
assert.doesNotMatch(noImageItem, /placeholder\.svg|<img/);
console.log('Order confirmation: real image thumbnails render and the coming-soon placeholder is omitted.');
