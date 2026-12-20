/**
 * ============================================================
 * LUXE FASHION - Main JavaScript
 * File: assets/js/main.js
 * 
 * This file handles all client-side interactivity:
 * - Page loader
 * - Navigation (mobile menu, dropdowns, search)
 * - Hero slider
 * - Toast notifications
 * - Cart AJAX operations
 * - Wishlist AJAX operations
 * - Form validation
 * - Scroll effects
 * - Product interactions
 * ============================================================
 */

// ============================================================
// WAIT FOR DOM TO BE FULLY LOADED
// All our code runs after the page HTML is ready
// ============================================================
document.addEventListener('DOMContentLoaded', function () {

    // Initialize all features
    initPageLoader();
    initNavbar();
    initMobileMenu();
    initSearchBar();
    initHeroSlider();
    initBackToTop();
    initScrollAnimations();
    initQuantityControls();
    initCartActions();
    initWishlistActions();
    initNewsletterForm();
    initProductGallery();
    initProductTabs();
    initFilterSidebar();
    initPriceRange();

});

// ============================================================
// PAGE LOADER
// ============================================================
function initPageLoader() {
    const loader = document.getElementById('page-loader');
    if (!loader) return;

    const LOADER_FLAG = 'showPageLoaderOnce';
    const navEntry = performance.getEntriesByType('navigation')[0];
    const isReload = navEntry && navEntry.type === 'reload';
    const shouldShow = isReload || sessionStorage.getItem(LOADER_FLAG) === '1';

    if (!shouldShow) {
        loader.remove();
    } else {
        loader.classList.add('active');
        sessionStorage.removeItem(LOADER_FLAG);
    }

    // Show loader only for important full-page transitions
    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[href]');
        if (!link) return;
        if (link.target === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

        const href = link.getAttribute('href') || '';
        if (href.startsWith('#') || href.startsWith('javascript:')) return;

        // Important flows only: checkout/order/admin/auth + homepage
        const important = [
            '/luxe-fashion/',
            '/luxe-fashion/index.php',
            '/pages/checkout.php',
            '/pages/order-success.php',
            '/pages/login.php',
            '/pages/register.php',
            '/admin/'
        ];
        if (important.some(p => href.includes(p))) {
            sessionStorage.setItem(LOADER_FLAG, '1');
        }
    });

    // Hide loader after page is ready (when shown)
    window.addEventListener('load', function () {
        setTimeout(function () {
            loader.classList.add('loaded');
            // Remove from DOM after animation
            setTimeout(() => loader.remove(), 500);
        }, 800); // Minimum display time
    });
}

// ============================================================
// NAVBAR - Scroll effect + sticky behavior
// ============================================================
function initNavbar() {
    const header = document.getElementById('site-header');
    if (!header) return;

    // Add 'scrolled' class when user scrolls down 50px
    // This triggers a subtle shadow effect (defined in CSS)
    window.addEventListener('scroll', function () {
        if (window.scrollY > 50) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    }, { passive: true }); // passive: true improves scroll performance
}

// ============================================================
// MOBILE MENU - Hamburger toggle
// ============================================================
function initMobileMenu() {
    const hamburger = document.getElementById('hamburger');
    const mobileMenu = document.getElementById('mobile-menu');
    const overlay    = document.getElementById('mobile-overlay');
    const closeBtn   = document.getElementById('mobile-close');

    if (!hamburger) return;

    // Function to open the menu
    function openMenu() {
        hamburger.classList.add('open');
        mobileMenu.classList.add('open');
        overlay.classList.add('open');
        document.body.style.overflow = 'hidden'; // Prevent background scrolling
        hamburger.setAttribute('aria-expanded', 'true');
    }

    // Function to close the menu
    function closeMenu() {
        hamburger.classList.remove('open');
        mobileMenu.classList.remove('open');
        overlay.classList.remove('open');
        document.body.style.overflow = ''; // Restore scrolling
        hamburger.setAttribute('aria-expanded', 'false');
    }

    hamburger.addEventListener('click', openMenu);
    closeBtn && closeBtn.addEventListener('click', closeMenu);
    overlay.addEventListener('click', closeMenu);

    // Close menu when pressing Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeMenu();
    });
}

