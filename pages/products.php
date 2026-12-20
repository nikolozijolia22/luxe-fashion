<?php
/**
 * LUXE FASHION - Products / Shop Page
 */
require_once '../includes/config.php';

$pageTitle = 'Shop';

// ── Filters ──────────────────────────────────────────────────
$category  = $_GET['category'] ?? '';
$brand     = $_GET['brand']    ?? '';
$gender    = $_GET['gender']   ?? '';
$q         = trim($_GET['q']   ?? '');
$sale      = isset($_GET['sale']);
$featured  = isset($_GET['featured']);
$sort      = $_GET['sort']     ?? 'newest';
$minPrice  = (float)($_GET['min_price'] ?? 0);
$maxPrice  = (float)($_GET['max_price'] ?? 9999);
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 12;
$offset    = ($page - 1) * $perPage;

// Active categories map for robust category filtering (supports parent -> children)
$allActiveCategories = $pdo->query("SELECT id, slug, parent_id FROM categories WHERE is_active=1")->fetchAll();
$catBySlug = [];
$childrenByParent = [];
foreach ($allActiveCategories as $cRow) {
    $catBySlug[$cRow['slug']] = $cRow;
    $pId = (int)($cRow['parent_id'] ?? 0);
    if (!isset($childrenByParent[$pId])) $childrenByParent[$pId] = [];
    $childrenByParent[$pId][] = (int)$cRow['id'];
}
function collectCategoryIds($rootId, $childrenByParent) {
    $ids = [];
    $stack = [(int)$rootId];
    while ($stack) {
        $id = array_pop($stack);
        if (in_array($id, $ids, true)) continue;
        $ids[] = $id;
        if (!empty($childrenByParent[$id])) {
            foreach ($childrenByParent[$id] as $childId) $stack[] = (int)$childId;
        }
    }
    return $ids;
}

// ── Build WHERE ───────────────────────────────────────────────
$where  = ["p.is_active = 1"];
$params = [];

