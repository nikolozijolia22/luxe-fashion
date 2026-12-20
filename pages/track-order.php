<?php
require_once '../includes/config.php';
$pageTitle = 'Track Your Order';
$metaDescription = 'Track Your Order | ' . SITE_NAME;
require_once '../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1 class="page-title">Track Your Order</h1><nav class="breadcrumb-nav" aria-label="Breadcrumb"><a href="<?= SITE_URL ?>/">Home</a> <span>/</span> <span>Track Your Order</span></nav></div></section>
<section class="section"><div class="container" style="max-width:900px;">
<div class="admin-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:24px;line-height:1.8;color:#444;">
<p>After your order is shipped, you receive a tracking email with carrier and tracking number.</p>
<p>If you already have an account, you can also check order progress under <a href="<?= SITE_URL ?>/pages/orders.php">My Orders</a>.</p>
<p>If tracking has not updated for more than 48 hours, contact support with your order number.</p>
</div></div></section>
<?php require_once '../includes/footer.php'; ?>