// ============================================================
// SEARCH BAR - Toggle with animation
// ============================================================
function initSearchBar() {
    const toggle     = document.getElementById('search-toggle');
    const searchBar  = document.getElementById('search-bar');
    const closeBtn   = document.getElementById('search-close');
    const searchInput = document.getElementById('search-input');
    const searchResults = document.getElementById('search-results');

    if (!toggle || !searchBar) return;

    function openSearch() {
        searchBar.classList.add('open');
        setTimeout(() => searchInput && searchInput.focus(), 300);
    }

    function closeSearch() {
        searchBar.classList.remove('open');
        if (searchResults) searchResults.style.display = 'none';
    }

    toggle.addEventListener('click', function () {
        if (searchBar.classList.contains('open')) {
            closeSearch();
        } else {
            openSearch();
        }
    });

    closeBtn && closeBtn.addEventListener('click', closeSearch);

    // Live search with debouncing
    // Debouncing: wait until user stops typing before making request
    // This prevents too many requests while user is typing
    if (searchInput) {
        let debounceTimer;

        searchInput.addEventListener('input', function () {
            const query = this.value.trim();

            clearTimeout(debounceTimer); // Cancel previous timer

            if (query.length < 2) {
                searchResults.style.display = 'none';
                return;
            }

            // Wait 350ms after user stops typing
            debounceTimer = setTimeout(function () {
                fetchSearchResults(query);
            }, 350);
        });

        // Hide results when clicking outside
        document.addEventListener('click', function (e) {
            if (!searchBar.contains(e.target)) {
                searchResults.style.display = 'none';
            }
        });
    }
}

/**
 * Fetch live search results from AJAX endpoint
 */
function fetchSearchResults(query) {
    const searchResults = document.getElementById('search-results');
    if (!searchResults) return;

    fetch(`/luxe-fashion/ajax/search.php?q=${encodeURIComponent(query)}`)
        .then(res => res.json())
        .then(data => {
            if (!data.products || data.products.length === 0) {
                searchResults.style.display = 'none';
                return;
            }

            // Build the results HTML
            let html = '';
            data.products.forEach(product => {
                html += `
                <a href="/luxe-fashion/pages/product.php?slug=${escHtml(product.slug)}" class="search-result-item">
                    <img src="${escHtml(product.image)}" alt="${escHtml(product.name)}" class="search-result-img">
                    <div>
                        <div class="search-result-name">${escHtml(product.name)}</div>
                        <div class="search-result-price">${escHtml(product.price)}</div>
                    </div>
                </a>`;
            });

            searchResults.innerHTML = html;
            searchResults.style.display = 'block';
        })
        .catch(err => console.error('Search error:', err));
}

