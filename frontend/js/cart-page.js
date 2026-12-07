'use strict';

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

const KENYA_TOWNS = [
  { name:'Nairobi',          county:'Nairobi',           lat:-1.2921,  lng:36.8219 },
  { name:'Mombasa',          county:'Mombasa',           lat:-4.0435,  lng:39.6682 },
  { name:'Kisumu',           county:'Kisumu',            lat:-0.0917,  lng:34.7679 },
  { name:'Nakuru',           county:'Nakuru',            lat:-0.3031,  lng:36.0800 },
  { name:'Eldoret',          county:'Uasin Gishu',       lat:0.5143,   lng:35.2698 },
  { name:'Thika',            county:'Kiambu',            lat:-1.0332,  lng:37.0693 },
  { name:'Machakos',         county:'Machakos',          lat:-1.5177,  lng:37.2634 },
  { name:'Nyeri',            county:'Nyeri',             lat:-0.4169,  lng:36.9519 },
  { name:'Meru',             county:'Meru',              lat:0.0467,   lng:37.6490 },
  { name:'Kisii',            county:'Kisii',             lat:-0.6817,  lng:34.7667 },
  { name:'Kakamega',         county:'Kakamega',          lat:0.2827,   lng:34.7519 },
  { name:'Garissa',          county:'Garissa',           lat:-0.4532,  lng:39.6460 },
  { name:'Kitale',           county:'Trans Nzoia',       lat:1.0154,   lng:35.0062 },
  { name:'Malindi',          county:'Kilifi',            lat:-3.2175,  lng:40.1169 },
  { name:'Lamu',             county:'Lamu',              lat:-2.2695,  lng:40.9020 },
  { name:'Naivasha',         county:'Nakuru',            lat:-0.7167,  lng:36.4319 },
  { name:'Kericho',          county:'Kericho',           lat:-0.3689,  lng:35.2863 },
  { name:'Bomet',            county:'Bomet',             lat:-0.7804,  lng:35.3417 },
  { name:'Homa Bay',         county:'Homa Bay',          lat:-0.5267,  lng:34.4571 },
  { name:'Migori',           county:'Migori',            lat:-1.0634,  lng:34.4731 },
  { name:'Voi',              county:'Taita-Taveta',      lat:-3.3959,  lng:38.5560 },
  { name:'Kilifi',           county:'Kilifi',            lat:-3.5107,  lng:39.8499 },
  { name:'Isiolo',           county:'Isiolo',            lat:0.3542,   lng:37.5820 },
  { name:'Marsabit',         county:'Marsabit',          lat:2.3284,   lng:37.9897 },
  { name:'Mandera',          county:'Mandera',           lat:3.9366,   lng:41.8670 },
  { name:'Wajir',            county:'Wajir',             lat:1.7471,   lng:40.0573 },
  { name:'Moyale',           county:'Marsabit',          lat:3.5218,   lng:39.0545 },
  { name:'Lodwar',           county:'Turkana',           lat:3.1191,   lng:35.5970 },
  { name:'Kapenguria',       county:'West Pokot',        lat:1.2388,   lng:35.1119 },
  { name:'Bungoma',          county:'Bungoma',           lat:0.5635,   lng:34.5606 },
  { name:'Busia',            county:'Busia',             lat:0.4604,   lng:34.1113 },
  { name:'Siaya',            county:'Siaya',             lat:0.0609,   lng:34.2882 },
  { name:'Vihiga',           county:'Vihiga',            lat:0.0778,   lng:34.7236 },
  { name:'Mumias',           county:'Kakamega',          lat:0.3362,   lng:34.4877 },
  { name:'Webuye',           county:'Bungoma',           lat:0.6148,   lng:34.7729 },
  { name:'Nandi Hills',      county:'Nandi',             lat:0.1004,   lng:35.1830 },
  { name:'Kabarnet',         county:'Baringo',           lat:0.4917,   lng:35.7430 },
  { name:'Maralal',          county:'Samburu',           lat:1.0983,   lng:36.7025 },
  { name:'Rumuruti',         county:'Laikipia',          lat:0.2714,   lng:36.5389 },
  { name:'Nanyuki',          county:'Laikipia',          lat:0.0100,   lng:37.0745 },
  { name:'Embu',             county:'Embu',              lat:-0.5300,  lng:37.4500 },
  { name:'Chuka',            county:'Tharaka-Nithi',     lat:-0.3312,  lng:37.6479 },
  { name:'Kerugoya',         county:'Kirinyaga',         lat:-0.4993,  lng:37.2822 },
  { name:"Murang'a",         county:"Murang'a",          lat:-0.7215,  lng:37.1548 },
  { name:'Limuru',           county:'Kiambu',            lat:-1.1127,  lng:36.6433 },
  { name:'Ruiru',            county:'Kiambu',            lat:-1.1458,  lng:36.9594 },
  { name:'Kiambu',           county:'Kiambu',            lat:-1.1707,  lng:36.8306 },
  { name:'Kajiado',          county:'Kajiado',           lat:-1.8521,  lng:36.7765 },
  { name:'Ngong',            county:'Kajiado',           lat:-1.3597,  lng:36.6603 },
  { name:'Athi River',       county:'Machakos',          lat:-1.4573,  lng:36.9779 },
  { name:'Kitui',            county:'Kitui',             lat:-1.3667,  lng:38.0167 },
  { name:'Makueni',          county:'Makueni',           lat:-1.8035,  lng:37.6204 },
  { name:'Wote',             county:'Makueni',           lat:-1.7848,  lng:37.6372 },
  { name:'Taveta',           county:'Taita-Taveta',      lat:-3.3956,  lng:37.6799 },
  { name:'Kwale',            county:'Kwale',             lat:-4.1750,  lng:39.4525 },
  { name:'Shimba Hills',     county:'Kwale',             lat:-4.2167,  lng:39.3833 },
  { name:'Homabay Town',     county:'Homa Bay',          lat:-0.5100,  lng:34.4567 },
  { name:'Oyugis',           county:'Homa Bay',          lat:-0.7167,  lng:34.7333 },
  { name:'Awendo',           county:'Migori',            lat:-0.9833,  lng:34.5833 },
  { name:'Rongo',            county:'Migori',            lat:-1.1500,  lng:34.6333 },
  { name:'Mbita',            county:'Homa Bay',          lat:-0.4274,  lng:34.2047 },
  { name:'Kendu Bay',        county:'Homa Bay',          lat:-0.3597,  lng:34.6407 },
];

