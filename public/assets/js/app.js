/* =========================================================================
   S.M. storefront JS — cart AJAX, search auto-suggest, wishlist, gallery,
   variant selection, image zoom. Vanilla JS, no dependencies.
   ========================================================================= */
(function () {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const base = window.location.origin;

    function api(url, data, method = 'POST') {
        const opts = { method, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf } };
        if (data instanceof FormData) {
            opts.body = data;
        } else if (data) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(data);
        }
        return fetch(url, opts).then(r => r.json());
    }
    window.SM = { api };

    function toast(message, ok = true) {
        let host = document.getElementById('smToastHost');
        if (!host) {
            host = document.createElement('div');
            host.id = 'smToastHost';
            host.style.cssText = 'position:fixed;top:80px;right:16px;z-index:3000;display:flex;flex-direction:column;gap:8px;';
            document.body.appendChild(host);
        }
        const el = document.createElement('div');
        el.className = 'alert alert-' + (ok ? 'success' : 'danger') + ' shadow-sm mb-0';
        el.style.cssText = 'min-width:240px;animation:fadeIn .2s;';
        el.textContent = message;
        host.appendChild(el);
        setTimeout(() => el.remove(), 3000);
    }
    window.smToast = toast;

    function updateCartBadge(count) {
        const badge = document.getElementById('cartCount');
        if (badge) {
            badge.textContent = count;
            badge.hidden = count <= 0;
        }
    }

    /* ---- Add to cart (delegated) ---- */
    document.addEventListener('submit', function (e) {
        const form = e.target.closest('form[data-add-to-cart]');
        if (!form) return;
        e.preventDefault();
        const btn = form.querySelector('[type="submit"]');
        if (btn) { btn.disabled = true; }
        api(form.action, new FormData(form)).then(res => {
            if (res.ok) {
                updateCartBadge(res.count);
                toast(res.message || 'Added to cart.');
            } else {
                toast(res.message || 'Could not add to cart.', false);
            }
        }).catch(() => toast('Network error.', false))
          .finally(() => { if (btn) { btn.disabled = false; } });
    });

    /* ---- Quick add buttons (product grid) ---- */
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-quick-add]');
        if (!btn) return;
        e.preventDefault();
        const fd = new FormData();
        fd.append('product_id', btn.dataset.quickAdd);
        fd.append('variant_id', btn.dataset.variant || '0');
        fd.append('qty', '1');
        api(base + '/cart/add', fd).then(res => {
            if (res.ok) { updateCartBadge(res.count); toast('Added to cart.'); }
            else { toast(res.message || 'Select options on the product page.', false); }
        });
    });

    /* ---- Wishlist toggle ---- */
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-wishlist]');
        if (!btn) return;
        e.preventDefault();
        const fd = new FormData();
        fd.append('product_id', btn.dataset.wishlist);
        api(base + '/wishlist/toggle', fd).then(res => {
            if (res.ok) {
                btn.classList.toggle('text-danger', res.added);
                const icon = btn.querySelector('i');
                if (icon) { icon.className = res.added ? 'bi bi-heart-fill' : 'bi bi-heart'; }
                toast(res.message);
            } else {
                toast(res.message || 'Please log in to use the wishlist.', false);
            }
        });
    });

    /* ---- Search auto-suggest ---- */
    const searchInput = document.getElementById('searchInput');
    const suggestBox = document.getElementById('searchSuggest');
    if (searchInput && suggestBox) {
        let timer = null;
        searchInput.addEventListener('input', function () {
            const q = this.value.trim();
            clearTimeout(timer);
            if (q.length < 2) { suggestBox.style.display = 'none'; return; }
            timer = setTimeout(() => {
                fetch(base + '/search/suggest?q=' + encodeURIComponent(q))
                    .then(r => r.json())
                    .then(res => {
                        if (!res.items || !res.items.length) { suggestBox.style.display = 'none'; return; }
                        suggestBox.innerHTML = res.items.map(i =>
                            '<a href="' + i.url + '"><img src="' + i.thumb + '" alt=""><span>' + escapeHtml(i.name) + '</span></a>'
                        ).join('');
                        suggestBox.style.display = 'block';
                    });
            }, 220);
        });
        document.addEventListener('click', e => {
            if (!suggestBox.contains(e.target) && e.target !== searchInput) { suggestBox.style.display = 'none'; }
        });
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    /* ---- Product gallery + zoom ---- */
    document.querySelectorAll('.gallery-thumbs img').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            const main = document.querySelector('.gallery-main img');
            if (main) { main.src = this.dataset.full || this.src; }
            document.querySelectorAll('.gallery-thumbs img').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
        });
    });
    const mainImg = document.querySelector('.gallery-main img');
    if (mainImg) {
        mainImg.addEventListener('click', function () {
            let overlay = document.querySelector('.zoom-overlay');
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.className = 'zoom-overlay';
                overlay.innerHTML = '<img src="">';
                overlay.addEventListener('click', () => overlay.classList.remove('show'));
                document.body.appendChild(overlay);
            }
            overlay.querySelector('img').src = this.src;
            overlay.classList.add('show');
        });
    }
})();