// ============================================================
// HERO SLIDER - Auto-advancing slideshow
// ============================================================
function initHeroSlider() {
    const slider = document.querySelector('.hero-slider');
    if (!slider) return;

    const slides  = slider.querySelectorAll('.hero-slide');
    const dots    = slider.querySelectorAll('.hero-dot');
    const prevBtn = slider.querySelector('.hero-prev');
    const nextBtn = slider.querySelector('.hero-next');

    if (slides.length === 0) return;

    let current = 0;
    let autoPlay;

    // Function to show a specific slide
    function goToSlide(index) {
        // Remove active from current slide and dot
        slides[current].classList.remove('active');
        dots[current] && dots[current].classList.remove('active');

        // Set new current
        current = (index + slides.length) % slides.length; // Wrap around

        // Add active to new slide and dot
        slides[current].classList.add('active');
        dots[current] && dots[current].classList.add('active');
    }

    // Next/prev buttons
    prevBtn && prevBtn.addEventListener('click', () => {
        goToSlide(current - 1);
        resetAutoPlay();
    });

    nextBtn && nextBtn.addEventListener('click', () => {
        goToSlide(current + 1);
        resetAutoPlay();
    });

    // Dot navigation
    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            goToSlide(i);
            resetAutoPlay();
        });
    });

    // Auto-advance every 5 seconds
    function startAutoPlay() {
        autoPlay = setInterval(() => goToSlide(current + 1), 5000);
    }

    function resetAutoPlay() {
        clearInterval(autoPlay);
        startAutoPlay();
    }

    // Start the slider
    slides[0].classList.add('active');
    dots[0] && dots[0].classList.add('active');
    startAutoPlay();

    // Pause on hover (better UX)
    slider.addEventListener('mouseenter', () => clearInterval(autoPlay));
    slider.addEventListener('mouseleave', startAutoPlay);

    // Touch/swipe support for mobile
    let touchStartX = 0;
    slider.addEventListener('touchstart', e => {
        touchStartX = e.changedTouches[0].screenX;
    }, { passive: true });

    slider.addEventListener('touchend', e => {
        const diff = touchStartX - e.changedTouches[0].screenX;
        if (Math.abs(diff) > 50) { // Minimum swipe distance
            if (diff > 0) goToSlide(current + 1);
            else goToSlide(current - 1);
        }
    }, { passive: true });
}

// ============================================================
// BACK TO TOP BUTTON
// ============================================================
function initBackToTop() {
    const btn = document.getElementById('back-to-top');
    if (!btn) return;

    // Show button after scrolling 400px
    window.addEventListener('scroll', function () {
        if (window.scrollY > 400) {
            btn.classList.add('visible');
        } else {
            btn.classList.remove('visible');
        }
    }, { passive: true });

    // Smooth scroll to top when clicked
    btn.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// ============================================================
// SCROLL ANIMATIONS
// Uses IntersectionObserver to trigger animations when elements enter viewport
// ============================================================
function initScrollAnimations() {
    // Only run if browser supports IntersectionObserver
    if (!('IntersectionObserver' in window)) {
        document.querySelectorAll('.scroll-animate').forEach(el => el.classList.add('visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in-view');
                    observer.unobserve(entry.target); // Only animate once
                }
            });
        },
        { threshold: 0.1, rootMargin: '0px 0px -50px 0px' }
    );

    // Observe all animated elements used across templates
    document.querySelectorAll('.fade-up-delay-1, .fade-up-delay-2, .fade-up-delay-3, .scroll-animate').forEach(el => {
        observer.observe(el);
    });

    // Add CSS for in-view state
    const style = document.createElement('style');
    style.textContent = `.in-view { animation: fadeUp 0.6s ease forwards; } .scroll-animate.in-view { opacity: 1 !important; transform: translateY(0) !important; }`;
    document.head.appendChild(style);
}

// ============================================================
// QUANTITY CONTROLS (Cart page and product page)
// ============================================================
function initQuantityControls() {
    // Handle quantity +/- buttons
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.quantity-btn, .qty-btn');
        if (!btn) return;

        // Find the associated input (supports both cart and product detail markup)
        const wrap = btn.closest('.quantity-control, .qty-control');
        const input = wrap ? wrap.querySelector('.quantity-input, .qty-input') : null;
        if (!input) return;

        let value = parseInt(input.value) || 1;
        const max = parseInt(input.max) || 99;
        const min = parseInt(input.min) || 1;

        const isIncrease = btn.dataset.action === 'increase' || btn.classList.contains('qty-plus');
        const isDecrease = btn.dataset.action === 'decrease' || btn.classList.contains('qty-minus');

        if (isIncrease && value < max) {
            value++;
        } else if (isDecrease && value > min) {
            value--;
        }

        input.value = value;

        // Trigger change event so other listeners can react
        input.dispatchEvent(new Event('change'));
    });
}

