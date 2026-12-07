'use strict';

const API = 'backend/php/products.php';
const PER_PAGE = 24;

let allProducts  = [];
let filtered     = [];
let currentPage  = 1;
let activeFilters = { vehicleType: '', make: '', model: '', engine: '', year: '', category: '', search: '', price: '', inStockOnly: false };

document.addEventListener('DOMContentLoaded', () => {
  readUrlParams();
  fetchProducts();
  setupSidebar();
  setupToolbar();
  setupMobileToggle();
});

function readUrlParams() {
  const p = new URLSearchParams(window.location.search);
  if (p.get('category')) {
    activeFilters.category = p.get('category');
    setRadio('category', p.get('category'));
  }
  if (p.get('make')) {
    activeFilters.make = p.get('make');
    setRadio('make', p.get('make'));
  }
  if (p.get('vehicle_type')) {
    activeFilters.vehicleType = p.get('vehicle_type');
    const typeFilter = document.getElementById('vehicle-type-filter');
    if (typeFilter) typeFilter.value = activeFilters.vehicleType;
  }
  if (p.get('model')) {
    activeFilters.model = p.get('model');
    const modelFilter = document.getElementById('model-filter');
    if (modelFilter) modelFilter.value = activeFilters.model;
  }
  if (p.get('engine')) {
    activeFilters.engine = p.get('engine');
    const engineFilter = document.getElementById('engine-filter');
    if (engineFilter) engineFilter.value = activeFilters.engine;
  }
  if (p.get('year')) {
    activeFilters.year = p.get('year');
    const yearFilter = document.getElementById('year-filter');
    if (yearFilter) yearFilter.value = activeFilters.year;
  }
  if (p.get('search')) {
    activeFilters.search = p.get('search');
    const si = document.getElementById('sidebar-search');
    const ni = document.getElementById('nav-search-input');
    if (si) si.value = p.get('search');
    if (ni) ni.value = p.get('search');
  }
}

function setRadio(name, value) {
  const inputs = document.querySelectorAll(`input[name="${name}"]`);
  inputs.forEach(r => { if (r.value === value) r.checked = true; });
}

async function fetchProducts() {
  showSpinner();
  try {
    const res  = await fetch(API);
    const data = await res.json();
    if (!data.success) { showError(data.message); return; }
    allProducts = data.products;
    populateFacets();
    applyFilters();
  } catch (e) {
    showError('Could not load products. Make sure the PHP server is running.');
  }
}

function populateFacets() {
  const categories = new Map();
  const makes = new Map();
  const vehicleTypes = new Set();
  allProducts.forEach(product => {
    categories.set(product.category, (categories.get(product.category) || 0) + 1);
    (product.compatible_makes || '').split(',').map(value => value.trim()).filter(Boolean)
      .forEach(make => makes.set(make, (makes.get(make) || 0) + 1));
    (product.vehicle_types || 'Car').split(',').map(value => value.trim()).filter(Boolean)
      .forEach(type => vehicleTypes.add(type));
  });

  const addRadio = (list, name, value, label, count = null) => {
    const item = document.createElement('li');
    const wrapper = document.createElement('label');
    const input = document.createElement('input');
    input.type = 'radio';
    input.name = name;
    input.value = value;
    input.checked = value === '';
    wrapper.append(input, document.createTextNode(` ${label}`));
    if (count !== null) {
      const countLabel = document.createElement('span');
      countLabel.className = 'count';
      countLabel.textContent = String(count);
      wrapper.append(' ', countLabel);
    }
    item.append(wrapper);
    list.append(item);
  };

  const categoryList = document.getElementById('category-filter-list');
  categoryList.replaceChildren();
  addRadio(categoryList, 'category', '', 'All Categories');
  [...categories.entries()].sort(([a], [b]) => a.localeCompare(b))
    .forEach(([category, count]) => addRadio(categoryList, 'category', category, category, count));

  const makeList = document.getElementById('make-filter-list');
  makeList.replaceChildren();
  addRadio(makeList, 'make', '', 'All Makes');
  [...makes.entries()].sort(([a], [b]) => a.localeCompare(b))
    .forEach(([make, count]) => addRadio(makeList, 'make', make, make, count));

  const typeFilter = document.getElementById('vehicle-type-filter');
  typeFilter.replaceChildren(new Option('All machine types', ''));
  [...vehicleTypes].sort((a, b) => a.localeCompare(b))
    .forEach(type => typeFilter.add(new Option(type, type)));
  typeFilter.value = activeFilters.vehicleType;
  setRadio('category', activeFilters.category);
  setRadio('make', activeFilters.make);
}