const NAIROBI_TOWNS = new Set([
  'Nairobi', 'Thika', 'Kiambu', 'Ruiru', 'Limuru', 'Ngong', 'Athi River',
]);

const UPCOUNTRY_DOORSTEP_FEE = 600;
const UPCOUNTRY_COURIER_FEE  = 350;
const NAIROBI_DOORSTEP_FEE   = 500;

function getTownDeliveryRates(townName) {
  const isNairobi = !townName || NAIROBI_TOWNS.has(townName);
  return {
    doorstep: isNairobi ? NAIROBI_DOORSTEP_FEE : UPCOUNTRY_DOORSTEP_FEE,
    courier:  UPCOUNTRY_COURIER_FEE,
    isNairobi,
  };
}

let _selectedTown    = null;
let _townSearchReady = false;

function initDeliveryMap() {
  if (_townSearchReady) return;
  setupTownSearch();
  document.getElementById('use-location-btn')?.addEventListener('click', requestUserLocation);
  document.getElementById('change-town-btn')?.addEventListener('click', clearTownSelection);
  _townSearchReady = true;
}

function findNearestTown(lat, lng) {
  let nearest = null;
  let minDist = Infinity;
  KENYA_TOWNS.forEach(town => {
    const dlat = town.lat - lat;
    const dlng = town.lng - lng;
    const dist = Math.sqrt(dlat * dlat + dlng * dlng);
    if (dist < minDist) { minDist = dist; nearest = town; }
  });
  return nearest;
}

const LANDMARK_SUGGESTIONS = {
  Nairobi: ['Junction Mall', 'Kenyatta National Hospital', 'City Market', 'Westgate Mall', 'Railway Station'],
  Mombasa: ['Nyali Bridge', 'Fort Jesus', 'Likoni Ferry', 'Mombasa SGR Station'],
  Kisumu: ['Kisumu Referral Hospital', 'Mega City Mall', 'Kisumu Port'],
  Nakuru: ['Nakuru Level 5 Hospital', 'Westside Mall', 'Nakuru Railway Station'],
  Eldoret: ['Eldoret Teaching Hospital', 'Zion Mall', 'Eldoret Airport'],
  Meru: ['Magunas Supermarket', 'Meru Teaching Hospital', 'Makutano', 'KEMU'],
  Thika: ['Thika Road Mall', 'Blue Post Hotel', 'Thika High School'],
  Nyeri: ['Nyeri Town Stadium', 'Outspan Hospital', 'Deaconess Hospital'],
  Embu: ['Embu Level 5 Hospital', 'Blue Sky Mall'],
  Machakos: ["Machakos People's Park", 'Zindua Mall'],
  Kisii: ['Kisii Teaching Hospital', 'Kisii Market'],
  Kakamega: ['Kakamega General Hospital', 'Kakamega Forest', 'Westmart'],
  Garissa: ['Garissa County Referral Hospital', 'Garissa Market'],
  Kitale: ['Kitale Museum', 'Kitale General Hospital'],
  Nanyuki: ['Nanyuki Cottage Hospital', 'Nanyuki Airstrip'],
  Kericho: ['Kericho Tea Hotel', 'Kericho General Hospital'],
  Bungoma: ['Bungoma District Hospital', 'Bungoma Market'],
};

function fillIfEmpty(id, value) {
  const input = document.getElementById(id);
  if (input && !input.value.trim() && value) input.value = value;
}

function autofillCustomerDetails(customer) {
  const nameParts = String(customer?.name || '').trim().split(/\s+/).filter(Boolean);
  const firstName = nameParts.shift() || '';
  const lastName = nameParts.join(' ');
  const name = [firstName, lastName].filter(Boolean).join(' ');

  fillIfEmpty('del-first-name', firstName);
  fillIfEmpty('del-last-name', lastName);
  fillIfEmpty('del-phone', customer?.phone);
  fillIfEmpty('del-email', customer?.email);
  fillIfEmpty('pickup-name', name);
  fillIfEmpty('pickup-phone', customer?.phone);
  fillIfEmpty('pickup-email', customer?.email);
}

function landmarkSuggestionsForTown(town) {
  const defaults = LANDMARK_SUGGESTIONS[town.name] || [
    town.name + ' Bus Stage',
    town.name + ' Market',
    town.name + ' Hospital',
    town.name + ' Town Centre',
  ];
  return defaults;
}

function showLandmarkSuggestions(town) {
  const container = document.getElementById('landmark-chips');
  const list = document.getElementById('landmark-chips-list');
  if (!container || !list) return;

  const buttons = landmarkSuggestionsForTown(town).map(label => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'landmark-chip';
    btn.textContent = label;
    btn.addEventListener('click', () => {
      const landmarkInput = document.getElementById('del-landmark');
      if (landmarkInput) {
        landmarkInput.value = /^near\b/i.test(label) ? label : 'Near ' + label;
        const errEl = document.getElementById('err-landmark');
        if (errEl) { errEl.textContent = ''; errEl.classList.remove('show'); }
        landmarkInput.classList.remove('error');
      }
      list.querySelectorAll('.landmark-chip').forEach(chip => chip.classList.remove('selected'));
      btn.classList.add('selected');
    });
    return btn;
  });

  list.replaceChildren(...buttons);
  container.style.display = '';
}

