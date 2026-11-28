<?php
// Praćenje porudžbine (?modul=pracenje-porudzbine&id=12): status porudžbine sa datumom svakog koraka.
// Kupac vidi samo svoje porudžbine - ID kupca se uzima iz sesije, a ne iz URL-a.

// porudžbine vidi samo prijavljen kupac
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

require_once(DIR_CORE . 'functions_order_tracking.php');

$userId = (int) $_SESSION['user_id'];
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$order = null;

if (is_int($orderId)) {
    try {
        // uslov user_id = ? - tuđa porudžbina se ne može otvoriti ni ako se ID upiše ručno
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

// porudžbina ne postoji ili nije ovog kupca - stranica 404
if ($order === null) {
    http_response_code(404);
    $_output['page_title'] = 'Order not found';
    $_output['template_name'] = DIR_VIEW . 'greske/view-error-404.php';
    return;
}

$_output['page_title'] = 'Track order #' . $orderId;
$_output['template_name'] = DIR_VIEW . 'porudzbine/view-pracenje-porudzbine.php';
$_output['order'] = $order;
// datum svakog koraka: Primljena (kada je napravljena), pa promene koje je upisao admin
$_output['status_dates'] = tracking_dates($_db, $orderId, $order['created_at']);