function applyFilters() {
  const { vehicleType, make, model, engine, year, category, search, price, inStockOnly } = activeFilters;

  filtered = allProducts.filter(p => {
    const types = (p.vehicle_types || 'Car').split(',').map(v => v.trim().toLowerCase());
    const makes = (p.compatible_makes || '').split(',').map(v => v.trim().toLowerCase());
    const models = (p.compatible_models || '').split(',').map(v => v.trim().toLowerCase());
    const engines = (p.compatible_engines || '').split(',').map(v => v.trim().toLowerCase());
    if (vehicleType && !types.includes(vehicleType.toLowerCase())) return false;
    if (make && !makes.includes(make.toLowerCase())) return false;
    if (model && !models.includes('universal') && !models.some(v => v.includes(model.toLowerCase()))) return false;
    if (engine && !engines.includes('universal') && !engines.some(v => v.includes(engine.toLowerCase()))) return false;
    if (year) {
      const years = (p.compatible_years || 'Universal').trim();
      const range = years.match(/^(\d{4})\s*-\s*(\d{4})$/);
      if (years.toLowerCase() !== 'universal' && (!range || Number(year) < Number(range[1]) || Number(year) > Number(range[2]))) return false;
    }
    if (category && p.category !== category) return false;
    if (inStockOnly && !p.purchase_available) return false;
    if (search) {
      const q = search.toLowerCase();
      if (!p.name.toLowerCase().includes(q) &&
          !p.description.toLowerCase().includes(q) &&
          !p.sku.toLowerCase().includes(q) &&
          !(p.vehicle_types || '').toLowerCase().includes(q) &&
          !(p.compatible_makes || '').toLowerCase().includes(q) &&
          !(p.compatible_models || '').toLowerCase().includes(q) &&
          !(p.compatible_engines || '').toLowerCase().includes(q) &&
          !(p.compatible_years || '').toLowerCase().includes(q)) return false;
    }
    if (price) {
      const [min, max] = price.split('-').map(Number);
      const pr = parseFloat(p.display_price);
      if (pr < min || pr > max) return false;
    }
    return true;
  });

  sortProducts();
  currentPage = 1;
  renderPage();
  updateResultCount();
  renderActiveFilterPills();
}

function sortProducts() {
  const sort = document.getElementById('sort-select')?.value || 'name_asc';
  filtered.sort((a, b) => {
    switch (sort) {
      case 'name_asc':   return a.name.localeCompare(b.name);
      case 'name_desc':  return b.name.localeCompare(a.name);
      case 'price_asc':  return parseFloat(a.display_price) - parseFloat(b.display_price);
      case 'price_desc': return parseFloat(b.display_price) - parseFloat(a.display_price);
      case 'stock_desc': return b.stock_qty - a.stock_qty;
      default:           return 0;
    }
  });
}

function renderPage() {
  const grid  = document.getElementById('product-grid');
  const start = (currentPage - 1) * PER_PAGE;
  const page  = filtered.slice(start, start + PER_PAGE);

  if (filtered.length === 0) {
    grid.innerHTML = `
      <div style="grid-column:1/-1;text-align:center;padding:4rem 2rem;color:var(--grey-500);">
        <div style="font-size:3.5rem;margin-bottom:1rem;">${siteIcon('search')}</div>
        <h3 style="color:var(--grey-700);margin-bottom:.5rem;">No parts found</h3>
        <p>Try a different make, category or search term.</p>
        <button onclick="clearAllFilters()" class="btn btn-primary" style="margin-top:1rem;">Clear Filters</button>
      </div>`;
    renderPagination();
    return;
  }

  grid.innerHTML = page.map(productCard).join('');
  markWishlisted();
  renderPagination();
}

