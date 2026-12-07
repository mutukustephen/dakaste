'use strict';

(() => {
  const spriteUrl = new URL('../images/icons.svg', document.currentScript.src).href;
  const iconNames = new Set([
    'wrench', 'package', 'phone', 'mail', 'clock', 'arrow-right', 'arrow-left',
    'search', 'user', 'users', 'cart', 'lock', 'bolt', 'truck', 'check',
    'check-circle', 'refresh', 'factory', 'oil-can', 'filter', 'disc', 'settings',
    'car', 'tire', 'snowflake', 'tools', 'award', 'handshake', 'facebook',
    'instagram', 'whatsapp', 'youtube', 'map-pin', 'store', 'banknote', 'bank',
    'smartphone', 'credit-card', 'shield-check', 'gift', 'clipboard', 'alert',
    'folder', 'x-circle', 'chart-bar', 'globe', 'log-out', 'bell', 'coins',
    'calendar', 'chart-line', 'eye', 'building', 'note', 'plus', 'edit', 'trash',
    'user-plus', 'star', 'star-half', 'heart', 'info', 'party', 'new', 'kenya-flag',
    'tag', 'shield'
  ]);

  window.siteIcon = (name, className = '') => {
    if (!iconNames.has(name)) {
      throw new Error(`Unknown site icon: ${name}`);
    }
    const classes = className ? ` ui-icon-${className}` : '';
    return `<svg class="ui-icon${classes}" aria-hidden="true" focusable="false"><use href="${spriteUrl}#icon-${name}"></use></svg>`;
  };

  document.querySelectorAll('[data-icon]').forEach(element => {
    element.innerHTML = window.siteIcon(element.dataset.icon);
    element.removeAttribute('data-icon');
  });
})();
