<?php
// Admin - return of hidden product to the store (?module=admin-product-doors), receives only POST.
// The hidden product is the one that was deleted while in someone's basket (is_active = 0).

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin.php');

$listUrl = FILE_INDEX . '?modul=admin-proizvodi';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect($listUrl);
}

if (!admin_check_token()) {
    $_SESSION['admin_flash'] = admin_flash_error('This request is invalid. Refresh the page and try again.');
    common_redirect($listUrl);
}

$itemId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!is_int($itemId)) {
    $_SESSION['admin_flash'] = admin_flash_error('Invalid product.');
    common_redirect($listUrl);
}

try {
    $rows = common_fetch_all($_db, 'SELECT `name` FROM `item` WHERE `id` = ?', 'i', [$itemId]);

    if (empty($rows)) {
        $_SESSION['admin_flash'] = admin_flash_error('There is no product.');
        common_redirect($listUrl);
    }

    // vracanje i preracunavanje korpi zajedno, u jednoj transakciji
    mysqli_begin_transaction($_db);
    common_execute($_db, 'UPDATE `item` SET `is_active` = 1 WHERE `id` = ?', 'i', [$itemId]);
    admin_recalculate_carts_with_item($_db, $itemId);   // the product is recalculated in the price of the basket
    mysqli_commit($_db);
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    $_SESSION['admin_flash'] = admin_flash_error('The product cannot be returned at the moment. Try again.');
    common_redirect($listUrl);
}

$_SESSION['admin_flash'] = [
    'title' => 'The product is returned',
    'text' => '„' . $rows[0]['name'] . '“ again in the store.',
];
common_redirect($listUrl);
