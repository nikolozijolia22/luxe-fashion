<?php
/**
 * LUXE FASHION - Order History
 */
require_once '../includes/config.php';

if (!isLoggedIn()) redirect(SITE_URL . '/pages/login.php');

$pageTitle = 'My Orders';

$orders = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
$orders->execute([$_SESSION['user_id']]);
$orders = $orders->fetchAll();

// Single order view
$viewOrder = null;
if (isset($_GET['view'])) {
    $vStmt = $pdo->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
    $vStmt->execute([(int)$_GET['view'], $_SESSION['user_id']]);
    $viewOrder = $vStmt->fetch();
    if ($viewOrder) {
        $vItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
        $vItems->execute([$viewOrder['id']]);
        $viewOrder['items'] = $vItems->fetchAll();
    }
}

require_once '../includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1 class="page-title">My Orders</h1>
        <nav class="breadcrumb-nav"><a href="<?= SITE_URL ?>/">Home</a> <span>/</span> <span>Orders</span></nav>
    </div>
</section>

<section class="section account-section">
    <div class="container">
        <div class="account-layout">
            <?php include '../includes/account-nav.php'; ?>
            <div class="account-content">

                <?php if ($viewOrder): ?>
                <!-- Single Order Detail -->
                <div class="order-detail-header">
                    <a href="<?= SITE_URL ?>/pages/orders.php" class="btn btn-sm btn-outline"><i class="fas fa-arrow-left"></i> Back to Orders</a>
                    <h2>Order #<?= e($viewOrder['order_number']) ?></h2>
                </div>

                <div class="order-detail-grid">
                    <div class="order-detail-card">
                        <h4>Order Info</h4>
                        <p><strong>Date:</strong> <?= date('M j, Y', strtotime($viewOrder['created_at'])) ?></p>
                        <p><strong>Status:</strong> <span class="status-badge status-<?= e($viewOrder['status']) ?>"><?= ucfirst(e($viewOrder['status'])) ?></span></p>
                        <p><strong>Payment:</strong> <?= ucfirst(e($viewOrder['payment_method'])) ?></p>
                        <p><strong>Payment Status:</strong> <?= ucfirst(e($viewOrder['payment_status'])) ?></p>
                    </div>
                    <div class="order-detail-card">
                        <h4>Shipping Address</h4>
                        <p><?= e($viewOrder['shipping_first_name']) ?> <?= e($viewOrder['shipping_last_name']) ?></p>
                        <p><?= e($viewOrder['shipping_address']) ?></p>
                        <p><?= e($viewOrder['shipping_city']) ?>, <?= e($viewOrder['shipping_zip']) ?></p>
                        <p><?= e($viewOrder['shipping_country']) ?></p>
                    </div>
                </div>

                <div class="order-items-table">
                    <table class="data-table">
                        <thead><tr><th>Product</th><th>Size</th><th>Color</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr></thead>
                        <tbody>
                        <?php foreach ($viewOrder['items'] as $item): ?>
                        <tr>
                            <td><?= e($item['product_name']) ?></td>
                            <td><?= e($item['size'] ?? '—') ?></td>
                            <td><?= e($item['color'] ?? '—') ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td><?= formatPrice($item['unit_price']) ?></td>
                            <td><?= formatPrice($item['total_price']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="order-summary-totals">
                    <div class="summary-line"><span>Subtotal</span><span><?= formatPrice($viewOrder['subtotal']) ?></span></div>
                    <?php if ($viewOrder['discount'] > 0): ?><div class="summary-line"><span>Discount</span><span>−<?= formatPrice($viewOrder['discount']) ?></span></div><?php endif; ?>
                    <div class="summary-line"><span>Shipping</span><span><?= $viewOrder['shipping_cost']>0 ? formatPrice($viewOrder['shipping_cost']) : 'FREE' ?></span></div>
                    <div class="summary-line"><span>Tax</span><span><?= formatPrice($viewOrder['tax']) ?></span></div>
                    <div class="summary-line summary-total"><span>Total</span><span><?= formatPrice($viewOrder['total']) ?></span></div>
                </div>

                <?php else: ?>
                <!-- Orders List -->
                <?php if ($orders): ?>
                <div class="orders-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>Order #</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><strong><?= e($o['order_number']) ?></strong></td>
                            <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                            <td>
                                <?php
                                $iCount = $pdo->prepare("SELECT SUM(quantity) FROM order_items WHERE order_id=?");
                                $iCount->execute([$o['id']]);
                                echo (int)$iCount->fetchColumn();
                                ?> item(s)
                            </td>
                            <td><?= formatPrice($o['total']) ?></td>
                            <td><span class="status-badge status-<?= e($o['status']) ?>"><?= ucfirst(e($o['status'])) ?></span></td>
                            <td><a href="?view=<?= $o['id'] ?>" class="btn btn-sm btn-outline">View</a></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open empty-icon"></i>
                    <h3>No orders yet</h3>
                    <p>Time to go shopping!</p>
                    <a href="<?= SITE_URL ?>/pages/products.php" class="btn btn-primary">Shop Now</a>
                </div>
                <?php endif; ?>
                <?php endif; ?>

            </div>
        </div>
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>