function productCard(p) {
  const hasConfirmedStock = !p.stock_is_estimate && Number(p.stock_qty) > 0;
  const canPurchase = p.purchase_available && hasConfirmedStock;
  const lowStock = hasConfirmedStock && p.stock_qty <= 15;

  return `
  <article class="product-card" data-id="${p.product_id}">
    <div class="product-img-wrap">
      <img src="${escHtml(p.image_url)}"
           alt="${escHtml(p.name)}"
           loading="lazy"
           onerror="this.src='frontend/images/placeholder.svg'">
      ${productImageNote(p.image_url)}
      <div class="product-overlay">
        <button class="btn btn-primary btn-sm" onclick="quickAdd(${p.product_id})" ${canPurchase ? '' : 'disabled'}>
          ${siteIcon('cart')} Add to Cart
        </button>
      </div>
      <div class="product-badges">
        <span class="badge badge-${categoryBadgeColor(p.category)}">${escHtml(p.category)}</span>
        ${lowStock ? '<span class="badge badge-orange">Low Stock</span>' : ''}
        ${p.is_estimate && p.stock_is_estimate ? '<span class="badge badge-orange">Confirm price &amp; availability</span>' : ''}
        ${p.is_estimate && !p.stock_is_estimate ? '<span class="badge badge-orange">Confirm price</span>' : ''}
        ${p.stock_is_estimate && !p.is_estimate ? '<span class="badge badge-orange">Confirm availability</span>' : ''}
        ${!hasConfirmedStock && !p.stock_is_estimate ? '<span class="badge badge-grey">Out of Stock</span>' : ''}
        ${(!p.image_url || p.image_url === 'frontend/images/placeholder.svg') ? '<span class="badge badge-grey" style="font-size:.68rem;">No image</span>' : ''}
      </div>
      <button class="product-wishlist" onclick="wishlist(${p.product_id})" aria-label="Wishlist">${siteIcon('heart')}</button>
    </div>
    <div class="product-body">
      <div class="product-category">${escHtml(p.category)}</div>
      <h3 class="product-name">${escHtml(p.name)}</h3>
      <div class="product-sku">SKU: ${escHtml(p.sku)}</div>
      <div class="product-compat">${siteIcon('settings')} ${escHtml(p.vehicle_types || 'Vehicle type unverified')} · ${escHtml(p.compatible_makes || 'Make unverified')}</div>
      <div class="product-compat">${escHtml(p.compatible_models || 'Model unverified')} · ${escHtml(p.compatible_engines || 'Engine unverified')}</div>
      <div class="product-pricing">
        <span class="product-price">${formatKES(p.display_price)}</span>
        <span class="product-price-label">${escHtml(p.price_label || 'Retail Price')}</span>
      </div>
      <div class="product-stock ${hasConfirmedStock ? (lowStock ? 'stock-low' : 'stock-ok') : 'stock-out'}">
        ${p.stock_is_estimate
          ? `${siteIcon('info')} Availability to be confirmed`
          : hasConfirmedStock
          ? (lowStock ? `${siteIcon('alert')} Only ${p.stock_qty} left` : `${siteIcon('check')} In Stock (${p.stock_qty})`)
          : `${siteIcon('x-circle')} Out of Stock`}
      </div>
    </div>
    <div class="product-footer">
      <button class="btn btn-primary" onclick="quickAdd(${p.product_id})" ${canPurchase ? '' : 'disabled'}>
        ${canPurchase ? `${siteIcon('cart')} Add to Cart` : p.stock_is_estimate ? 'Confirm availability' : p.is_estimate ? 'Confirm price' : 'Out of Stock'}
      </button>
      <button class="btn btn-ghost" onclick="viewDetail(${p.product_id})" aria-label="View details">${siteIcon('eye')}</button>
    </div>
  </article>`;
}

function categoryBadgeColor(cat) {
  const map = {
    'Lubricants': 'blue', 'Filters': 'green', 'Brakes': 'red',
    'Engine Parts': 'orange', 'Electrical': 'purple', 'Suspension': 'blue',
    'Body Parts': 'grey', 'Tyres & Wheels': 'grey', 'Cooling': 'blue', 'Tools': 'orange'
  };
  return map[cat] || 'grey';
}