function applyUserLocation(position) {
  const { latitude, longitude } = position.coords;
  document.getElementById('del-lat').value = latitude;
  document.getElementById('del-lng').value = longitude;

  const nearest = findNearestTown(latitude, longitude);
  if (!nearest) throw new Error('No delivery town is available for this location');
  selectTown(nearest, latitude, longitude);
  showToast(`Nearest delivery town: ${nearest.name}. Enter your street address or choose a landmark suggestion.`, 'info', 6000);
}

function requestUserLocation() {
  if (!navigator.geolocation) {
    showToast('Geolocation is not available in this browser.', 'info', 4000);
    return;
  }

  const btn = document.getElementById('use-location-btn');
  if (btn) { btn.disabled = true; btn.innerHTML = siteIcon('map-pin') + ' Getting location…'; }

  navigator.geolocation.getCurrentPosition(
    position => {
      try {
        applyUserLocation(position);
      } catch (error) {
        console.error('Could not apply detected delivery location:', error);
        showToast('Could not use your location. Search for your town and enter the address manually.', 'error', 5000);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = siteIcon('map-pin') + ' Use My Location'; }
      }
    },
    error => {
      if (btn) { btn.disabled = false; btn.innerHTML = siteIcon('map-pin') + ' Use My Location'; }
      if (error.code === 1) {
        showToast('Location access denied. Search for your town instead.', 'info', 4000);
      } else {
        showToast('Could not get your location. Search for your town manually.', 'info', 4000);
      }
    },
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
  );
}

function selectTownByName(name) {
  const town = KENYA_TOWNS.find(t => t.name === name);
  if (!town) return;
  selectTown(town);
}

function selectTown(town, lat, lng) {
  _selectedTown = town;
  document.getElementById('del-city').value   = town.name;
  document.getElementById('del-county').value = town.county;
  document.getElementById('town-search').value = town.name;

  if (lat !== undefined && lng !== undefined) {
    document.getElementById('del-lat').value = lat;
    document.getElementById('del-lng').value = lng;
  }

  document.getElementById('selected-town-name').textContent   = town.name;
  document.getElementById('selected-town-county').textContent = town.county + ' County';
  document.getElementById('selected-town-display').style.display = '';

  const errEl = document.getElementById('err-city');
  if (errEl) { errEl.textContent = ''; errEl.classList.remove('show'); }

  updateDeliveryOptionsForTown(town.name);
  updateDeliveryFee();
  showLandmarkSuggestions(town);
}

function clearTownSelection() {
  _selectedTown = null;
  document.getElementById('del-city').value   = '';
  document.getElementById('del-county').value = '';
  document.getElementById('del-lat').value    = '';
  document.getElementById('del-lng').value    = '';
  document.getElementById('selected-town-display').style.display = 'none';
  document.getElementById('town-search').value = '';
  document.getElementById('town-search-results').style.display = 'none';

  const chips = document.getElementById('landmark-chips');
  if (chips) chips.style.display = 'none';

  updateDeliveryOptionsForTown('');
  updateDeliveryFee();
}

function updateDeliveryOptionsForTown(townName) {
  const rates   = getTownDeliveryRates(townName);
  const noteEl  = document.getElementById('delivery-method-note');
  const descEl  = document.getElementById('opt-delivery-desc');
  const priceEl = document.getElementById('delivery-price-label');
  const courierPriceEl = document.getElementById('courier-price-label');

  if (rates.isNairobi) {
    if (descEl) descEl.textContent = 'Nairobi & select towns';
    if (priceEl) {
      const sub = Cart.getSubtotal();
      priceEl.textContent = sub >= Cart.FREE_DELIVERY ? 'FREE' : formatKES(rates.doorstep);
    }
    if (noteEl) noteEl.style.display = 'none';
  } else {
    if (descEl) descEl.textContent = 'Upcountry doorstep — rider brings to your address';
    if (priceEl) priceEl.textContent = formatKES(rates.doorstep);
    if (noteEl) {
      noteEl.textContent = 'You selected an upcountry town. Courier / Parcel Office is usually faster and cheaper for areas outside Nairobi.';
      noteEl.style.display = '';
    }
  }

  if (courierPriceEl) courierPriceEl.textContent = formatKES(rates.courier);
}

function setupTownSearch() {
  const input    = document.getElementById('town-search');
  const dropdown = document.getElementById('town-search-results');
  if (!input) return;

  input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    if (q.length < 1) { dropdown.style.display = 'none'; return; }

    const matches = KENYA_TOWNS.filter(t =>
      t.name.toLowerCase().includes(q) || t.county.toLowerCase().includes(q)
    ).slice(0, 10);

    if (!matches.length) { dropdown.style.display = 'none'; return; }

    dropdown.replaceChildren(...matches.map(t => {
      const option = document.createElement('button');
      option.type = 'button';
      option.role = 'option';
      option.className = 'town-search-option';
      option.innerHTML = `<strong>${escHtml(t.name)}</strong><span>${escHtml(t.county)} County</span>`;
      option.addEventListener('click', () => {
        selectTown(t);
        dropdown.style.display = 'none';
        input.value = t.name;
      });
      return option;
    }));
    dropdown.style.display = 'block';
  });

  document.addEventListener('click', e => {
    if (!input.contains(e.target) && !dropdown.contains(e.target)) {
      dropdown.style.display = 'none';
    }
  });

  input.addEventListener('keydown', e => {
    if (e.key === 'Escape') dropdown.style.display = 'none';
  });
}

