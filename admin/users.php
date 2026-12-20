<?php
/**
 * LUXE FASHION - Admin: Customers
 */
require_once 'auth.php';
requireAdmin();

$adminTitle   = 'Customers';
$adminCurrent = 'users';

// Toggle active
if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id=?")->execute([(int)$_GET['toggle']]);
    redirect(SITE_URL . '/admin/users.php');
}

$search   = trim($_GET['q'] ?? '');
$page     = max(1,(int)($_GET['page'] ?? 1));
$perPage  = 20;
$offset   = ($page-1)*$perPage;

$where  = ["1=1"];
$params = [];
if ($search) {
    $where[] = "(CONCAT(first_name,' ',last_name) LIKE ? OR email LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}
$whereSQL = "WHERE " . implode(" AND ", $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM users $whereSQL");
$total->execute($params);
$total = (int)$total->fetchColumn();
$totalPages = ceil($total / $perPage);

$users = $pdo->prepare("
    SELECT u.*, COUNT(o.id) AS order_count, COALESCE(SUM(o.total),0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON o.user_id=u.id
    $whereSQL
    GROUP BY u.id ORDER BY u.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$users->execute($params);
$users = $users->fetchAll();

require_once 'layout-header.php';
?>

<div class="admin-page-header-row">
    <div class="admin-page-header" style="margin-bottom:0">
        <h1>Customers</h1>
        <p><?= number_format($total) ?> registered customers</p>
    </div>
</div>

<form method="GET" class="admin-filter-bar">
    <div class="admin-search-wrap">
        <i class="fas fa-search"></i>
        <input type="text" name="q" class="admin-search-input" placeholder="Search by name or email…" value="<?= e($search) ?>">
    </div>
    <button type="submit" class="btn btn-outline-admin">Search</button>
    <?php if ($search): ?><a href="users.php" class="btn btn-outline-admin">Clear</a><?php endif; ?>
</form>

<div class="admin-card">
    <div class="admin-card-body no-padding">
        <table class="admin-table">
            <thead>
                <tr><th>Name</th><th>Email</th><th>Joined</th><th>Orders</th><th>Total Spent</th><th>Newsletter</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><strong><?= e($u['first_name'].' '.$u['last_name']) ?></strong></td>
                <td><?= e($u['email']) ?></td>
                <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                <td><?= $u['order_count'] ?></td>
                <td><?= formatPrice($u['total_spent']) ?></td>
                <td><?= $u['newsletter'] ? '<i class="fas fa-check text-success"></i>' : '<i class="fas fa-times text-muted"></i>' ?></td>
                <td>
                    <a href="?toggle=<?= $u['id'] ?><?= $search?"&q=".urlencode($search):'' ?>">
                        <span class="status-badge status-<?= $u['is_active'] ? 'active' : 'inactive' ?>">
                            <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                        </span>
                    </a>
                </td>
                <td>
                    <a href="<?= SITE_URL ?>/admin/orders.php?q=<?= urlencode($u['email']) ?>" class="btn btn-xs btn-outline-admin">Orders</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?><tr><td colspan="8" style="text-align:center;padding:40px;color:var(--admin-muted)">No customers found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div class="admin-pagination">
    <?php for ($i=1;$i<=$totalPages;$i++): ?>
    <a href="?page=<?= $i ?><?= $search?"&q=".urlencode($search):'' ?>" class="admin-page-link <?= $i===$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php require_once 'layout-footer.php'; ?>
