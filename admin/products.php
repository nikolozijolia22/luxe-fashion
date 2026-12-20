<?php
/**
 * LUXE FASHION - Admin: Products
 */
require_once 'auth.php';
requireAdmin();

$adminTitle   = 'Products';
$adminCurrent = 'products';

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

// Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM products WHERE id=?")->execute([(int)$_GET['delete']]);
        setFlash('success', 'Product deleted.');
    } catch (Throwable $e) {
        setFlash('error', 'Product could not be deleted because it is linked to existing records.');
    }
    redirect(SITE_URL . '/admin/products.php');
}

// Toggle featured/new
if (isset($_GET['toggle']) && isset($_GET['field'])) {
    $field = in_array($_GET['field'], ['is_featured','is_new','is_active']) ? $_GET['field'] : '';
    if ($field) {
        $pdo->prepare("UPDATE products SET $field = 1 - $field WHERE id=?")->execute([(int)$_GET['toggle']]);
    }
    redirect(SITE_URL . '/admin/products.php?' . http_build_query(array_diff_key($_GET, ['toggle'=>'','field'=>''])));
}

// Save (add / edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $pid   = (int)($_POST['product_id'] ?? 0);
    $name  = trim($_POST['name']  ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $short = trim($_POST['short_description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $sale  = $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null;
    $cat   = (int)($_POST['category_id'] ?? 0);
    $brand = (int)($_POST['brand_id'] ?? 0);
    $sku   = trim($_POST['sku'] ?? '');
    $stock = (int)($_POST['stock'] ?? 0);
    $material = trim($_POST['material'] ?? '');
    $gender   = trim($_POST['gender'] ?? '');
    $tags     = trim($_POST['tags'] ?? '');
    $sizes    = trim($_POST['sizes'] ?? '');
    $colors   = trim($_POST['colors'] ?? '');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_new      = isset($_POST['is_new'])      ? 1 : 0;
    $is_active   = isset($_POST['is_active'])   ? 1 : 0;
    $slug = makeSlug($name);
    $uploadedImage = null;
    $uploadedGallery = [];
    $pairColors = [];
    $pairImages = [];
    $pairSelectedColors = [];
    $currentProduct = null;
    $pairGalleryMap = [];

    $catCheck = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE id=? AND is_active=1");
    $catCheck->execute([$cat]);
    $brandCheck = $pdo->prepare("SELECT COUNT(*) FROM brands WHERE id=? AND is_active=1");
    $brandCheck->execute([$brand]);
    $genderCheck = $pdo->prepare("SELECT COUNT(*) FROM product_genders WHERE slug=? AND is_active=1");
    $genderCheck->execute([$gender]);
    if ((int)$catCheck->fetchColumn() < 1 || (int)$brandCheck->fetchColumn() < 1 || (int)$genderCheck->fetchColumn() < 1) {
        setFlash('error', 'Category, brand and gender are required and must be active.');
        redirect(SITE_URL . '/admin/products.php' . ($pid ? ('?edit=' . $pid) : ''));
    }

    // sizes/colors → JSON arrays
    $sizesJson  = json_encode(array_map('trim', array_filter(explode(',', $sizes))));
    $colorsJson = json_encode(array_map('trim', array_filter(explode(',', $colors))));

    if ($pid) {
        $curStmt = $pdo->prepare("SELECT colors, images, main_image FROM products WHERE id=?");
        $curStmt->execute([$pid]);
        $currentProduct = $curStmt->fetch() ?: null;
    }

    // Optional main product image upload
    if (!empty($_FILES['main_image']['name']) && isset($_FILES['main_image']['tmp_name'])) {
        $file = $_FILES['main_image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            setFlash('error', 'Image upload failed. Please try again.');
            redirect(SITE_URL . '/admin/products.php' . ($pid ? ('?edit=' . $pid) : ''));
        }
        if ((int)$file['size'] > MAX_UPLOAD_SIZE) {
            setFlash('error', 'Image is too large. Max size is 5MB.');
            redirect(SITE_URL . '/admin/products.php' . ($pid ? ('?edit=' . $pid) : ''));
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
            setFlash('error', 'Invalid image type. Use JPG, PNG, WEBP, AVIF or GIF.');
            redirect(SITE_URL . '/admin/products.php' . ($pid ? ('?edit=' . $pid) : ''));
        }

        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
            'image/gif'  => 'gif',
        ];
        $ext = $extMap[$mime] ?? 'jpg';
        $safeBase = makeSlug(pathinfo($file['name'], PATHINFO_FILENAME)) ?: 'product';
        $filename = $safeBase . '-' . bin2hex(random_bytes(6)) . '.' . $ext;

        if (!is_dir(UPLOAD_DIR)) {
            @mkdir(UPLOAD_DIR, 0775, true);
        }
        if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
            setFlash('error', 'Could not save uploaded image.');
            redirect(SITE_URL . '/admin/products.php' . ($pid ? ('?edit=' . $pid) : ''));
        }
        $uploadedImage = $filename;
    }

    // Optional explicit Color -> Image pairs (preferred mapping)
    if (isset($_POST['pair_color']) && isset($_FILES['pair_image']) && is_array($_POST['pair_color']) && is_array($_FILES['pair_image']['name'] ?? null)) {
        $pairColorInputs = $_POST['pair_color'];
        $pairCount = count($pairColorInputs);
        foreach ($pairColorInputs as $rawColor) {
            $c = trim((string)$rawColor);
            if ($c !== '') $pairSelectedColors[] = $c;
        }
        $pairSelectedColors = array_values(array_unique($pairSelectedColors));

        for ($i = 0; $i < $pairCount; $i++) {
            $colorName = trim((string)($pairColorInputs[$i] ?? ''));
            $rowNames  = $_FILES['pair_image']['name'][$i] ?? '';
            $rowTmp    = $_FILES['pair_image']['tmp_name'][$i] ?? '';
            $rowErrors = $_FILES['pair_image']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            $rowSizes  = $_FILES['pair_image']['size'][$i] ?? 0;

            $rowFiles = [];
            if (is_array($rowNames)) {
                $countFiles = count($rowNames);
                for ($j = 0; $j < $countFiles; $j++) {
                    $rowFiles[] = [
                        'name' => $rowNames[$j] ?? '',
                        'tmp'  => $rowTmp[$j] ?? '',
                        'err'  => $rowErrors[$j] ?? UPLOAD_ERR_NO_FILE,
                        'size' => (int)($rowSizes[$j] ?? 0),
                    ];
                }
            } else {
                $rowFiles[] = [
                    'name' => $rowNames,
                    'tmp'  => $rowTmp,
                    'err'  => $rowErrors,
                    'size' => (int)$rowSizes,
                ];
            }

            $hasAnyFile = false;
            foreach ($rowFiles as $rf) {
                if (($rf['err'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && ($rf['name'] ?? '') !== '') {
                    $hasAnyFile = true;
                    break;
                }
            }

            // Skip empty rows
            if ($colorName === '' && !$hasAnyFile) {
                continue;
            }
            // If one side is missing, skip this row safely
            if ($colorName === '' || !$hasAnyFile) {
                continue;
            }
            foreach ($rowFiles as $rf) {
                $fileName = $rf['name'] ?? '';
                $tmpName  = $rf['tmp'] ?? '';
                $error    = $rf['err'] ?? UPLOAD_ERR_NO_FILE;
                $size     = (int)($rf['size'] ?? 0);
                if ($error === UPLOAD_ERR_NO_FILE || $fileName === '' || $tmpName === '') continue;

                if ($error !== UPLOAD_ERR_OK) {
                    setFlash('error', 'One color image failed to upload.');
                    redirect(SITE_URL . '/admin/products.php' . ($pid ? ('?edit=' . $pid) : ''));
                }
                if ($size > MAX_UPLOAD_SIZE) {
                    setFlash('error', 'One color image is too large. Max size is 5MB.');
                    redirect(SITE_URL . '/admin/products.php' . ($pid ? ('?edit=' . $pid) : ''));
                }

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime  = finfo_file($finfo, $tmpName);
                finfo_close($finfo);
                if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
                    setFlash('error', 'One color image has invalid type. Use JPG, PNG, WEBP, AVIF or GIF.');
                    redirect(SITE_URL . '/admin/products.php' . ($pid ? ('?edit=' . $pid) : ''));
                }

                $extMap = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                    'image/avif' => 'avif',
                    'image/gif'  => 'gif',
                ];
                $ext = $extMap[$mime] ?? 'jpg';
                $safeBase = makeSlug($slug . '-' . $colorName) ?: 'product-color';
                $filename = $safeBase . '-' . bin2hex(random_bytes(6)) . '.' . $ext;

                if (!is_dir(UPLOAD_DIR)) {
                    @mkdir(UPLOAD_DIR, 0775, true);
                }
                if (!move_uploaded_file($tmpName, UPLOAD_DIR . $filename)) {
                    setFlash('error', 'Could not save one color image.');
                    redirect(SITE_URL . '/admin/products.php' . ($pid ? ('?edit=' . $pid) : ''));
                }

                $pairColors[] = $colorName;
                $pairImages[] = $filename;
                if (!isset($pairGalleryMap[$colorName])) $pairGalleryMap[$colorName] = [];
                $pairGalleryMap[$colorName][] = $filename;
            }
        }
    }

    // If explicit pairs are provided, use them for color mapping and build per-color galleries.
    if ($pairColors && $pairImages) {
        $colorsJson = json_encode(array_values(array_unique($pairColors)));
        $uploadedGallery = $pairGalleryMap;
        if (!$uploadedImage) {
            $uploadedImage = $pairImages[0];
        }
    } elseif ($pairSelectedColors) {
        $colorsJson = json_encode($pairSelectedColors);
    } elseif ($pid && $currentProduct) {
        $colorsJson = $currentProduct['colors'] ?? '[]';
    }

    // Remove duplicated images inside per-color gallery by file content hash.
    $dedupeGalleryByContent = function($gallery) {
        if (!is_array($gallery)) return $gallery;
        if (array_values($gallery) === $gallery) {
            return array_values(array_unique(array_filter($gallery)));
        }
        $out = [];
        foreach ($gallery as $color => $list) {
            if (!is_array($list)) continue;
            $seenHash = [];
            $seenName = [];
            $clean = [];
            foreach ($list as $img) {
                $img = (string)$img;
                if ($img === '') continue;
                $full = UPLOAD_DIR . $img;
                $hash = is_file($full) ? @sha1_file($full) : null;
                if ($hash && isset($seenHash[$hash])) continue;
                if (!$hash && isset($seenName[$img])) continue;
                if ($hash) $seenHash[$hash] = true;
                $seenName[$img] = true;
                $clean[] = $img;
            }
            if ($clean) $out[(string)$color] = array_values($clean);
        }
        return $out;
    };

    if ($pid) {
        $shouldUpdateImages = ($uploadedImage || $uploadedGallery || $pairSelectedColors);
        if ($shouldUpdateImages) {
            // Keep/merge existing per-color gallery on edit.
            $current = $currentProduct ?: [];
            $decoded = json_decode($current['images'] ?? '[]', true);
            $currentGallery = is_array($decoded) ? $decoded : [];
            $isCurrentMap = is_array($currentGallery) && array_values($currentGallery) !== $currentGallery;
            $isUploadMap  = is_array($uploadedGallery) && array_values($uploadedGallery) !== $uploadedGallery;

            $finalMain = $uploadedImage ?: ($current['main_image'] ?? null);
            $finalGallery = $currentGallery;
            if ($uploadedGallery) {
                if ($isCurrentMap || $isUploadMap) {
                    $baseMap = [];
                    if ($isCurrentMap) {
                        foreach ($currentGallery as $c => $list) {
                            if (!is_array($list)) continue;
                            $baseMap[(string)$c] = array_values(array_filter($list));
                        }
                    }
                    foreach ($uploadedGallery as $c => $list) {
                        if (!is_array($list)) continue;
                        $key = (string)$c;
                        if (!isset($baseMap[$key])) $baseMap[$key] = [];
                        $baseMap[$key] = array_values(array_unique(array_merge($baseMap[$key], array_values(array_filter($list)))));
                    }
                    $finalGallery = $baseMap;
                } else {
                    $finalGallery = $uploadedGallery;
                }
            }
            if ($pairSelectedColors) {
                $allowed = array_fill_keys(array_map('strval', $pairSelectedColors), true);
                $filtered = [];
                if (is_array($finalGallery) && array_values($finalGallery) !== $finalGallery) {
                    foreach ($finalGallery as $color => $list) {
                        $key = (string)$color;
                        if (!isset($allowed[$key])) continue;
                        if (!is_array($list)) continue;
                        $cleanList = array_values(array_filter($list));
                        if ($cleanList) $filtered[$key] = $cleanList;
                    }
                    $finalGallery = $filtered;
                }
            }
            $flatImages = [];
            if (array_values($finalGallery) === $finalGallery) {
                $flatImages = $finalGallery;
            } else {
                foreach ($finalGallery as $list) {
                    if (is_array($list)) {
                        foreach ($list as $img) $flatImages[] = $img;
                    }
                }
            }
            if (!$finalMain && $flatImages) {
                $finalMain = $flatImages[0];
            }
            $finalGallery = $dedupeGalleryByContent($finalGallery);
            if (is_array($finalGallery) && array_values($finalGallery) !== $finalGallery) {
                $flatImages = [];
                foreach ($finalGallery as $list) {
                    if (!is_array($list)) continue;
                    foreach ($list as $img) $flatImages[] = $img;
                }
                if (!$uploadedImage && $flatImages) {
                    $finalMain = $flatImages[0];
                }
            }
            if (array_values($finalGallery) === $finalGallery) {
                $imagesJson = json_encode(array_values(array_unique(array_filter($finalGallery))));
            } else {
                $cleanMap = [];
                foreach ($finalGallery as $color => $list) {
                    if (!is_array($list)) continue;
                    $cleanList = array_values(array_unique(array_filter($list)));
                    if ($cleanList) $cleanMap[$color] = $cleanList;
                }
                $imagesJson = json_encode($cleanMap);
            }

            $pdo->prepare("UPDATE products SET name=?,slug=?,description=?,short_description=?,price=?,sale_price=?,
                category_id=?,brand_id=?,sku=?,stock=?,material=?,gender=?,tags=?,sizes=?,colors=?,main_image=?,images=?,
                is_featured=?,is_new=?,is_active=? WHERE id=?")
                ->execute([$name,$slug,$desc,$short,$price,$sale,$cat,$brand,$sku,$stock,$material,$gender,$tags,$sizesJson,$colorsJson,$finalMain,$imagesJson,$is_featured,$is_new,$is_active,$pid]);
        } else {
            $pdo->prepare("UPDATE products SET name=?,slug=?,description=?,short_description=?,price=?,sale_price=?,
                category_id=?,brand_id=?,sku=?,stock=?,material=?,gender=?,tags=?,sizes=?,colors=?,
                is_featured=?,is_new=?,is_active=? WHERE id=?")
                ->execute([$name,$slug,$desc,$short,$price,$sale,$cat,$brand,$sku,$stock,$material,$gender,$tags,$sizesJson,$colorsJson,$is_featured,$is_new,$is_active,$pid]);
        }
        setFlash('success', 'Product updated.');
    } else {
        $flatImages = [];
        $uploadedGallery = $dedupeGalleryByContent($uploadedGallery);
        if (array_values($uploadedGallery) === $uploadedGallery) {
            $flatImages = $uploadedGallery;
            $imagesJson = json_encode(array_values(array_unique(array_filter($uploadedGallery))));
        } else {
            foreach ($uploadedGallery as $list) {
                if (is_array($list)) {
                    foreach ($list as $img) $flatImages[] = $img;
                }
            }
            $cleanMap = [];
            foreach ($uploadedGallery as $color => $list) {
                if (!is_array($list)) continue;
                $cleanList = array_values(array_unique(array_filter($list)));
                if ($cleanList) $cleanMap[$color] = $cleanList;
            }
            $imagesJson = json_encode($cleanMap);
        }
        $finalMain = $uploadedImage ?: ($flatImages[0] ?? null);
        $pdo->prepare("INSERT INTO products (name,slug,description,short_description,price,sale_price,
            category_id,brand_id,sku,stock,material,gender,tags,sizes,colors,main_image,images,is_featured,is_new,is_active)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$name,$slug,$desc,$short,$price,$sale,$cat,$brand,$sku,$stock,$material,$gender,$tags,$sizesJson,$colorsJson,$finalMain,$imagesJson,$is_featured,$is_new,$is_active]);
        setFlash('success', 'Product created.');
    }
    redirect(SITE_URL . '/admin/products.php');
}

