<?php
/**
 * LUXE FASHION - Product Detail Page
 */
require_once '../includes/config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect(SITE_URL . '/pages/products.php'); }

// Fetch product
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE p.id = ? AND p.is_active = 1
");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { redirect(SITE_URL . '/pages/products.php'); }

// Increment view count
$pdo->prepare("UPDATE products SET views = views + 1 WHERE id = ?")->execute([$id]);

// Reviews
$reviews = $pdo->prepare("
    SELECT r.*, CONCAT(u.first_name,' ',u.last_name) AS user_name
    FROM product_ratings r
    JOIN users u ON r.user_id = u.id
    WHERE r.product_id = ? AND r.is_approved = 1
    ORDER BY r.created_at DESC
");
$reviews->execute([$id]);
$reviews = $reviews->fetchAll();

// Related products
$related = $pdo->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p JOIN categories c ON p.category_id=c.id
    WHERE p.category_id = ? AND p.id != ? AND p.is_active=1
    ORDER BY RAND() LIMIT 4
");
$related->execute([$product['category_id'], $id]);
$related = $related->fetchAll();

// Check wishlist
$inWishlist = false;
if (isLoggedIn()) {
    $wStmt = $pdo->prepare("SELECT 1 FROM wishlist WHERE user_id=? AND product_id=?");
    $wStmt->execute([$_SESSION['user_id'], $id]);
    $inWishlist = (bool)$wStmt->fetchColumn();
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isLoggedIn()) { redirect(SITE_URL . '/pages/login.php'); }
    if (!verifyCsrf()) { setFlash('error','Security check failed.'); redirect($_SERVER['PHP_SELF'].'?id='.$id); }
    $rating = (int)$_POST['rating'];
    $review = trim($_POST['review'] ?? '');
    if ($rating >= 1 && $rating <= 5) {
        $rStmt = $pdo->prepare("INSERT INTO product_ratings (product_id, user_id, rating, review) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), review=VALUES(review)");
        $rStmt->execute([$id, $_SESSION['user_id'], $rating, $review]);
        // Update avg
        $pdo->prepare("UPDATE products SET rating_avg=(SELECT AVG(rating) FROM product_ratings WHERE product_id=?), rating_count=(SELECT COUNT(*) FROM product_ratings WHERE product_id=?) WHERE id=?")->execute([$id,$id,$id]);
        setFlash('success','Review submitted!');
    }
    redirect(SITE_URL . '/pages/product.php?id=' . $id . '#reviews');
}

$pageTitle       = $product['name'];
$metaDescription = $product['meta_description'] ?: truncate($product['description'], 160);

$onSale       = !empty($product['sale_price']) && $product['sale_price'] < $product['price'];
$sizes        = json_decode($product['sizes'] ?? '[]', true) ?: [];
$colors       = json_decode($product['colors'] ?? '[]', true) ?: [];
$imagesRaw    = json_decode($product['images'] ?? '[]', true) ?: [];
$images       = [];
$colorGalleryMap = [];

if (is_array($imagesRaw) && array_values($imagesRaw) === $imagesRaw) {
    // Legacy shape: ["a.jpg","b.jpg"]
    $images = $imagesRaw;
} elseif (is_array($imagesRaw)) {
    // New shape: {"Black":["a.jpg","b.jpg"],"White":["c.jpg"]}
    foreach ($imagesRaw as $cl => $list) {
        if (!is_array($list)) continue;
        $clean = array_values(array_unique(array_filter($list)));
        if ($clean) {
            $colorGalleryMap[(string)$cl] = array_map('getProductImage', $clean);
            foreach ($clean as $img) $images[] = $img;
        }
    }
}

array_unshift($images, $product['main_image']); // main image first
$images = array_values(array_unique(array_filter($images)));

// Fallback for old products: map colors to first matching image
$colorImageMap = [];
if ($colors && $images) {
    $imgCount = count($images);
    foreach ($colors as $idx => $cl) {
        if (!empty($colorGalleryMap[$cl])) {
            $colorImageMap[$cl] = $colorGalleryMap[$cl][0];
        } else {
            $imgFile = $images[$idx % $imgCount];
            $colorImageMap[$cl] = getProductImage($imgFile);
            $colorGalleryMap[$cl] = [getProductImage($imgFile)];
        }
    }
}

require_once '../includes/header.php';
?>

<!-- Breadcrumb -->
<div class="page-breadcrumb">
    <div class="container">
        <nav class="breadcrumb-nav">
            <a href="<?= SITE_URL ?>/">Home</a> <span>/</span>
            <a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a>
            <span>/</span> <span><?= e($product['name']) ?></span>
        </nav>
    </div>
