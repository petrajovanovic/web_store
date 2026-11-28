<?php
// Admin - delete product (?module=admin-product-driving), only POST from the list of products.
//
// Pravilo:
//  - a product which is in a basket (or order) NOT deleted, but is SAKRIJE (is_active = 0):
//    stays in the base, but no longer shown in the store
//  - a product that is not used anywhere is removed from the base (including the size), and its image from the disk

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin.php');

$listUrl = FILE_INDEX . '?modul=admin-proizvodi';

// 1. brisanje ide samo kroz formu (POST) - otvaranje adrese u browseru ne brise nista
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect($listUrl);
}

// 2nd token - the demand must come from our form
if (!admin_check_token()) {
    $_SESSION['admin_flash'] = admin_flash_error('This request is invalid. Refresh the page and try again.');
    common_redirect($listUrl);
}

// 3. which product
$itemId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!is_int($itemId)) {
    $_SESSION['admin_flash'] = admin_flash_error('Invalid product.');
    common_redirect($listUrl);
}

try {
    mysqli_begin_transaction($_db);

    // FOR UPDATE locks the order of products until we're done, so no one changes them in the meantime.
    $rows = common_fetch_all(
        $_db,
        'SELECT `id`, `name`, `photo` FROM `item` WHERE `id` = ? FOR UPDATE',
        'i',
        [$itemId]
    );

    if (empty($rows)) {
        mysqli_rollback($_db);
        $_SESSION['admin_flash'] = admin_flash_error('The product does not exist or has already been deleted.');
        common_redirect($listUrl);
    }

    $item = $rows[0];

    // 4. Is there any size of this product in a basket or order?
    $usage = common_fetch_all(
        $_db,
        'SELECT
            (SELECT COUNT(*) FROM `cart_has_items` ci
             JOIN `item_size` s ON s.`id` = ci.`item_size_id`
             WHERE s.`item_id` = ?) AS `in_carts`,
            (SELECT COUNT(*) FROM `order_item` oi
             JOIN `item_size` s ON s.`id` = oi.`item_size_id`
             WHERE s.`item_id` = ?) AS `in_orders`',
        'ii',
        [$itemId, $itemId]
    )[0];

    if ((int) $usage['in_carts'] > 0 || (int) $usage['in_orders'] > 0) {
        // 5a. koristi se - samo ga sakrivamo
        common_execute($_db, 'UPDATE `item` SET `is_active` = 0 WHERE `id` = ?', 'i', [$itemId]);
        // Hidden product no longer counts at the price of baskets in which it is
        admin_recalculate_carts_with_item($_db, $itemId);
        mysqli_commit($_db);

        $_SESSION['admin_flash'] = [
            'title' => 'The product is hidden.',
            'text' => '„' . $item['name'] . '“ is in a basket with customers, so it is not deleted from the base. '
                . 'He was removed from the store, and customers see him in the basket as unavailable.',
        ];
        common_redirect($listUrl);
    }

    // 5b. is not used - we delete it. Order is important because of foreign keys:
    //     First the lines that point to the product, then I'm the product.
    common_execute($_db, 'DELETE FROM `wish_list_has_item` WHERE `item_id` = ?', 'i', [$itemId]);
    common_execute($_db, 'DELETE FROM `item_size` WHERE `item_id` = ?', 'i', [$itemId]);
    common_execute($_db, 'DELETE FROM `item` WHERE `id` = ?', 'i', [$itemId]);

    mysqli_commit($_db);
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    $_SESSION['admin_flash'] = admin_flash_error('The product could not be deleted at the moment. Please try again.');
    common_redirect($listUrl);
}

// Photo 6: Only deleted after successful deletion from base, and only if shipped through admin
//    (originalne slike projekta delimo preko Git-a - vidi admin_delete_photo_if_unused)
try {
    admin_delete_photo_if_unused($_db, $item['photo']);
} catch (mysqli_sql_exception $error) {
    // the product has already been deleted; the image will only remain on disk
}

$_SESSION['admin_flash'] = [
    'title' => 'Product has been deleted',
    'text' => '„' . $item['name'] . '“ was removed from the store and from the base.',
];
common_redirect($listUrl);
