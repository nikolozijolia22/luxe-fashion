<?php
/**
 * ============================================================
 * LUXE FASHION - Header / Navigation
 * File: includes/header.php
 * 
 * This file is included at the TOP of every public page.
 * It renders:
 *   - The <head> section (meta, CSS links)
 *   - The navigation bar
 *   - The flash message display area
 * ============================================================
 */

// Get current page for active nav link highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));

// Get cart and wishlist counts for the navbar icons
$cartCount     = getCartCount();
$wishlistCount = getWishlistCount();
$navCategories = $pdo->query("
    SELECT c.id, c.name, c.slug
    FROM categories c
    INNER JOIN (
        SELECT MIN(id) AS keep_id
        FROM categories
        WHERE is_active = 1
        GROUP BY slug
    ) k ON k.keep_id = c.id
    ORDER BY c.sort_order ASC, c.name ASC
")->fetchAll();
$footwearSlugs = ['shoes', 'sneakers', 'accessories'];
$collectionSlugs = ['new-arrivals', 'sale'];
$footwearCats = [];
$collectionCats = [];
$mainCats = [];
foreach ($navCategories as $catItem) {
    if (in_array($catItem['slug'], $footwearSlugs, true)) $footwearCats[] = $catItem;
    elseif (in_array($catItem['slug'], $collectionSlugs, true)) $collectionCats[] = $catItem;
    else $mainCats[] = $catItem;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($metaDescription ?? 'LUXE FASHION - Premium clothing, shoes, and accessories for the modern wardrobe.') ?>">
    <title><?= e(($pageTitle ?? 'Home') . ' | LUXE FASHION') ?></title>
    
    <!-- Preconnect to Google Fonts for faster loading -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <!-- Premium Typography: Cormorant Garamond (display) + DM Sans (body) -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/supplement.css">
    
    <!-- Page-specific CSS (optional, set before including header) -->
    <?php if (isset($extraCSS)) echo $extraCSS; ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👗</text></svg>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">

<!-- ============================================================
     PAGE LOADER - Shows while page is loading
     ============================================================ -->
<div id="page-loader">
    <div class="loader-inner">
        <span class="loader-brand">LUXE</span>
        <div class="loader-bar"><div class="loader-progress"></div></div>
    </div>
</div>

<!-- ============================================================
     ANNOUNCEMENT BAR - Promotional message at the very top
     ============================================================ -->
<div class="announcement-bar">
    <div class="announcement-content">
        <span>✦ Free shipping on orders over <?= formatPrice(FREE_SHIPPING_THRESHOLD) ?> &nbsp;·&nbsp; Use code <strong>WELCOME10</strong> for 10% off your first order ✦</span>
    </div>
    <button class="announcement-close" onclick="this.parentElement.style.display='none'" aria-label="Close announcement">×</button>
</div>

<!-- ============================================================
     NAVIGATION BAR
     ============================================================ -->
<header class="site-header" id="site-header">
    <nav class="navbar" role="navigation" aria-label="Main navigation">
        
        <!-- Left: Hamburger (mobile) + Nav Links (desktop) -->
        <div class="nav-left">
            <!-- Mobile hamburger button -->
            <button class="hamburger" id="hamburger" aria-label="Open menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            
            <!-- Desktop navigation links -->
            <ul class="nav-links" id="nav-links">
                <li><a href="<?= SITE_URL ?>/" class="nav-link <?= ($currentPage === 'index.php' && $currentDir !== 'admin') ? 'active' : '' ?>">Home</a></li>
                <li class="has-dropdown">
                    <a href="<?= SITE_URL ?>/pages/products.php" class="nav-link <?= ($currentPage === 'products.php') ? 'active' : '' ?>">
                        Shop <i class="fas fa-chevron-down nav-arrow"></i>
                    </a>
                    <!-- Mega dropdown menu -->
                    <div class="nav-dropdown">
                        <div class="dropdown-grid">
                            <div class="dropdown-col">
                                <h4 class="dropdown-heading">Categories</h4>
                                <?php foreach ($mainCats as $cat): ?>
                                <a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></a>
                                <?php endforeach; ?>
                            </div>
                            <div class="dropdown-col">
                                <h4 class="dropdown-heading">Footwear</h4>
                                <?php foreach ($footwearCats as $cat): ?>
                                <a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></a>
                                <?php endforeach; ?>
                            </div>
                            <div class="dropdown-col">
                                <h4 class="dropdown-heading">Collections</h4>
                                <?php foreach ($collectionCats as $cat): ?>
                                <a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>" class="<?= $cat['slug'] === 'new-arrivals' ? 'badge-new' : 'badge-sale' ?>"><?= e($cat['name']) ?></a>
                                <?php endforeach; ?>
                                <a href="<?= SITE_URL ?>/pages/products.php?featured=1">Featured</a>
                            </div>
                        </div>
                    </div>
                </li>
                <?php foreach ($collectionCats as $cat): if ($cat['slug'] === 'sale'): ?>
                <li><a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>" class="nav-link sale-link"><?= e($cat['name']) ?></a></li>
                <?php endif; endforeach; ?>
                <li><a href="<?= SITE_URL ?>/pages/contact.php" class="nav-link <?= ($currentPage === 'contact.php') ? 'active' : '' ?>">Contact</a></li>
            </ul>
        </div>
        
        <!-- Center: Logo -->
        <div class="nav-center">
            <a href="<?= SITE_URL ?>/" class="nav-logo" aria-label="LUXE FASHION Home">
                <span class="logo-text">LUXE</span>
                <span class="logo-divider">✦</span>
                <span class="logo-sub">FASHION</span>
            </a>
        </div>
        
        <!-- Right: Search, Wishlist, Cart, Account -->
        <div class="nav-right">
            <!-- Search Toggle Button -->
            <button class="nav-icon-btn search-toggle" id="search-toggle" aria-label="Search" title="Search">
                <i class="fas fa-search"></i>
            </button>
            
            <!-- Wishlist -->
            <a href="<?= isLoggedIn() ? SITE_URL . '/pages/wishlist.php' : SITE_URL . '/pages/login.php' ?>" 
               class="nav-icon-btn" aria-label="Wishlist" title="Wishlist">
                <i class="far fa-heart"></i>
                <?php if ($wishlistCount > 0): ?>
                    <span class="nav-badge"><?= $wishlistCount ?></span>
                <?php endif; ?>
            </a>
            
            <!-- Shopping Cart -->
            <a href="<?= SITE_URL ?>/pages/cart.php" class="nav-icon-btn" aria-label="Shopping Cart" title="Cart">
                <i class="fas fa-shopping-bag"></i>
                <?php if ($cartCount > 0): ?>
                    <span class="nav-badge" id="cart-count"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>
            
            <!-- User Account -->
            <?php if (isLoggedIn()): ?>
                <div class="nav-account has-dropdown">
                    <button class="nav-icon-btn" aria-label="Account">
                        <i class="fas fa-user"></i>
                    </button>
                    <div class="nav-dropdown account-dropdown">
                        <div class="account-header">
                            <span>Hi, <?= e($_SESSION['user_name'] ?? 'User') ?></span>
                        </div>
                        <a href="<?= SITE_URL ?>/pages/profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
                        <a href="<?= SITE_URL ?>/pages/orders.php"><i class="fas fa-box"></i> My Orders</a>
                        <a href="<?= SITE_URL ?>/pages/wishlist.php"><i class="far fa-heart"></i> Wishlist</a>
                        <div class="dropdown-divider"></div>
                        <a href="<?= SITE_URL ?>/pages/logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/pages/login.php" class="nav-icon-btn" aria-label="Login" title="Login">
                    <i class="far fa-user"></i>
                </a>
            <?php endif; ?>
        </div>
    </nav>
    
    <!-- Search Bar (slides down when search icon clicked) -->
    <div class="search-bar" id="search-bar">
        <div class="search-bar-inner">
            <form action="<?= SITE_URL ?>/pages/products.php" method="GET" role="search">
                <div class="search-input-wrap">
                    <i class="fas fa-search search-input-icon"></i>
                    <input type="text" name="q" placeholder="Search for clothing, shoes, accessories..." 
                           class="search-input" id="search-input" autocomplete="off"
                           value="<?= e($_GET['q'] ?? '') ?>">
                    <button type="submit" class="search-btn">Search</button>
                </div>
                <!-- Live search results appear here (populated by JavaScript) -->
                <div class="search-results" id="search-results"></div>
            </form>
            <button class="search-close" id="search-close" aria-label="Close search">×</button>
        </div>
    </div>
</header>

<!-- Mobile menu overlay -->
<div class="mobile-overlay" id="mobile-overlay"></div>

<!-- Mobile Menu (slides in from left) -->
<div class="mobile-menu" id="mobile-menu">
    <div class="mobile-menu-header">
        <span class="mobile-logo">LUXE FASHION</span>
        <button class="mobile-close" id="mobile-close" aria-label="Close menu">×</button>
    </div>
    
    <?php if (isLoggedIn()): ?>
        <div class="mobile-user-info">
            <i class="fas fa-user-circle"></i>
            <span>Welcome, <?= e($_SESSION['user_name'] ?? 'User') ?></span>
        </div>
    <?php endif; ?>
    
    <nav class="mobile-nav">
        <a href="<?= SITE_URL ?>/" class="mobile-nav-link">Home</a>
        <a href="<?= SITE_URL ?>/pages/products.php" class="mobile-nav-link">All Products</a>
        
        <div class="mobile-nav-section">
            <span class="mobile-nav-heading">Categories</span>
            <?php foreach (array_merge($mainCats, $footwearCats) as $cat): ?>
            <a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>" class="mobile-nav-link mobile-sub"><?= e($cat['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <?php foreach ($collectionCats as $cat): ?>
        <a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>" class="mobile-nav-link <?= $cat['slug'] === 'sale' ? 'sale-link' : '' ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
        <a href="<?= SITE_URL ?>/pages/contact.php" class="mobile-nav-link">Contact</a>
        
        <div class="mobile-nav-divider"></div>
        
        <?php if (isLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/pages/profile.php" class="mobile-nav-link">My Profile</a>
            <a href="<?= SITE_URL ?>/pages/orders.php" class="mobile-nav-link">My Orders</a>
            <a href="<?= SITE_URL ?>/pages/wishlist.php" class="mobile-nav-link">Wishlist</a>
            <a href="<?= SITE_URL ?>/pages/logout.php" class="mobile-nav-link">Logout</a>
        <?php else: ?>
            <a href="<?= SITE_URL ?>/pages/login.php" class="mobile-nav-link">Login</a>
            <a href="<?= SITE_URL ?>/pages/register.php" class="mobile-nav-link">Register</a>
        <?php endif; ?>
    </nav>
</div>

<!-- ============================================================
     FLASH MESSAGE DISPLAY
     Shows success/error messages set with setFlash()
     ============================================================ -->
<div id="toast-container" class="toast-container"></div>

<?php
// Check for flash messages and trigger JavaScript toast
$flash = getFlash();
if ($flash):
?>
<script>
// This will run after the DOM is loaded (function defined in main.js)
document.addEventListener('DOMContentLoaded', function() {
    showToast(<?= json_encode($flash['message']) ?>, <?= json_encode($flash['type']) ?>);
});
</script>
<?php endif; ?>

<!-- Main content wrapper starts here -->
<main id="main-content">
