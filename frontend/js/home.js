'use strict';
document.addEventListener('DOMContentLoaded', async () => {
  const grid = document.getElementById('featured-grid');
  if (!grid) return;

  try {
    const res  = await fetch('backend/php/products.php');
    const data = await res.json();
    if (!data.success || !data.products.length) {
      grid.innerHTML = '<p style="color:var(--grey-500);padding:2rem;">No products available.</p>';
      return;
    }



    const categoryCounts = new Map();
    const makes = new Set();
    data.products.forEach(product => {
      categoryCounts.set(product.category, (categoryCounts.get(product.category) || 0) + 1);
      (product.compatible_makes || '').split(',').map(make => make.trim()).filter(make => make && make.toLowerCase() !== 'universal')
        .forEach(make => makes.add(make));
    });
    const categoryGrid = document.getElementById('home-category-grid');
    if (categoryGrid) {
      categoryGrid.innerHTML = [...categoryCounts.entries()].sort(([a], [b]) => a.localeCompare(b))
        .map(([category, count]) => `
          <a class="home-category-card" href="catalog.html?category=${encodeURIComponent(category)}">
            <span class="home-category-icon" aria-hidden="true">${siteIcon('settings')}</span>
            <span class="home-category-name">${escHtml(category)}</span>
            <span class="home-category-count">${count} listed ${count === 1 ? 'part' : 'parts'}</span>
            <span class="home-category-arrow" aria-hidden="true">${siteIcon('arrow-right')}</span>
          </a>`).join('');
    }
    const makesGrid = document.getElementById('home-makes-grid');
    if (makesGrid) {
      makesGrid.innerHTML = [...makes].sort((a, b) => a.localeCompare(b)).map(make => `
        <a class="home-make-link" href="catalog.html?make=${encodeURIComponent(make)}">
          ${siteIcon('car')} ${escHtml(make)}
        </a>`).join('');
      if (!makes.size) makesGrid.closest('.home-makes-section')?.setAttribute('hidden', '');
    }

    const featured = data.products
      .filter(product => product.purchase_available && !product.is_estimate && !product.stock_is_estimate)
      .slice(0, 8);
    grid.innerHTML = featured.length ? featured.map(p => {
      const needsConfirmation = p.is_estimate || p.stock_is_estimate;
      const inStock = p.purchase_available && !needsConfirmation;
      return `
      <article class="product-card">
        <div class="product-img-wrap">
          <img src="${escHtml(p.image_url)}" alt="${escHtml(p.name)}" loading="lazy"
               onerror="this.src='frontend/images/placeholder.svg'">
          ${productImageNote(p.image_url)}
          <div class="product-overlay">
            <button class="btn btn-primary btn-sm" onclick="homeAddToCart(${p.product_id})" ${inStock ? '' : 'disabled'}>
              ${inStock ? `${siteIcon('cart')} Add to Cart` : needsConfirmation ? 'Confirm availability' : 'Out of Stock'}
            </button>
          </div>
          <div class="product-badges">
            <span class="badge badge-blue">${escHtml(p.category)}</span>
              ${(!p.image_url || p.image_url === 'frontend/images/placeholder.svg') ? '<span class="badge badge-grey" style="font-size:.68rem;">No image</span>' : ''}
          </div>
        </div>
        <div class="product-body">
          <div class="product-category">${escHtml(p.category)}</div>
          <h3 class="product-name">${escHtml(p.name)}</h3>
          <div class="product-sku">SKU: ${escHtml(p.sku)}</div>
          <div class="product-compat">${siteIcon('settings')} ${escHtml(p.vehicle_types || 'Car')} · ${escHtml(p.compatible_makes || 'Universal')}</div>
          <div class="product-compat">${escHtml(p.compatible_models || 'All models')} · ${escHtml(p.compatible_engines || 'All engines')}</div>
          <div class="product-pricing">
            <span class="product-price">${formatKES(p.display_price)}</span>
            <span class="product-price-label">${escHtml(p.price_label || 'Retail Price')}</span>
          </div>
          <div class="product-stock ${inStock ? 'stock-ok' : 'stock-out'}">
            ${needsConfirmation
              ? `${siteIcon('info')} Price and stock to be confirmed`
              : inStock ? `${siteIcon('check')} In Stock (${p.stock_qty})` : `${siteIcon('x-circle')} Out of Stock`}
          </div>
        </div>
        <div class="product-footer">
          <button class="btn btn-primary" onclick="homeAddToCart(${p.product_id})" ${inStock ? '' : 'disabled'}>
            ${inStock ? `${siteIcon('cart')} Add to Cart` : needsConfirmation ? 'Confirm availability' : 'Out of Stock'}
          </button>
          <a href="product.html?id=${p.product_id}" class="btn btn-ghost" title="View details">${siteIcon('eye')}</a>
        </div>
      </article>`;
    }).join('') : '<p style="grid-column:1/-1;color:var(--grey-600);">No currently confirmed in-stock listings are available to feature. Browse all listings or contact the store to check availability.</p>';

    
    window._homeProducts = data.products;
  } catch (e) {
    grid.innerHTML = `<p style="color:var(--grey-500);padding:2rem;">Could not load featured products. <a href="catalog.html">Browse catalog ${siteIcon('arrow-right')}</a></p>`;
  }
});

function homeAddToCart(productId) {
  const p = (window._homeProducts || []).find(x => x.product_id === productId);
  if (p?.purchase_available && !p.is_estimate && !p.stock_is_estimate) Cart.addItem(p);
}