window.selectTownByName    = selectTownByName;
window.clearTownSelection  = clearTownSelection;
window.requestUserLocation = requestUserLocation;

let currentStep    = 1;
let deliveryMethod = 'delivery';
let paymentMethod  = 'mpesa';
let orderData      = {};
let promoDiscount  = 0;
let promoCodeApplied = '';

async function requireCheckoutLogin() {
  try {
    const response = await fetch('backend/php/login.php?action=check', { credentials: 'same-origin' });
    const data = await response.json();
    if (response.ok && data.success) {
      autofillCustomerDetails(data);
      return true;
    }
    const returnTo = '/cart.html?checkout=1';
    window.location.href = `frontend/login.html?return_to=${encodeURIComponent(returnTo)}`;
    return false;
  } catch {
    showToast('We could not verify your sign-in. Please try again before entering delivery details.', 'error', 5000);
    return false;
  }
}

function saveCheckoutDraft() {
  const fieldIds = [
    'del-first-name', 'del-last-name', 'del-phone', 'del-email', 'del-address',
    'del-city', 'del-county', 'del-lat', 'del-lng', 'del-landmark', 'del-notes',
    'pickup-name', 'pickup-phone', 'pickup-email',
    'mpesa-phone', 'mpesa-reference', 'bank-reference', 'promo-code-input'
  ];
  const fields = Object.fromEntries(fieldIds.map(id => [id, document.getElementById(id)?.value ?? '']));
  sessionStorage.setItem('spk_checkout_draft', JSON.stringify({
    fields,
    deliveryMethod,
    paymentMethod,
    promoDiscount,
    promoCodeApplied,
    delivery: orderData.delivery,
    payment: orderData.payment
  }));
}

function restoreCheckoutDraft() {
  let draft;
  try {
    draft = JSON.parse(sessionStorage.getItem('spk_checkout_draft') || 'null');
  } catch {
    sessionStorage.removeItem('spk_checkout_draft');
    return;
  }
  if (draft) {
    Object.entries(draft.fields || {}).forEach(([id, value]) => {
      const input = document.getElementById(id);
      if (input) input.value = value;
    });
    deliveryMethod = ['delivery', 'courier', 'pickup'].includes(draft.deliveryMethod) ? draft.deliveryMethod : 'delivery';
    paymentMethod = ['mpesa', 'bank', 'cash_on_delivery'].includes(draft.paymentMethod) ? draft.paymentMethod : 'mpesa';
    promoDiscount = Number(draft.promoDiscount) || 0;
    promoCodeApplied = typeof draft.promoCodeApplied === 'string' ? draft.promoCodeApplied : '';
    orderData.delivery = draft.delivery || null;
    orderData.payment = draft.payment || null;
    document.querySelectorAll('input[name="delivery_type"]').forEach(input => {
      input.checked = input.value === deliveryMethod;
    });
    const isPhysical = deliveryMethod === 'delivery' || deliveryMethod === 'courier';
    document.getElementById('delivery-form-wrap').hidden = !isPhysical;
    document.getElementById('pickup-notice').hidden = isPhysical;
    document.getElementById('opt-delivery').classList.toggle('selected', deliveryMethod === 'delivery');
    document.getElementById('opt-courier')?.classList.toggle('selected', deliveryMethod === 'courier');
    document.getElementById('opt-pickup').classList.toggle('selected', deliveryMethod === 'pickup');
    document.querySelectorAll('input[name="payment_method"]').forEach(input => {
      input.checked = input.value === paymentMethod;
    });
    ['mpesa', 'bank', 'cod'].forEach(method => {
      const selected = method === paymentMethod || (method === 'cod' && paymentMethod === 'cash_on_delivery');
      document.getElementById(`${method}-fields`).hidden = !selected;
      document.getElementById(`pm-${method}`).classList.toggle('selected', selected);
    });
    const town = KENYA_TOWNS.find(item => item.name === document.getElementById('del-city').value);
    if (town) selectTown(town);
    sessionStorage.removeItem('spk_checkout_draft');
  }
  if (new URLSearchParams(window.location.search).get('checkout') === '1' && Cart.getItems().length) {
    requireCheckoutLogin().then(isLoggedIn => {
      if (!isLoggedIn) return;
      goStep(2);
      setTimeout(initDeliveryMap, 150);
    });
  }
}

async function refreshCartFromServer() {
  const items = Cart.getItems();
  if (!items.length) return;
  const results = await Promise.allSettled(
    items.map(item =>
      fetch(`backend/php/products.php?action=get&id=${encodeURIComponent(item.product_id)}`)
        .then(r => r.ok ? r.json() : null)
        .catch(() => null)
    )
  );
  results.forEach((result, index) => {
    const data = result.value;
    if (data?.success && data.product) {
      Cart.updateStoredItem(data.product);
    }
  });
}

document.addEventListener('DOMContentLoaded', async () => {
  await refreshCartFromServer();
  renderCartItems();
  renderSummary();
  setupCartStep();
  setupDeliveryStep();
  setupPaymentStep();
  setupReviewStep();
  restoreCheckoutDraft();
});

