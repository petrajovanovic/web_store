<?php
// Order tracking (?module= follow-up&id=12): order status with each step date.
// Customer only sees your orders - Customer ID is taken from the session, not from the URL.

// orders see only registered customer
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

require_once(DIR_CORE . 'functions_order_tracking.php');

$userId = (int) $_SESSION['user_id'];
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$order = null;

if (is_int($orderId)) {
    try {
        // condition user_id =? - other order cannot be opened even if ID is entered manually
        $rows = common_fetch_all(
            $_db,
            'SELECT o.`id`, o.`created_at`, o.`price`, o.`status`, o.`payment_method`,
                    o.`name_surname`, o.`phone_number`, o.`street_name`, o.`street_number`,
                    o.`postal_code`, o.`city_name`,
                    COALESCE((SELECT SUM(oi.`quantity`) FROM `order_item` oi WHERE oi.`order_id` = o.`id`), 0) AS `pieces`
             FROM `orders` o
             WHERE o.`id` = ? AND o.`user_id` = ?',
            'ii',
            [$orderId, $userId]
        );
        $order = $rows[0] ?? null;
    } catch (mysqli_sql_exception $error) {
        $order = null;
    }
}

// order does not exist or is not this customer - page 404
if ($order === null) {
    http_response_code(404);
    $_output['page_title'] = 'Order not found';
    $_output['template_name'] = DIR_VIEW . 'greske/view-error-404.php';
    return;
}

$_output['page_title'] = 'Track order #' . $orderId;
$_output['template_name'] = DIR_VIEW . 'porudzbine/view-pracenje-porudzbine.php';
$_output['order'] = $order;
// Date of each step: Received (when made), then changes entered by admin
$_output['status_dates'] = tracking_dates($_db, $orderId, $order['created_at']);
