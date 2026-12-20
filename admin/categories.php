<?php
/**
 * LUXE FASHION - Admin: Categories
 */
require_once 'auth.php';
requireAdmin();

$adminTitle   = 'Categories';
$adminCurrent = 'categories';

// Auto-map common clothing hierarchy once: make selected categories children of "All Clothing".
$allClothingSlug = 'all-clothing';
$allClothingIdStmt = $pdo->prepare("SELECT id FROM categories WHERE slug=? LIMIT 1");
$allClothingIdStmt->execute([$allClothingSlug]);
$allClothingId = (int)$allClothingIdStmt->fetchColumn();
if ($allClothingId > 0) {
    $childSlugs = ['t-shirts', 'hoodies-sweatshirts', 'jackets-coats', 'pants-trousers'];
    $ph = implode(',', array_fill(0, count($childSlugs), '?'));
    $sel = $pdo->prepare("SELECT id FROM categories WHERE slug IN ($ph)");
    $sel->execute($childSlugs);
    $childIds = array_map('intval', array_column($sel->fetchAll(), 'id'));
    if ($childIds) {
        $updPh = implode(',', array_fill(0, count($childIds), '?'));
        $params = array_merge([$allClothingId], $childIds, [$allClothingId]);
        $pdo->prepare("UPDATE categories SET parent_id=? WHERE id IN ($updPh) AND id<>?")->execute($params);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cid   = (int)($_POST['category_id'] ?? 0);
    $name  = trim($_POST['name'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $parent= (int)($_POST['parent_id'] ?? 0);
    $order = (int)($_POST['sort_order'] ?? 0);
    $active= isset($_POST['is_active']) ? 1 : 0;
    $slug  = makeSlug($name);
    $parent = $parent > 0 ? $parent : null;
    if ($parent && $cid && $parent === $cid) $parent = null;
    if ($cid) {
        $pdo->prepare("UPDATE categories SET name=?,slug=?,description=?,parent_id=?,sort_order=?,is_active=? WHERE id=?")
            ->execute([$name,$slug,$desc,$parent,$order,$active,$cid]);
        setFlash('success','Category updated.');
    } else {
        $pdo->prepare("INSERT INTO categories (name,slug,description,parent_id,sort_order,is_active) VALUES (?,?,?,?,?,?)")
            ->execute([$name,$slug,$desc,$parent,$order,$active]);
        setFlash('success','Category created.');
    }
    redirect(SITE_URL.'/admin/categories.php');
}

if (isset($_GET['delete'])) {
    $count = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id=?");
    $count->execute([(int)$_GET['delete']]);
    if ((int)$count->fetchColumn() > 0) {
        setFlash('error','Cannot delete: category has products.');
    } else {
        $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([(int)$_GET['delete']]);
        setFlash('success','Category deleted.');
    }
    redirect(SITE_URL.'/admin/categories.php');
}

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.is_active=1
    GROUP BY c.id ORDER BY c.sort_order ASC, c.name ASC
")->fetchAll();
$parentOptions = $pdo->query("SELECT id, name FROM categories WHERE is_active=1 ORDER BY sort_order ASC, name ASC")->fetchAll();

$editCat = null;
if (isset($_GET['edit'])) {
    $eStmt = $pdo->prepare("SELECT * FROM categories WHERE id=?");
    $eStmt->execute([(int)$_GET['edit']]);
    $editCat = $eStmt->fetch();
}

require_once 'layout-header.php';
?>

<div class="admin-page-header-row">
    <div class="admin-page-header" style="margin-bottom:0"><h1>Categories</h1></div>
    <button class="btn btn-primary" onclick="openCatModal()"><i class="fas fa-plus"></i> Add Category</button>
</div>

<div class="admin-card">
    <div class="admin-card-body no-padding">
        <table class="admin-table">
            <thead><tr><th>Name</th><th>Slug</th><th>Parent</th><th>Products</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $cat): ?>
            <tr>
                <td><strong><?= e($cat['name']) ?></strong></td>
                <td><code><?= e($cat['slug']) ?></code></td>
                <td>
                    <?php
                    $pName = '—';
                    foreach ($parentOptions as $po) {
                        if ((int)$po['id'] === (int)$cat['parent_id']) { $pName = $po['name']; break; }
                    }
                    echo e($pName);
                    ?>
                </td>
                <td><?= $cat['product_count'] ?></td>
                <td><?= $cat['sort_order'] ?></td>
                <td><span class="status-badge status-<?= $cat['is_active']?'active':'inactive' ?>"><?= $cat['is_active']?'Active':'Inactive' ?></span></td>
                <td>
                    <div class="d-flex gap-8">
                        <button class="btn btn-xs btn-outline-admin" onclick="editCat(<?= htmlspecialchars(json_encode($cat)) ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <a href="?delete=<?= $cat['id'] ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this category?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Category Modal -->
<div class="admin-modal-overlay hidden" id="cat-modal">
    <div class="admin-modal" style="max-width:480px">
        <div class="admin-modal-header">
            <h3 id="cat-modal-title">Add Category</h3>
            <button class="admin-modal-close" onclick="document.getElementById('cat-modal').classList.add('hidden')">×</button>
        </div>
        <form method="POST">
            <div class="admin-modal-body">
                <input type="hidden" name="category_id" id="cat-id" value="0">
                <div class="form-group">
                    <label class="form-label">Name *</label>
                    <input type="text" name="name" id="cat-name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="cat-desc" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Parent Category</label>
                    <select name="parent_id" id="cat-parent" class="form-control">
                        <option value="">No Parent</option>
                        <?php foreach ($parentOptions as $po): ?>
                        <option value="<?= (int)$po['id'] ?>"><?= e($po['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Sort Order</label>
                    <input type="number" name="sort_order" id="cat-order" class="form-control" value="0" min="0">
                </div>
                <label class="form-check">
                    <input type="checkbox" name="is_active" id="cat-active" checked> Active
                </label>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-outline-admin" onclick="document.getElementById('cat-modal').classList.add('hidden')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCatModal() {
    document.getElementById('cat-modal-title').textContent = 'Add Category';
    document.getElementById('cat-id').value    = '0';
    document.getElementById('cat-name').value  = '';
    document.getElementById('cat-desc').value  = '';
    document.getElementById('cat-parent').value = '';
    document.getElementById('cat-order').value = '0';
    document.getElementById('cat-active').checked = true;
    document.getElementById('cat-modal').classList.remove('hidden');
}
function editCat(c) {
    document.getElementById('cat-modal-title').textContent = 'Edit Category';
    document.getElementById('cat-id').value    = c.id;
    document.getElementById('cat-name').value  = c.name;
    document.getElementById('cat-desc').value  = c.description || '';
    document.getElementById('cat-parent').value = c.parent_id || '';
    document.getElementById('cat-order').value = c.sort_order;
    document.getElementById('cat-active').checked = !!parseInt(c.is_active);
    document.getElementById('cat-modal').classList.remove('hidden');
}
<?php if ($editCat): ?>
editCat(<?= json_encode($editCat) ?>);
<?php endif; ?>
</script>

<?php require_once 'layout-footer.php'; ?>
