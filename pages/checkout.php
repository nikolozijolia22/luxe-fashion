<?php
/**
 * LUXE FASHION - Checkout
 */
require_once '../includes/config.php';

$pageTitle = 'Checkout';

// Get cart
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT c.*, p.name, p.main_image, p.stock FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=?");
    $stmt->execute([$_SESSION['user_id']]);
} else {
    $stmt = $pdo->prepare("SELECT c.*, p.name, p.main_image, p.stock FROM cart c JOIN products p ON c.product_id=p.id WHERE c.session_id=?");
    $stmt->execute([session_id()]);
}
$items = $stmt->fetchAll();

if (!$items) { redirect(SITE_URL . '/pages/cart.php'); }

// Totals
$subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
$shipping = ($subtotal >= FREE_SHIPPING_THRESHOLD) ? 0 : SHIPPING_COST;
$tax      = $subtotal * TAX_RATE;
$discount = 0;

// Coupon
$coupon = null;
if (!empty($_SESSION['coupon_code'])) {
    $cStmt = $pdo->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1");
    $cStmt->execute([$_SESSION['coupon_code']]);
    $coupon = $cStmt->fetch();
    if ($coupon) {
        $discount = $coupon['type'] === 'percentage' ? $subtotal * ($coupon['value']/100) : min($coupon['value'], $subtotal);
    }
}
$total = $subtotal + $shipping + $tax - $discount;

// Pre-fill with user data
$user = [];
if (isLoggedIn()) {
    $uStmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $uStmt->execute([$_SESSION['user_id']]);
    $user = $uStmt->fetch() ?: [];
}

// Process order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) { setFlash('error','Security check failed.'); redirect(SITE_URL.'/pages/checkout.php'); }

    $fn     = trim($_POST['first_name'] ?? '');
    $ln     = trim($_POST['last_name']  ?? '');
    $email  = trim($_POST['email']      ?? '');
    $phone  = trim($_POST['phone']      ?? '');
    $addr   = trim($_POST['address']    ?? '');
    $city   = trim($_POST['city']       ?? '');
    $country= trim($_POST['country']    ?? 'US');
    $zip    = trim($_POST['zip']        ?? '');
    $method = $_POST['payment_method']  ?? 'card';

    if (!$fn || !$ln || !$email || !$addr || !$city || !$zip) {
        setFlash('error','Please fill in all required fields.');
        redirect(SITE_URL . '/pages/checkout.php');
    }

    $orderNumber = generateOrderNumber();
    $orderStmt = $pdo->prepare("
        INSERT INTO orders (order_number, user_id, status, payment_status, payment_method,
            shipping_first_name, shipping_last_name, shipping_email, shipping_phone,
            shipping_address, shipping_city, shipping_country, shipping_zip,
            subtotal, shipping_cost, tax, discount, total, coupon_code, notes)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");
    $orderStmt->execute([
        $orderNumber,
        isLoggedIn() ? $_SESSION['user_id'] : null,
        'pending', 'pending', $method,
        $fn, $ln, $email, $phone,
        $addr, $city, $country, $zip,
        $subtotal, $shipping, $tax, $discount, $total,
        $coupon ? $_SESSION['coupon_code'] : null,
        trim($_POST['notes'] ?? '')
    ]);
    $orderId = $pdo->lastInsertId();

    // Insert order items
    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, total_price, size, color) VALUES (?,?,?,?,?,?,?,?)");
    foreach ($items as $item) {
        $itemStmt->execute([$orderId, $item['product_id'], $item['name'], $item['quantity'], $item['price'], $item['price']*$item['quantity'], $item['size'], $item['color']]);
        $pdo->prepare("UPDATE products SET stock=stock-? WHERE id=?")->execute([$item['quantity'], $item['product_id']]);
    }

    // Clear cart
    if (isLoggedIn()) $pdo->prepare("DELETE FROM cart WHERE user_id=?")->execute([$_SESSION['user_id']]);
    else $pdo->prepare("DELETE FROM cart WHERE session_id=?")->execute([session_id()]);
    unset($_SESSION['coupon_code']);

    redirect(SITE_URL . '/pages/order-success.php?order=' . urlencode($orderNumber));
}

require_once '../includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1 class="page-title">Checkout</h1>
        <nav class="breadcrumb-nav">
            <a href="<?= SITE_URL ?>/">Home</a> <span>/</span>
            <a href="<?= SITE_URL ?>/pages/cart.php">Cart</a> <span>/</span>
            <span>Checkout</span>
        </nav>
    </div>
</section>

<!-- Checkout steps indicator -->
<div class="checkout-steps">
    <div class="container">
        <div class="steps-bar">
            <div class="step done"><i class="fas fa-check"></i> Cart</div>
            <div class="step active"><i class="fas fa-map-marker-alt"></i> Shipping</div>
            <div class="step"><i class="fas fa-credit-card"></i> Payment</div>
            <div class="step"><i class="fas fa-check-circle"></i> Confirm</div>
        </div>
    </div>
</div>