// ============================================================
// CART ACTIONS (Add, Remove, Update via AJAX)
// ============================================================
function initCartActions() {
    // ADD TO CART buttons
    document.addEventListener('click', function (e) {
        const addBtn = e.target.closest('.add-to-cart-btn');
        if (!addBtn) return;

        e.preventDefault();

        const productId = addBtn.dataset.productId;
        const size      = getSelectedOption('size');
        const color     = getSelectedOption('color');
        const qty       = document.querySelector('.quantity-input, .qty-input')?.value || 1;

        // Basic validation: require size selection if sizes available
        const sizeOptions = document.querySelectorAll('.size-btn');
        if (sizeOptions.length > 0 && !size) {
            showToast('Please select a size before adding to cart.', 'warning');
            // Highlight the size section
            document.querySelector('.size-options')?.classList.add('shake');
            setTimeout(() => document.querySelector('.size-options')?.classList.remove('shake'), 600);
            return;
        }

        // Disable button during request
        addBtn.disabled = true;
        const originalText = addBtn.innerHTML;
        addBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';

        // Send AJAX request to add to cart
        fetch('/luxe-fashion/ajax/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'add',
                product_id: productId,
                size: size,
                color: color,
                quantity: qty
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                updateCartCount(data.cart_count);
            } else {
                showToast(data.message || 'Failed to add to cart.', 'error');
            }
        })
        .catch(() => showToast('An error occurred. Please try again.', 'error'))
        .finally(() => {
            addBtn.disabled = false;
            addBtn.innerHTML = originalText;
        });
    });

    // REMOVE FROM CART buttons
    document.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.cart-remove');
        if (!removeBtn) return;

        e.preventDefault();

        const cartItemId = removeBtn.dataset.cartId;
        const cartItem   = removeBtn.closest('.cart-item');

        if (!confirm('Remove this item from your cart?')) return;

        fetch('/luxe-fashion/ajax/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'remove', cart_id: cartItemId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Animate removal
                cartItem.style.opacity = '0';
                cartItem.style.transform = 'translateX(-20px)';
                setTimeout(() => {
                    cartItem.remove();
                    updateCartTotals(data);
                    updateCartCount(data.cart_count);
                    // Show empty cart message if no items remain
                    const items = document.querySelectorAll('.cart-item');
                    if (items.length === 0) {
                        location.reload();
                    }
                }, 300);
                showToast('Item removed from cart.', 'info');
            }
        });
    });

    // UPDATE QUANTITY on cart page
    document.addEventListener('change', function (e) {
        const input = e.target.closest('.quantity-input[data-cart-id]');
        if (!input) return;

        const cartId = input.dataset.cartId;
        const qty    = parseInt(input.value);

        if (qty < 1 || isNaN(qty)) { input.value = 1; return; }

        fetch('/luxe-fashion/ajax/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'update', cart_id: cartId, quantity: qty })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                updateCartTotals(data);
                updateCartCount(data.cart_count);
                // Update item total
                const row = input.closest('.cart-item');
                if (row) {
                    const total = row.querySelector('.cart-item-total');
                    if (total) total.textContent = data.item_total;
                }
            }
        });
    });
}

/**
 * Update cart count badge in navbar
 */
function updateCartCount(count) {
    let badge = document.getElementById('cart-count');

    if (count > 0) {
        if (!badge) {
            // Create badge if it doesn't exist
            const cartLink = document.querySelector('[aria-label="Shopping Cart"]');
            if (cartLink) {
                badge = document.createElement('span');
                badge.className = 'nav-badge';
                badge.id = 'cart-count';
                cartLink.appendChild(badge);
            }
        }
        if (badge) badge.textContent = count;
    } else if (badge) {
        badge.remove();
    }
}

/**
 * Update cart summary totals after AJAX actions
 */