function renderCartItems() {
  const items   = Cart.getItems();
  const isEmpty = items.length === 0;
  const hasUnconfirmedItems = items.some(productNeedsConfirmation);
  document.getElementById('cart-empty').hidden  =  !isEmpty;
  document.getElementById('cart-filled').hidden =   isEmpty;
  document.getElementById('order-summary-sidebar').style.display = isEmpty ? 'none' : '';
  document.getElementById('cart-estimate-warning').hidden = !hasUnconfirmedItems;
  document.getElementById('to-step-2').disabled = hasUnconfirmedItems;
  if (isEmpty) return;
  document.getElementById('cart-items-list').innerHTML = items.map(item => `
    <div class="cart-item" data-id="${item.product_id}">
      <img class="cart-item-img"
           src="${escHtml(item.image_url)}"
           alt="${escHtml(item.name)}"
           onerror="this.src='frontend/images/placeholder.svg'">
      <div>
        <div class="cart-item-name">${escHtml(item.name)}</div>
        <div class="cart-item-meta">SKU: ${escHtml(item.sku)} · ${escHtml(item.price_label || 'Retail')}</div>
      </div>
      <div class="qty-stepper" role="group" aria-label="Quantity">
        <button class="qty-btn" data-action="dec" aria-label="Decrease">−</button>
        <input class="qty-input" type="number" value="${item.qty}" min="1" max="${Math.min(99, Number(item.stock_qty) || 99)}" aria-label="Quantity for ${escHtml(item.name)}">
        <button class="qty-btn" data-action="inc" aria-label="Increase">+</button>
      </div>
      <div class="cart-item-price">${formatKES(item.display_price)}</div>
      <div class="cart-item-subtotal">${formatKES((parseFloat(item.display_price) * item.qty).toFixed(2))}</div>
      <button class="btn-icon danger" data-action="remove" aria-label="Remove item">${siteIcon('trash')}</button>
    </div>`).join('');
  document.querySelectorAll('.cart-item').forEach(row => {
    const id    = parseInt(row.dataset.id, 10);
    const input = row.querySelector('.qty-input');
    row.querySelector('[data-action="dec"]').addEventListener('click', () => {
      const qty = parseInt(input.value,10) - 1;
      Cart.updateQty(id, qty);
      renderCartItems();
      renderSummary();
    });
    row.querySelector('[data-action="inc"]').addEventListener('click', () => {
      const qty = parseInt(input.value,10) + 1;
      Cart.updateQty(id, qty);
      renderCartItems();
      renderSummary();
    });
    input.addEventListener('change', () => {
      Cart.updateQty(id, parseInt(input.value,10)||0);
      renderCartItems();
      renderSummary();
    });
    row.querySelector('[data-action="remove"]').addEventListener('click', () => {
      Cart.removeItem(id);
      showToast('Item removed', 'error');
      renderCartItems();
      renderSummary();
    });
  });
}

function setupCartStep() {
  document.getElementById('clear-cart')?.addEventListener('click', () => {
    confirmFrontend('Remove all items from your cart?', () => {
      Cart.clear();
      renderCartItems();
      renderSummary();
      showToast('Cart cleared', 'error');
    });
  });
  document.getElementById('to-step-2')?.addEventListener('click', async () => {
    if (Cart.getItems().some(productNeedsConfirmation)) {
      showToast('Remove listings needing price or stock confirmation before checkout.', 'error', 5000);
      return;
    }
    if (!(await requireCheckoutLogin())) return;
    goStep(2);
    setTimeout(initDeliveryMap, 150);
  });
}

function setupDeliveryStep() {
  document.querySelectorAll('input[name="delivery_type"]').forEach(r => {
    r.addEventListener('change', () => {
      deliveryMethod = r.value;
      const isPhysical = deliveryMethod === 'delivery' || deliveryMethod === 'courier';
      document.getElementById('delivery-form-wrap').hidden = !isPhysical;
      document.getElementById('pickup-notice').hidden       =  isPhysical;
      document.getElementById('opt-delivery').classList.toggle('selected', deliveryMethod === 'delivery');
      document.getElementById('opt-courier')?.classList.toggle('selected',  deliveryMethod === 'courier');
      document.getElementById('opt-pickup').classList.toggle('selected',   deliveryMethod === 'pickup');
      updateDeliveryFee();
    });
  });
  document.getElementById('back-to-1')?.addEventListener('click',  () => goStep(1));
  document.getElementById('back-to-1b')?.addEventListener('click', () => goStep(1));
  document.getElementById('to-step-3')?.addEventListener('click', () => {
    if (validateDeliveryForm()) goStep(3);
  });
}

function updateDeliveryFee() {
  const sub     = Cart.getSubtotal();
  const town    = _selectedTown?.name || '';
  const rates   = getTownDeliveryRates(town);
  const isFree  = sub >= Cart.FREE_DELIVERY || deliveryMethod === 'pickup';

  let fee = 0;
  if (!isFree) {
    if (deliveryMethod === 'courier') {
      fee = rates.courier;
    } else if (deliveryMethod === 'delivery') {
      fee = rates.doorstep;
    }
  }

  const priceEl = document.getElementById('delivery-price-label');
  if (priceEl) {
    priceEl.textContent = (isFree && deliveryMethod !== 'courier')
      ? (sub >= Cart.FREE_DELIVERY ? `FREE (order over ${formatKES(Cart.FREE_DELIVERY)})` : 'FREE')
      : (deliveryMethod === 'courier' ? formatKES(rates.courier) : formatKES(rates.doorstep));
  }

  document.getElementById('sum-delivery').textContent = fee === 0 ? 'FREE' : formatKES(fee);
  const discount       = promoDiscount || 0;
  const discountedTotal = Math.max(0, sub + fee - discount);
  document.getElementById('sum-total').textContent = formatKES(discountedTotal);
}