<section class="section checkout-section">
    <div class="container">
        <form method="POST" id="checkout-form">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="checkout-layout">

                <!-- Left: Shipping + Payment -->
                <div class="checkout-left">

                    <!-- Shipping Address -->
                    <div class="checkout-card">
                        <h3 class="checkout-card-title"><i class="fas fa-map-marker-alt"></i> Shipping Address</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" class="form-control" required
                                       value="<?= e($user['first_name'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" class="form-control" required
                                       value="<?= e($user['last_name'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Email Address *</label>
                                <input type="email" name="email" class="form-control" required
                                       value="<?= e($user['email'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control"
                                       value="<?= e($user['phone'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Street Address *</label>
                            <input type="text" name="address" class="form-control" required
                                   value="<?= e($user['address'] ?? '') ?>">
                        </div>
                        <div class="form-row three-col">
                            <div class="form-group">
                                <label class="form-label">City *</label>
                                <input type="text" name="city" class="form-control" required
                                       value="<?= e($user['city'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Country</label>
                                <select name="country" class="form-control">
                                    <option value="US" <?= ($user['country']??'US')==='US'?'selected':'' ?>>United States</option>
                                    <option value="GB" <?= ($user['country']??'')==='GB'?'selected':'' ?>>United Kingdom</option>
                                    <option value="CA" <?= ($user['country']??'')==='CA'?'selected':'' ?>>Canada</option>
                                    <option value="AU" <?= ($user['country']??'')==='AU'?'selected':'' ?>>Australia</option>
                                    <option value="DE" <?= ($user['country']??'')==='DE'?'selected':'' ?>>Germany</option>
                                    <option value="FR" <?= ($user['country']??'')==='FR'?'selected':'' ?>>France</option>
                                    <option value="GE" <?= ($user['country']??'')==='GE'?'selected':'' ?>>Georgia</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">ZIP Code *</label>
                                <input type="text" name="zip" class="form-control" required
                                       value="<?= e($user['zip_code'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Order Notes (optional)</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Special instructions..."></textarea>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="checkout-card">
                        <h3 class="checkout-card-title"><i class="fas fa-credit-card"></i> Payment Method</h3>
                        <div class="payment-options">
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="card" checked>
                                <span class="payment-option-content">
                                    <i class="far fa-credit-card"></i>
                                    <strong>Credit / Debit Card</strong>
                                    <span class="payment-icons">
                                        <i class="fab fa-cc-visa"></i>
                                        <i class="fab fa-cc-mastercard"></i>
                                        <i class="fab fa-cc-amex"></i>
                                    </span>
                                </span>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="paypal">
                                <span class="payment-option-content">
                                    <i class="fab fa-paypal"></i>
                                    <strong>PayPal</strong>
                                </span>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="cod">
                                <span class="payment-option-content">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <strong>Cash on Delivery</strong>
                                </span>
                            </label>
                        </div>
                        <!-- Card fields (demo only) -->
                        <div class="card-fields" id="card-fields">
                            <div class="form-group">
                                <label class="form-label">Card Number</label>
                                <input type="text" class="form-control" placeholder="1234 5678 9012 3456" maxlength="19" id="card-number-input">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Expiry</label>
                                    <input type="text" class="form-control" placeholder="MM/YY" maxlength="5">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">CVV</label>
                                    <input type="text" class="form-control" placeholder="123" maxlength="4">
                                </div>
                            </div>
                            <p class="demo-notice"><i class="fas fa-info-circle"></i> Demo only – no real payment processed.</p>
                        </div>
                    </div>
                </div>

                <!-- Right: Order Summary -->
                <aside class="checkout-summary">
                    <h3 class="summary-title">Your Order</h3>
                    <div class="checkout-items-list">
                        <?php foreach ($items as $item): ?>
                        <div class="checkout-item">
                            <div class="checkout-item-img-wrap">
                                <img src="<?= e(getProductImage($item['main_image'])) ?>" alt="<?= e($item['name']) ?>" class="checkout-item-img">
                                <span class="checkout-item-qty"><?= $item['quantity'] ?></span>
                            </div>
                            <div class="checkout-item-info">
                                <p class="checkout-item-name"><?= e($item['name']) ?></p>
                                <?php if ($item['size']): ?><small>Size: <?= e($item['size']) ?></small><?php endif; ?>
                                <?php if ($item['color']): ?><small> / <?= e($item['color']) ?></small><?php endif; ?>
                            </div>
                            <span class="checkout-item-price"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="summary-lines">
                        <div class="summary-line"><span>Subtotal</span><span><?= formatPrice($subtotal) ?></span></div>
                        <?php if ($discount > 0): ?><div class="summary-line discount-line"><span>Discount</span><span>−<?= formatPrice($discount) ?></span></div><?php endif; ?>
                        <div class="summary-line"><span>Shipping</span><span><?= $shipping > 0 ? formatPrice($shipping) : 'FREE' ?></span></div>
                        <div class="summary-line"><span>Tax</span><span><?= formatPrice($tax) ?></span></div>
                        <div class="summary-line summary-total"><span>Total</span><span><?= formatPrice($total) ?></span></div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full btn-lg">
                        <i class="fas fa-lock"></i> Place Order · <?= formatPrice($total) ?>
                    </button>
                    <p class="checkout-terms">By placing your order, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.</p>
                </aside>
            </div>
        </form>
    </div>
</section>

<script>
// Toggle card fields visibility
document.querySelectorAll('input[name="payment_method"]').forEach(r => {
    r.addEventListener('change', function() {
        document.getElementById('card-fields').style.display = this.value === 'card' ? 'block' : 'none';
    });
});

// Card number formatting
document.getElementById('card-number-input')?.addEventListener('input', function() {
    this.value = this.value.replace(/\D/g,'').replace(/(\d{4})(?=\d)/g,'$1 ').trim();
});
</script>

<?php require_once '../includes/footer.php'; ?>
