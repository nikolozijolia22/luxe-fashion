<?php
require_once '../includes/config.php';
$pageTitle = 'FAQs';
$metaDescription = 'Frequently Asked Questions | ' . SITE_NAME;
require_once '../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1 class="page-title">FAQs</h1><nav class="breadcrumb-nav" aria-label="Breadcrumb"><a href="<?= SITE_URL ?>/">Home</a> <span>/</span> <span>FAQs</span></nav></div></section>
<section class="section"><div class="container" style="max-width:900px;">
<div class="admin-card" style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:24px;line-height:1.8;color:#444;">
<h3>Orders</h3>
<p><strong>How long does order processing take?</strong><br>Most orders are processed within 1-2 business days.</p>
<p><strong>Can I cancel my order?</strong><br>If your order has not shipped yet, contact support and we will help cancel it.</p>
<h3>Shipping</h3>
<p><strong>How do I track my shipment?</strong><br>Use the tracking link sent to your email or visit the Track Your Order page.</p>
<p><strong>Do you offer free shipping?</strong><br>Yes, free shipping applies once your order reaches the minimum threshold shown in cart.</p>
<h3>Returns</h3>
<p><strong>What is your return window?</strong><br>You can request returns within 30 days from delivery.</p>
<p><strong>When will I receive my refund?</strong><br>Refunds are issued after item inspection, usually within 5-10 business days.</p>
</div></div></section>
<?php require_once '../includes/footer.php'; ?>
