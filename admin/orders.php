<?php
/**
 * LUXE FASHION - Admin: Orders
 */
require_once 'auth.php';
requireAdmin();

$adminTitle   = 'Orders';
$adminCurrent = 'orders';

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $oid     = (int)$_POST['order_id'];
    $status  = $_POST['status']  ?? '';
    $payment = $_POST['payment_status'] ?? '';
    $allowed = ['pending','processing','shipped','delivered','cancelled','refunded'];
    $allowedP= ['pending','paid','failed','refunded'];
    if (in_array($status,$allowed) && in_array($payment,$allowedP)) {
        $pdo->prepare("UPDATE orders SET status=?, payment_status=? WHERE id=?")->execute([$status,$payment,$oid]);
        setFlash('success','Order status updated.');
    }
    redirect(SITE_URL . '/admin/orders.php?view=' . $oid);
}

// Filters
$statusFilter = $_GET['status'] ?? '';
$search       = trim($_GET['q'] ?? '');
$page         = max(1,(int)($_GET['page'] ?? 1));
$perPage      = 20;
$offset       = ($page-1) * $perPage;

$where  = ["1=1"];
$params = [];
if ($statusFilter) { $where[] = "o.status=?"; $params[] = $statusFilter; }
if ($search)       { $where[] = "(o.order_number LIKE ? OR o.shipping_email LIKE ? OR CONCAT(o.shipping_first_name,' ',o.shipping_last_name) LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereSQL = "WHERE " . implode(" AND ", $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM orders o $whereSQL");
$total->execute($params);
$total      = (int)$total->fetchColumn();
$totalPages = ceil($total / $perPage);

$orders = $pdo->prepare("SELECT o.*, CONCAT(o.shipping_first_name,' ',o.shipping_last_name) AS customer_name FROM orders o $whereSQL ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset");
$orders->execute($params);
$orders = $orders->fetchAll();

// Single order view
$viewOrder = null;
if (isset($_GET['view'])) {
    $vStmt = $pdo->prepare("SELECT * FROM orders WHERE id=?");
    $vStmt->execute([(int)$_GET['view']]);
    $viewOrder = $vStmt->fetch();
    if ($viewOrder) {
        $iStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
        $iStmt->execute([$viewOrder['id']]);
        $viewOrder['items'] = $iStmt->fetchAll();
    }
}

require_once 'layout-header.php';
?>

