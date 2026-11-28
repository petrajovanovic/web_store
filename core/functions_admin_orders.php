<?php
// Admin - porudžbine: statusi i pomoćne funkcije za listu, detalje i Pregled.
// Statusi se u bazi čuvaju kao tehnički nazivi (received, processing...), isti kao u
// "Moje porudžbine" (view-moje-porudzbine.php), pa kupac odmah vidi status koji admin postavi.

// Naziv statusa za prikaz i CSS klasa oznake (boja) - redosled je redosled kojim porudžbina prolazi.
function admin_order_statuses()
{
    return [
        'received'   => ['label' => 'Primljena',  'class' => 'is-received'],
        'processing' => ['label' => 'U pripremi', 'class' => 'is-processing'],
        'shipped'    => ['label' => 'Poslata',    'class' => 'is-shipped'],
        'delivered'  => ['label' => 'Isporučena', 'class' => 'is-delivered'],
        'cancelled'  => ['label' => 'Otkazana',   'class' => 'is-cancelled'],
    ];
}

// U koji status porudžbina sme da pređe iz trenutnog.
// Isporučena i otkazana porudžbina su završene - njihov status se više ne menja.
// Otkazati se može samo dok paket nije poslat.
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

// Tekst na dugmetu za prelazak u novi status.
function admin_order_action_label($status)
{
    $labels = [
        'processing' => 'Prebaci u pripremu',
        'shipped'    => 'Označi kao poslatu',
        'delivered'  => 'Označi kao isporučenu',
        'cancelled'  => 'Otkaži porudžbinu',
    ];
    return $labels[$status] ?? $status;
}

// Iznos za prikaz: 20800.00 -> "20.800 RSD", a 7200.50 -> "7.200,50 RSD" (decimale samo kad postoje).
function admin_order_money($amount)
{
    $amount = (float) $amount;
    $decimals = fmod($amount, 1.0) == 0.0 ? 0 : 2;
    return number_format($amount, $decimals, ',', '.') . ' RSD';
}
