<?php
/**
 * LUXE FASHION - Shopping Cart
 */
require_once '../includes/config.php';

$pageTitle = 'Shopping Cart';

// Get cart items
if (isLoggedIn()) {
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.main_image, p.stock,
               COALESCE(p.sale_price, p.price) AS current_price
        FROM cart c JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
} else {
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.main_image, p.stock,
               COALESCE(p.sale_price, p.price) AS current_price
        FROM cart c JOIN products p ON c.product_id = p.id
        WHERE c.session_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([session_id()]);
}
$items = $stmt->fetchAll();

// Calculate totals
$subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
$shipping = ($subtotal >= FREE_SHIPPING_THRESHOLD || $subtotal == 0) ? 0 : SHIPPING_COST;
$tax      = $subtotal * TAX_RATE;
$total    = $subtotal + $shipping + $tax;

// Handle coupon
$coupon     = null;
$discount   = 0;
$couponCode = null;

if (!empty($_SESSION['coupon_code'])) {
    $cStmt = $pdo->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1 AND (expires_at IS NULL OR expires_at > NOW()) AND (max_uses IS NULL OR used_count < max_uses)");
    $cStmt->execute([$_SESSION['coupon_code']]);
    $coupon = $cStmt->fetch() ?: null;
    if ($coupon && (!$coupon['min_order'] || $subtotal >= $coupon['min_order'])) {
        $couponCode = $coupon['code'];
        $discount   = $coupon['type'] === 'percentage'
            ? $subtotal * ($coupon['value'] / 100)
            : min($coupon['value'], $subtotal);
        $total -= $discount;
    } else {
        $coupon = null;
        unset($_SESSION['coupon_code']);   // no longer valid (e.g. cart below minimum)
    }
}

require_once '../includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1 class="page-title">Shopping Cart</h1>
        <nav class="breadcrumb-nav"><a href="<?= SITE_URL ?>/">Home</a> <span>/</span> <span>Cart</span></nav>
    </div>
</section>

