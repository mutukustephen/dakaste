'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const elements = new Map();
function element(id = '') {
  return {
    id,
    value: '',
    textContent: '',
    innerHTML: '',
    disabled: false,
    style: {},
    children: [],
    classList: {
      add() {},
      remove() {},
      toggle() {},
    },
    addEventListener(type, handler) {
      this.handlers ||= {};
      this.handlers[type] = handler;
    },
    click() {
      this.handlers?.click?.();
    },
    replaceChildren(...children) {
      this.children = children;
    },
    querySelectorAll() {
      return this.children;
    },
  };
}

const document = {
  addEventListener() {},
  createElement() { return element(); },
  getElementById(id) {
    if (!elements.has(id)) elements.set(id, element(id));
    return elements.get(id);
  },
};

const toastMessages = [];
let externalRequests = 0;
const context = vm.createContext({
  document,
  window: {},
  navigator: {},
  fetch: async () => {
    externalRequests += 1;
    throw new Error('Location must stay local');
  },
  Cart: {
    FREE_DELIVERY: 10000,
    getSubtotal: () => 100,
  },
  formatKES: value => `KES ${value}`,
  showToast: message => toastMessages.push(message),
  siteIcon: () => '',
});
vm.runInContext(fs.readFileSync('frontend/js/cart-page.js', 'utf8'), context);

vm.runInContext(`autofillCustomerDetails({
  name: 'Amina Wanjiku Mutua',
  email: 'amina@example.test',
  phone: '0712345678'
})`, context);
assert.equal(elements.get('del-first-name').value, 'Amina');
assert.equal(elements.get('del-last-name').value, 'Wanjiku Mutua');
assert.equal(elements.get('del-phone').value, '0712345678');
assert.equal(elements.get('del-email').value, 'amina@example.test');
assert.equal(elements.get('pickup-name').value, 'Amina Wanjiku Mutua');
assert.equal(elements.get('pickup-phone').value, '0712345678');
assert.equal(elements.get('pickup-email').value, 'amina@example.test');
elements.get('del-first-name').value = 'Custom';
vm.runInContext(`autofillCustomerDetails({ name: 'Different Name', phone: '0700000000' })`, context);
assert.equal(elements.get('del-first-name').value, 'Custom');

vm.runInContext(`selectTownByName('Nairobi')`, context);
const landmarkButtons = elements.get('landmark-chips-list').children;
assert.ok(landmarkButtons.some(button => button.textContent === 'Junction Mall'));
landmarkButtons.find(button => button.textContent === 'Junction Mall').click();
assert.equal(elements.get('del-landmark').value, 'Near Junction Mall');

document.getElementById('del-address').value = '';
elements.get('del-landmark').value = '';
(async () => {
  await vm.runInContext(`applyUserLocation({
    coords: { latitude: -1.2921, longitude: 36.8219 }
  })`, context);

  assert.equal(elements.get('del-city').value, 'Nairobi');
  assert.equal(elements.get('del-county').value, 'Nairobi');
  assert.equal(elements.get('del-address').value, '');
  assert.equal(elements.get('del-landmark').value, '');
  assert.equal(elements.get('del-lat').value, -1.2921);
  assert.equal(elements.get('del-lng').value, 36.8219);
  assert.equal(elements.get('landmark-chips-list').children[0].textContent, 'Junction Mall');
  elements.get('landmark-chips-list').children[0].click();
  assert.equal(elements.get('del-landmark').value, 'Near Junction Mall');
  assert.equal(externalRequests, 0);
  assert.ok(toastMessages.some(message => message.includes('Nearest delivery town: Nairobi')));
  console.log('Checkout delivery: account autofill, town landmarks, and private GPS town selection passed.');
})().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
