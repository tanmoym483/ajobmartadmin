
<?php
$currentPath = trim(uri_string(), '/');

$menuItems = [
    [
        'label' => 'Dashboard',
        'url' => 'shipping-admin',
        'icon' => 'bi-speedometer2',
        'match' => 'shipping-admin',
    ],
    [
        'label' => 'Orders',
        'url' => 'orders',
        'icon' => 'bi-bag-check',
        'match' => 'orders',
    ],
    [
        'label' => 'Products',
        'url' => 'shipping-admin/products',
        'icon' => 'bi-box-seam',
        'match' => 'shipping-admin/products',
    ],
    [
        'label' => 'Sellers',
        'url' => 'shipping-admin/sellers',
        'icon' => 'bi-shop',
        'match' => 'shipping-admin/sellers',
    ],

    [
        'label' => 'Seller Payments',
        'url'   => 'shipping-admin/seller-payments',
        'icon'  => 'bi-wallet2',
        'match' => 'shipping-admin/seller-payments',
    ],

    [
        'label' => 'Customers',
        'url' => 'shipping-admin/customers',
        'icon' => 'bi-people',
        'match' => 'shipping-admin/customers',
    ],

    [
        'label' => 'Cancellation Requests',
        'url' => 'admin/cancellation-requests',
        'icon' => 'bi bi-x-circle',
        'match' => 'admin/cancellation-requests',
    ],
];

$shippingItems = [
    [
        'label' => 'Shipping Management',
        'url' => 'shipping-admin/shipping',
        'icon' => 'bi-truck',
        'match' => 'shipping-admin/shipping',
    ],
    [
        'label' => 'Seller Shipping Labels',
        'url' => 'shipping-admin/label-bookings',
        'icon' => 'bi-box-seam',
        'match' => 'shipping-admin/label-bookings',
    ],
    [
        'label' => 'Label Design Settings',
        'url' => 'shipping-admin/label-settings',
        'icon' => 'bi-printer',
        'match' => 'shipping-admin/label-settings',
    ],

    [
        'label' => 'Product Catalog',
        'url' => 'shipping-admin/catalog/categories',
        'icon' => 'bi bi-diagram-3',
        'match' => 'shipping-admin/catalog/categories',
    ],
];
?>

<aside class="admin-sidebar" id="adminSidebar">

    <a href="<?= site_url('shipping-admin') ?>" class="admin-brand">
        <i class="bi bi-shop-window me-2"></i>
        Ajobmart <span>Admin</span>
    </a>

    <div class="sidebar-label">Main Menu</div>

    <?php foreach ($menuItems as $item): ?>
        <a href="<?= site_url($item['url']) ?>"
           class="sidebar-link <?= (
                $currentPath === $item['match']
                || str_starts_with($currentPath, $item['match'] . '/')
            ) ? 'active' : '' ?>">
            <i class="bi <?= esc($item['icon']) ?>"></i>
            <span><?= esc($item['label']) ?></span>
        </a>
    <?php endforeach; ?>

    <div class="sidebar-label">Operations</div>

    <?php foreach ($shippingItems as $item): ?>
        <a href="<?= site_url($item['url']) ?>"
           class="sidebar-link <?= (
               $currentPath === $item['match']
               || str_starts_with($currentPath, $item['match'] . '/')
           ) ? 'active' : '' ?>">
            <i class="bi <?= esc($item['icon']) ?>"></i>
            <span><?= esc($item['label']) ?></span>
        </a>
    <?php endforeach; ?>

    <div class="sidebar-label">Website Management</div>

<a href="<?= site_url('admin/home-banners') ?>"
   class="sidebar-link <?= (
       $currentPath === 'admin/home-banners'
       || str_starts_with($currentPath, 'admin/home-banners/')
   ) ? 'active' : '' ?>">

    <i class="bi bi-images"></i>
    <span>Home Banners</span>

</a>

<a href="<?= site_url('admin/popup-banners') ?>"
   class="sidebar-link <?= (
       $currentPath === 'admin/popup-banners'
       || str_starts_with($currentPath, 'admin/popup-banners/')
   ) ? 'active' : '' ?>">
    <i class="bi bi-window-stack"></i>
    <span>Popup Banner</span>
</a>

    <div class="sidebar-label">System</div>

    <a href="<?= site_url('shipping-admin/settings') ?>"
       class="sidebar-link <?= $currentPath === 'shipping-admin/settings' ? 'active' : '' ?>">
        <i class="bi bi-gear"></i>
        <span>Settings</span>
    </a>

</aside>