<section class="section cart-section">
    <div class="container">
        <?php if ($items): ?>
        <div class="cart-layout">
            <!-- Cart Items -->
            <div class="cart-items">
                <div class="cart-header-row">
                    <span>Product</span><span>Price</span><span>Qty</span><span>Total</span><span></span>
                </div>
                <?php foreach ($items as $item): ?>
                <div class="cart-row" id="cart-row-<?= $item['id'] ?>">
                    <div class="cart-product">
                        <a href="<?= SITE_URL ?>/pages/product.php?id=<?= $item['product_id'] ?>">
                            <img src="<?= e(getProductImage($item['main_image'])) ?>" alt="<?= e($item['name']) ?>" class="cart-img">
                        </a>
                        <div class="cart-product-info">
                            <a href="<?= SITE_URL ?>/pages/product.php?id=<?= $item['product_id'] ?>" class="cart-product-name"><?= e($item['name']) ?></a>
                            <?php if ($item['size']): ?><span class="cart-variant">Size: <?= e($item['size']) ?></span><?php endif; ?>
                            <?php if ($item['color']): ?><span class="cart-variant">Color: <?= e($item['color']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="cart-price"><?= formatPrice($item['price']) ?></div>
                    <div class="cart-qty">
                        <div class="qty-control qty-sm">
                            <button class="qty-btn cart-qty-btn" data-id="<?= $item['id'] ?>" data-action="decrease">-</button>
                            <span class="qty-display" id="qty-<?= $item['id'] ?>"><?= $item['quantity'] ?></span>
                            <button class="qty-btn cart-qty-btn" data-id="<?= $item['id'] ?>" data-action="increase">+</button>
                        </div>
                    </div>
                    <div class="cart-line-total" id="line-total-<?= $item['id'] ?>"><?= formatPrice($item['price'] * $item['quantity']) ?></div>
                    <div class="cart-remove">
                        <button class="cart-remove-btn" data-id="<?= $item['id'] ?>" title="Remove">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>

                <div class="cart-footer-row">
                    <a href="<?= SITE_URL ?>/pages/products.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                    <button class="btn btn-ghost" id="clear-cart-btn">Clear Cart</button>
                </div>
            </div>

            <!-- Order Summary -->
            <aside class="cart-summary">
                <h3 class="summary-title">Order Summary</h3>

                <!-- Coupon Code -->
                <div class="coupon-section">
                    <form method="POST" action="<?= SITE_URL ?>/ajax/coupon.php" id="coupon-form">
                        <div class="coupon-input-group">
                            <input type="text" name="code" placeholder="Coupon code"
                                   class="form-control" value="">
                            <button type="submit" class="btn btn-sm btn-outline">Apply</button>
                        </div>
                    </form>
                    <p class="coupon-applied" id="coupon-applied-msg" style="<?= $coupon ? '' : 'display:none;' ?>">
                        <i class="fas fa-check-circle"></i> Coupon "<span id="coupon-code-text"><?= e($couponCode ?? '') ?></span>" applied!
                    </p>
                </div>

                <div class="summary-lines">
                    <div class="summary-line">
                        <span>Subtotal</span>
                        <span id="summary-subtotal"><?= formatPrice($subtotal) ?></span>
                    </div>
                    <div class="summary-line discount-line" id="discount-line" style="<?= $discount > 0 ? '' : 'display:none;' ?>">
                        <span>Discount</span>
                        <span id="summary-discount">−<?= formatPrice($discount) ?></span>
                    </div>
                    <div class="summary-line">
                        <span>Shipping</span>
                        <span id="summary-shipping"><?= $shipping > 0 ? formatPrice($shipping) : 'FREE' ?></span>
                    </div>
                    <div class="summary-line">
                        <span>Tax (<?= ($tax_rate = TAX_RATE * 100) ?>%)</span>
                        <span id="summary-tax"><?= formatPrice($tax) ?></span>
                    </div>
                    <div class="summary-line summary-total">
                        <span>Total</span>
                        <span id="summary-total"><?= formatPrice($total) ?></span>
                    </div>
                </div>

                <?php if ($shipping == 0 && $subtotal > 0): ?>
                <p class="free-shipping-note"><i class="fas fa-truck"></i> You qualify for free shipping!</p>
                <?php elseif ($subtotal > 0): ?>
                <p class="free-shipping-note">Add <?= formatPrice(FREE_SHIPPING_THRESHOLD - $subtotal) ?> more for free shipping</p>
                <?php endif; ?>

                <a href="<?= SITE_URL ?>/pages/checkout.php" class="btn btn-primary btn-full btn-lg">
                    Proceed to Checkout <i class="fas fa-arrow-right"></i>
                </a>

                <div class="secure-checkout">
                    <i class="fas fa-lock"></i> Secure checkout
                </div>
            </aside>
        </div>

        <?php else: ?>
        <div class="empty-cart">
            <i class="fas fa-shopping-bag empty-icon"></i>
            <h2>Your cart is empty</h2>
            <p>Looks like you haven't added anything yet.</p>
            <a href="<?= SITE_URL ?>/pages/products.php" class="btn btn-primary btn-lg">Start Shopping</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
// Cart quantity update
document.querySelectorAll('.cart-qty-btn').forEach(btn => {
    btn.addEventListener('click', async function() {
        const id = this.dataset.id;
        const action = this.dataset.action;
        const res = await fetch('<?= SITE_URL ?>/ajax/cart.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({action: action === 'increase' ? 'increase' : 'decrease', cart_id: id})
        });
        const data = await res.json();
        if (data.success) {
            if (data.removed) {
                document.getElementById('cart-row-' + id)?.remove();
            } else {
                document.getElementById('qty-' + id).textContent = data.quantity;
                document.getElementById('line-total-' + id).textContent = '$' + data.line_total;
            }
            document.getElementById('summary-subtotal').textContent = '$' + data.subtotal;
            document.getElementById('summary-total').textContent    = '$' + data.total;
            updateCartCount(data.cart_count);
            if (data.cart_count === 0) location.reload();
        }
    });
});

// Remove item
document.querySelectorAll('.cart-remove-btn').forEach(btn => {
    btn.addEventListener('click', async function() {
        const id = this.dataset.id;
        const res = await fetch('<?= SITE_URL ?>/ajax/cart.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({action:'remove', cart_id: id})
        });
        const data = await res.json();
        if (data.success) {
            document.getElementById('cart-row-' + id)?.remove();
            updateCartCount(data.cart_count);
            if (data.cart_count === 0) location.reload();
        }
    });
});

// Clear cart
document.getElementById('clear-cart-btn')?.addEventListener('click', async () => {
    if (!confirm('Clear your entire cart?')) return;
    const res = await fetch('<?= SITE_URL ?>/ajax/cart.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({action:'clear'})
    });
    const data = await res.json();
    if (data.success) location.reload();
});

// Coupon
document.getElementById('coupon-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const code = e.target.code.value.trim();
    const res  = await fetch('<?= SITE_URL ?>/ajax/coupon.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({code})
    });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) {
        const money = (v) => '$' + parseFloat(v || 0).toFixed(2);
        document.getElementById('summary-subtotal').textContent = money(data.subtotal);
        document.getElementById('summary-tax').textContent = money(data.tax);
        document.getElementById('summary-total').textContent = money(data.total);
        document.getElementById('summary-shipping').textContent = parseFloat(data.shipping || 0) > 0 ? money(data.shipping) : 'FREE';

        const discountLine = document.getElementById('discount-line');
        const discountText = document.getElementById('summary-discount');
        if (discountLine && discountText) {
            discountLine.style.display = 'flex';
            discountText.textContent = '−' + money(data.discount);
        }

        const msg = document.getElementById('coupon-applied-msg');
        const codeText = document.getElementById('coupon-code-text');
        if (msg) msg.style.display = 'block';
        if (codeText) codeText.textContent = data.code || code.toUpperCase();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>