<?php if ($viewOrder): ?>
<!-- ── Single Order View ── -->
<div class="admin-page-header-row">
    <div class="admin-page-header" style="margin-bottom:0">
        <h1>Order #<?= e($viewOrder['order_number']) ?></h1>
        <p>Placed <?= date('M j, Y g:i A', strtotime($viewOrder['created_at'])) ?></p>
    </div>
    <a href="orders.php" class="btn btn-outline-admin"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<div class="admin-two-col">
    <div class="admin-card">
        <div class="admin-card-header"><h3>Customer & Shipping</h3></div>
        <div class="admin-card-body">
            <p><strong><?= e($viewOrder['shipping_first_name'].' '.$viewOrder['shipping_last_name']) ?></strong></p>
            <p><?= e($viewOrder['shipping_email']) ?></p>
            <?php if ($viewOrder['shipping_phone']): ?><p><?= e($viewOrder['shipping_phone']) ?></p><?php endif; ?>
            <hr class="divider">
            <p><?= e($viewOrder['shipping_address']) ?></p>
            <p><?= e($viewOrder['shipping_city']) ?>, <?= e($viewOrder['shipping_zip']) ?></p>
            <p><?= e($viewOrder['shipping_country']) ?></p>
        </div>
    </div>
    <div class="admin-card">
        <div class="admin-card-header"><h3>Update Status</h3></div>
        <div class="admin-card-body">
            <form method="POST">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
                <div class="form-group">
                    <label class="form-label">Order Status</label>
                    <select name="status" class="form-control">
                        <?php foreach(['pending','processing','shipped','delivered','cancelled','refunded'] as $s): ?>
                        <option value="<?= $s ?>" <?= $viewOrder['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Payment Status</label>
                    <select name="payment_status" class="form-control">
                        <?php foreach(['pending','paid','failed','refunded'] as $s): ?>
                        <option value="<?= $s ?>" <?= $viewOrder['payment_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-full">Update</button>
            </form>
        </div>
    </div>
</div>

<div class="admin-card">
    <div class="admin-card-header"><h3>Order Items</h3></div>
    <div class="admin-card-body no-padding">
        <table class="admin-table">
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
</div>

<div class="admin-card" style="max-width:360px;margin-left:auto">
    <div class="admin-card-body">
        <div style="display:flex;justify-content:space-between;padding:6px 0"><span class="text-muted">Subtotal</span><span><?= formatPrice($viewOrder['subtotal']) ?></span></div>
        <?php if ($viewOrder['discount'] > 0): ?><div style="display:flex;justify-content:space-between;padding:6px 0"><span class="text-muted">Discount</span><span class="text-danger">−<?= formatPrice($viewOrder['discount']) ?></span></div><?php endif; ?>
        <div style="display:flex;justify-content:space-between;padding:6px 0"><span class="text-muted">Shipping</span><span><?= $viewOrder['shipping_cost']>0?formatPrice($viewOrder['shipping_cost']):'FREE' ?></span></div>
        <div style="display:flex;justify-content:space-between;padding:6px 0"><span class="text-muted">Tax</span><span><?= formatPrice($viewOrder['tax']) ?></span></div>
        <hr class="divider">
        <div style="display:flex;justify-content:space-between;padding:6px 0"><strong>Total</strong><strong class="text-gold"><?= formatPrice($viewOrder['total']) ?></strong></div>
    </div>
</div>

<?php else: ?>
<!-- ── Orders List ── -->
<div class="admin-page-header-row">
    <div class="admin-page-header" style="margin-bottom:0">
        <h1>Orders</h1>
        <p><?= number_format($total) ?> orders</p>
    </div>
</div>

<form method="GET" class="admin-filter-bar">
    <div class="admin-search-wrap">
        <i class="fas fa-search"></i>
        <input type="text" name="q" class="admin-search-input" placeholder="Order #, email, or name…" value="<?= e($search) ?>">
    </div>
    <select name="status" class="admin-filter-select" onchange="this.form.submit()">
        <option value="">All Statuses</option>
        <?php foreach(['pending','processing','shipped','delivered','cancelled','refunded'] as $s): ?>
        <option value="<?= $s ?>" <?= $statusFilter===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline-admin">Filter</button>
    <?php if ($search||$statusFilter): ?><a href="orders.php" class="btn btn-outline-admin">Clear</a><?php endif; ?>
</form>

<div class="admin-card">
    <div class="admin-card-body no-padding">
        <table class="admin-table">
            <thead>
                <tr><th>Order #</th><th>Customer</th><th>Date</th><th>Total</th><th>Order Status</th><th>Payment</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
                <td><strong><?= e($o['order_number']) ?></strong></td>
                <td>
                    <?= e($o['customer_name']) ?><br>
                    <small class="text-muted"><?= e($o['shipping_email']) ?></small>
                </td>
                <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                <td class="fw-600"><?= formatPrice($o['total']) ?></td>
                <td><span class="status-badge status-<?= e($o['status']) ?>"><?= ucfirst(e($o['status'])) ?></span></td>
                <td><span class="status-badge status-<?= e($o['payment_status']) ?>"><?= ucfirst(e($o['payment_status'])) ?></span></td>
                <td><a href="?view=<?= $o['id'] ?>" class="btn btn-xs btn-outline-admin">View</a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="7" style="text-align:center;padding:40px;color:var(--admin-muted)">No orders found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div class="admin-pagination">
    <?php for ($i=1;$i<=$totalPages;$i++): ?>
    <a href="?page=<?= $i ?><?= $statusFilter?"&status=$statusFilter":'' ?><?= $search?"&q=".urlencode($search):'' ?>" class="admin-page-link <?= $i===$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once 'layout-footer.php'; ?>