function updateCartTotals(data) {
    if (data.subtotal !== undefined) {
        const subtotalEl = document.getElementById('cart-subtotal');
        if (subtotalEl) subtotalEl.textContent = data.subtotal;
    }
    if (data.total !== undefined) {
        const totalEl = document.getElementById('cart-total');
        if (totalEl) totalEl.textContent = data.total;
    }
    if (data.shipping !== undefined) {
        const shippingEl = document.getElementById('cart-shipping');
        if (shippingEl) shippingEl.textContent = data.shipping;
    }
}

// ============================================================
// WISHLIST ACTIONS (Toggle via AJAX)
// ============================================================
function initWishlistActions() {
    document.addEventListener('click', function (e) {
        const wishBtn = e.target.closest('.wishlist-btn, .product-card-wishlist, .wishlist-toggle');
        if (!wishBtn) return;

        e.preventDefault();
        e.stopPropagation(); // Prevent card click navigating to product page

        const productId = wishBtn.dataset.productId || wishBtn.dataset.id;
        if (!productId) return;

        // Optimistic UI: toggle the button immediately
        wishBtn.classList.toggle('active');
        const icon = wishBtn.querySelector('i');
        if (icon) {
            icon.classList.toggle('fas');
            icon.classList.toggle('far');
        }

        fetch('/luxe-fashion/ajax/wishlist.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'toggle', product_id: productId })
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                // Revert if request failed (e.g., user not logged in)
                wishBtn.classList.toggle('active');
                if (icon) { icon.classList.toggle('fas'); icon.classList.toggle('far'); }
                if (data.redirect) {
                    showToast('Please log in to save items to your wishlist.', 'info');
                    setTimeout(() => window.location.href = data.redirect, 1500);
                } else {
                    showToast(data.message || 'Error updating wishlist.', 'error');
                }
            } else {
                showToast(data.message, data.action === 'added' ? 'success' : 'info');
            }
        })
        .catch(() => {
            // Revert on network error
            wishBtn.classList.toggle('active');
        });
    });
}

// ============================================================
// NEWSLETTER FORM (AJAX submit)
// ============================================================
function initNewsletterForm() {
    const form = document.getElementById('newsletter-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const emailInput = form.querySelector('[name="email"]');
        const email      = emailInput ? emailInput.value.trim() : '';
        const submitBtn  = form.querySelector('.newsletter-btn');
        const csrfInput  = form.querySelector('[name="csrf_token"]');
        const csrfToken  = csrfInput ? csrfInput.value : '';

        if (!email || !isValidEmail(email)) {
            showToast('Please enter a valid email address.', 'error');
            return;
        }

        // Disable submit during request
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Subscribing...';
        }

        fetch('/luxe-fashion/ajax/newsletter.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, csrf_token: csrfToken })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(data.message || 'You\'re subscribed! Welcome to the LUXE family.', 'success');
                form.reset();
            } else {
                showToast(data.message || 'Subscription failed. Try again.', 'error');
            }
        })
        .catch(() => showToast('An error occurred. Please try again.', 'error'))
        .finally(() => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Subscribe';
            }
        });
    });
}

// ============================================================
// PRODUCT IMAGE GALLERY (Detail page)
// ============================================================
function initProductGallery() {
    const mainImg = document.getElementById('gallery-main-img');
    const thumbs  = document.querySelectorAll('.gallery-thumb');

    if (!mainImg || thumbs.length === 0) return;

    thumbs.forEach(thumb => {
        thumb.addEventListener('click', function () {
            // Update main image
            const newSrc = this.dataset.full || this.querySelector('img')?.src;
            if (newSrc) {
                // Fade effect
                mainImg.style.opacity = '0';
                setTimeout(() => {
                    mainImg.src = newSrc;
                    mainImg.style.opacity = '1';
                }, 200);
            }

            // Update active thumb
            thumbs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
        });
    });

    // Smooth fade for main image
    mainImg.style.transition = 'opacity 0.2s ease';
}