function validateDeliveryForm() {
  if (deliveryMethod === 'pickup') {
    const name  = document.getElementById('pickup-name')?.value.trim();
    const phone = document.getElementById('pickup-phone')?.value.trim();
    const email = document.getElementById('pickup-email')?.value.trim();
    if (!name || !phone || !/^(\+254|0)[17]\d{8}$/.test(phone)) {
      showToast('Enter a valid name and Kenyan phone number for pickup', 'error'); return false;
    }
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      showToast('The email address you entered is not valid', 'error'); return false;
    }
    orderData.delivery = { method: 'pickup', name, phone, email };
    return true;
  }

  const fields = [
    { id: 'del-first-name', errId: 'err-first-name', label: 'First name' },
    { id: 'del-last-name',  errId: 'err-last-name',  label: 'Last name'  },
    { id: 'del-phone',      errId: 'err-phone',      label: 'Phone'      },
    { id: 'del-address',    errId: 'err-address',    label: 'Estate / Road / Building Name' },
    { id: 'del-landmark',   errId: 'err-landmark',   label: 'Nearest Landmark' },
  ];
  let valid = true;
  fields.forEach(f => {
    const el  = document.getElementById(f.id);
    const err = document.getElementById(f.errId);
    const val = el?.value.trim();
    if (!val) {
      if (err) { err.textContent = `${f.label} is required`; err.classList.add('show'); }
      el?.classList.add('error');
      valid = false;
    } else {
      if (err) { err.textContent = ''; err.classList.remove('show'); }
      el?.classList.remove('error');
    }
  });
  if (!valid) { showToast('Please fill all required delivery fields', 'error'); return false; }

  const address = document.getElementById('del-address').value.trim();
  if (/p\.?\s*o\.?\s*box/i.test(address)) {
    const errEl = document.getElementById('err-address');
    if (errEl) { errEl.textContent = 'Please enter a physical address. P.O. Boxes cannot receive deliveries.'; errEl.classList.add('show'); }
    document.getElementById('del-address').classList.add('error');
    return false;
  }

  const phone = document.getElementById('del-phone').value.trim();
  if (!/^(\+254|0)[17]\d{8}$/.test(phone)) {
    const err = document.getElementById('err-phone');
    if (err) { err.textContent = 'Enter a valid Kenyan number (e.g. 0712345678)'; err.classList.add('show'); }
    document.getElementById('del-phone').classList.add('error');
    return false;
  }

  const email = document.getElementById('del-email').value.trim();
  if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    const err = document.getElementById('err-email');
    if (err) { err.textContent = 'Enter a valid email address or leave it blank'; err.classList.add('show'); }
    document.getElementById('del-email').classList.add('error');
    return false;
  } else {
    const err = document.getElementById('err-email');
    if (err) { err.textContent = ''; err.classList.remove('show'); }
    document.getElementById('del-email').classList.remove('error');
  }

  if (!document.getElementById('del-city').value) {
    const errEl = document.getElementById('err-city');
    if (errEl) { errEl.textContent = 'Please select a delivery town from the search results'; errEl.classList.add('show'); }
    document.getElementById('delivery-map')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return false;
  }

  orderData.delivery = {
    method:    deliveryMethod,
    firstName: document.getElementById('del-first-name').value.trim(),
    lastName:  document.getElementById('del-last-name').value.trim(),
    phone,
    email,
    address:   document.getElementById('del-address').value.trim(),
    city:      document.getElementById('del-city').value.trim(),
    county:    document.getElementById('del-county').value.trim(),
    lat:       document.getElementById('del-lat').value || null,
    lng:       document.getElementById('del-lng').value || null,
    landmark:  document.getElementById('del-landmark')?.value.trim(),
    notes:     document.getElementById('del-notes')?.value.trim(),
  };
  return true;
}

function setupPaymentStep() {
  document.querySelectorAll('input[name="payment_method"]').forEach(r => {
    r.addEventListener('change', () => {
      paymentMethod = r.value;
      ['mpesa','bank','cod'].forEach(m => {
        const isSelected = m === paymentMethod || (m === 'cod' && paymentMethod === 'cash_on_delivery');
        document.getElementById(`${m}-fields`).hidden = !isSelected;
        document.getElementById(`pm-${m}`).classList.toggle('selected', isSelected);
      });
    });
  });
  document.getElementById('back-to-2')?.addEventListener('click', () => {
    goStep(2);
    setTimeout(initDeliveryMap, 150);
  });
  document.getElementById('back-to-2b')?.addEventListener('click', () => {
    goStep(2);
    setTimeout(initDeliveryMap, 150);
  });
  document.getElementById('to-step-4')?.addEventListener('click', () => {
    if (validatePaymentForm()) goStep(4);
  });
}

function validatePaymentForm() {
  if (paymentMethod === 'mpesa') {
    const phone = document.getElementById('mpesa-phone')?.value.trim();
    const err   = document.getElementById('err-mpesa-phone');
    if (!phone || !/^(\+254|0)[17]\d{8}$/.test(phone)) {
      if (err) { err.textContent = 'Enter a valid Safaricom number'; err.classList.add('show'); }
      return false;
    }
    if (err) err.classList.remove('show');
    orderData.payment = {
      method: 'mpesa',
      phone,
      reference: document.getElementById('mpesa-reference')?.value.trim() || ''
    };
  } else if (paymentMethod === 'bank') {
    orderData.payment = {
      method: 'bank_transfer',
      reference: document.getElementById('bank-reference')?.value.trim() || ''
    };
  } else {
    orderData.payment = { method: 'cash_on_delivery', reference: '' };
  }
  return true;
}

function setupReviewStep() {
  document.getElementById('back-to-3')?.addEventListener('click', () => goStep(3));
  document.getElementById('place-order-btn')?.addEventListener('click', placeOrder);
}

