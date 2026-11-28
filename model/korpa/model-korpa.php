<?php

// The basket data belongs to a specific user.
// If the user is not logged in, we'll send him on application.
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

// Token is also needed when the user opens the basket directly.
$_SESSION['cart_token'] ??= bin2hex(random_bytes(32));

// We're loading one-time messages from previous actions.
$_output['cart_message'] = $_SESSION['cart_message'] ?? '';
$_output['cart_error'] = $_SESSION['cart_error'] ?? '';

unset($_SESSION['cart_message'], $_SESSION['cart_error']);

// The title will be used in the HTML <title> element.
// The template_name specifies which index.php display should be loaded.
$_output['page_title'] = 'My cart';
$_output['template_name'] = DIR_VIEW . 'korpa/view-korpa.php';

// The initial values allow you to show an empty basket.
// cart_items will contain rows of basket products.
$_output['cart_items'] = [];

// We're counting the total price in cash, like the whole number.
// For example, we represent 1,900.50 dinars as the 190050 pair.
$_output['cart_total_cents'] = 0;

try {
    // We're finding a registered user's basket.
    // We take the ID from the session, so the user doesn't choose whose basket he opens.
    // ORDER BY and LIMIT follow the way the basket is selected from the add module.
    $carts = common_fetch_all(
        $_db,
        'SELECT `id` FROM `cart`
         WHERE `user_id` = ?
         ORDER BY `id`
         LIMIT 1',
        'i',
        [(int) $_SESSION['user_id']]
    );

    // If the user does not have a basket yet, we skip the query for its items.
    // cart_items tada ostaje prazan niz.
    if (!empty($carts)) {
        // We connect tables to get everything for each item to display.
        //
        // cart_has_items saves the quantity and the selected variant.
        // item_size connects the product to size.
        // item preserves the name, image and price of the product.
        // size gives size name.
        // color gives the color name.
        //
        // AS makes it clearer to call the columns in the result.
        // For example, s.name becomes size_name.
        //
        // Cast converts the price from dinar to whole money.
        $_output['cart_items'] = common_fetch_all(
            $_db,
            'SELECT ci.`id`, ci.`quantity`, variant.`in_stock`,
                    i.`id` AS `item_id`, i.`name`, i.`photo`, i.`is_active`,
                    CAST(i.`price` * 100 AS UNSIGNED) AS `unit_cents`,
                    s.`name` AS `size_name`,
                    co.`color` AS `color_name`
             FROM `cart_has_items` ci
             JOIN `item_size` variant ON variant.`id` = ci.`item_size_id`
             JOIN `item` i ON i.`id` = variant.`item_id`
             JOIN `size` s ON s.`id` = variant.`size_id`
             JOIN `color` co ON co.`id` = i.`color_id`
             WHERE ci.`cart_id` = ?
             ORDER BY ci.`id`',
            'i',
            [(int) $carts[0]['id']]
        );
    }

    // For each item we multiply the price of one piece by quantity.
    // We're collecting the results to get the total amount of the basket.
    foreach ($_output['cart_items'] as $item) {
        // The product removed by the admin from the store (is_active = 0) remains visible in the basket,
        // But it doesn't count at the total price because it can't be bought anymore.
        if ((int) $item['is_active'] !== 1) {
            continue;
        }

        $_output['cart_total_cents'] +=
            (int) $item['unit_cents'] * (int) $item['quantity'];
    }
} catch (mysqli_sql_exception $error) {
    // If the query fails, we forward the message to the display.
    // View will read it from the App_errors series.
    $_output['app_errors'][] = 'Your cart could not be loaded.';
}