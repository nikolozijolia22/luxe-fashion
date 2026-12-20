<?php
require_once '../includes/config.php';
$pageTitle = 'Shipping Information';
$metaDescription = 'Shipping Information | ' . SITE_NAME;
require_once '../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1 class="page-title">Shipping Information</h1><nav class="breadcrumb-nav" aria-label="Breadcrumb"><a href="<?= SITE_URL ?>/">Home</a> <span>/</span> <span>Shipping Information</span></nav></div></section>
<section class="section"><div class="container" style="max-width:900px;">
<div class="admin-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:24px;line-height:1.8;color:#444;">
<p>Orders are processed Monday-Friday, excluding holidays.</p>
<p><strong>Standard shipping:</strong> 3-7 business days.</p>
<p><strong>Express shipping:</strong> 1-3 business days (where available).</p>
<p>Shipping fees are calculated at checkout. Free shipping is available when order subtotal reaches the free shipping threshold.</p>
<p>Once your package is dispatched, a tracking confirmation email is sent automatically.</p>
</div></div></section>
<?php require_once '../includes/footer.php'; ?>
