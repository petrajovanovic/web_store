<?php
// PRAĆENJE PORUDŽBINE: Primljena -> U pripremi -> Poslata -> Isporučena
// Uključuje se u view-moje-porudzbine.php (mala verzija) i view-pracenje-porudzbine.php (velika, sa datumima):
//     $trackerStatus  = $order['status'];
//     $trackerDates   = [];      // ['received' => '2026-11-24 12:30:00', ...] - samo za veliku verziju
//     $trackerCompact = true;
//     include(DIR_VIEW . 'porudzbine/order-tracker.php');

// koraci i datumi su u core/functions_order_tracking.php
require_once(DIR_CORE . 'functions_order_tracking.php');

$trackerSteps = tracking_steps();
$trackerKeys = array_keys($trackerSteps);
$trackerIndex = array_search($trackerStatus, $trackerKeys, true); // false = otkazana porudžbina
$trackerDates = $trackerDates ?? [];

if ($trackerIndex === false): ?>
    <!-- otkazana porudžbina nema korake - samo obaveštenje -->
    <p class="order_cancelled_note">Porudžbina je otkazana.</p>
<?php else:
    $progressSteps = [];
    foreach ($trackerKeys as $index => $key) {
        $progressSteps[] = [
            // isporučena porudžbina: i poslednji korak je završen (kvačica)
            'state' => ($index < $trackerIndex || ($index === $trackerIndex && $key === 'delivered')) ? 'done'
                : ($index === $trackerIndex ? 'current' : 'todo'),
            'label' => $trackerSteps[$key],
            'date' => ($index <= $trackerIndex && !empty($trackerDates[$key])) ? tracking_date_label($trackerDates[$key]) : '',
            'url' => '',
        ];
    }
    $progressLabel = 'Status porudžbine';
    $progressCompact = !empty($trackerCompact);
    include(DIR_VIEW . 'zajednicko/progress-steps.php');
endif;
