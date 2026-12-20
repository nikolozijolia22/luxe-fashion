<?php
/**
 * LUXE FASHION - Admin: Coupons
 */
require_once 'auth.php';
requireAdmin();

$adminTitle   = 'Coupons';
$adminCurrent = 'coupons';

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM coupons WHERE id=?")->execute([(int)$_GET['delete']]);
    setFlash('success','Coupon deleted.');
    redirect(SITE_URL.'/admin/coupons.php');
}
if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE coupons SET is_active=1-is_active WHERE id=?")->execute([(int)$_GET['toggle']]);
    redirect(SITE_URL.'/admin/coupons.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cid      = (int)($_POST['coupon_id'] ?? 0);
    $code     = strtoupper(trim($_POST['code'] ?? ''));
    $type     = $_POST['type'] === 'fixed' ? 'fixed' : 'percentage';
    $value    = (float)($_POST['value'] ?? 0);
    $minOrder = $_POST['min_order'] !== '' ? (float)$_POST['min_order'] : null;
    $maxUses  = $_POST['max_uses']  !== '' ? (int)$_POST['max_uses']   : null;
    $expires  = $_POST['expires_at'] !== '' ? $_POST['expires_at'] : null;
    $active   = isset($_POST['is_active']) ? 1 : 0;

    if ($cid) {
        $pdo->prepare("UPDATE coupons SET code=?,type=?,value=?,min_order=?,max_uses=?,expires_at=?,is_active=? WHERE id=?")
            ->execute([$code,$type,$value,$minOrder,$maxUses,$expires,$active,$cid]);
        setFlash('success','Coupon updated.');
    } else {
        $pdo->prepare("INSERT INTO coupons (code,type,value,min_order,max_uses,expires_at,is_active) VALUES (?,?,?,?,?,?,?)")
            ->execute([$code,$type,$value,$minOrder,$maxUses,$expires,$active]);
        setFlash('success','Coupon created.');
    }
    redirect(SITE_URL.'/admin/coupons.php');
}

$coupons = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();

require_once 'layout-header.php';
?>

<div class="admin-page-header-row">
    <div class="admin-page-header" style="margin-bottom:0"><h1>Coupons</h1></div>
    <button class="btn btn-primary" onclick="openCouponModal()"><i class="fas fa-plus"></i> Add Coupon</button>
</div>

<div class="admin-card">
    <div class="admin-card-body no-padding">
        <table class="admin-table">
            <thead><tr><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Uses</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($coupons as $c): ?>
            <tr>
                <td><code class="text-gold"><?= e($c['code']) ?></code></td>
                <td><?= ucfirst($c['type']) ?></td>
                <td><?= $c['type']==='percentage' ? $c['value'].'%' : formatPrice($c['value']) ?></td>
                <td><?= $c['min_order'] ? formatPrice($c['min_order']) : '—' ?></td>
                <td><?= $c['used_count'] ?><?= $c['max_uses'] ? ' / '.$c['max_uses'] : '' ?></td>
                <td><?= $c['expires_at'] ? date('M j, Y', strtotime($c['expires_at'])) : '—' ?></td>
                <td>
                    <a href="?toggle=<?= $c['id'] ?>">
                        <span class="status-badge status-<?= $c['is_active']?'active':'inactive' ?>"><?= $c['is_active']?'Active':'Inactive' ?></span>
                    </a>
                </td>
                <td>
                    <div class="d-flex gap-8">
                        <button class="btn btn-xs btn-outline-admin" onclick="editCoupon(<?= htmlspecialchars(json_encode($c)) ?>)">
                            <i class="fas fa-edit"></i>
                        </button>
                        <a href="?delete=<?= $c['id'] ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete coupon?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$coupons): ?><tr><td colspan="8" style="text-align:center;padding:40px;color:var(--admin-muted)">No coupons yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Coupon Modal -->
<div class="admin-modal-overlay hidden" id="coupon-modal">
    <div class="admin-modal" style="max-width:480px">
        <div class="admin-modal-header">
            <h3 id="coupon-modal-title">Add Coupon</h3>
            <button class="admin-modal-close" onclick="document.getElementById('coupon-modal').classList.add('hidden')">×</button>
        </div>
        <form method="POST">
            <div class="admin-modal-body">
                <input type="hidden" name="coupon_id" id="coupon-id" value="0">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Code *</label>
                        <input type="text" name="code" id="coupon-code" class="form-control" required placeholder="e.g. SAVE20" style="text-transform:uppercase">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select name="type" id="coupon-type" class="form-control">
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed">Fixed Amount ($)</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Value *</label>
                        <input type="number" name="value" id="coupon-value" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Min Order Amount</label>
                        <input type="number" name="min_order" id="coupon-min" class="form-control" step="0.01" min="0" placeholder="Optional">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Max Uses</label>
                        <input type="number" name="max_uses" id="coupon-maxuses" class="form-control" min="1" placeholder="Unlimited">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="expires_at" id="coupon-expires" class="form-control">
                    </div>
                </div>
                <label class="form-check">
                    <input type="checkbox" name="is_active" id="coupon-active" checked> Active
                </label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-outline-admin" onclick="document.getElementById('coupon-modal').classList.add('hidden')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Coupon</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCouponModal() {
    document.getElementById('coupon-modal-title').textContent = 'Add Coupon';
    ['coupon-id','coupon-code','coupon-value','coupon-min','coupon-maxuses','coupon-expires'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = id === 'coupon-id' ? '0' : '';
    });
    document.getElementById('coupon-type').value = 'percentage';
    document.getElementById('coupon-active').checked = true;
    document.getElementById('coupon-modal').classList.remove('hidden');
}
function editCoupon(c) {
    document.getElementById('coupon-modal-title').textContent = 'Edit Coupon';
    document.getElementById('coupon-id').value      = c.id;
    document.getElementById('coupon-code').value    = c.code;
    document.getElementById('coupon-type').value    = c.type;
    document.getElementById('coupon-value').value   = c.value;
    document.getElementById('coupon-min').value     = c.min_order || '';
    document.getElementById('coupon-maxuses').value = c.max_uses  || '';
    document.getElementById('coupon-expires').value = c.expires_at ? c.expires_at.substring(0,10) : '';
    document.getElementById('coupon-active').checked= !!parseInt(c.is_active);
    document.getElementById('coupon-modal').classList.remove('hidden');
}
</script>

<?php require_once 'layout-footer.php'; ?>