function populateReview() {
  const d   = orderData.delivery || {};
  const del = document.getElementById('review-delivery');
  if (del) {
    if (d.method === 'pickup') {
      del.innerHTML = `${siteIcon('store')} <strong>Store Pickup</strong><br>${escHtml(d.name)}<br>${escHtml(d.phone)}`;
    } else {
      const methodLabel = d.method === 'courier' ? 'Courier / Parcel Office' : 'Doorstep Delivery';
      const mapsUrl = (d.lat && d.lng)
        ? `https://www.google.com/maps?q=${d.lat},${d.lng}`
        : `https://www.google.com/maps/search/${encodeURIComponent([d.address, d.city, 'Kenya'].filter(Boolean).join(', '))}`;
      del.innerHTML = `
        <strong>${escHtml(d.firstName)} ${escHtml(d.lastName)}</strong><br>
        ${siteIcon('phone')} ${escHtml(d.phone)}
        ${d.email ? `<br>${siteIcon('mail')} ${escHtml(d.email)}` : ''}
        <br>${siteIcon('truck')} ${escHtml(methodLabel)}
        <br>${siteIcon('map-pin')} ${escHtml(d.address)}, ${escHtml(d.city)}, ${escHtml(d.county)}
        ${d.landmark ? `<br>${siteIcon('building')} ${escHtml(d.landmark)}` : ''}
        ${d.notes ? `<br>${siteIcon('note')} ${escHtml(d.notes)}` : ''}
        <br><a href="${escHtml(mapsUrl)}" target="_blank" rel="noopener noreferrer" style="font-size:.78rem;color:var(--primary);">${siteIcon('map-pin')} View on Google Maps</a>`;
    }
  }
  const pm  = orderData.payment || {};
  const pay = document.getElementById('review-payment');
  if (pay) {
    const pmLabels = {
      mpesa: `${siteIcon('smartphone')} M-Pesa (${escHtml(pm.phone || '')}) — seller verifies payment`,
      bank_transfer: `${siteIcon('bank')} Bank transfer — seller verifies payment`,
      cash_on_delivery: `${siteIcon('banknote')} Cash on delivery`
    };
    pay.innerHTML = pmLabels[pm.method] || '—';
  }
  const items    = Cart.getItems();
  const reviewEl = document.getElementById('review-items');
  if (reviewEl) {
    reviewEl.innerHTML = items.map(i => `
      <div style="display:flex; align-items:center; gap:.8rem; padding:.6rem 0; border-bottom:1px solid var(--grey-200); font-size:.88rem;">
        <img src="${escHtml(i.image_url)}" style="width:44px;height:44px;border-radius:6px;object-fit:cover;border:1px solid var(--border);" onerror="this.src='frontend/images/placeholder.svg'">
        <div style="flex:1;">
          <div style="font-weight:600; color:var(--grey-800);">${escHtml(i.name)}</div>
          <div style="color:var(--grey-500); font-size:.75rem;">SKU: ${escHtml(i.sku)} · Qty: ${i.qty}</div>
        </div>
        <div style="font-weight:700; color:var(--secondary); white-space:nowrap;">${formatKES((parseFloat(i.display_price)*i.qty).toFixed(2))}</div>
      </div>`).join('');
  }
}

async function applyPromo() {
  const input    = document.getElementById('promo-code-input');
  const resultEl = document.getElementById('promo-result');
  const btn      = document.getElementById('promo-apply-btn');
  const code     = (input?.value || '').trim().toUpperCase();
  if (!code) {
    resultEl.innerHTML = '<span style="color:var(--danger);">Please enter a promo code.</span>';
    return;
  }
  if (promoCodeApplied && code !== promoCodeApplied) {
    promoDiscount    = 0;
    promoCodeApplied = '';
    renderSummary();
  }
  btn.textContent = 'Checking…';
  btn.disabled    = true;
  try {
    const subtotal = Cart.getSubtotal();
    const url = 'backend/php/admin_promo.php?action=validate'
      + '&code='        + encodeURIComponent(code)
      + '&order_total=' + encodeURIComponent(subtotal);
    const res  = await fetch(url, { credentials: 'same-origin' });
    const data = await res.json();
    if (data.success) {
      promoDiscount    = parseFloat(data.discount_amount) || 0;
      promoCodeApplied = code;
      resultEl.innerHTML = '<span style="color:var(--success);font-weight:600;">'
        + siteIcon('check') + ' Applied! You save ' + formatKES(promoDiscount) + '</span>';
      renderSummary();
    } else {
      promoDiscount    = 0;
      promoCodeApplied = '';
      resultEl.innerHTML = '<span style="color:var(--danger);">'
        + siteIcon('x-circle') + ' ' + escHtml(data.message || 'Invalid promo code.') + '</span>';
      renderSummary();
    }
  } catch (err) {
    resultEl.innerHTML = '<span style="color:var(--danger);">Could not validate code. Please try again.</span>';
  } finally {
    btn.textContent = 'Apply';
    btn.disabled    = false;
  }
}

