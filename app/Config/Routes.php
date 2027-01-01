
<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// =========================================
// FIRST ADMIN SETUP
// =========================================

$routes->get('/', 'ShippingAdmin::setup');

$routes->post('shipping-admin/setup', 'ShippingAdmin::createFirstAdmin');


// =========================================
// ADMIN LOGIN
// =========================================

$routes->get('shipping-admin/login', 'ShippingAdmin::login');

$routes->post('shippingadmin/login', 'ShippingAdmin::authenticate');


// =========================================
// SHIPPING ADMIN AUTHENTICATED ROUTES
// =========================================

$routes->group('shipping-admin', [
    'filter' => 'shippingadminauth',
], static function ($routes) {

    // Dashboard
    $routes->get('/', 'ShippingAdmin::index');


    // =====================================
    // SHIPPING MANAGEMENT
    // =====================================

    $routes->get('shipping', 'ShippingAdmin::shipping');

    $routes->post('logout', 'ShippingAdmin::logout');

    $routes->post('import', 'ShippingAdmin::importCsv');


    // =====================================
    // SHIPPING MAPPING
    // =====================================

    $routes->post('mapping/save', 'ShippingAdmin::saveMapping');

    $routes->post('mapping/toggle/(:num)', 'ShippingAdmin::toggleMapping/$1');


    // =====================================
    // SHIPPING LABEL DESIGN SETTINGS
    // =====================================

    $routes->get('label-settings', 'ShippingAdmin::labelSettings');

    $routes->post('label-settings/save', 'ShippingAdmin::saveLabelSettings');


    // =====================================
    // SELLER LABEL BOOKINGS
    // =====================================

    $routes->get('label-bookings', 'ShippingAdmin::labelBookings');

    $routes->get('label-bookings/(:num)', 'ShippingAdmin::labelBookingDetails/$1');

    $routes->post('label-bookings/(:num)/approve', 'ShippingAdmin::approveLabel/$1');

    $routes->post('label-bookings/(:num)/reject', 'ShippingAdmin::rejectLabel/$1');


    // =====================================
    // MANUAL INDIA POST BOOKING
    // =====================================

    $routes->post('label-bookings/(:num)/book', 'ShippingAdmin::savePostalBooking/$1');


    // =====================================
    // DISPATCH AND DELIVERY UPDATES
    // =====================================

    $routes->post('label-bookings/(:num)/status', 'ShippingAdmin::updatePostalStatus/$1');

    $routes->get('label-bookings/(:num)/pdf', 'ShippingAdmin::viewSellerLabel/$1');

    $routes->get('label-bookings/(:num)/receipt', 'ShippingAdmin::viewPostalReceipt/$1');


    // =====================================
    // PRODUCT CATALOG MANAGEMENT
    // =====================================

    // Catalog default page
    $routes->get('catalog', 'Admin\CatalogManagementController::index/categories');

    $routes->get('catalog/subcategories-json', 'Admin\CatalogManagementController::subcategoriesJson');
$routes->get('catalog/product-types-json', 'Admin\CatalogManagementController::productTypesJson');
$routes->get('catalog/attributes-json', 'Admin\CatalogManagementController::attributesJson');
$routes->get('catalog/(:segment)/bulk', 'Admin\CatalogManagementController::bulk/$1');
$routes->post('catalog/(:segment)/bulk/save', 'Admin\CatalogManagementController::bulkSave/$1');

$routes->get('catalog/check-attribute-scope', 'Admin\CatalogManagementController::checkAttributeScope');

    $routes->get(
        'catalog/existing-attributes-json',
        'Admin\CatalogManagementController::existingAttributesJson'
    );

    $routes->get(
        'customers',
        'ShippingAdmin::getcustomers'
    );


$routes->post(
    'customers/update-field',
    'ShippingAdmin::updateCustomerField'
);


// =====================================
// SELLER PAYMENT MANAGEMENT
// =====================================

$routes->get(
    'seller-payments',
    'ShippingAdminSellerPayments::index'
);

$routes->get(
    'seller-payments/(:num)',
    'ShippingAdminSellerPayments::details/$1'
);

$routes->post(
    'seller-payments/(:num)/pay',
    'ShippingAdminSellerPayments::pay/$1'
);

$routes->get(
    'seller-payments/history',
    'ShippingAdminSellerPayments::history'
);

$routes->post(
    'orders/(:num)/mark-cod-collected',
    'ShippingAdmin::markCodCollected/$1'
);



    // Category, Subcategory, Product Type, Attributes
    $routes->get('catalog/(:segment)', 'Admin\CatalogManagementController::index/$1');

    // Add
    $routes->get('catalog/(:segment)/add', 'Admin\CatalogManagementController::add/$1');

    // Edit
    $routes->get('catalog/(:segment)/edit/(:num)', 'Admin\CatalogManagementController::edit/$1/$2');

    // Save new record
    $routes->post('catalog/(:segment)/save', 'Admin\CatalogManagementController::save/$1');

    // Update existing record
    $routes->post('catalog/(:segment)/save/(:num)', 'Admin\CatalogManagementController::save/$1/$2');

    // Delete
    $routes->post('catalog/(:segment)/delete/(:num)', 'Admin\CatalogManagementController::delete/$1/$2');

    

});

