<?php
require_once 'auth.php';
requireAdmin();

$adminTitle = 'Filters';
$adminCurrent = 'filters';

$pdo->exec("
CREATE TABLE IF NOT EXISTS product_genders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$pdo->exec("INSERT IGNORE INTO product_genders (name, slug, sort_order, is_active) VALUES
    ('Men','men',1,1),('Women','women',2,1),('Unisex','unisex',3,1),('Kids','kids',4,1)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $slug = makeSlug($name);
    $active = isset($_POST['is_active']) ? 1 : 0;

    if ($name === '' || $slug === '') {
        setFlash('error', 'Name is required.');
        redirect(SITE_URL . '/admin/filters.php');
    }

    if ($type === 'brand') {
        $desc = trim($_POST['description'] ?? '');
        if ($id) {
            $pdo->prepare("UPDATE brands SET name=?, slug=?, description=?, is_active=? WHERE id=?")
                ->execute([$name, $slug, $desc, $active, $id]);
            setFlash('success', 'Brand updated.');
        } else {
            $pdo->prepare("INSERT INTO brands (name, slug, description, is_active) VALUES (?,?,?,?)")
                ->execute([$name, $slug, $desc, $active]);
            setFlash('success', 'Brand created.');
        }
    }

    if ($type === 'gender') {
        $order = (int)($_POST['sort_order'] ?? 0);
        if ($id) {
            $pdo->prepare("UPDATE product_genders SET name=?, slug=?, sort_order=?, is_active=? WHERE id=?")
                ->execute([$name, $slug, $order, $active, $id]);
            setFlash('success', 'Gender updated.');
        } else {
            $pdo->prepare("INSERT INTO product_genders (name, slug, sort_order, is_active) VALUES (?,?,?,?)")
                ->execute([$name, $slug, $order, $active]);
            setFlash('success', 'Gender created.');
        }
    }

    redirect(SITE_URL . '/admin/filters.php');
}

if (isset($_GET['delete_brand'])) {
    $id = (int)$_GET['delete_brand'];
    $count = $pdo->prepare("SELECT COUNT(*) FROM products WHERE brand_id=?");
    $count->execute([$id]);
    if ((int)$count->fetchColumn() > 0) {
        setFlash('error', 'Cannot delete brand while products use it.');
    } else {
        $pdo->prepare("DELETE FROM brands WHERE id=?")->execute([$id]);
        setFlash('success', 'Brand deleted.');
    }
    redirect(SITE_URL . '/admin/filters.php');
}

if (isset($_GET['delete_gender'])) {
    $id = (int)$_GET['delete_gender'];
    $stmt = $pdo->prepare("SELECT slug FROM product_genders WHERE id=?");
    $stmt->execute([$id]);
    $slug = $stmt->fetchColumn();
    $count = $pdo->prepare("SELECT COUNT(*) FROM products WHERE gender=?");
    $count->execute([$slug]);
    if ((int)$count->fetchColumn() > 0) {
        setFlash('error', 'Cannot delete gender while products use it.');
    } else {
        $pdo->prepare("DELETE FROM product_genders WHERE id=?")->execute([$id]);
        setFlash('success', 'Gender deleted.');
    }
    redirect(SITE_URL . '/admin/filters.php');
}

$brands = $pdo->query("SELECT * FROM brands ORDER BY name ASC")->fetchAll();
$genders = $pdo->query("SELECT * FROM product_genders ORDER BY sort_order ASC, name ASC")->fetchAll();

require_once 'layout-header.php';
?>

<div class="admin-page-header">
    <h1>Filters</h1>
    <p>Manage brand and gender options used by products and storefront filters.</p>
</div>

<div class="admin-card" style="margin-bottom:24px">
    <div class="admin-card-header" style="display:flex;align-items:center;justify-content:space-between;gap:12px">
        <h3>Brands</h3>
        <button type="button" class="btn btn-primary" onclick="openBrandModal()"><i class="fas fa-plus"></i> Add Brand</button>
    </div>
    <div class="admin-card-body">
        <table class="admin-table">
            <thead><tr><th>Name</th><th>Slug</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($brands as $b): ?>
            <tr>
                <td><?= e($b['name']) ?></td>
                <td><code><?= e($b['slug']) ?></code></td>
                <td><span class="status-badge status-<?= $b['is_active'] ? 'active' : 'inactive' ?>"><?= $b['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td>
                    <button class="btn btn-xs btn-outline-admin" onclick='editBrand(<?= json_encode($b) ?>)'><i class="fas fa-edit"></i> Edit</button>
                    <a class="btn btn-xs btn-danger" href="?delete_brand=<?= (int)$b['id'] ?>" onclick="return confirm('Delete brand?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-card">
    <div class="admin-card-header" style="display:flex;align-items:center;justify-content:space-between;gap:12px">
        <h3>Genders</h3>
        <button type="button" class="btn btn-primary" onclick="openGenderModal()"><i class="fas fa-plus"></i> Add Gender</button>
    </div>
    <div class="admin-card-body">
        <table class="admin-table">
            <thead><tr><th>Name</th><th>Slug</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($genders as $g): ?>
            <tr>
                <td><?= e($g['name']) ?></td>
                <td><code><?= e($g['slug']) ?></code></td>
                <td><?= (int)$g['sort_order'] ?></td>
                <td><span class="status-badge status-<?= $g['is_active'] ? 'active' : 'inactive' ?>"><?= $g['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td>
                    <button class="btn btn-xs btn-outline-admin" onclick='editGender(<?= json_encode($g) ?>)'><i class="fas fa-edit"></i> Edit</button>
                    <a class="btn btn-xs btn-danger" href="?delete_gender=<?= (int)$g['id'] ?>" onclick="return confirm('Delete gender?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-modal-overlay hidden" id="brand-modal">
    <div class="admin-modal" style="max-width:520px">
        <div class="admin-modal-header">
            <h3 id="brand-modal-title">Add Brand</h3>
            <button class="admin-modal-close" onclick="closeBrandModal()">Ã—</button>
        </div>
        <form method="POST">
            <div class="admin-modal-body">
                <input type="hidden" name="type" value="brand">
                <input type="hidden" name="id" id="brand-id" value="0">
                <div class="form-group">
                    <label class="form-label">Name *</label>
                    <input class="form-control" name="name" id="brand-name" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" id="brand-desc" rows="3"></textarea>
                </div>
                <label class="form-check"><input type="checkbox" name="is_active" id="brand-active" checked> Active</label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-outline-admin" onclick="closeBrandModal()">Cancel</button>
                <button class="btn btn-primary">Save Brand</button>
            </div>
        </form>
    </div>
</div>

<div class="admin-modal-overlay hidden" id="gender-modal">
    <div class="admin-modal" style="max-width:520px">
        <div class="admin-modal-header">
            <h3 id="gender-modal-title">Add Gender</h3>
            <button class="admin-modal-close" onclick="closeGenderModal()">Ã—</button>
        </div>
        <form method="POST">
            <div class="admin-modal-body">
                <input type="hidden" name="type" value="gender">
                <input type="hidden" name="id" id="gender-id" value="0">
                <div class="form-group">
                    <label class="form-label">Name *</label>
                    <input class="form-control" name="name" id="gender-name" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Sort Order</label>
                    <input class="form-control" type="number" name="sort_order" id="gender-order" value="0" min="0">
                </div>
                <label class="form-check"><input type="checkbox" name="is_active" id="gender-active" checked> Active</label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-outline-admin" onclick="closeGenderModal()">Cancel</button>
                <button class="btn btn-primary">Save Gender</button>
            </div>
        </form>
    </div>
</div>

<script>
function openBrandModal() {
    document.getElementById('brand-modal-title').textContent = 'Add Brand';
    document.getElementById('brand-id').value = '0';
    document.getElementById('brand-name').value = '';
    document.getElementById('brand-desc').value = '';
    document.getElementById('brand-active').checked = true;
    document.getElementById('brand-modal').classList.remove('hidden');
}
function closeBrandModal() {
    document.getElementById('brand-modal').classList.add('hidden');
}
function editBrand(b) {
    document.getElementById('brand-modal-title').textContent = 'Edit Brand';
    document.getElementById('brand-id').value = b.id || 0;
    document.getElementById('brand-name').value = b.name || '';
    document.getElementById('brand-desc').value = b.description || '';
    document.getElementById('brand-active').checked = !!parseInt(b.is_active);
    document.getElementById('brand-modal').classList.remove('hidden');
}
function openGenderModal() {
    document.getElementById('gender-modal-title').textContent = 'Add Gender';
    document.getElementById('gender-id').value = '0';
    document.getElementById('gender-name').value = '';
    document.getElementById('gender-order').value = '0';
    document.getElementById('gender-active').checked = true;
    document.getElementById('gender-modal').classList.remove('hidden');
}
function closeGenderModal() {
    document.getElementById('gender-modal').classList.add('hidden');
}
function editGender(g) {
    document.getElementById('gender-modal-title').textContent = 'Edit Gender';
    document.getElementById('gender-id').value = g.id || 0;
    document.getElementById('gender-name').value = g.name || '';
    document.getElementById('gender-order').value = g.sort_order || 0;
    document.getElementById('gender-active').checked = !!parseInt(g.is_active);
    document.getElementById('gender-modal').classList.remove('hidden');
}
</script>

<?php require_once 'layout-footer.php'; ?>
