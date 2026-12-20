<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<aside class="account-sidebar">
    <div class="account-user-info">
        <div class="account-avatar"><i class="fas fa-user"></i></div>
        <div>
            <p class="account-user-name"><?= e($_SESSION['user_name'] ?? 'User') ?></p>
            <p class="account-user-email"><?= e($_SESSION['user_email'] ?? '') ?></p>
        </div>
    </div>
    <nav class="account-nav">
        <a href="<?= SITE_URL ?>/pages/profile.php"  class="account-nav-link <?= $currentPage==='profile.php'?'active':'' ?>"><i class="fas fa-user"></i> My Profile</a>
        <a href="<?= SITE_URL ?>/pages/orders.php"   class="account-nav-link <?= $currentPage==='orders.php'?'active':'' ?>"><i class="fas fa-box"></i> My Orders</a>
        <a href="<?= SITE_URL ?>/pages/wishlist.php" class="account-nav-link <?= $currentPage==='wishlist.php'?'active':'' ?>"><i class="far fa-heart"></i> Wishlist</a>
        <a href="<?= SITE_URL ?>/pages/cart.php"     class="account-nav-link"><i class="fas fa-shopping-bag"></i> Cart</a>
        <a href="<?= SITE_URL ?>/pages/logout.php"   class="account-nav-link logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</aside>