</div>

<!-- Product Detail -->
<section class="product-detail section">
    <div class="container">
        <div class="product-detail-grid">

            <!-- Gallery -->
            <div class="product-gallery">
                <div class="gallery-main" id="gallery-main">
                    <img src="<?= e(getProductImage($product['main_image'])) ?>"
                         alt="<?= e($product['name']) ?>" id="main-product-img" class="main-product-img">
                    <?php if ($onSale): ?><span class="product-badge badge-sale gallery-badge">Sale</span><?php endif; ?>
                    <?php if ($product['is_new']): ?><span class="product-badge badge-new gallery-badge" style="top:3rem">New</span><?php endif; ?>
                </div>
                    <?php if (count($images) > 1): ?>
                <div class="gallery-thumbs" id="gallery-thumbs">
                    <?php foreach ($images as $i => $img): ?>
                    <button class="thumb-btn <?= $i===0?'active':'' ?>"
                            onclick="setMainImage('<?= e(getProductImage($img)) ?>', this)">
                        <img src="<?= e(getProductImage($img)) ?>" alt="View <?= $i+1 ?>">
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Info -->
            <div class="product-info-panel">
                <p class="product-detail-category">
                    <a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a>
                    <?php if ($product['brand_name']): ?> · <?= e($product['brand_name']) ?><?php endif; ?>
                </p>
                <h1 class="product-detail-name"><?= e($product['name']) ?></h1>

                <?php if ($product['rating_count'] > 0): ?>
                <div class="product-detail-rating">
                    <?= renderStars($product['rating_avg']) ?>
                    <a href="#reviews" class="rating-link"><?= $product['rating_count'] ?> review<?= $product['rating_count']>1?'s':'' ?></a>
                </div>
                <?php endif; ?>

                <div class="product-detail-price">
                    <?php if ($onSale): ?>
                        <span class="detail-price-current"><?= formatPrice($product['sale_price']) ?></span>
                        <span class="detail-price-original"><?= formatPrice($product['price']) ?></span>
                        <span class="detail-price-save">Save <?= formatPrice($product['price'] - $product['sale_price']) ?></span>
                    <?php else: ?>
                        <span class="detail-price-current"><?= formatPrice($product['price']) ?></span>
                    <?php endif; ?>
                </div>

                <p class="product-detail-desc"><?= nl2br(e($product['short_description'] ?: truncate($product['description'], 200))) ?></p>

                <form id="add-to-cart-form">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    <input type="hidden" name="price" value="<?= $onSale ? $product['sale_price'] : $product['price'] ?>">

                    <!-- Size selector -->
                    <?php if ($sizes): ?>
                    <div class="option-group">
                        <label class="option-label">Size <a href="#" class="size-guide-link">Size Guide</a></label>
                        <div class="size-selector" id="size-selector">
                            <?php foreach ($sizes as $sz): ?>
                            <button type="button" class="size-btn" data-size="<?= e($sz) ?>"><?= e($sz) ?></button>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="size" id="selected-size">
                    </div>
                    <?php endif; ?>

                    <!-- Color selector -->
                    <?php if ($colors): ?>
                    <div class="option-group">
                        <label class="option-label">Color: <span id="selected-color-name"><?= e($colors[0]) ?></span></label>
                        <div class="color-selector" id="color-selector">
                            <?php foreach ($colors as $cl): ?>
                            <button type="button" class="color-btn <?= $cl===$colors[0]?'active':'' ?>"
                                    data-color="<?= e($cl) ?>" title="<?= e($cl) ?>"
                                    data-image="<?= e($colorImageMap[$cl] ?? getProductImage($product['main_image'])) ?>"
                                    data-gallery="<?= e(implode('||', array_values($colorGalleryMap[$cl] ?? []))) ?>"
                                    style="background: <?= e(colorToCss($cl)) ?>">
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="color" id="selected-color" value="<?= e($colors[0]) ?>">
                    </div>
                    <?php endif; ?>

                    <!-- Quantity -->
                    <div class="option-group">
                        <label class="option-label">Quantity</label>
                        <div class="qty-control">
                            <button type="button" class="qty-btn qty-minus">−</button>
                            <input type="number" name="quantity" id="qty-input" class="qty-input" value="1" min="1" max="<?= $product['stock'] ?>">
                            <button type="button" class="qty-btn qty-plus">+</button>
                        </div>
                        <?php if ($product['stock'] > 0 && $product['stock'] <= 10): ?>
                        <p class="stock-warning"><i class="fas fa-exclamation-circle"></i> Only <?= $product['stock'] ?> left in stock!</p>
                        <?php endif; ?>
                    </div>

                    <div class="product-cta">
                        <?php if ($product['stock'] > 0): ?>
                        <button type="submit" class="btn btn-primary btn-lg btn-full add-to-cart-ajax">
                            <i class="fas fa-shopping-bag"></i> Add to Cart
                        </button>
                        <?php else: ?>
                        <button type="button" class="btn btn-disabled btn-lg btn-full" disabled>Out of Stock</button>
                        <?php endif; ?>
                        <button type="button"
                                class="btn btn-outline btn-lg wishlist-btn <?= $inWishlist?'active':'' ?>"
                                data-id="<?= $product['id'] ?>"
                                id="detail-wishlist-btn">
                            <i class="<?= $inWishlist?'fas':'far' ?> fa-heart"></i>
                        </button>
                    </div>
                </form>

                <!-- Meta -->
                <div class="product-meta">
                    <?php if ($product['sku']): ?><p><strong>SKU:</strong> <?= e($product['sku']) ?></p><?php endif; ?>
                    <?php if ($product['material']): ?><p><strong>Material:</strong> <?= e($product['material']) ?></p><?php endif; ?>
                    <p><strong>Category:</strong> <a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a></p>
                    <?php if ($product['tags']): ?><p><strong>Tags:</strong> <?= e($product['tags']) ?></p><?php endif; ?>
                </div>

                <!-- Share -->
                <div class="product-share">
                    <span>Share:</span>
                    <a href="https://twitter.com/intent/tweet?url=<?= urlencode(SITE_URL.'/pages/product.php?id='.$id) ?>&text=<?= urlencode($product['name']) ?>" target="_blank" rel="noopener"><i class="fab fa-x-twitter"></i></a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(SITE_URL.'/pages/product.php?id='.$id) ?>" target="_blank" rel="noopener"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://pinterest.com/pin/create/button/?url=<?= urlencode(SITE_URL.'/pages/product.php?id='.$id) ?>&media=<?= urlencode(getProductImage($product['main_image'])) ?>&description=<?= urlencode($product['name']) ?>" target="_blank" rel="noopener"><i class="fab fa-pinterest-p"></i></a>
                </div>
            </div>
        </div>

        <!-- Tabs: Description / Details / Reviews -->
        <div class="product-tabs" id="product-tabs">
            <div class="tab-nav">
                <button class="tab-btn active" data-tab="description">Description</button>
                <button class="tab-btn" data-tab="details">Details</button>
                <button class="tab-btn" data-tab="reviews">Reviews (<?= count($reviews) ?>)</button>
            </div>

            <div class="tab-panel active" id="tab-description">
                <div class="product-description">
                    <?= nl2br(e($product['description'])) ?>
                </div>
            </div>

            <div class="tab-panel" id="tab-details">
                <table class="detail-table">
                    <?php if ($product['material']): ?><tr><th>Material</th><td><?= e($product['material']) ?></td></tr><?php endif; ?>
                    <?php if ($product['gender']): ?><tr><th>Gender</th><td><?= ucfirst(e($product['gender'])) ?></td></tr><?php endif; ?>
                    <?php if ($product['sku']): ?><tr><th>SKU</th><td><?= e($product['sku']) ?></td></tr><?php endif; ?>
                    <?php if ($product['weight']): ?><tr><th>Weight</th><td><?= e($product['weight']) ?> kg</td></tr><?php endif; ?>
                    <?php if ($sizes): ?><tr><th>Available Sizes</th><td><?= e(implode(', ', $sizes)) ?></td></tr><?php endif; ?>
                    <?php if ($colors): ?><tr><th>Available Colors</th><td><?= e(implode(', ', $colors)) ?></td></tr><?php endif; ?>
                </table>
            </div>

            <div class="tab-panel" id="tab-reviews">
                <div id="reviews">
                    <?php if ($reviews): ?>
                    <div class="reviews-list">
                        <?php foreach ($reviews as $rv): ?>
                        <div class="review-item">
                            <div class="review-header">
                                <div class="reviewer-info">
                                    <span class="reviewer-name"><?= e($rv['user_name']) ?></span>
                                    <span class="review-date"><?= date('M j, Y', strtotime($rv['created_at'])) ?></span>
                                </div>
                                <?= renderStars($rv['rating']) ?>
                            </div>
                            <?php if ($rv['review']): ?>
                            <p class="review-text"><?= nl2br(e($rv['review'])) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <p class="no-reviews">No reviews yet. Be the first to review this product!</p>
                    <?php endif; ?>

                    <!-- Write Review -->
                    <?php if (isLoggedIn()): ?>
                    <div class="write-review">
                        <h4>Write a Review</h4>
                        <form method="POST" class="review-form">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="submit_review" value="1">
                            <div class="star-rating-input" id="star-rating-input">
                                <?php for ($s = 5; $s >= 1; $s--): ?>
                                <input type="radio" name="rating" id="star<?= $s ?>" value="<?= $s ?>" <?= $s===5?'required':'' ?>>
                                <label for="star<?= $s ?>" title="<?= $s ?> stars"><i class="fas fa-star"></i></label>
                                <?php endfor; ?>
                            </div>
                            <textarea name="review" placeholder="Share your thoughts..." class="form-control review-textarea" rows="4"></textarea>
                            <button type="submit" class="btn btn-primary">Submit Review</button>
                        </form>
                    </div>
                    <?php else: ?>
                    <p class="review-login-prompt"><a href="<?= SITE_URL ?>/pages/login.php">Sign in</a> to write a review.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Related Products -->
