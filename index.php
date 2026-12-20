<?php
/**
 * LUXE FASHION - Homepage
 */
require_once 'includes/config.php';

$pageTitle       = 'Home';
$metaDescription = 'LUXE FASHION – Premium clothing, shoes, and accessories for the modern wardrobe.';

// Fetch hero banners
$banners = $pdo->query("SELECT * FROM banners WHERE position='hero' AND is_active=1 ORDER BY sort_order ASC")->fetchAll();

// Featured products
$featured = $pdo->query("
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.is_featured=1 AND p.is_active=1
    ORDER BY p.created_at DESC LIMIT 8
")->fetchAll();

// New arrivals
$newArrivals = $pdo->query("
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.is_new=1 AND p.is_active=1
    ORDER BY p.created_at DESC LIMIT 8
")->fetchAll();

// Categories for grid
$categories = $pdo->query("
    SELECT *
    FROM categories
    WHERE is_active=1
      AND slug NOT IN ('new-arrivals', 'sale')
    ORDER BY
      CASE slug
        WHEN 'all-clothing' THEN 1
        WHEN 'shoes' THEN 2
        WHEN 'accessories' THEN 3
        ELSE 10
      END,
      sort_order ASC,
      name ASC
    LIMIT 3
")->fetchAll();

// Stats for trust section
$totalProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
$totalOrders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

require_once 'includes/header.php';
?>

<!-- ============================================================
     HERO SLIDER
     ============================================================ -->
<section class="hero-slider" id="hero-slider">
    <?php if ($banners): foreach ($banners as $i => $b): ?>
    <?php
    // Banner photos are not shipped with the repo: fall back to a gradient if the file is missing.
    $bannerFile  = __DIR__ . '/assets/images/' . basename((string)$b['image']);
    $bannerStyle = (!empty($b['image']) && is_file($bannerFile))
        ? "background-image: url('assets/images/" . e($b['image']) . "')"
        : 'background: linear-gradient(135deg, var(--charcoal) 0%, var(--dark-grey) 100%)';
    ?>
    <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>" style="<?= $bannerStyle ?>">
        <div class="hero-overlay"></div>
        <div class="hero-content container">
            <div class="hero-text animate-in">
                <p class="hero-eyebrow">New Collection</p>
                <h1 class="hero-title"><?= e($b['title']) ?></h1>
                <p class="hero-subtitle"><?= e($b['subtitle']) ?></p>
                <div class="hero-actions">
                    <a href="<?= SITE_URL . e($b['button_link']) ?>" class="btn btn-primary btn-lg"><?= e($b['button_text']) ?></a>
                    <a href="<?= SITE_URL ?>/pages/products.php" class="btn btn-outline-light btn-lg">View All</a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; else: ?>
    <div class="hero-slide active" style="background: linear-gradient(135deg, var(--charcoal) 0%, var(--dark-grey) 100%)">
        <div class="hero-content container">
            <div class="hero-text animate-in">
                <p class="hero-eyebrow">New Collection</p>
                <h1 class="hero-title">New Season.<br>New You.</h1>
                <p class="hero-subtitle">Discover our latest collection — where minimalism meets luxury.</p>
                <div class="hero-actions">
                    <a href="<?= SITE_URL ?>/pages/products.php" class="btn btn-primary btn-lg">Shop Now</a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (count($banners) > 1): ?>
    <div class="slider-controls">
        <button class="slider-btn slider-prev" aria-label="Previous"><i class="fas fa-arrow-left"></i></button>
        <div class="slider-dots">
            <?php foreach ($banners as $i => $b): ?>
            <button class="slider-dot <?= $i===0?'active':'' ?>" data-index="<?= $i ?>"></button>
            <?php endforeach; ?>
        </div>
        <button class="slider-btn slider-next" aria-label="Next"><i class="fas fa-arrow-right"></i></button>
    </div>
    <?php endif; ?>
</section>

<!-- ============================================================
     CATEGORY GRID
     ============================================================ -->
<section class="section categories-section">
    <div class="container">
        <div class="section-header">
            <p class="section-eyebrow">Browse</p>
            <h2 class="section-title">Shop by Category</h2>
        </div>
        <div class="categories-grid">
            <?php
            $catIcons = [
                'all-clothing'=>'fas fa-tshirt',
                'shoes'=>'fas fa-shoe-prints',
                'accessories'=>'fas fa-glasses',
                't-shirts'=>'fas fa-tshirt',
                'hoodies-sweatshirts'=>'fas fa-user',
                'jackets-coats'=>'fas fa-male',
                'pants-trousers'=>'fas fa-user-tie',
                'sneakers'=>'fas fa-shoe-prints'
            ];
            foreach ($categories as $cat):
                $icon = $catIcons[$cat['slug']] ?? 'fas fa-tag';
            ?>
            <a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>" class="category-card scroll-animate">
                <div class="category-icon"><i class="<?= $icon ?>"></i></div>
                <h3 class="category-name"><?= e($cat['name']) ?></h3>
                <span class="category-link">Shop Now <i class="fas fa-arrow-right"></i></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     MEN / WOMEN COLLECTIONS
     ============================================================ -->
<section class="section categories-section">
    <div class="container">
        <div class="section-header">
            <p class="section-eyebrow">Collections</p>
            <h2 class="section-title">Shop by Style</h2>
        </div>
        <div class="categories-grid">
            <a href="<?= SITE_URL ?>/pages/products.php?gender=men" class="category-card scroll-animate">
                <div class="category-icon"><i class="fas fa-male"></i></div>
                <h3 class="category-name">Men</h3>
                <span class="category-link">Shop Men <i class="fas fa-arrow-right"></i></span>
            </a>
            <a href="<?= SITE_URL ?>/pages/products.php?gender=women" class="category-card scroll-animate">
                <div class="category-icon"><i class="fas fa-female"></i></div>
                <h3 class="category-name">Women</h3>
                <span class="category-link">Shop Women <i class="fas fa-arrow-right"></i></span>
            </a>
            <a href="<?= SITE_URL ?>/pages/products.php?gender=kids" class="category-card scroll-animate">
                <div class="category-icon"><i class="fas fa-child"></i></div>
                <h3 class="category-name">Kids</h3>
                <span class="category-link">Shop Kids <i class="fas fa-arrow-right"></i></span>
            </a>
        </div>
    </div>
</section>

<!-- ============================================================
     FEATURED PRODUCTS
     ============================================================ -->
<?php if ($featured): ?>
<section class="section products-section bg-cream">
    <div class="container">
        <div class="section-header">
            <p class="section-eyebrow">Handpicked</p>
            <h2 class="section-title">Featured Collection</h2>
            <a href="<?= SITE_URL ?>/pages/products.php?featured=1" class="section-link">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="products-grid">
            <?php foreach ($featured as $p): ?>
            <?php include 'includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============================================================
     PROMO BANNER
     ============================================================ -->
<section class="promo-banner">
    <div class="container promo-inner">
        <div class="promo-text">
            <h2>The Jacket Edit</h2>
            <p>Investment pieces crafted to last a lifetime. Premium materials, timeless silhouettes.</p>
            <a href="<?= SITE_URL ?>/pages/products.php?category=jackets" class="btn btn-primary">Explore Jackets</a>
        </div>
    </div>
</section>

<!-- ============================================================
     NEW ARRIVALS
     ============================================================ -->
<?php if ($newArrivals): ?>
<section class="section products-section">
    <div class="container">
        <div class="section-header">
            <p class="section-eyebrow">Just In</p>
            <h2 class="section-title">New Arrivals</h2>
            <a href="<?= SITE_URL ?>/pages/products.php?category=new-arrivals" class="section-link">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="products-grid">
            <?php foreach ($newArrivals as $p): ?>
            <?php include 'includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============================================================
     TRUST SIGNALS
     ============================================================ -->
<section class="section trust-section bg-charcoal">
    <div class="container">
        <div class="trust-grid">
            <div class="trust-item scroll-animate">
                <i class="fas fa-shipping-fast trust-icon"></i>
                <h4>Free Shipping</h4>
                <p>On orders over <?= formatPrice(FREE_SHIPPING_THRESHOLD) ?></p>
            </div>
            <div class="trust-item scroll-animate">
                <i class="fas fa-undo-alt trust-icon"></i>
                <h4>Easy Returns</h4>
                <p>30-day hassle-free returns</p>
            </div>
            <div class="trust-item scroll-animate">
                <i class="fas fa-lock trust-icon"></i>
                <h4>Secure Payment</h4>
                <p>Your data is always protected</p>
            </div>
            <div class="trust-item scroll-animate">
                <i class="fas fa-headset trust-icon"></i>
                <h4>24/7 Support</h4>
                <p>Always here when you need us</p>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
