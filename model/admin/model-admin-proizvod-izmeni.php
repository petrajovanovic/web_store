<?php
// Admin - modification of existing product (?module=admin-product-change&id=5).
// Ista forma i iste provere kao kod dodavanja (core/functions_admin.php),
// only form is filled with database data, and the new image is not required.

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin.php');

$_output['admin_page'] = 'proizvodi';

// 1. which product we're changing - ID must be a positive integer
$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$item = null;

if (is_int($itemId)) {
    try {
        $rows = common_fetch_all(
            $_db,
            'SELECT `id`, `name`, `description`, `price`, `photo`, `category_id`, `color_id`, `date_created`, `is_active`
             FROM `item`
             WHERE `id` = ?',
            'i',
            [$itemId]
        );
        $item = $rows[0] ?? null;
    } catch (mysqli_sql_exception $error) {
        $item = null;
    }
}

// Product does not exist (wrong or deleted ID) - page 404
if ($item === null) {
    http_response_code(404);
    $_output['page_title'] = 'Product not found';
    $_output['template_name'] = DIR_VIEW . 'greske/view-error-404.php';
    return;
}

$_output['page_title'] = 'Edit product - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-proizvod-izmeni.php';
$_output['item'] = $item;

// 2. current, categories, colors, size and message of success (as in addition)
if (!admin_prepare_product_form($_db, $_output)) {
    return;
}

// 3rd form fills current product data from the database
try {
    $stockRows = common_fetch_all(
        $_db,
        'SELECT `size_id`, `in_stock` FROM `item_size` WHERE `item_id` = ?',
        'i',
        [$itemId]
    );
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'State by size is currently unavailable.';
    return;
}

// [id size => pieces]; size that still has no order in the base gets 0
$stockBySize = array_column($stockRows, 'in_stock', 'size_id');
$stock = [];
foreach ($_output['sizes'] as $size) {
    $stock[(int) $size['id']] = (string) ($stockBySize[$size['id']] ?? 0);
}

$_output['form'] = [
    'name' => $item['name'],
    'description' => $item['description'],
    'price' => admin_price_for_form($item['price']),
    'category_id' => (string) $item['category_id'],
    'color_id' => (string) $item['color_id'],
    'stock' => $stock,
];

// The fourth form has not yet been sent - we are just showing it
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

// 5. token and all checks (picture NOT required - if not sent, remains old)
if (!admin_handle_product_post($_output, false)) {
    return; // errors + form with what admin entered
}

$form = $_output['form'];

// 6. If a new image is selected, we keep it under a new name
$newPhoto = '';
if (admin_image_was_sent($_FILES['photo'] ?? null)) {
    $newPhoto = admin_save_image($_FILES['photo'], $form['name']);
    if ($newPhoto === '') {
        $_output['app_errors'][] = 'Image cannot be saved at the moment. Try again.';
        return;
    }
}
$photo = $newPhoto !== '' ? $newPhoto : $item['photo'];

// 7. change in base - product and state by size together, in one transaction
try {
    mysqli_begin_transaction($_db);

    // Date of addition and half not changed
    common_execute(
        $_db,
        'UPDATE `item`
         SET `name` = ?, `description` = ?, `price` = ?, `category_id` = ?, `color_id` = ?, `photo` = ?
         WHERE `id` = ?',
        'ssdiisi',
        [
            $form['name'],
            $form['description'],
            (float) str_replace(',', '.', $form['price']),
            (int) $form['category_id'],
            (int) $form['color_id'],
            $photo,
            $itemId,
        ]
    );

    // state: if the row for size exists - we change the number of pieces, and if there is no - we add it
    // (par item_id + size_id is UNIQUE in the table item_size, so ON DUPLATE KEY UPDATE)
    foreach ($form['stock'] as $sizeId => $stockValue) {
        common_execute(
            $_db,
            'INSERT INTO `item_size` (`item_id`, `size_id`, `in_stock`) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `in_stock` = VALUES(`in_stock`)',
            'iii',
            [$itemId, (int) $sizeId, (int) $stockValue]
        );
    }

    // The price may have changed - we recalculate the baskets where this product is
    admin_recalculate_carts_with_item($_db, $itemId);

    mysqli_commit($_db);
} catch (mysqli_sql_exception $error) {
    // Nothing changes - we cancel the entries and delete the new picture (the old one stays)
    mysqli_rollback($_db);
    if ($newPhoto !== '') {
        @unlink(DIR_ROOT . DIR_PUBLIC_PRODUCTS . $newPhoto);
    }
    $_output['app_errors'][] = 'The changes can not be saved at the moment. Try again.';
    return;
}

// 8th image is replaced - the old one is removed from the disk if no product is used anymore
if ($newPhoto !== '') {
    try {
        admin_delete_photo_if_unused($_db, $item['photo']);
    } catch (mysqli_sql_exception $error) {
        // changes have already been saved; the old image will only stay on disk
    }
}

// 9. success: message for window + redirect to same page, with new data (Post/Redirect/Get)
$_SESSION['admin_flash'] = [
    'title' => 'Changes have been saved',
    'text' => '„' . $form['name'] . '“ it has been changed and changes are already seen in the store.',
];
common_redirect(FILE_INDEX . '?modul=admin-proizvod-izmeni&id=' . $itemId);