function renderPagination() {
  const totalPages = Math.ceil(filtered.length / PER_PAGE);
  const pg = document.getElementById('pagination');
  if (!pg) return;
  if (totalPages <= 1) { pg.innerHTML = ''; return; }

  let html = '';
  if (currentPage > 1) html += `<button class="btn btn-ghost btn-sm" onclick="goPage(${currentPage-1})">${siteIcon('arrow-left')} Prev</button>`;

  for (let i = 1; i <= totalPages; i++) {
    if (i === currentPage) {
      html += `<button class="btn btn-primary btn-sm" aria-current="page">${i}</button>`;
    } else if (i === 1 || i === totalPages || Math.abs(i - currentPage) <= 2) {
      html += `<button class="btn btn-ghost btn-sm" onclick="goPage(${i})">${i}</button>`;
    } else if (Math.abs(i - currentPage) === 3) {
      html += `<span style="padding:.4rem .3rem; color:var(--grey-500);">…</span>`;
    }
  }

  if (currentPage < totalPages) html += `<button class="btn btn-ghost btn-sm" onclick="goPage(${currentPage+1})">Next ${siteIcon('arrow-right')}</button>`;
  pg.innerHTML = html;
}

function goPage(n) {
  currentPage = n;
  renderPage();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function setupSidebar() {
  document.getElementById('category-filter-list')?.addEventListener('change', e => {
    if (e.target.matches('input[name="category"]')) {
      activeFilters.category = e.target.value;
      applyFilters();
    }
  });

  document.getElementById('make-filter-list')?.addEventListener('change', e => {
    if (e.target.matches('input[name="make"]')) {
      activeFilters.make = e.target.value;
      applyFilters();
    }
  });

  document.getElementById('vehicle-type-filter')?.addEventListener('change', e => {
    activeFilters.vehicleType = e.target.value;
    applyFilters();
  });
  document.getElementById('model-filter')?.addEventListener('input', e => {
    activeFilters.model = e.target.value.trim();
    applyFilters();
  });
  document.getElementById('engine-filter')?.addEventListener('input', e => {
    activeFilters.engine = e.target.value.trim();
    applyFilters();
  });
  document.getElementById('year-filter')?.addEventListener('input', e => {
    activeFilters.year = e.target.value.trim();
    applyFilters();
  });

  
  document.querySelectorAll('input[name="price"]').forEach(r => {
    r.addEventListener('change', () => {
      activeFilters.price = r.value;
      applyFilters();
    });
  });

  
  document.getElementById('in-stock-only')?.addEventListener('change', e => {
    activeFilters.inStockOnly = e.target.checked;
    applyFilters();
  });

  
  document.getElementById('sidebar-search-btn')?.addEventListener('click', () => {
    activeFilters.search = document.getElementById('sidebar-search').value.trim();
    applyFilters();
  });
  document.getElementById('sidebar-search')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
      activeFilters.search = e.target.value.trim();
      applyFilters();
    }
  });

  
  document.getElementById('nav-search-form')?.addEventListener('submit', e => {
    e.preventDefault();
    activeFilters.search = document.getElementById('nav-search-input').value.trim();
    applyFilters();
  });

  
  document.getElementById('clear-filters')?.addEventListener('click', clearAllFilters);
}

function setupToolbar() {
  document.getElementById('sort-select')?.addEventListener('change', () => {
    sortProducts();
    currentPage = 1;
    renderPage();
  });
}

function setupMobileToggle() {
  const toggleBtn = document.getElementById('toggle-sidebar-btn');
  const sidebar   = document.getElementById('catalog-sidebar');
  if (!toggleBtn || !sidebar) return;

  
  if (window.innerWidth < 860) {
    toggleBtn.style.display = 'inline-flex';
    document.getElementById('sidebar-mobile-header').style.display = 'flex';
  }
  window.addEventListener('resize', () => {
    if (window.innerWidth < 860) {
      toggleBtn.style.display = 'inline-flex';
    } else {
      toggleBtn.style.display = 'none';
      sidebar.classList.remove('open');
    }
  });

  toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
  document.getElementById('close-sidebar')?.addEventListener('click', () => sidebar.classList.remove('open'));
}

