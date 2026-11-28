<?php
// STEP OF BUY: basket -> Delivery data -> Confirmation
// It is included in the view-corpa.php and view-reporting.php:
//     $checkoutStep = 1; // 1 = basket, 2 = delivery data, 3 = order sent (all steps completed)
//     include(DIR_VIEW . 'korpa/checkout-steps.php');

$checkoutLabels = [1 => 'Cart', 2 => 'Cannot initialise Evolution\'s mail component.', 3 => 'Confirmation'];
$progressSteps = [];

foreach ($checkoutLabels as $number => $label) {
    if ($checkoutStep === 3 || $number < $checkoutStep) {
        $state = 'done';
    } elseif ($number === $checkoutStep) {
        $state = 'current';
    } else {
        $state = 'todo';
    }

    $progressSteps[] = [
        'label' => $label,
        'state' => $state,
        // When the order is not sent, it can be returned to the basket by clicking on the first step
        'url' => ($number === 1 && $checkoutStep === 2) ? FILE_INDEX . '?modul=korpa' : '',
    ];
}

$progressLabel = 'Checkout steps';
$progressCompact = false;
include(DIR_VIEW . 'zajednicko/progress-steps.php');
