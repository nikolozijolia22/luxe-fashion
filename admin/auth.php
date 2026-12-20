<?php
/**
 * LUXE FASHION - Admin Auth Guard
 * Include at the top of every admin page.
 */
require_once dirname(__DIR__) . '/includes/config.php';

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        redirect(SITE_URL . '/admin/login.php');
    }
}

function adminNav($current = '') {
    $items = [
        'dashboard' => ['icon'=>'fas fa-chart-line',  'label'=>'Dashboard',  'url'=>'dashboard.php'],
        'products'  => ['icon'=>'fas fa-tshirt',      'label'=>'Products',   'url'=>'products.php'],
        'filters'   => ['icon'=>'fas fa-filter',      'label'=>'Filters',    'url'=>'filters.php'],
        'banners'   => ['icon'=>'fas fa-images',      'label'=>'Banners',    'url'=>'banners.php'],
        'orders'    => ['icon'=>'fas fa-box',          'label'=>'Orders',     'url'=>'orders.php'],
        'users'     => ['icon'=>'fas fa-users',        'label'=>'Customers',  'url'=>'users.php'],
        'categories'=> ['icon'=>'fas fa-tags',         'label'=>'Categories', 'url'=>'categories.php'],
        'messages'  => ['icon'=>'fas fa-envelope',     'label'=>'Messages',   'url'=>'messages.php'],
        'coupons'   => ['icon'=>'fas fa-percent',      'label'=>'Coupons',    'url'=>'coupons.php'],
    ];
    $html = '';
    foreach ($items as $key => $item) {
        $active = $key === $current ? 'active' : '';
        $html .= "<a href='{$item['url']}' class='admin-nav-link $active'><i class='{$item['icon']}'></i><span>{$item['label']}</span></a>";
    }
    return $html;
}