<?php if ($related): ?>
<section class="section products-section bg-cream">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">You May Also Like</h2>
        </div>
        <div class="products-grid">
            <?php foreach ($related as $p): include '../includes/product-card.php'; endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
function setMainImage(src, btn) {
    document.getElementById('main-product-img').src = src;
    document.querySelectorAll('.thumb-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function renderColorThumbs(list) {
    const wrap = document.getElementById('gallery-thumbs');
    if (!wrap) return;
    if (!Array.isArray(list) || !list.length) return;
    wrap.innerHTML = '';
    list.forEach((src, idx) => {
        const btn = document.createElement('button');
        btn.className = 'thumb-btn' + (idx === 0 ? ' active' : '');
        btn.type = 'button';
        btn.addEventListener('click', () => setMainImage(src, btn));
        const img = document.createElement('img');
        img.src = src;
        img.alt = `View ${idx + 1}`;
        btn.appendChild(img);
        wrap.appendChild(btn);
    });
    setMainImage(list[0], wrap.querySelector('.thumb-btn.active'));
}

// Size selection
document.querySelectorAll('.size-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('selected-size').value = this.dataset.size;
    });
});

// Color selection
document.querySelectorAll('.color-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('selected-color').value = this.dataset.color;
        document.getElementById('selected-color-name').textContent = this.dataset.color;
        const gallery = (this.dataset.gallery || '').split('||').map(s => s.trim()).filter(Boolean);
        renderColorThumbs(gallery);
        if (!gallery.length && this.dataset.image) {
            document.getElementById('main-product-img').src = this.dataset.image;
        }
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const active = document.querySelector('.color-btn.active');
    if (!active) return;
    const gallery = (active.dataset.gallery || '').split('||').map(s => s.trim()).filter(Boolean);
    renderColorThumbs(gallery);
});

