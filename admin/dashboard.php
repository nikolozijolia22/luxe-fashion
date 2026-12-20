<?php
/**
 * LUXE FASHION - Admin Dashboard
 */
require_once 'auth.php';
requireAdmin();

$adminTitle   = 'Dashboard';
$adminCurrent = 'dashboard';

// Stats
$stats = [
    'total_orders'    => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'pending_orders'  => $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn(),
    'total_revenue'   => $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn(),
    'total_products'  => $pdo->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn(),
    'total_customers' => $pdo->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn(),
    'low_stock'       => $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5 AND is_active=1")->fetchColumn(),
    'new_messages'    => $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read=0")->fetchColumn(),
];

// Recent orders
$recentOrders = $pdo->query("
    SELECT o.*, CONCAT(u.first_name,' ',u.last_name) AS customer_name
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC LIMIT 10
")->fetchAll();

// Top products
$topProducts = $pdo->query("
    SELECT p.name, p.price, p.sale_price, p.stock, p.views, p.rating_avg, p.rating_count,
           COALESCE(SUM(oi.quantity),0) AS total_sold
    FROM products p
    LEFT JOIN order_items oi ON p.id = oi.product_id
    WHERE p.is_active=1
    GROUP BY p.id
    ORDER BY total_sold DESC LIMIT 5
")->fetchAll();

// Monthly revenue (last 6 months)
$monthlyRevenue = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%b %Y') AS month,
           COALESCE(SUM(total),0) AS revenue,
           COUNT(*) AS orders
    FROM orders
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY created_at ASC
")->fetchAll();

require_once 'layout-header.php';
?>

<div class="admin-page-header">
    <h1>Dashboard</h1>
    <p>Welcome back! Here's what's happening.</p>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-box"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= number_format($stats['total_orders']) ?></span>
            <span class="stat-label">Total Orders</span>
        </div>
        <?php if ($stats['pending_orders'] > 0): ?>
        <span class="stat-badge"><?= $stats['pending_orders'] ?> pending</span>
        <?php endif; ?>
    </div>
    <div class="stat-card stat-gold">
        <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= formatPrice($stats['total_revenue']) ?></span>
            <span class="stat-label">Total Revenue</span>
        </div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= number_format($stats['total_customers']) ?></span>
            <span class="stat-label">Customers</span>
        </div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-tshirt"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= number_format($stats['total_products']) ?></span>
            <span class="stat-label">Products</span>
        </div>
        <?php if ($stats['low_stock'] > 0): ?>
        <span class="stat-badge stat-badge-warning"><?= $stats['low_stock'] ?> low stock</span>
        <?php endif; ?>
    </div>
</div>

<!-- Charts + Recent Orders -->
<div class="admin-two-col">
    <!-- Revenue Chart -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3>Revenue (Last 6 Months)</h3>
        </div>
        <div class="admin-card-body">
            <canvas id="revenueChart" height="200"></canvas>
        </div>
    </div>

    <!-- Top Products -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3>Top Selling Products</h3>
            <a href="products.php" class="admin-card-link">View all</a>
        </div>
        <div class="admin-card-body">
            <?php foreach ($topProducts as $tp): ?>
            <div class="top-product-row">
                <div class="top-product-name">
                    <span><?= e($tp['name']) ?></span>
                    <small><?= $tp['total_sold'] ?> sold · <?= $tp['stock'] ?> in stock</small>
                </div>
                <span class="top-product-price"><?= formatPrice($tp['sale_price'] ?: $tp['price']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Recent Orders Table -->
<div class="admin-card">
    <div class="admin-card-header">
        <h3>Recent Orders</h3>
        <a href="orders.php" class="admin-card-link">View all</a>
    </div>
    <div class="admin-card-body no-padding">
        <table class="admin-table">
            <thead>
                <tr><th>Order #</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th>Payment</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recentOrders as $o): ?>
            <tr>
                <td><strong><?= e($o['order_number']) ?></strong></td>
                <td><?= e($o['customer_name'] ?? $o['shipping_first_name'].' '.$o['shipping_last_name']) ?></td>
                <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                <td><?= formatPrice($o['total']) ?></td>
                <td><span class="status-badge status-<?= e($o['status']) ?>"><?= ucfirst(e($o['status'])) ?></span></td>
                <td><span class="status-badge status-<?= e($o['payment_status']) ?>"><?= ucfirst(e($o['payment_status'])) ?></span></td>
                <td><a href="orders.php?view=<?= $o['id'] ?>" class="btn btn-xs btn-outline-admin">View</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const months  = <?= json_encode(array_column($monthlyRevenue, 'month')) ?>;
const revenue = <?= json_encode(array_map(fn($r) => round($r['revenue'], 2), $monthlyRevenue)) ?>;

new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: months,
        datasets: [{
            label: 'Revenue ($)',
            data: revenue,
            backgroundColor: 'rgba(201,168,76,0.6)',
            borderColor: '#c9a84c',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#999' } },
            x: { grid: { display: false }, ticks: { color: '#999' } }
        }
    }
});
</script>

<?php require_once 'layout-footer.php'; ?>
