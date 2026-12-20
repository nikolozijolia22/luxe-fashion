<?php
/**
 * LUXE FASHION - Order Success
 */
require_once '../includes/config.php';
$pageTitle = 'Order Confirmed';

$orderNumber = $_GET['order'] ?? '';
if (!$orderNumber) redirect(SITE_URL . '/');

$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();
if (!$order) redirect(SITE_URL . '/');

$orderItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$orderItems->execute([$order['id']]);
$orderItems = $orderItems->fetchAll();

require_once '../includes/header.php';
?>

<section class="section order-success-section">
    <div class="container">
        <div class="order-success-card">
            <div class="success-icon"><i class="fas fa-check-circle"></i></div>
            <h1>Order Confirmed!</h1>
            <p class="success-message">Thank you for your purchase. Your order has been placed successfully.</p>
            <div class="order-number-badge">Order #<?= e($order['order_number']) ?></div>

            <div class="order-details-grid">
                <div class="order-detail-item">
                    <span class="detail-label">Date</span>
                    <span><?= date('M j, Y', strtotime($order['created_at'])) ?></span>
                </div>
                <div class="order-detail-item">
                    <span class="detail-label">Status</span>
                    <span class="status-badge status-<?= e($order['status']) ?>"><?= ucfirst(e($order['status'])) ?></span>
                </div>
                <div class="order-detail-item">
                    <span class="detail-label">Payment</span>
                    <span><?= ucfirst(e($order['payment_method'])) ?></span>
                </div>
                <div class="order-detail-item">
                    <span class="detail-label">Total</span>
                    <strong><?= formatPrice($order['total']) ?></strong>
                </div>
            </div>

            <div class="success-items">
                <h3>Items Ordered</h3>
                <?php foreach ($orderItems as $item): ?>
                <div class="success-item-row">
                    <span><?= e($item['product_name']) ?> × <?= $item['quantity'] ?></span>
                    <span><?= formatPrice($item['total_price']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="success-address">
                <h3>Shipping To</h3>
                <p><?= e($order['shipping_first_name']) ?> <?= e($order['shipping_last_name']) ?><br>
                   <?= e($order['shipping_address']) ?><br>
                   <?= e($order['shipping_city']) ?>, <?= e($order['shipping_zip']) ?></p>
            </div>

            <div class="success-actions">
                <?php if (isLoggedIn()): ?>
                <a href="<?= SITE_URL ?>/pages/orders.php" class="btn btn-outline">View My Orders</a>
                <?php endif; ?>
                <a href="<?= SITE_URL ?>/pages/products.php" class="btn btn-primary">Continue Shopping</a>
            </div>
        </div>
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>