// ============================================================
// PRODUCT TABS (Details, Reviews, etc.)
// ============================================================
function initProductTabs() {
    const tabBtns  = document.querySelectorAll('.tab-btn');
    const tabPanels = document.querySelectorAll('.tab-panel');

    if (tabBtns.length === 0) return;

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const targetTab = this.dataset.tab;

            // Remove active from all
            tabBtns.forEach(b => b.classList.remove('active'));
            tabPanels.forEach(p => p.classList.remove('active'));

            // Add active to clicked
            this.classList.add('active');
            const panel = document.getElementById(`tab-${targetTab}`);
            if (panel) panel.classList.add('active');
        });
    });
}

// ============================================================
// FILTER SIDEBAR (Products page mobile toggle)
// ============================================================
function initFilterSidebar() {
    const filterToggle = document.getElementById('filter-toggle');
    const filterSidebar = document.querySelector('.filter-sidebar');

    if (!filterToggle || !filterSidebar) return;

    filterToggle.addEventListener('click', function () {
        filterSidebar.classList.toggle('open');
        this.textContent = filterSidebar.classList.contains('open') ? 'Hide Filters' : 'Show Filters';
    });
}

// ============================================================
// PRICE RANGE SLIDER (Filter sidebar)
// ============================================================
function initPriceRange() {
    const priceMin = document.getElementById('price-min');
    const priceMax = document.getElementById('price-max');
    const minLabel = document.getElementById('price-min-label');
    const maxLabel = document.getElementById('price-max-label');

    if (!priceMin || !priceMax) return;

    function updatePriceDisplay() {
        if (minLabel) minLabel.textContent = '$' + priceMin.value;
        if (maxLabel) maxLabel.textContent = '$' + priceMax.value;
    }

    priceMin.addEventListener('input', function () {
        // Ensure min doesn't exceed max
        if (parseInt(this.value) > parseInt(priceMax.value)) {
            this.value = priceMax.value;
        }
        updatePriceDisplay();
    });

    priceMax.addEventListener('input', function () {
        if (parseInt(this.value) < parseInt(priceMin.value)) {
            this.value = priceMin.value;
        }
        updatePriceDisplay();
    });

    updatePriceDisplay();
}

// ============================================================
// COUPON CODE (Cart page)
// ============================================================
function applyCoupon() {
    const input = document.getElementById('coupon-input');
    if (!input) return;

    const code = input.value.trim();
    if (!code) { showToast('Please enter a coupon code.', 'warning'); return; }

    fetch('/luxe-fashion/ajax/coupon.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ code })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast(`Coupon applied! You saved ${data.discount}.`, 'success');
            // Update totals
            if (data.total) document.getElementById('cart-total').textContent = data.total;
            if (data.discount_row) {
                document.getElementById('discount-row').style.display = 'flex';
                document.getElementById('cart-discount').textContent = '-' + data.discount;
            }
        } else {
            showToast(data.message || 'Invalid coupon code.', 'error');
        }
    });
}

// ============================================================
// SIZE & COLOR SELECTION (Product detail page)
// ============================================================
function initSizeColorSelections() {
    // Size buttons
    document.querySelectorAll('.size-btn:not(.out-of-stock)').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
        });
    });

    // Color buttons
    document.querySelectorAll('.color-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
        });
    });
}

// Run size/color init (these elements may be on product pages only)
document.addEventListener('DOMContentLoaded', initSizeColorSelections);

/**
 * Get currently selected size or color option
 */
function getSelectedOption(type) {
    const selected = document.querySelector(`.${type}-btn.selected`);
    return selected ? selected.dataset.value || selected.textContent.trim() : null;
}

