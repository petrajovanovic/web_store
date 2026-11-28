<?php
// Admin - details of one order (?module=admin-recommendation&id=12):
// products, customer, address for delivery, payment and change of status.
//
// The status change comes as POST from the same page (box "status").
// The allowed transitions are to admin_order_next_statuss() (core/functions_admin_orders.php):
//   Received -> In preparation -> Sent -> Delivered, and cancelled can be cancelled until the package is sent.
// When you cancel the order, the pieces return to the lager.

// Protection: only the admin is still passing.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin.php');
require_once(DIR_CORE . 'functions_admin_orders.php');
require_once(DIR_CORE . 'functions_order_tracking.php');

$_output['admin_page'] = 'porudzbine';
$statuses = admin_order_statuses();

// status change token (the same as on other admin pages)
$_SESSION['admin_token'] ??= bin2hex(random_bytes(32));

// 1. that order - ID must be a positive integer
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$orderUrl = FILE_INDEX . '?modul=admin-porudzbina&id=' . (int) $orderId;

// 2. STATUS CHANGE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_int($orderId)) {
    if (!admin_check_token()) {
        $_SESSION['admin_flash'] = admin_flash_error('This request is invalid. Refresh the page and try again.');
        common_redirect($orderUrl);
    }

    $newStatus = common_post_text('status');

    try {
        mysqli_begin_transaction($_db);

        // FOR UPDATE locks the order until we're done - two admins can't change it at the same time
        $rows = common_fetch_all($_db, 'SELECT `status` FROM `orders` WHERE `id` = ? FOR UPDATE', 'i', [$orderId]);
        if (empty($rows)) {
            mysqli_rollback($_db);
            common_redirect(FILE_INDEX . '?modul=admin-porudzbine');
        }
        $oldStatus = $rows[0]['status'];

        // the new status must be one of the allowed from the current (e.g. delivered cannot be returned to "on preparation")
        if (!in_array($newStatus, admin_order_next_statuses($oldStatus), true)) {
            mysqli_rollback($_db);
            $_SESSION['admin_flash'] = admin_flash_error('The order status has been changed in the meantime or this transition is not allowed. Please check your current status.');
            common_redirect($orderUrl);
        }

        // cancellation: each piece of order returns to its own size's lager
        if ($newStatus === 'cancelled') {
            common_execute(
                $_db,
                'UPDATE `item_size` s
                 JOIN `order_item` oi ON oi.`item_size_id` = s.`id`
                 SET s.`in_stock` = s.`in_stock` + oi.`quantity`
                 WHERE oi.`order_id` = ?',
                'i',
                [$orderId]
            );
        }

        common_execute($_db, 'UPDATE `orders` SET `status` = ? WHERE `id` = ?', 'si', [$newStatus, $orderId]);

        // History: when order received this status (the buyer sees in "Following Order")
        common_execute($_db, 'INSERT INTO `order_status_history` (`order_id`, `status`) VALUES (?, ?)', 'is', [$orderId, $newStatus]);

        mysqli_commit($_db);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($_db);
        $_SESSION['admin_flash'] = admin_flash_error('The status cannot be changed at the moment. Try again.');
        common_redirect($orderUrl);
    }

    $_SESSION['admin_flash'] = [
        'title' => $newStatus === 'cancelled' ? 'Order cancelled' : 'Status has changed',
        'text' => $newStatus === 'cancelled'
            ? 'Order #' . $orderId . ' was cancelled and all items were returned to stock.'
            : 'Order #' . $orderId . ' is now “' . $statuses[$newStatus]['label'] . '”. The customer can see the new status under My orders.',
    ];
    // Post/Redirect/Get - Page refresh does not send the form again
    common_redirect($orderUrl);
}

// 3. PRIVATE - order with customer data
$order = null;
if (is_int($orderId)) {
    try {
        $rows = common_fetch_all(
            $_db,
            'SELECT o.`id`, o.`user_id`, o.`created_at`, o.`price`, o.`status`, o.`payment_method`,
                    o.`name_surname`, o.`phone_number`, o.`note`,
                    o.`city_name`, o.`postal_code`, o.`street_name`, o.`street_number`,
                    u.`email`, u.`first_name` AS `account_first_name`, u.`last_name` AS `account_last_name`,
                    (SELECT COUNT(*) FROM `orders` x WHERE x.`user_id` = o.`user_id`) AS `customer_orders`
             FROM `orders` o
             JOIN `user` u ON u.`id` = o.`user_id`
             WHERE o.`id` = ?',
            'i',
            [$orderId]
        );
        $order = $rows[0] ?? null;
    } catch (mysqli_sql_exception $error) {
        $order = null;
    }
}

// order does not exist (bad ID) - page 404
if ($order === null) {
    http_response_code(404);
    $_output['page_title'] = 'Order not found';
    $_output['template_name'] = DIR_VIEW . 'greske/view-error-404.php';
    return;
}

$_output['page_title'] = 'Order #' . $orderId . ' - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-porudzbina.php';
$_output['order'] = $order;
$_output['statuses'] = $statuses;
$_output['next_statuses'] = admin_order_next_statuses($order['status']);
$_output['items'] = [];
// date of each step (Received, In preparation, Sent...) - shows below steps
$_output['status_dates'] = tracking_dates($_db, $orderId, $order['created_at']);

// 4. order products - name, size, color, image and price are saved at the time of purchase,
//    a LEFT JOIN only serves for link "Change Product" (if product still exists)
try {
    $_output['items'] = common_fetch_all(
        $_db,
        'SELECT oi.`quantity`, oi.`unit_price`, oi.`product_name`, oi.`size_name`, oi.`color_name`, oi.`photo`,
                i.`id` AS `item_id`, i.`is_active`
         FROM `order_item` oi
         LEFT JOIN `item_size` s ON s.`id` = oi.`item_size_id`
         LEFT JOIN `item` i ON i.`id` = s.`item_id`
         WHERE oi.`order_id` = ?
         ORDER BY oi.`id`',
        'i',
        [$orderId]
    );
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Order products are not currently available.';
}

// message after status change (page window)
$_output['flash'] = admin_take_flash();