if ($category) {
    if ($category === 'new-arrivals') {
        $where[] = "p.is_new = 1";
    } elseif ($category === 'sale') {
        $where[] = "p.sale_price IS NOT NULL";
    } elseif (isset($catBySlug[$category])) {
        $rootId = (int)$catBySlug[$category]['id'];
        $ids = collectCategoryIds($rootId, $childrenByParent);
        if ($ids) {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $where[] = "p.category_id IN ($ph)";
            foreach ($ids as $idVal) $params[] = $idVal;
        } else {
            $where[] = "p.category_id = -1";
        }
    } else {
        $where[] = "c.slug = ?";
        $params[] = $category;
    }
}
if ($sale)     { $where[] = "p.sale_price IS NOT NULL"; }
if ($featured) { $where[] = "p.is_featured = 1"; }
if ($q)        { $where[] = "(p.name LIKE ? OR p.tags LIKE ? OR p.description LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($brand)    { $where[] = "b.slug = ?"; $params[] = $brand; }
if ($gender)   { $where[] = "p.gender = ?"; $params[] = $gender; }
if ($minPrice > 0) { $where[] = "COALESCE(p.sale_price, p.price) >= ?"; $params[] = $minPrice; }
if ($maxPrice < 9999) { $where[] = "COALESCE(p.sale_price, p.price) <= ?"; $params[] = $maxPrice; }

$whereSQL = "WHERE " . implode(" AND ", $where);

$orderSQL = match($sort) {
    'price_asc'  => "ORDER BY COALESCE(p.sale_price,p.price) ASC",
    'price_desc' => "ORDER BY COALESCE(p.sale_price,p.price) DESC",
    'rating'     => "ORDER BY p.rating_avg DESC",
    'popular'    => "ORDER BY p.views DESC",
    default      => "ORDER BY p.created_at DESC",
};

// ── Count total ───────────────────────────────────────────────
$countSQL = "SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id=c.id LEFT JOIN brands b ON p.brand_id=b.id $whereSQL";
$stmt = $pdo->prepare($countSQL);
$stmt->execute($params);
$totalProducts = (int)$stmt->fetchColumn();
$totalPages    = ceil($totalProducts / $perPage);

// ── Fetch products ────────────────────────────────────────────
$sql = "SELECT p.*, c.name AS category_name, b.name AS brand_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        $whereSQL $orderSQL LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// ── Sidebar data ──────────────────────────────────────────────
$categories = $pdo->query("
    SELECT c.*
    FROM categories c
    INNER JOIN (
        SELECT MIN(id) AS keep_id
        FROM categories
        WHERE is_active = 1
        GROUP BY slug
    ) k ON k.keep_id = c.id
    ORDER BY c.sort_order ASC, c.name ASC
")->fetchAll();
$visibleCategorySlugs = array_column($categories, 'slug');
if ($category && !in_array($category, $visibleCategorySlugs, true)) {
    $category = '';
}
$brands     = $pdo->query("SELECT * FROM brands WHERE is_active=1 ORDER BY name ASC")->fetchAll();
$hasGenderTable = (bool)$pdo->query("SHOW TABLES LIKE 'product_genders'")->fetchColumn();
$genders = $hasGenderTable
    ? $pdo->query("SELECT name, slug FROM product_genders WHERE is_active=1 ORDER BY sort_order ASC, name ASC")->fetchAll()
    : [
        ['name' => 'Men', 'slug' => 'men'],
        ['name' => 'Women', 'slug' => 'women'],
        ['name' => 'Unisex', 'slug' => 'unisex'],
        ['name' => 'Kids', 'slug' => 'kids'],
    ];

// ── Page title by filter ──────────────────────────────────────
if ($q)             $pageTitle = "Search: \"$q\"";
elseif ($category)  $pageTitle = ucwords(str_replace('-', ' ', $category));
elseif ($sale)      $pageTitle = "Sale";
elseif ($featured)  $pageTitle = "Featured";

require_once '../includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1 class="page-title"><?= e($pageTitle) ?></h1>
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= SITE_URL ?>/">Home</a> <span>/</span> <span><?= e($pageTitle) ?></span>
        </nav>
    </div>
</section>

<section class="shop-layout section">
    <div class="container">
        <div class="shop-grid">

            <!-- ── FILTER SIDEBAR ── -->
            <aside class="filter-sidebar" id="filter-sidebar">
                <div class="filter-header">
                    <h3>Filter</h3>
                    <button class="filter-close" id="filter-close"><i class="fas fa-times"></i></button>
                </div>

                <form method="GET" id="filter-form">
                    <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"> <?php endif; ?>

                    <!-- Categories -->
                    <details class="filter-group" open>
                        <summary class="filter-heading">Category</summary>
                        <ul class="filter-list">
                            <?php foreach ($categories as $cat): ?>
                            <li>
                                <a href="?category=<?= e($cat['slug']) ?>&max_price=999<?= $sale?'&sale=1':'' ?><?= $featured?'&featured=1':'' ?><?= $q!==''?'&q='.urlencode($q):'' ?>"
                                   class="<?= $category===$cat['slug']?'active':'' ?>">
                                    <?= e($cat['name']) ?>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>

                    <!-- Price Range -->
                    <details class="filter-group" open>
                        <summary class="filter-heading">Price Range</summary>
                        <div class="price-range-wrap">
                            <div class="price-inputs">
                                <div class="price-input-group">
                                    <span>$</span>
                                    <input type="number" name="min_price" id="min_price" class="price-input"
                                           value="<?= $minPrice > 0 ? $minPrice : '' ?>" placeholder="0" min="0">
                                </div>
                                <span class="price-dash">—</span>
                                <div class="price-input-group">
                                    <span>$</span>
                                    <input type="number" name="max_price" id="max_price" class="price-input"
                                           value="<?= $maxPrice < 9999 ? $maxPrice : '' ?>" placeholder="999" min="0">
                                </div>
                            </div>
                            <?php if ($category): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
                            <?php if ($brand): ?><input type="hidden" name="brand" value="<?= e($brand) ?>"><?php endif; ?>
                            <?php if ($gender): ?><input type="hidden" name="gender" value="<?= e($gender) ?>"><?php endif; ?>
                            <button type="submit" class="btn btn-sm btn-outline mt-sm">Apply</button>
                        </div>
                    </details>

                    <!-- Gender -->
                    <?php if ($genders): ?>
                    <details class="filter-group" open>
                        <summary class="filter-heading">Gender</summary>
                        <ul class="filter-list">
                            <?php foreach ($genders as $g): ?>
                            <li>
                                <label class="filter-check">
                                    <input type="radio" name="gender" value="<?= e($g['slug']) ?>"
                                           <?= $gender===$g['slug']?'checked':'' ?> onchange="this.form.max_price.value='999'; this.form.submit()">
                                    <?= e($g['name']) ?>
                                </label>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                    <?php endif; ?>

                    <!-- Brands -->
                    <?php if ($brands): ?>
                    <details class="filter-group" open>
                        <summary class="filter-heading">Brand</summary>
                        <ul class="filter-list">
                            <?php foreach ($brands as $br): ?>
                            <li>
                                <label class="filter-check">
                                    <input type="radio" name="brand" value="<?= e($br['slug']) ?>"
                                           <?= $brand===$br['slug']?'checked':'' ?> onchange="this.form.max_price.value='999'; this.form.submit()">
                                    <?= e($br['name']) ?>
                                </label>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                    <?php endif; ?>
                </form>
            </aside>
            <div class="filter-overlay" id="filter-overlay"></div>

            <!-- ── PRODUCTS AREA ── -->
            <div class="products-area">
                <!-- Toolbar -->
                <div class="shop-toolbar">
                    <div class="toolbar-left">
                        <button class="btn btn-sm btn-outline filter-toggle" id="filter-toggle">
                            <i class="fas fa-sliders-h"></i> Filters
                        </button>
                        <span class="results-count">
                            <?= $totalProducts ?> product<?= $totalProducts !== 1 ? 's' : '' ?>
                        </span>
                    </div>
                    <div class="toolbar-right">
                        <form method="GET" class="sort-form">
                            <?php foreach ($_GET as $k => $v): if ($k === 'sort') continue; ?>
                            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                            <?php endforeach; ?>
                            <label for="sort-select" class="sr-only">Sort by</label>
                            <select name="sort" id="sort-select" class="sort-select" onchange="this.form.submit()">
                                <option value="newest"     <?= $sort==='newest'?'selected':'' ?>>Newest</option>
                                <option value="popular"    <?= $sort==='popular'?'selected':'' ?>>Most Popular</option>
                                <option value="rating"     <?= $sort==='rating'?'selected':'' ?>>Top Rated</option>
                                <option value="price_asc"  <?= $sort==='price_asc'?'selected':'' ?>>Price: Low → High</option>
                                <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High → Low</option>
                            </select>
                        </form>
                    </div>
                </div>

                <!-- Grid -->
                <?php if ($products): ?>
                <div class="products-grid">
                    <?php foreach ($products as $p): include '../includes/product-card.php'; endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-search empty-icon"></i>
                    <h3>No products found</h3>
                    <p>Try adjusting your filters or <a href="<?= SITE_URL ?>/pages/products.php">browse all products</a>.</p>
                </div>
                <?php endif; ?>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php
                    $queryParams = $_GET;
                    for ($i = 1; $i <= $totalPages; $i++):
                        $queryParams['page'] = $i;
                        $url = '?' . http_build_query($queryParams);
                    ?>
                    <a href="<?= $url ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div><!-- /products-area -->
        </div><!-- /shop-grid -->
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>
