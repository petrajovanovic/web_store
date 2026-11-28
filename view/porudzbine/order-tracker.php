<?php
// FOLLOW-UP: Received -> In preparation -> Sent -> Delivered
// It is included in the view-my-refergbine.php (small version) and view-work-repregine.php (large, with dates):
//     $trackerStatus  = $order['status'];
//     $trackDates = []; / /('received' => '2026-11-24 12:30', ...] - only for a large version
//     $trackerCompact = true;
//     include(DIR_VIEW . 'referred/order-tracker.php');

// steps and dates are in core/functions_order_tracking.php
require_once(DIR_CORE . 'functions_order_tracking.php');

$trackerSteps = tracking_steps();
$trackerKeys = array_keys($trackerSteps);
$trackerIndex = array_search($trackerStatus, $trackerKeys, true); // false = cancelled order
$trackerDates = $trackerDates ?? [];

if ($trackerIndex === false): ?>
    <!-- cancelled order has no steps - only notification -->
    <p class="order_cancelled_note">This order has been cancelled.</p>
<?php else:
    $progressSteps = [];
    foreach ($trackerKeys as $index => $key) {
        $progressSteps[] = [
            // delivered order: and last step completed (tick)
            'state' => ($index < $trackerIndex || ($index === $trackerIndex && $key === 'delivered')) ? 'done'
                : ($index === $trackerIndex ? 'current' : 'todo'),
            'label' => $trackerSteps[$key],
            'date' => ($index <= $trackerIndex && !empty($trackerDates[$key])) ? tracking_date_label($trackerDates[$key]) : '',
            'url' => '',
        ];
    }
    $progressLabel = 'Order status';
    $progressCompact = !empty($trackerCompact);
    include(DIR_VIEW . 'zajednicko/progress-steps.php');
endif;
