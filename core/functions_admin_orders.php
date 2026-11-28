<?php
// Admin - Orders: status and auxiliary functions for list, details and View.
// Statuses are stored in the database as technical names (received, processing...), the same as in
// "My orders" (view-my-referbine.php), so the customer immediately sees the status that admin sets.

// Name of the display status and CSS class of the label (colour) - order is the order by which the order passes.
function admin_order_statuses()
{
    return [
        'received'   => ['label' => 'Received',  'class' => 'is-received'],
        'processing' => ['label' => 'Processing', 'class' => 'is-processing'],
        'shipped'    => ['label' => 'Shipped',    'class' => 'is-shipped'],
        'delivered'  => ['label' => 'Delivered', 'class' => 'is-delivered'],
        'cancelled'  => ['label' => 'Cancelled',   'class' => 'is-cancelled'],
    ];
}

// Which order status should be transferred from the current one.
// The delivery and cancellation of the order has been completed - their status has no longer changed.
// Cancel can only be cancelled until the package has been sent.
function admin_order_next_statuses($status)
{
    $next = [
        'received'   => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped'    => ['delivered'],
        'delivered'  => [],
        'cancelled'  => [],
    ];
    return $next[$status] ?? [];
}

// The text on the switch button to the new status.
function admin_order_action_label($status)
{
    $labels = [
        'processing' => 'Prebaci u pripremu',
        'shipped'    => 'Mark as shipped',
        'delivered'  => 'Mark as delivered',
        'cancelled'  => 'Cancel order',
    ];
    return $labels[$status] ?? $status;
}

// The amount to be displayed is: 20800.00 -> "20,800 RSD", and 7200.50 -> "7,200.50 RSD" (decimal only when there are).
function admin_order_money($amount)
{
    $amount = (float) $amount;
    $decimals = fmod($amount, 1.0) == 0.0 ? 0 : 2;
    return number_format($amount, $decimals, '.', ',') . ' RSD';
}
