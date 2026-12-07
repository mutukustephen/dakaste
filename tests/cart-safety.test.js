'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const storage = new Map();
const cartBadge = { textContent: '', style: {} };
const wishlistBadge = { textContent: '', style: {} };
const toast = { replaceChildren() {}, classList: { remove() {} } };
const document = {
  addEventListener() {},
  createElement() { return { innerHTML: '', textContent: '' }; },
  getElementById(id) { return id === 'toast' ? toast : null; },
  querySelectorAll(selector) {
    if (selector === '#cart-count') return [cartBadge];
    if (selector === '#wishlist-count') return [wishlistBadge];
    return [];
  },
  body: { appendChild() {} },
};

const context = vm.createContext({
  document,
  localStorage: {
    getItem(key) { return storage.get(key) ?? null; },
    setItem(key, value) { storage.set(key, value); },
    removeItem(key) { storage.delete(key); },
  },
  siteIcon() { return ''; },
  setTimeout() { return 1; },
  clearTimeout() {},
});
vm.runInContext(fs.readFileSync('frontend/js/main.js', 'utf8'), context);

const result = vm.runInContext(`(() => {
  const product = { product_id: 7, name: 'Test part', display_price: 20, stock_qty: 3 };
  Cart.addItem(product, 5);
  Cart.addItem(product, 1);
  Wishlist.addItem(product);
  Cart.updateBadge();
  Wishlist.updateBadge();
  const estimate = { product_id: 8, name: 'Estimate', display_price: 20, stock_qty: 5, is_estimate: true };
  Cart.addItem(estimate);
  const describedEstimate = { product_id: 9, name: 'Dataset estimate', display_price: 20, stock_qty: 5,
    description: 'ESTIMATE ONLY: Stock quantities are placeholders, not confirmed physical inventory.' };
  Cart.addItem(describedEstimate);
  return { qty: Cart.getItems()[0].qty, count: Cart.getCount(), products: Cart.getItems().length,
    blockedByDescription: productNeedsConfirmation(describedEstimate) };
})()`, context);

assert.deepEqual(JSON.parse(JSON.stringify(result)), {
  qty: 3, count: 3, products: 1, blockedByDescription: true,
});
assert.equal(cartBadge.textContent, 3);
assert.equal(wishlistBadge.textContent, 1);
assert.equal(cartBadge.style.display, 'inline-flex');
assert.equal(wishlistBadge.style.display, 'inline-flex');
console.log('Cart safety: stock cap, estimate block, and separate badges passed.');