async function placeOrder() {
  const agreed = document.getElementById('terms-agree')?.checked;
  if (!agreed) { showToast('Please agree to the terms and conditions', 'error'); return; }
  const items = Cart.getItems();
  if (!items.length) { showToast('Your cart is empty', 'error'); goStep(1); return; }
  const btn = document.getElementById('place-order-btn');
  btn.innerHTML = '<span class="spinner" style="width:14px;height:14px;border-width:2px;margin:0 .3rem 0 0;display:inline-block;vertical-align:middle;"></span> Processing…';
  btn.disabled    = true;
  const delivery = orderData.delivery || {};
  const payment = orderData.payment || {};
  const customerName = delivery.method === 'pickup'
    ? delivery.name
    : `${delivery.firstName || ''} ${delivery.lastName || ''}`.trim();
  const form = new FormData();
  form.append('action', 'create');
  form.append('items', JSON.stringify(items.map(item => ({ product_id: item.product_id, qty: item.qty }))));
  form.append('delivery_type', delivery.method);
  form.append('payment_method', payment.method);
  form.append('payment_ref', payment.reference || '');
  form.append('customer_name', customerName || '');
  form.append('customer_email', delivery.email || '');
  form.append('customer_phone', delivery.phone || '');
  form.append('address', delivery.address || '');
  form.append('city', delivery.city || '');
  form.append('county', delivery.county || '');
  form.append('landmark', delivery.landmark || '');
  form.append('notes', delivery.notes || '');
  if (delivery.lat) form.append('lat', delivery.lat);
  if (delivery.lng) form.append('lng', delivery.lng);
  if (promoCodeApplied) form.append('promo_code', promoCodeApplied);
  try {
    const response = await fetch('backend/php/orders.php?action=create', {
      method: 'POST',
      body: form,
      credentials: 'same-origin'
    });
    const result = await response.json();
    if (!result.success) {
      if (result.redirect) {
        saveCheckoutDraft();
        window.location.href = `${result.redirect}?return_to=${encodeURIComponent('/cart.html?checkout=1')}`;
        return;
      }
      showToast(result.message || 'Could not place your order. Please try again.', 'error', 5000);
      return;
    }
    orderData.ref = result.order.order_ref;
    orderData.confirmItems   = Cart.getItems();
    const _sub    = Cart.getSubtotal();
    const _town   = _selectedTown?.name || '';
    const _rates  = getTownDeliveryRates(_town);
    const _isFree = _sub >= Cart.FREE_DELIVERY || orderData.delivery?.method === 'pickup';
    let _fee = 0;
    if (!_isFree) {
      _fee = orderData.delivery?.method === 'courier' ? _rates.courier : _rates.doorstep;
    }
    orderData.confirmSubtotal = _sub;
    orderData.confirmDelivery = _fee;
    orderData.confirmDiscount = promoDiscount || 0;
    orderData.confirmTotal    = Math.max(0, _sub + _fee - (promoDiscount || 0));
    Cart.clear();
    sessionStorage.setItem('spk_order_confirmation', JSON.stringify({
      ref:             orderData.ref,
      confirmItems:    orderData.confirmItems,
      confirmSubtotal: orderData.confirmSubtotal,
      confirmDelivery: orderData.confirmDelivery,
      confirmDiscount: orderData.confirmDiscount,
      confirmTotal:    orderData.confirmTotal,
      delivery:        orderData.delivery,
      payment:         orderData.payment
    }));
    sessionStorage.removeItem('spk_checkout_draft');
    window.location.href = 'frontend/order-confirmation.html';
  } catch (error) {
    showToast('Could not reach the order service. Your cart is unchanged; please retry.', 'error', 5000);
  } finally {
    btn.innerHTML = `${siteIcon('cart')} Place Order`;
    btn.disabled = false;
  }
}

function renderSummary() {
  const items     = Cart.getItems();
  const subtotal  = Cart.getSubtotal();
  const town      = _selectedTown?.name || '';
  const rates     = getTownDeliveryRates(town);
  const isFree    = subtotal >= Cart.FREE_DELIVERY || deliveryMethod === 'pickup';
  let delivery    = 0;
  if (!isFree) {
    delivery = deliveryMethod === 'courier' ? rates.courier : rates.doorstep;
  }
  const total     = subtotal + delivery;
  const totalQty  = Cart.getCount();
  const listEl = document.getElementById('summary-items-list');
  if (listEl) {
    listEl.innerHTML = items.map(i => `
      <div class="summary-item">
        <img class="summary-item-img" src="${escHtml(i.image_url)}"
             onerror="this.src='frontend/images/placeholder.svg'"
             alt="${escHtml(i.name)}">
        <div class="summary-item-name">${escHtml(i.name)}</div>
        <div class="summary-item-qty">×${i.qty}</div>
        <div class="summary-item-price">${formatKES((parseFloat(i.display_price)*i.qty).toFixed(2))}</div>
      </div>`).join('') || '<p style="font-size:.82rem;color:var(--grey-500);text-align:center;padding:.5rem 0;">Cart is empty</p>';
  }
  const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
  set('sum-qty',      totalQty);
  set('sum-subtotal', formatKES(subtotal));
  set('sum-delivery', isFree ? 'FREE' : formatKES(delivery));
  const discountRow = document.getElementById('sum-discount-row');
  const discountEl  = document.getElementById('sum-discount');
  if (discountRow && discountEl) {
    if (promoDiscount > 0) {
      discountRow.style.display = '';
      discountEl.textContent    = '-' + formatKES(promoDiscount);
    } else {
      discountRow.style.display = 'none';
    }
  }
  const discountedTotal = Math.max(0, total - promoDiscount);
  set('sum-total', formatKES(discountedTotal));
  const freeMsg = document.getElementById('free-delivery-msg');
  if (freeMsg) freeMsg.hidden = !isFree;
}

function goStep(n) {
  [1,2,3,4].forEach(i => {
    const el = document.getElementById(`step-${i}`);
    if (el) el.hidden = i !== n;
  });
  [1,2,3,4].forEach(i => {
    const ind = document.getElementById(`step-indicator-${i}`);
    if (!ind) return;
    ind.classList.remove('active','done');
    if (i < n)  ind.classList.add('done');
    if (i === n) {
      ind.classList.add('active');
      ind.setAttribute('aria-current', 'step');
    } else {
      ind.removeAttribute('aria-current');
    }
  });
  if (n === 4) populateReview();
  renderSummary();
  currentStep = n;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}


