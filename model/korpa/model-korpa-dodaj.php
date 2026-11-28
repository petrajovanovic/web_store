<?php

// This module only handles sending form.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect(FILE_INDEX . '?modul=proizvodi');
}

// Server login check.
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

$userId = (int) $_SESSION['user_id'];

// Prihvatamo samo pozitivne cele brojeve.
$itemId = filter_input(
    INPUT_POST,
    'item_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$itemSizeId = filter_input(
    INPUT_POST,
    'item_size_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$quantity = filter_input(
    INPUT_POST,
    'quantity',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 10]]
);

if (!is_int($itemId)) {
    http_response_code(400);
    exit('Invalid product.');
}

// After processing, we return the user to the same product.
$productUrl = FILE_INDEX . '?modul=proizvod&id=' . $itemId;

// If the product is added from the favorite page, we return the user there (the message shows this page).
if (common_post_text('povratak') === 'omiljeno') {
    $productUrl = FILE_INDEX . '?modul=omiljeno#proizvod-' . $itemId;
}

$token = common_post_text('cart_token');
$sessionToken = $_SESSION['cart_token'] ?? '';

if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
    $_SESSION['cart_error'] = 'Request not valid. Please refresh the product and try again.';
    common_redirect($productUrl);
}

if (!is_int($itemSizeId) || !is_int($quantity)) {
    $_SESSION['cart_error'] = 'Choose size and quantity from 1 to 10.';
    common_redirect($productUrl);
}

try {
    mysqli_begin_transaction($_db);

    // We're locking the user down for two simultaneous requests.
    // don't make two baskets for the same warrant.
    $users = common_fetch_all(
        $_db,
        'SELECT `id` FROM `user` WHERE `id` = ? FOR UPDATE',
        'i',
        [$userId]
    );

    if (empty($users)) {
        mysqli_rollback($_db);
        unset($_SESSION['user_id']);
        common_redirect(FILE_INDEX . '?modul=login');
    }

    // We're checking that the size belongs to an open product.
    // And we're reading the current situation from base.
    // The condition is_active = 1: the product that the admin removed from the store cannot be added to the basket.
    $variants = common_fetch_all(
        $_db,
        'SELECT s.`id`, s.`in_stock`
         FROM `item_size` s
         JOIN `item` i ON i.`id` = s.`item_id`
         WHERE s.`id` = ? AND s.`item_id` = ? AND i.`is_active` = 1
         FOR UPDATE',
        'ii',
        [$itemSizeId, $itemId]
    );

    if (empty($variants)) {
        throw new RuntimeException('The selected size is not available for this product.');
    }

    $stock = (int) $variants[0]['in_stock'];

    // We're finding the user's basket.
    $carts = common_fetch_all(
        $_db,
        'SELECT `id` FROM `cart`
         WHERE `user_id` = ?
         ORDER BY `id`
         LIMIT 1',
        'i',
        [$userId]
    );

    if (empty($carts)) {
        common_execute(
            $_db,
            'INSERT INTO `cart` (`user_id`, `price`) VALUES (?, 0)',
            'i',
            [$userId]
        );

        $cartId = (int) mysqli_insert_id($_db);
    } else {
        $cartId = (int) $carts[0]['id'];
    }

    // Is the same size of this product already in the basket?
    $existingItems = common_fetch_all(
        $_db,
        'SELECT `quantity` FROM `cart_has_items`
         WHERE `cart_id` = ? AND `item_size_id` = ?',
        'ii',
        [$cartId, $itemSizeId]
    );

    $currentQuantity = empty($existingItems)
        ? 0
        : (int) $existingItems[0]['quantity'];

    $newQuantity = $currentQuantity + $quantity;

    // We follow the existing form limit of up to 10 pieces.
    // The total quantity in the basket must be available on the lager.
    if ($newQuantity > min($stock, 10)) {
        throw new RuntimeException(
            'The quantity sought exceeds the condition on the lager or a limit of 10 pieces. '
            . 'You\'ve already got it in the basket. ' . $currentQuantity . ' pieces of this size.'
        );
    }

    // Add an item or update the amount of the existing order.
    common_execute(
        $_db,
        'INSERT INTO `cart_has_items` (`cart_id`, `item_size_id`, `quantity`)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE `quantity` = VALUES(`quantity`)',
        'iii',
        [$cartId, $itemSizeId, $newQuantity]
    );

    // The total price is calculated from the price of the product in the base.
    common_cart_recalculate($_db, $cartId);

    mysqli_commit($_db);

    $_SESSION['cart_message'] = 'The product is added to the basket.';
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    $_SESSION['cart_error'] = 'The product was not added at the moment. Try again.';
} catch (RuntimeException $error) {
    mysqli_rollback($_db);
    $_SESSION['cart_error'] = $error->getMessage();
}

common_redirect($productUrl);