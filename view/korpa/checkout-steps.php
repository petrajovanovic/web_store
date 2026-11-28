<?php
// KORACI KUPOVINE: Korpa -> Podaci za dostavu -> Potvrda
// Uključuje se u view-korpa.php i view-porucivanje.php:
//     $checkoutStep = 1;   // 1 = korpa, 2 = podaci za dostavu, 3 = porudžbina je poslata (svi koraci završeni)
//     include(DIR_VIEW . 'korpa/checkout-steps.php');

$checkoutLabels = [1 => 'Korpa', 2 => 'Podaci za dostavu', 3 => 'Potvrda'];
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
        // dok porudžbina nije poslata, može se vratiti u korpu klikom na prvi korak
        'url' => ($number === 1 && $checkoutStep === 2) ? FILE_INDEX . '?modul=korpa' : '',
    ];
}

$progressLabel = 'Koraci kupovine';
$progressCompact = false;
include(DIR_VIEW . 'zajednicko/progress-steps.php');
