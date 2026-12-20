<?php
/**
 * LUXE FASHION - Wishlist
 */
require_once '../includes/config.php';

if (!isLoggedIn()) redirect(SITE_URL . '/pages/login.php');

$pageTitle = 'Wishlist';

$wishlist = $pdo->prepare("
    SELECT w.*, p.name, p.main_image, p.price, p.sale_price, p.stock, c.name AS category_name
    FROM wishlist w
    JOIN products p ON w.product_id = p.id
    JOIN categories c ON p.category_id = c.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$wishlist->execute([$_SESSION['user_id']]);
$items = $wishlist->fetchAll();

require_once '../includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1 class="page-title">My Wishlist</h1>
        <nav class="breadcrumb-nav"><a href="<?= SITE_URL ?>/">Home</a> <span>/</span> <span>Wishlist</span></nav>
    </div>
</section>

<section class="section account-section">
    <div class="container">
        <div class="account-layout">
            <?php include '../includes/account-nav.php'; ?>
            <div class="account-content">
                <?php if ($items): ?>
                <div class="wishlist-grid">
                    <?php foreach ($items as $item):
                        $onSale = !empty($item['sale_price']) && $item['sale_price'] < $item['price'];
                    ?>
                    <div class="wishlist-card" id="wishlist-item-<?= $item['product_id'] ?>">
                        <div class="wishlist-img-wrap">
                            <a href="<?= SITE_URL ?>/pages/product.php?id=<?= $item['product_id'] ?>">
                                <img src="<?= e(getProductImage($item['main_image'])) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                            </a>
                            <button class="wishlist-remove active"
                                    data-id="<?= $item['product_id'] ?>"
                                    title="Remove from wishlist">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="wishlist-info">
                            <p class="wishlist-category"><?= e($item['category_name']) ?></p>
                            <a href="<?= SITE_URL ?>/pages/product.php?id=<?= $item['product_id'] ?>" class="wishlist-name"><?= e($item['name']) ?></a>
                            <div class="wishlist-price">
                                <?php if ($onSale): ?>
                                    <span class="price-current"><?= formatPrice($item['sale_price']) ?></span>
                                    <span class="price-original"><?= formatPrice($item['price']) ?></span>
                                <?php else: ?>
                                    <span class="price-current"><?= formatPrice($item['price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($item['stock'] > 0): ?>
                            <button class="btn btn-sm btn-primary btn-full add-to-cart-btn"
                                    data-id="<?= $item['product_id'] ?>">
                                <i class="fas fa-shopping-bag"></i> Add to Cart
                            </button>
                            <?php else: ?>
                            <button class="btn btn-sm btn-disabled btn-full" disabled>Out of Stock</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <script>
                document.querySelectorAll('.wishlist-remove').forEach(btn => {
                    btn.addEventListener('click', async function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const id = this.dataset.id;
                        const res = await fetch('<?= SITE_URL ?>/ajax/wishlist.php', {
                            method:'POST', headers:{'Content-Type':'application/json'},
                            body: JSON.stringify({action:'toggle', product_id: id})
                        });
                        const data = await res.json();
                        if (data.success) {
                            document.getElementById('wishlist-item-' + id)?.remove();
                            if (!document.querySelector('.wishlist-card')) location.reload();
                        }
                    });
                });
                </script>

                <?php else: ?>
                <div class="empty-state">
                    <i class="far fa-heart empty-icon"></i>
                    <h3>Your wishlist is empty</h3>
                    <p>Save items you love to your wishlist.</p>
                    <a href="<?= SITE_URL ?>/pages/products.php" class="btn btn-primary">Browse Products</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>

