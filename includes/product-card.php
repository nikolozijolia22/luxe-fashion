<?php
/**
 * LUXE FASHION - Product Card Partial
 * Include this file inside a foreach loop with $p as the product row.
 */
$imgSrc     = e(getProductImage($p['main_image']));
$onSale     = !empty($p['sale_price']) && $p['sale_price'] < $p['price'];
$displayPrice = $onSale ? $p['sale_price'] : $p['price'];
$inWishlist = false;
if (isLoggedIn()) {
    $wStmt = $pdo->prepare("SELECT 1 FROM wishlist WHERE user_id=? AND product_id=?");
    $wStmt->execute([$_SESSION['user_id'], $p['id']]);
    $inWishlist = (bool)$wStmt->fetchColumn();
}
?>
<div class="product-card scroll-animate">
    <div class="product-image-wrap">
        <a href="<?= SITE_URL ?>/pages/product.php?id=<?= $p['id'] ?>">
            <img src="<?= $imgSrc ?>" alt="<?= e($p['name']) ?>" class="product-img" loading="lazy">
        </a>
        <?php if ($p['is_new']): ?><span class="product-badge badge-new">New</span><?php endif; ?>
        <?php if ($onSale): ?><span class="product-badge badge-sale">Sale</span><?php endif; ?>
        <div class="product-actions">
            <button class="product-action-btn wishlist-btn <?= $inWishlist ? 'active' : '' ?>"
                    data-id="<?= $p['id'] ?>"
                    title="<?= $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>">
                <i class="<?= $inWishlist ? 'fas' : 'far' ?> fa-heart"></i>
            </button>
            <a href="<?= SITE_URL ?>/pages/product.php?id=<?= $p['id'] ?>" class="product-action-btn" title="Quick View">
                <i class="fas fa-eye"></i>
            </a>
            <button class="product-action-btn add-to-cart-btn"
                    data-id="<?= $p['id'] ?>"
                    data-name="<?= e($p['name']) ?>"
                    title="Add to Cart">
                <i class="fas fa-shopping-bag"></i>
            </button>
        </div>
    </div>
    <div class="product-info">
        <p class="product-category"><?= e($p['category_name'] ?? '') ?></p>
        <h3 class="product-name">
            <a href="<?= SITE_URL ?>/pages/product.php?id=<?= $p['id'] ?>"><?= e($p['name']) ?></a>
        </h3>
        <?php if ($p['rating_count'] > 0): ?>
        <div class="product-rating">
            <?= renderStars($p['rating_avg']) ?>
            <span class="rating-count">(<?= $p['rating_count'] ?>)</span>
        </div>
        <?php endif; ?>
        <div class="product-price">
            <?php if ($onSale): ?>
                <span class="price-current"><?= formatPrice($p['sale_price']) ?></span>
                <span class="price-original"><?= formatPrice($p['price']) ?></span>
            <?php else: ?>
                <span class="price-current"><?= formatPrice($p['price']) ?></span>
            <?php endif; ?>
        </div>
    </div>
</div>
