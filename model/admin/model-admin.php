<?php
// Initial admin panel (?module=admin): a short overview of the store's status.

// Protection: only admin is still passing (function is in core/functions_common.php).
if (!common_require_admin($_db, $_output)) {
    return;
}

$_output['page_title'] = 'Admin dashboard';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin.php';
$_output['admin_page'] = 'pregled';   // which link in the sidebar is marked as the current one

$lowStockLimit = 3;                   // of how many pieces or less the size "disappears"

$_output['admin_name'] = '';
$_output['stats'] = null;
$_output['low_stock'] = [];
$_output['low_stock_total'] = 0;
$_output['low_stock_limit'] = $lowStockLimit;
$_output['recent_orders'] = [];
$_output['new_orders'] = 0;

try {
    // name of the admin for greeting
    $admin = common_fetch_all($_db, 'SELECT `first_name` FROM `user` WHERE `id` = ?', 'i', [(int) $_SESSION['user_id']]);
    $_output['admin_name'] = $admin[0]['first_name'] ?? '';

    // card numbers - each subset returns one number, so the whole query returns one row
    $_output['stats'] = common_fetch_all(
        $_db,
        "SELECT
            (SELECT COUNT(*) FROM `item` WHERE `is_active` = 1)      AS `products`,
            (SELECT COUNT(*) FROM `item` WHERE `is_active` = 0)      AS `hidden`,
            (SELECT COALESCE(SUM(s.`in_stock`), 0) FROM `item_size` s
             JOIN `item` i ON i.`id` = s.`item_id` WHERE i.`is_active` = 1) AS `pieces`,
            (SELECT COUNT(*) FROM `user` WHERE `role` = 'customer')  AS `customers`,
            (SELECT COUNT(*) FROM `contact_message`)                 AS `messages`"
    )[0];

    // Sizes that are few or missing - admin needs to complement them
    $_output['low_stock_total'] = (int) common_fetch_all(
        $_db,
        'SELECT COUNT(*) AS `total` FROM `item_size` s
         JOIN `item` i ON i.`id` = s.`item_id`
         WHERE s.`in_stock` <= ? AND i.`is_active` = 1',
        'i',
        [$lowStockLimit]
    )[0]['total'];

    $_output['low_stock'] = common_fetch_all(
        $_db,
        'SELECT i.`id`, i.`name`, i.`photo`, s.`name` AS `size_name`, isz.`in_stock`
         FROM `item_size` isz
         JOIN `item` i ON i.`id` = isz.`item_id`
         JOIN `size` s ON s.`id` = isz.`size_id`
         WHERE isz.`in_stock` <= ? AND i.`is_active` = 1   -- Exclude hidden products from stock alerts
         ORDER BY isz.`in_stock`, i.`name`, s.`order`
         LIMIT 10',
        'i',
        [$lowStockLimit]
    );
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'No preview information available at the moment.';
}

// LAST SEARCH - 5 newest, with status (status names are in core/functions_admin_orders.php)
require_once(DIR_CORE . 'functions_admin_orders.php');
$_output['order_statuses'] = admin_order_statuses();

try {
    $_output['recent_orders'] = common_fetch_all(
        $_db,
        'SELECT `id`, `created_at`, `price`, `status`, `name_surname`, `city_name`
         FROM `orders`
         ORDER BY `created_at` DESC, `id` DESC
         LIMIT 5'
    );
    // How many orders have no one else processed?
    $_output['new_orders'] = (int) common_fetch_all(
        $_db,
        "SELECT COUNT(*) AS `total` FROM `orders` WHERE `status` = 'received'"
    )[0]['total'];
} catch (mysqli_sql_exception $error) {
    $_output['recent_orders'] = [];
}