// Add to cart AJAX
document.getElementById('add-to-cart-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this));
    if (!data.size && document.querySelector('.size-btn')) {
        showToast('Please select a size.', 'warning'); return;
    }
    const res = await fetch('<?= SITE_URL ?>/ajax/cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action:'add', ...data})
    });
    const json = await res.json();
    showToast(json.message, json.success ? 'success' : 'error');
    if (json.success) updateCartCount(json.cart_count);
});
</script>

<?php
require_once '../includes/footer.php';

// Helper: convert color name to CSS
function colorToCss($color) {
    $map = [
        'black'=>'#111','white'=>'#fff','red'=>'#e53935','blue'=>'#1e88e5',
        'navy'=>'#1a237e','green'=>'#388e3c','grey'=>'#757575','gray'=>'#757575',
        'brown'=>'#5d4037','beige'=>'#d7ccc8','cream'=>'#faf7f2','charcoal'=>'#424242',
        'gold'=>'#c9a84c','silver'=>'#bdbdbd','pink'=>'#ec407a','purple'=>'#8e24aa',
        'cognac'=>'#8b4513','olive'=>'#6d6f2f','tan'=>'#d2b48c',
        'chocolate'=>'#7b3f00','camel'=>'#c19a6b',
    ];
    $lower = strtolower($color);
    foreach ($map as $k => $v) { if (str_contains($lower, $k)) return $v; }
    return '#888';
}
?>
