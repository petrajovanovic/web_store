<?php
// Order tracking - steps, messages for the customer and status change dates.
// They use it: the order tracking page, the cards in "My Orders" and the admin details of the order.
// The date of the change is written by admin panel (model-admin-resp.php) in the order_status_history table.

// Steps the order goes through, in order (the cancelled order does not have its own step - it is shown separately).
function tracking_steps()
{
    return [
        'received'   => 'Received',
        'processing' => 'Processing',
        'shipped'    => 'Shipped',
        'delivered'  => 'Delivered',
    ];
}

// Address and text for the customer, according to current status.
function tracking_message($status)
{
    $messages = [
        'received'   => ['Order received', 'We\'ve received your order and will start preparing it shortly.'],
        'processing' => ['We\'re preparing your order', 'We\'re checking and packing your items. We\'ll let you know when your parcel ships.'],
        'shipped'    => ['Your order is on its way', 'Your parcel is with the courier and should arrive in 1 to 3 business days. The courier will call before delivery.'],
        'delivered'  => ['Your order has been delivered', 'Your parcel has been delivered. Thank you for shopping with us!'],
        'cancelled'  => ['Order cancelled', 'This order was cancelled. If you have questions, please use the contact page.'],
    ];
    return $messages[$status] ?? ['Status not available', ''];
}

// Time of each step: ['received'=> '2026-11-24 12:30:00', 'shipped'=> ...].
// "Accepted" is the time when the order was made, and the other steps are read from history.
// If any status is set multiple times, the last (MAX) is taken.
// If the history table does not yet exist (SQL is not imported), only the reception date is displayed.
function tracking_dates($db, $orderId, $createdAt)
{
    $dates = ['received' => $createdAt];

    try {
        $rows = common_fetch_all(
            $db,
            'SELECT `status`, MAX(`created_at`) AS `changed_at`
             FROM `order_status_history`
             WHERE `order_id` = ?
             GROUP BY `status`',
            'i',
            [$orderId]
        );
    } catch (mysqli_sql_exception $error) {
        return $dates;
    }

    foreach ($rows as $row) {
        $dates[$row['status']] = $row['changed_at'];
    }
    return $dates;
}

// Date to display below steps: "24.11. at 12:30"
function tracking_date_label($value)
{
    $time = strtotime((string) $value);
    return $time ? date('M j', $time) . ' at ' . date('H:i', $time) : '';
}