function clearAllFilters() {
  activeFilters = { vehicleType: '', make: '', model: '', engine: '', year: '', category: '', search: '', price: '', inStockOnly: false };
  document.querySelectorAll('input[name="make"]').forEach(r => { r.checked = r.value === ''; });
  document.querySelectorAll('input[name="category"]').forEach(r => { r.checked = r.value === ''; });
  document.querySelectorAll('input[name="price"]').forEach(r => { r.checked = r.value === ''; });
  const si = document.getElementById('sidebar-search');
  const ni = document.getElementById('nav-search-input');
  if (si) si.value = '';
  if (ni) ni.value = '';
  const type = document.getElementById('vehicle-type-filter');
  if (type) type.value = '';
  const model = document.getElementById('model-filter');
  if (model) model.value = '';
  const engine = document.getElementById('engine-filter');
  if (engine) engine.value = '';
  const year = document.getElementById('year-filter');
  if (year) year.value = '';
  const inStock = document.getElementById('in-stock-only');
  if (inStock) inStock.checked = false;
  applyFilters();
}

function renderActiveFilterPills() {
  const container = document.getElementById('active-filters');
  if (!container) return;
  const pills = [];
  if (activeFilters.category) pills.push({ label: `Category: ${activeFilters.category}`, clear: () => { activeFilters.category = ''; setRadio('category',''); applyFilters(); } });
  if (activeFilters.make)     pills.push({ label: `Make: ${activeFilters.make}`, clear: () => { activeFilters.make = ''; setRadio('make',''); applyFilters(); } });
  if (activeFilters.vehicleType) pills.push({ label: `Type: ${activeFilters.vehicleType}`, clear: () => { activeFilters.vehicleType = ''; document.getElementById('vehicle-type-filter').value = ''; applyFilters(); } });
  if (activeFilters.model) pills.push({ label: `Model: ${activeFilters.model}`, clear: () => { activeFilters.model = ''; document.getElementById('model-filter').value = ''; applyFilters(); } });
  if (activeFilters.engine) pills.push({ label: `Engine: ${activeFilters.engine}`, clear: () => { activeFilters.engine = ''; document.getElementById('engine-filter').value = ''; applyFilters(); } });
  if (activeFilters.year) pills.push({ label: `Year: ${activeFilters.year}`, clear: () => { activeFilters.year = ''; document.getElementById('year-filter').value = ''; applyFilters(); } });
  if (activeFilters.search)   pills.push({ label: `"${activeFilters.search}"`, clear: () => { activeFilters.search = ''; const si=document.getElementById('sidebar-search'); if(si) si.value=''; applyFilters(); } });
  if (activeFilters.price)    pills.push({ label: `Price: ${activeFilters.price.replace('-',' – ')} KES`, clear: () => { activeFilters.price = ''; setRadio('price',''); applyFilters(); } });
  container.innerHTML = pills.map((p,i) => `
    <span class="filter-pill active" onclick="clearPill(${i})">
      ${escHtml(p.label)} ${siteIcon('x-circle')}
    </span>`).join('');
  window._pillClears = pills.map(p => p.clear);
}

function clearPill(i) { window._pillClears?.[i]?.(); }

function updateResultCount() {
  const el = document.getElementById('product-count');
  if (el) el.textContent = `${filtered.length} product${filtered.length !== 1 ? 's' : ''} found`;
}

function quickAdd(productId) {
  const p = allProducts.find(x => x.product_id === productId);
  if (p) Cart.addItem(p);
}

function wishlist(productId) {
  const p = allProducts.find(x => x.product_id === productId);
  if (!p) return;
  if (Wishlist.hasItem(productId)) { Wishlist.removeItem(productId); showToast('"' + p.name.substring(0,35) + '" removed from wishlist', 'info'); }
  else { Wishlist.addItem(p); showToast('"' + p.name.substring(0,35) + '" saved to wishlist'); }
  markWishlisted();
}
function markWishlisted() {
  document.querySelectorAll('.product-wishlist[onclick]').forEach(btn => {
    const m = btn.getAttribute('onclick').match(/wishlist\((\d+)\)/);
    if (!m) return;
    const id = parseInt(m[1], 10);
    btn.classList.toggle('wishlisted', Wishlist.hasItem(id));
    btn.title = Wishlist.hasItem(id) ? 'Remove from wishlist' : 'Save to wishlist';
  });
}

function viewDetail(productId) {
  window.location.href = 'product.html?id=' + productId;
}

function showSpinner() {
  const g = document.getElementById('product-grid');
  if (g) g.innerHTML = '<div class="spinner"></div>';
}

function showError(msg) {
  const g = document.getElementById('product-grid');
  if (g) g.innerHTML = `<p style="grid-column:1/-1;padding:3rem;color:var(--danger);text-align:center">${escHtml(msg)}</p>`;
}