// Filters
$search   = trim($_GET['q'] ?? '');
$catFilter= (int)($_GET['category'] ?? 0);
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 20;
$offset   = ($page - 1) * $perPage;

$where  = ["p.is_active >= 0"];
$params = [];
if ($search)    { $where[] = "(p.name LIKE ? OR p.sku LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($catFilter) { $where[] = "p.category_id = ?"; $params[] = $catFilter; }
$whereSQL = "WHERE " . implode(" AND ", $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM products p $whereSQL");
$total->execute($params);
$total = (int)$total->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $pdo->prepare("SELECT p.*, c.name AS cat_name, b.name AS brand_name
    FROM products p
    JOIN categories c ON p.category_id=c.id
    LEFT JOIN brands b ON p.brand_id=b.id
    $whereSQL ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories WHERE is_active=1 ORDER BY name")->fetchAll();
$brands     = $pdo->query("SELECT * FROM brands WHERE is_active=1 ORDER BY name")->fetchAll();
$genders    = $pdo->query("SELECT * FROM product_genders WHERE is_active=1 ORDER BY sort_order ASC, name ASC")->fetchAll();

// Edit product
$editProduct = null;
if (isset($_GET['edit'])) {
    $eStmt = $pdo->prepare("SELECT * FROM products WHERE id=?");
    $eStmt->execute([(int)$_GET['edit']]);
    $editProduct = $eStmt->fetch();
}

require_once 'layout-header.php';
?>

<div class="admin-page-header-row">
    <div class="admin-page-header" style="margin-bottom:0">
        <h1>Products</h1>
        <p><?= number_format($total) ?> products total</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('product-modal')">
        <i class="fas fa-plus"></i> Add Product
    </button>
</div>

<!-- Filter bar -->
<form method="GET" class="admin-filter-bar">
    <div class="admin-search-wrap">
        <i class="fas fa-search"></i>
        <input type="text" name="q" class="admin-search-input" placeholder="Search by name or SKU…" value="<?= e($search) ?>">
    </div>
    <select name="category" class="admin-filter-select" onchange="this.form.submit()">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>" <?= $catFilter===$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline-admin">Filter</button>
    <?php if ($search || $catFilter): ?>
    <a href="products.php" class="btn btn-outline-admin">Clear</a>
    <?php endif; ?>
</form>

<!-- Products table -->
<div class="admin-card">
    <div class="admin-card-body no-padding">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Brand</th>
                    <th>Gender</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Featured</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p):
                $stockClass = $p['stock'] <= 0 ? 'stock-zero' : ($p['stock'] <= 5 ? 'stock-low' : 'stock-ok');
            ?>
            <tr>
                <td><img src="<?= e(getProductImage($p['main_image'])) ?>" alt="<?= e($p['name']) ?>"></td>
                <td>
                    <strong><?= e($p['name']) ?></strong><br>
                    <small class="text-muted"><?= e($p['sku'] ?? '—') ?></small>
                </td>
                <td><?= e($p['cat_name']) ?></td>
                <td><?= e($p['brand_name'] ?: '—') ?></td>
                <td><?= e(ucfirst($p['gender'] ?: '—')) ?></td>
                <td>
                    <?php if ($p['sale_price']): ?>
                        <span class="text-danger" style="text-decoration:line-through;font-size:0.8rem"><?= formatPrice($p['price']) ?></span><br>
                        <span class="text-gold fw-600"><?= formatPrice($p['sale_price']) ?></span>
                    <?php else: ?>
                        <span class="fw-600"><?= formatPrice($p['price']) ?></span>
                    <?php endif; ?>
                </td>
                <td class="<?= $stockClass ?> fw-600"><?= $p['stock'] ?></td>
                <td>
                    <a href="?toggle=<?= $p['id'] ?>&field=is_featured<?= $search?"&q=".urlencode($search):'' ?><?= $catFilter?"&category=$catFilter":'' ?>">
                        <i class="<?= $p['is_featured'] ? 'fas fa-star text-gold' : 'far fa-star text-muted' ?>"></i>
                    </a>
                </td>
                <td>
                    <a href="?toggle=<?= $p['id'] ?>&field=is_active<?= $search?"&q=".urlencode($search):'' ?><?= $catFilter?"&category=$catFilter":'' ?>">
                        <span class="status-badge status-<?= $p['is_active'] ? 'active' : 'inactive' ?>">
                            <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
                        </span>
                    </a>
                </td>
                <td>
                    <div class="d-flex gap-8">
                        <a href="?edit=<?= $p['id'] ?>" class="btn btn-xs btn-outline-admin" onclick="return loadEdit(<?= $p['id'] ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="<?= SITE_URL ?>/pages/product.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-xs btn-outline-admin">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="?delete=<?= $p['id'] ?>" class="btn btn-xs btn-danger"
                           onclick="return confirm('Delete this product?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$products): ?>
            <tr><td colspan="10" style="text-align:center;padding:40px;color:var(--admin-muted)">No products found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="admin-pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <a href="?page=<?= $i ?><?= $search?"&q=".urlencode($search):'' ?><?= $catFilter?"&category=$catFilter":'' ?>"
       class="admin-page-link <?= $i===$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<!-- Add/Edit Product Modal -->
<div class="admin-modal-overlay hidden" id="product-modal">
    <div class="admin-modal" style="max-width:780px">
        <div class="admin-modal-header">
            <h3 id="modal-title">Add Product</h3>
            <button class="admin-modal-close" onclick="closeModal('product-modal')">×</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <div class="admin-modal-body">
                <input type="hidden" name="save_product" value="1">
                <input type="hidden" name="product_id" id="modal-product-id" value="0">

                <div class="form-row">
                    <div class="form-group" style="grid-column:span 2">
                        <label class="form-label">Product Name *</label>
                        <input type="text" name="name" id="modal-name" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Price *</label>
                        <input type="number" name="price" id="modal-price" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sale Price</label>
                        <input type="number" name="sale_price" id="modal-sale-price" class="form-control" step="0.01" min="0" placeholder="Leave blank for none">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Category *</label>
                        <select name="category_id" id="modal-category" class="form-control" required>
                            <option value="">Select category</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Brand *</label>
                        <select name="brand_id" id="modal-brand" class="form-control" required>
                            <option value="">Select brand</option>
                            <?php foreach ($brands as $br): ?>
                            <option value="<?= $br['id'] ?>"><?= e($br['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">SKU</label>
                        <input type="text" name="sku" id="modal-sku" class="form-control" placeholder="e.g. LUX-TSH-001">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stock Quantity</label>
                        <input type="number" name="stock" id="modal-stock" class="form-control" min="0" value="0">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Material</label>
                        <input type="text" name="material" id="modal-material" class="form-control" placeholder="e.g. 100% Cotton">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gender *</label>
                        <select name="gender" id="modal-gender" class="form-control" required>
                            <option value="">Select gender</option>
                            <?php foreach ($genders as $g): ?>
                            <option value="<?= e($g['slug']) ?>"><?= e($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Sizes (comma-separated)</label>
                        <input type="text" name="sizes" id="modal-sizes" class="form-control" placeholder="XS, S, M, L, XL">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Short Description</label>
                    <input type="text" name="short_description" id="modal-short-desc" class="form-control" placeholder="One-line summary">
                </div>
                <div class="form-group">
                    <label class="form-label">Full Description *</label>
                    <textarea name="description" id="modal-desc" class="form-control" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Tags (comma-separated)</label>
                    <input type="text" name="tags" id="modal-tags" class="form-control" placeholder="cotton,casual,summer">
                </div>
                <div class="form-group">
                    <label class="form-label">Main Image</label>
                    <input type="file" name="main_image" id="modal-main-image" class="form-control" accept="image/jpeg,image/png,image/webp,image/avif,image/gif">
                    <small class="text-muted">Optional. If empty, first image from selected color gallery will be used as main image.</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Color + Image Pairs (Recommended)</label>
                    <div id="color-image-pairs">
                        <div class="form-row pair-row" style="margin-bottom:8px;">
                            <div class="form-group">
                                <div style="display:flex;align-items:center;gap:8px;">
                                <span class="color-swatch" style="width:16px;height:16px;border-radius:50%;border:1px solid #cbd5e1;background:#fff;display:inline-block;"></span>
                                <select name="pair_color[]" class="form-control pair-color-select">
                                    <option value="">Select color</option>
                                    <option>Black</option><option>White</option><option>Gray</option><option>Light Gray</option>
                                    <option>Blue</option><option>Navy</option><option>Red</option><option>Green</option>
                                    <option>Brown</option><option>Beige</option><option>Cream</option><option>Purple</option>
                                    <option>Pink</option><option>Orange</option><option>Yellow</option><option>Gold</option>
                                    <option>Silver</option><option>Wheat</option><option>Coffee</option>
                                </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <input type="file" name="pair_image[][]" class="form-control" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" multiple>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-xs btn-outline-admin" id="add-color-image-row">
                        <i class="fas fa-plus"></i> Add Color Row
                    </button>
                    <small class="text-muted" style="display:block;margin-top:8px;">Each row maps one color to one or more images.</small>
                </div>
                <div class="d-flex gap-12" style="flex-wrap:wrap">
                    <label class="form-check">
                        <input type="checkbox" name="is_featured" id="modal-featured"> Featured
                    </label>
                    <label class="form-check">
                        <input type="checkbox" name="is_new" id="modal-new"> New Arrival
                    </label>
                    <label class="form-check">
                        <input type="checkbox" name="is_active" id="modal-active" checked> Active
                    </label>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-outline-admin" onclick="closeModal('product-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Product</button>
            </div>
        </form>
    </div>
</div>

<?php if ($editProduct): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const p = <?= json_encode($editProduct) ?>;
    fillModal(p);
    openModal('product-modal');
});
</script>
<?php endif; ?>

<script>
// Products data for inline editing
const allProducts = <?= json_encode(array_column($products, null, 'id')) ?>;

function openModal(id) {
    document.getElementById(id).classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
    document.body.style.overflow = '';
    // reset form
    document.getElementById('modal-product-id').value = '0';
    document.getElementById('modal-title').textContent = 'Add Product';
    document.querySelectorAll('#product-modal .form-control, #product-modal textarea').forEach(el => el.value = '');
    document.getElementById('modal-active').checked = true;
    document.getElementById('modal-featured').checked = false;
    document.getElementById('modal-new').checked = false;
    const pairsWrap = document.getElementById('color-image-pairs');
    if (pairsWrap) {
        pairsWrap.innerHTML = `
        <div class="form-row pair-row" style="margin-bottom:8px;">
            <div class="form-group">
                <div style="display:flex;align-items:center;gap:8px;">
                <span class="color-swatch" style="width:16px;height:16px;border-radius:50%;border:1px solid #cbd5e1;background:#fff;display:inline-block;"></span>
                <select name="pair_color[]" class="form-control pair-color-select">
                    <option value="">Select color</option>
                    <option>Black</option><option>White</option><option>Gray</option><option>Light Gray</option>
                    <option>Blue</option><option>Navy</option><option>Red</option><option>Green</option>
                    <option>Brown</option><option>Beige</option><option>Cream</option><option>Purple</option>
                    <option>Pink</option><option>Orange</option><option>Yellow</option><option>Gold</option>
                    <option>Silver</option><option>Wheat</option><option>Coffee</option>
                </select>
                </div>
            </div>
            <div class="form-group">
                <input type="file" name="pair_image[][]" class="form-control" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" multiple>
            </div>
        </div>`;
    }
    if (history.pushState) history.pushState(null, '', 'products.php');
}
function loadEdit(id) {
    const p = allProducts[id];
    if (!p) return true; // fallback to GET
    fillModal(p);
    openModal('product-modal');
    return false;
}
function fillModal(p) {
    document.getElementById('modal-title').textContent = 'Edit Product';
    document.getElementById('modal-product-id').value  = p.id;
    document.getElementById('modal-name').value         = p.name || '';
    document.getElementById('modal-price').value        = p.price || '';
    document.getElementById('modal-sale-price').value   = p.sale_price || '';
    document.getElementById('modal-category').value     = p.category_id || '';
    document.getElementById('modal-brand').value        = p.brand_id || '';
    document.getElementById('modal-sku').value          = p.sku || '';
    document.getElementById('modal-stock').value        = p.stock || 0;
    document.getElementById('modal-material').value     = p.material || '';
    document.getElementById('modal-gender').value       = p.gender || 'unisex';
    document.getElementById('modal-short-desc').value   = p.short_description || '';
    document.getElementById('modal-desc').value         = p.description || '';
    document.getElementById('modal-tags').value         = p.tags || '';
    document.getElementById('modal-featured').checked   = !!parseInt(p.is_featured);
    document.getElementById('modal-new').checked        = !!parseInt(p.is_new);
    document.getElementById('modal-active').checked     = !!parseInt(p.is_active);
    // Sizes / Colors
    try { document.getElementById('modal-sizes').value  = JSON.parse(p.sizes  || '[]').join(', '); } catch(e) {}
}
// Close modal on overlay click
document.getElementById('product-modal').addEventListener('click', function(e) {
    if (e.target === this) closeModal('product-modal');
});

document.getElementById('add-color-image-row')?.addEventListener('click', function() {
    const wrap = document.getElementById('color-image-pairs');
    if (!wrap) return;
    const row = document.createElement('div');
    row.className = 'form-row pair-row';
    row.style.marginBottom = '8px';
    row.innerHTML = `
        <div class="form-group">
            <div style="display:flex;align-items:center;gap:8px;">
            <span class="color-swatch" style="width:16px;height:16px;border-radius:50%;border:1px solid #cbd5e1;background:#fff;display:inline-block;"></span>
            <select name="pair_color[]" class="form-control pair-color-select">
                <option value="">Select color</option>
                <option>Black</option><option>White</option><option>Gray</option><option>Light Gray</option>
                <option>Blue</option><option>Navy</option><option>Red</option><option>Green</option>
                <option>Brown</option><option>Beige</option><option>Cream</option><option>Purple</option>
                <option>Pink</option><option>Orange</option><option>Yellow</option><option>Gold</option>
                <option>Silver</option><option>Wheat</option><option>Coffee</option>
            </select>
            </div>
        </div>
        <div class="form-group">
            <input type="file" name="pair_image[][]" class="form-control" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" multiple>
        </div>`;
    wrap.appendChild(row);
    bindColorSwatches(row);
});

const colorMap = {
    'Black':'#111111','White':'#ffffff','Gray':'#808080','Light Gray':'#d1d5db',
    'Blue':'#2563eb','Navy':'#1e3a8a','Red':'#dc2626','Green':'#16a34a',
    'Brown':'#8b5e3c','Beige':'#d6c3a4','Cream':'#f8f1df','Purple':'#7c3aed',
    'Pink':'#ec4899','Orange':'#f97316','Yellow':'#eab308','Gold':'#c9a84c',
    'Silver':'#9ca3af','Wheat':'#f5deb3','Coffee':'#6f4e37'
};

function bindColorSwatches(scope = document) {
    scope.querySelectorAll('.pair-color-select').forEach(select => {
        if (select.dataset.bound === '1') return;
        const update = () => {
            const swatch = select.closest('div')?.querySelector('.color-swatch');
            if (!swatch) return;
            const val = select.value || '';
            swatch.style.background = colorMap[val] || '#ffffff';
        };
        select.addEventListener('change', update);
        select.dataset.bound = '1';
        update();
    });
}

document.addEventListener('DOMContentLoaded', () => bindColorSwatches(document));

document.querySelector('#product-modal form')?.addEventListener('submit', function() {
    // Ensure each color row sends its own indexed file array: pair_image[0][], pair_image[1][], ...
    const rows = this.querySelectorAll('#color-image-pairs .pair-row');
    rows.forEach((row, idx) => {
        const fileInput = row.querySelector('input[type="file"][name^="pair_image"]');
        if (fileInput) fileInput.name = `pair_image[${idx}][]`;
    });
});
</script>

<?php require_once 'layout-footer.php'; ?>
