<?php

// It's visible to me to log in, but we're also checking access when opening the URL directly.
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

$_output['page_title'] = 'My orders';
$_output['template_name'] = DIR_VIEW . 'porudzbine/view-moje-porudzbine.php';
$_output['orders'] = [];

try {
    // We only take the customer ID from the session. The parameter in the URL cannot change
    // The latest orders are at the top.
    // Sub-supplies quantities per order without additional question for each card.
    $_output['orders'] = common_fetch_all($_db,
        'SELECT o.`id`, o.`date`, o.`price`, o.`status`, o.`payment_method`,
                COALESCE(items.`quantity`, 0) AS `quantity`
         FROM `orders` o
         LEFT JOIN (
             SELECT `order_id`, SUM(`quantity`) AS `quantity`
             FROM `order_item` GROUP BY `order_id`
         ) items ON items.`order_id` = o.`id`
         WHERE o.`user_id` = ?
         ORDER BY o.`date` DESC, o.`id` DESC',
        'i', [(int) $_SESSION['user_id']]);
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'The orders are not currently visible. Try again.';
}