$routes->get(
    'shipping-admin/seller-payments/export',
    'ShippingAdminSellerPayments::exportReady',
    ['filter' => 'shippingadminauth']
);


$routes->get(
    'shipping-admin/seller-payments',
    'ShippingAdminSellerPayments::index',
    ['filter' => 'shippingadminauth']
);

$routes->get(
    'shipping-admin/seller-payments/seller/(:num)',
    'ShippingAdminSellerPayments::sellerDetails/$1',
    ['filter' => 'shippingadminauth']
);

$routes->post(
    'shipping-admin/seller-payments/batch/create/(:num)',
    'ShippingAdminSellerPayments::createBatch/$1',
    ['filter' => 'shippingadminauth']
);

$routes->get(
    'shipping-admin/seller-payments/batch/(:num)',
    'ShippingAdminSellerPayments::batchDetails/$1',
    ['filter' => 'shippingadminauth']
);

$routes->post(
    'shipping-admin/seller-payments/batch/pay/(:num)',
    'ShippingAdminSellerPayments::payBatch/$1',
    ['filter' => 'shippingadminauth']
);

$routes->get(
    'shipping-admin/seller-payments/export',
    'ShippingAdminSellerPayments::exportReady',
    ['filter' => 'shippingadminauth']
);

$routes->get(
    'shipping-admin/seller-payments/history',
    'ShippingAdminSellerPayments::history',
    ['filter' => 'shippingadminauth']
);

// Keep the existing individual payout detail route.
$routes->get(
    'shipping-admin/seller-payments/(:num)',
    'ShippingAdminSellerPayments::details/$1',
    ['filter' => 'shippingadminauth']
);

// Keep the old POST route if it is already used by your existing details view.
// Individual payment is now blocked by the controller.
$routes->post(
    'shipping-admin/seller-payments/pay/(:num)',
    'ShippingAdminSellerPayments::pay/$1',
    ['filter' => 'shippingadminauth']
);

$routes->get(
    'shipping-admin/seller-payments/pending-batches',
    'ShippingAdminSellerPayments::pendingBatches',
    ['filter' => 'shippingadminauth']
);
// =========================================
// ADMIN ORDER MANAGEMENT
// =========================================

$routes->group('orders', ['filter' => 'shippingadminauth'], static function ($routes) {
    $routes->get('/', 'ShippingAdminOrders::index');
    $routes->get('list-data', 'ShippingAdminOrders::listData');
    $routes->get('(:num)', 'ShippingAdminOrders::details/$1');
});

$routes->group('admin', ['filter' => 'shippingadminauth'], static function ($routes) {

    // Cancellation requests
    $routes->get('cancellation-requests', 'Admin\CancellationRequests::index');
    $routes->get('cancellation-requests/(:num)', 'Admin\CancellationRequests::details/$1');
    $routes->post('cancellation-requests/review/(:num)', 'Admin\CancellationRequests::review/$1');

    // Home banners
    $routes->get('home-banners', 'Admin\HomeBanners::index');
    $routes->get('home-banners/create', 'Admin\HomeBanners::create');
    $routes->post('home-banners/store', 'Admin\HomeBanners::store');
    $routes->get('home-banners/edit/(:num)', 'Admin\HomeBanners::edit/$1');
    $routes->post('home-banners/update/(:num)', 'Admin\HomeBanners::update/$1');
    $routes->post('home-banners/delete/(:num)', 'Admin\HomeBanners::delete/$1');

    // Popup banners
    $routes->get('popup-banners', 'Admin\PopupBannerController::index');
    $routes->get('popup-banners/create', 'Admin\PopupBannerController::create');
    $routes->post('popup-banners/store', 'Admin\PopupBannerController::store');
    $routes->get('popup-banners/edit/(:num)', 'Admin\PopupBannerController::edit/$1');
    $routes->post('popup-banners/update/(:num)', 'Admin\PopupBannerController::update/$1');
    $routes->post('popup-banners/delete/(:num)', 'Admin\PopupBannerController::delete/$1');
});

$routes->get('shared-images/(:any)', 'SharedImages::show/$1');
$routes->get('qr-code/download-pdf', 'QrCodeController::downloadPdf');

$routes->get('popup-image/(:segment)', 'PopupImage::show/$1');