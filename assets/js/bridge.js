/**
 * LUXE FASHION - Bridge / Supplement JS
 * File: assets/js/bridge.js
 *
 * This file bridges the class names used in our PHP pages with
 * the handlers in main.js, and adds any missing functionality.
 * Loaded AFTER main.js.
 */

(function () {
    'use strict';

    // Detect base URL from a meta tag or the script src (fallback: '/')
    const SITE_URL = (function () {
        const meta = document.querySelector('meta[name="site-url"]');
        if (meta) return meta.getAttribute('content').replace(/\/$/, '');
        // Infer from current path: strip /pages/* or /admin/*
        return window.location.origin + window.location.pathname.replace(/\/(pages|admin)\/.*/, '');
    })();

    // ── Cart: .add-to-cart-btn[data-id] ─────────────────────
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.add-to-cart-btn[data-id]');
        if (!btn) return;
        e.preventDefault();

        const productId = btn.dataset.id;
        const name      = btn.dataset.name || '';

        // On product detail page, grab selections from the form
        const sizeInput  = document.getElementById('selected-size');
        const colorInput = document.getElementById('selected-color');
        const qtyInput   = document.getElementById('qty-input');

        const size  = sizeInput  ? sizeInput.value  : null;
        const color = colorInput ? colorInput.value : null;
        const qty   = qtyInput   ? parseInt(qtyInput.value) || 1 : 1;

        // Require size if size buttons exist
        const sizeBtns = document.querySelectorAll('.size-btn');
        if (sizeBtns.length > 0 && !size) {
            if (typeof showToast === 'function') showToast('Please select a size.', 'warning');
            return;
        }

        setButtonState(btn, true);

        fetch(SITE_URL + '/ajax/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'add', product_id: productId, size, color, quantity: qty })
        })
        .then(r => r.json())
        .then(data => {
            if (typeof showToast === 'function') showToast(data.message, data.success ? 'success' : 'error');
            if (data.success && typeof updateCartCount === 'function') updateCartCount(data.cart_count);
        })
        .catch(() => { if (typeof showToast === 'function') showToast('Error. Please try again.', 'error'); })
        .finally(() => setButtonState(btn, false));
    });

    // ── Wishlist: .wishlist-btn[data-id] ────────────────────
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.wishlist-btn[data-id]');
        if (!btn) return;
        e.preventDefault();

        const productId = btn.dataset.id;

        // Optimistic toggle
        const icon = btn.querySelector('i');
        btn.classList.toggle('active');
        if (icon) { icon.classList.toggle('fas'); icon.classList.toggle('far'); }

        fetch(SITE_URL + '/ajax/wishlist.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'toggle', product_id: productId })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                // Revert
                btn.classList.toggle('active');
                if (icon) { icon.classList.toggle('fas'); icon.classList.toggle('far'); }
                if (data.redirect) {
                    if (typeof showToast === 'function') showToast('Please sign in to use wishlist.', 'info');
                    setTimeout(() => window.location.href = data.redirect, 1400);
                } else {
                    if (typeof showToast === 'function') showToast(data.message || 'Error.', 'error');
                }
            } else {
                if (typeof showToast === 'function') showToast(data.message, data.added ? 'success' : 'info');
                // Sync icon state with server response
                if (icon) {
                    icon.className = data.added ? 'fas fa-heart' : 'far fa-heart';
                }
                // Update wishlist badge if it exists
                const badge = document.querySelector('.wishlist-count-badge');
                if (badge && data.wishlist_count !== undefined) badge.textContent = data.wishlist_count;
            }
        })
        .catch(() => {
            btn.classList.toggle('active');
            if (icon) { icon.classList.toggle('fas'); icon.classList.toggle('far'); }
        });
    });

    // ── Search: wire live search to our AJAX handler ─────────
    const searchInput = document.getElementById('search-input');
    const searchResultsBox = document.getElementById('search-results');
    if (searchInput && searchResultsBox) {
        let searchTimer;
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            const q = this.value.trim();
            if (q.length < 2) { searchResultsBox.innerHTML = ''; searchResultsBox.style.display = 'none'; return; }
            searchTimer = setTimeout(() => {
                fetch(SITE_URL + '/ajax/cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'search', q })
                })
                .then(r => r.json())
                .then(data => {
                    if (!data.results || !data.results.length) {
                        searchResultsBox.innerHTML = '<div class="search-no-results">No results for "' + escHtml(q) + '"</div>';
                    } else {
                        searchResultsBox.innerHTML = data.results.map(p =>
                            `<a href="${p.url}" class="search-result-item">
                                <img src="${p.image}" alt="${escHtml(p.name)}" class="search-result-img">
                                <div>
                                    <div class="search-result-name">${escHtml(p.name)}</div>
                                    <div class="search-result-price">${p.price}</div>
                                </div>
                             </a>`
                        ).join('');
                    }
                    searchResultsBox.style.display = 'block';
                });
            }, 280);
        });
        document.addEventListener('click', e => {
            if (!e.target.closest('.search-bar')) {
                searchResultsBox.innerHTML = '';
                searchResultsBox.style.display = 'none';
            }
        });
    }

    // ── Filter sidebar toggle (shop page) ────────────────────
    const filterToggle  = document.getElementById('filter-toggle');
    const filterSidebar = document.getElementById('filter-sidebar');
    const filterOverlay = document.getElementById('filter-overlay');
    if (filterToggle && filterSidebar) {
        filterToggle.addEventListener('click', () => {
            filterSidebar.classList.toggle('open');
            if (filterOverlay) filterOverlay.classList.toggle('open');
            document.body.style.overflow = filterSidebar.classList.contains('open') ? 'hidden' : '';
        });
        if (filterOverlay) {
            filterOverlay.addEventListener('click', () => {
                filterSidebar.classList.remove('open');
                filterOverlay.classList.remove('open');
                document.body.style.overflow = '';
            });
        }
        const filterClose = document.getElementById('filter-close');
        if (filterClose) {
            filterClose.addEventListener('click', () => {
                filterSidebar.classList.remove('open');
                if (filterOverlay) filterOverlay.classList.remove('open');
                document.body.style.overflow = '';
            });
        }
    }

    // ── Product tab navigation ────────────────────────────────
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const tabId = 'tab-' + this.dataset.tab;
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            document.getElementById(tabId)?.classList.add('active');
        });
    });

    // ── Qty controls on product detail / cart ────────────────
    document.querySelectorAll('.qty-minus, .qty-plus').forEach(btn => {
        btn.addEventListener('click', function () {
            const input = this.closest('.qty-control')?.querySelector('.qty-input, input[name="quantity"]');
            if (!input) return;
            let val = parseInt(input.value) || 1;
            const max = parseInt(input.max) || 999;
            if (this.classList.contains('qty-minus')) val = Math.max(1, val - 1);
            else val = Math.min(max, val + 1);
            input.value = val;
        });
    });

    // ── Newsletter form (already in main.js but uses our endpoint) ──
    // main.js handles #newsletter-form → ajax/newsletter.php — no override needed

    // ── Utility ──────────────────────────────────────────────
    function setButtonState(btn, loading) {
        btn.disabled = loading;
        if (loading) {
            btn._origHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        } else if (btn._origHTML) {
            btn.innerHTML = btn._origHTML;
        }
    }
    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

})();
