(function () {
    'use strict';

    var SESSION_KEY = 'spk_order_confirmation';

    function formatKES(amount) {
        return 'KES ' + Number(amount).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function buildDeliveryText(del) {
        if (del.method === 'pickup') {
            return 'Store Pickup \u2014 ' + (del.name || '');
        }
        var nameParts = [del.firstName, del.lastName].filter(Boolean).join(' ');
        var addressParts = [del.address, del.city, del.county].filter(Boolean).join(', ');
        return nameParts + ', ' + addressParts;
    }

    function buildPaymentLabel(pay) {
        if (pay.method === 'mpesa') {
            return 'M-Pesa (' + (pay.phone || '') + ') — manually verified by the store';
        }
        if (pay.method === 'bank_transfer') {
            return 'Bank Transfer — manually verified by the store';
        }
        if (pay.method === 'cash_on_delivery') {
            return 'Cash on Delivery';
        }
        return pay.method || '\u2014';
    }

    function renderConfirmation(payload) {
        var d = payload;
        var del = d.delivery || {};
        var pay = d.payment || {};

        document.getElementById('conf-ref').textContent = d.ref || '';
        document.getElementById('conf-delivery').textContent = buildDeliveryText(del);
        document.getElementById('conf-payment').textContent = buildPaymentLabel(pay);
        document.getElementById('conf-subtotal').textContent = formatKES(d.confirmSubtotal || 0);
        document.getElementById('conf-delivery-fee').textContent = d.confirmDelivery ? formatKES(d.confirmDelivery) : 'FREE';
        document.getElementById('conf-total').textContent = formatKES(d.confirmTotal || 0);

        var discountRow = document.getElementById('conf-discount-row');
        if (d.confirmDiscount > 0) {
            document.getElementById('conf-discount').textContent = '-' + formatKES(d.confirmDiscount);
            discountRow.hidden = false;
        } else {
            discountRow.hidden = true;
        }

        var items = Array.isArray(d.confirmItems) ? d.confirmItems : [];
        document.getElementById('conf-items').innerHTML = items.map(function (item) {
            var lineTotal = parseFloat(item.display_price || 0) * item.qty;
            var rawUrl = typeof item.image_url === 'string' ? item.image_url.trim() : '';
            var imagePath = rawUrl.replace(/^\/+/, '').split(/[?#]/, 1)[0].toLowerCase();
            var hasProductImage = rawUrl !== '' && imagePath !== 'frontend/images/placeholder.svg';
            var imgSrc = hasProductImage && !rawUrl.startsWith('/') && !rawUrl.startsWith('http') ? '/' + rawUrl : rawUrl;
            var image = hasProductImage
                ? '<img src="' + escHtml(imgSrc) + '" onerror="this.closest(\'.conf-item\').classList.add(\'no-image\'); this.remove()" alt="">'
                : '';
            return '<div class="conf-item' + (hasProductImage ? '' : ' no-image') + '">' +
                image +
                '<span class="conf-item-name">' + escHtml(item.name || '') + '</span>' +
                '<span class="conf-item-qty">\u00d7' + escHtml(String(item.qty)) + '</span>' +
                '<span class="conf-item-total">' + formatKES(lineTotal) + '</span>' +
                '</div>';
        }).join('');
    }

    function initConfirmationPage() {
        var raw = sessionStorage.getItem(SESSION_KEY);
        sessionStorage.removeItem(SESSION_KEY);

        if (raw == null) {
            window.location.href = '../catalog.html';
            return;
        }

        var payload;
        try {
            payload = JSON.parse(raw);
        } catch (e) {
            window.location.href = '../catalog.html';
            return;
        }

        if (!payload || !payload.ref) {
            window.location.href = '../catalog.html';
            return;
        }

        renderConfirmation(payload);
    }

    document.addEventListener('DOMContentLoaded', initConfirmationPage);
}());
