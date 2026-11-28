<?php

// The trash change is allowed by the registered user.
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

// We only accept the changes through POST form.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect(FILE_INDEX . '?modul=korpa');
}

$userId = (int) $_SESSION['user_id'];

// cart_item_id is a row ID from cart_has_items.
// So we know exactly what item and size we're changing.
$cartItemId = filter_input(
    INPUT_POST,
    'cart_item_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

// The button you clicked determines which action you are running.
$action = common_post_text('action');

$token = common_post_text('cart_token');
$sessionToken = $_SESSION['cart_token'] ?? '';

// We're checking the mold flow.
if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
    $_SESSION['cart_error'] = 'Request not valid. Please refresh the basket.';
    common_redirect(FILE_INDEX . '?modul=korpa');
}

// We only accept known actions and positive item ID.
if (!is_int($cartItemId)
    || !in_array($action, ['increase', 'decrease', 'remove'], true)) {
    $_SESSION['cart_error'] = 'Invalid cart item.';
    common_redirect(FILE_INDEX . '?modul=korpa');
}

try {
    // Change of items and total prices we execute together.
    mysqli_begin_transaction($_db);

    // The same lock uses the add module.
    // At the same time, the same user's basket changes are carried out in order.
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

    // We read the quantity and the lager.
    // The c.user_id condition prevents changing other items through send IDs.
    $rows = common_fetch_all(
        $_db,
        'SELECT ci.`id`, ci.`cart_id`, ci.`quantity`, s.`in_stock`, i.`is_active`
         FROM `cart_has_items` ci
         JOIN `cart` c ON c.`id` = ci.`cart_id`
         JOIN `item_size` s ON s.`id` = ci.`item_size_id`
         JOIN `item` i ON i.`id` = s.`item_id`
         WHERE ci.`id` = ? AND c.`user_id` = ?
         FOR UPDATE',
        'ii',
        [$cartItemId, $userId]
    );

    if (empty($rows)) {
        throw new RuntimeException('The item is no longer available in your basket.');
    }

    $item = $rows[0];
    $cartId = (int) $item['cart_id'];

    if ($action === 'remove') {
        // We only delete the selected item from the trash.
        common_execute(
            $_db,
            'DELETE FROM `cart_has_items` WHERE `id` = ?',
            'i',
            [$cartItemId]
        );
    } else {
        // Plus dodaje jedan komad, a minus oduzima jedan.
        $change = $action === 'increase' ? 1 : -1;
        $newQuantity = (int) $item['quantity'] + $change;

        // The quantity stays between 1 and 10.
        // The Delete button is used to remove the last piece.
        if ($newQuantity < 1 || $newQuantity > 10) {
            throw new RuntimeException('The amount must be from 1 to 10.');
        }

        // The product removed from the store by the admin may only be reduced or deleted.
        if ($action === 'increase' && (int) $item['is_active'] !== 1) {
            throw new RuntimeException('This product is no longer available.');
        }

        // The increase is only allowed until the current condition in the lager.
        // The reduction remains available if the lager has decreased in the meantime.
        if ($action === 'increase' && $newQuantity > (int) $item['in_stock']) {
            throw new RuntimeException('There is insufficient stock for this size.');
        }

        common_execute(
            $_db,
            'UPDATE `cart_has_items` SET `quantity` = ? WHERE `id` = ?',
            'ii',
            [$newQuantity, $cartItemId]
        );
    }

    // After any successful action, we're recalculating the basket price.
    common_cart_recalculate($_db, $cartId);

    mysqli_commit($_db);

    $_SESSION['cart_message'] = $action === 'remove'
        ? 'The product has been removed from the basket.'
        : 'The amount has been changed.';
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    $_SESSION['cart_error'] = 'Your cart could not be updated. Try again.';
} catch (RuntimeException $error) {
    mysqli_rollback($_db);
    $_SESSION['cart_error'] = $error->getMessage();
}

// We're going back to the show.
// Refreshing the site then does not repeat the latest POST request.
common_redirect(FILE_INDEX . '?modul=korpa');