// ============================================================
// TOAST NOTIFICATIONS
// Called as: showToast('Your message', 'success'|'error'|'warning'|'info')
// ============================================================
function showToast(message, type = 'info', duration = 4000) {
    const container = document.getElementById('toast-container');
    if (!container) return;

    // Icon map
    const icons = {
        success: 'fas fa-check-circle',
        error:   'fas fa-exclamation-circle',
        warning: 'fas fa-exclamation-triangle',
        info:    'fas fa-info-circle'
    };

    const titles = { success: 'Success', error: 'Error', warning: 'Warning', info: 'Notice' };

    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <i class="toast-icon ${icons[type] || icons.info}"></i>
        <div class="toast-body">
            <div class="toast-title">${titles[type] || 'Notice'}</div>
            <div class="toast-message">${escHtml(message)}</div>
        </div>
        <button class="toast-close" onclick="removeToast(this.parentElement)" aria-label="Close">×</button>
    `;

    container.appendChild(toast);

    // Auto-remove after duration
    setTimeout(() => removeToast(toast), duration);
}

function removeToast(toast) {
    if (!toast || !toast.parentElement) return;
    toast.classList.add('removing');
    setTimeout(() => toast.remove(), 300);
}

// ============================================================
// FORM VALIDATION
// ============================================================

/**
 * Validate an email address format
 */
function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

/**
 * Validate a password (min 8 chars, has letter and number)
 */
function isValidPassword(password) {
    return password.length >= 8 && /[a-zA-Z]/.test(password) && /[0-9]/.test(password);
}

/**
 * Show validation error on a form field
 */
function showFieldError(input, message) {
    input.classList.add('error');
    let errorEl = input.nextElementSibling;
    if (!errorEl || !errorEl.classList.contains('form-error')) {
        errorEl = document.createElement('span');
        errorEl.className = 'form-error';
        input.insertAdjacentElement('afterend', errorEl);
    }
    errorEl.textContent = message;
}

/**
 * Clear validation error on a form field
 */
function clearFieldError(input) {
    input.classList.remove('error');
    const errorEl = input.nextElementSibling;
    if (errorEl && errorEl.classList.contains('form-error')) {
        errorEl.remove();
    }
}

// Real-time validation: clear errors as user types
document.addEventListener('input', function (e) {
    if (e.target.classList.contains('form-control')) {
        clearFieldError(e.target);
    }
});

// ============================================================
// CHECKOUT FORM VALIDATION
// ============================================================
function validateCheckout() {
    const required = document.querySelectorAll('#checkout-form [required]');
    let valid = true;

    required.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'This field is required.');
            if (valid) field.focus();
            valid = false;
        } else if (field.type === 'email' && !isValidEmail(field.value)) {
            showFieldError(field, 'Please enter a valid email address.');
            valid = false;
        }
    });

    return valid;
}

// ============================================================
// REGISTER FORM VALIDATION
// ============================================================
document.addEventListener('submit', function (e) {
    const form = e.target;

    if (form.id === 'register-form') {
        const password  = form.querySelector('[name="password"]');
        const confirm   = form.querySelector('[name="confirm_password"]');
        let valid = true;

        if (password && !isValidPassword(password.value)) {
            showFieldError(password, 'Password must be at least 8 characters with letters and numbers.');
            valid = false;
        }

        if (confirm && password && confirm.value !== password.value) {
            showFieldError(confirm, 'Passwords do not match.');
            valid = false;
        }

        if (!valid) e.preventDefault();
    }
});

// ============================================================
// UTILITY FUNCTIONS
// ============================================================

/**
 * Escape HTML special characters to prevent XSS
 */
function escHtml(str) {
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(str || ''));
    return div.innerHTML;
}

/**
 * Format price as currency string
 */
function formatPrice(amount) {
    return '$' + parseFloat(amount).toFixed(2);
}

/**
 * Show/hide loading spinner on a button
 */
function setButtonLoading(btn, loading = true) {
    if (loading) {
        btn.dataset.originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
        btn.disabled = true;
    } else {
        btn.innerHTML = btn.dataset.originalText || btn.innerHTML;
        btn.disabled = false;
    }
}

// ============================================================
// MAKE FUNCTIONS AVAILABLE GLOBALLY
// Some are called from inline HTML (onclick attributes)
// ============================================================
window.showToast    = showToast;
window.removeToast  = removeToast;
window.applyCoupon  = applyCoupon;
window.validateCheckout = validateCheckout;
