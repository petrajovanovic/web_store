<?php
// Praćenje porudžbine - koraci, poruke za kupca i datumi promena statusa.
// Koriste ga: stranica Praćenje porudžbine, kartice u "Moje porudžbine" i admin detalji porudžbine.
// Datume promena upisuje admin panel (model-admin-porudzbina.php) u tabelu order_status_history.

// Koraci kroz koje porudžbina prolazi, redom (otkazana porudžbina nema svoj korak - prikazuje se posebno).
function tracking_steps()
{
    return [
        'received'   => 'Primljena',
        'processing' => 'U pripremi',
        'shipped'    => 'Poslata',
        'delivered'  => 'Isporučena',
    ];
}

// Naslov i tekst za kupca, prema trenutnom statusu.
function tracking_message($status)
{
    $messages = [
        'received'   => ['Porudžbina je primljena', 'Primili smo vašu porudžbinu. Uskoro počinjemo sa pripremom.'],
        'processing' => ['Pripremamo vašu porudžbinu', 'Proveravamo i pakujemo vaše proizvode. Javićemo čim paket krene.'],
        'shipped'    => ['Porudžbina je na putu', 'Paket je predat kurirskoj službi i stiže za 1 do 3 radna dana. Kurir će vas pozvati pre dolaska.'],
        'delivered'  => ['Porudžbina je isporučena', 'Paket je stigao na vašu adresu. Hvala na kupovini!'],
        'cancelled'  => ['Porudžbina je otkazana', 'Ova porudžbina je otkazana. Ako imate pitanje, pišite nam preko stranice Kontakt.'],
    ];
    return $messages[$status] ?? ['Status nije dostupan', ''];
}

// Vreme svakog koraka: ['received' => '2026-11-24 12:30:00', 'shipped' => ...].
// "Primljena" je vreme kada je porudžbina napravljena, a ostali koraci se čitaju iz istorije.
// Ako je neki status postavljen više puta, uzima se poslednji (MAX).
// Ako tabela istorije još ne postoji (SQL nije uvezen), prikazuje se samo datum prijema.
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

// Datum za prikaz ispod koraka: "24.11. u 12:30"
function tracking_date_label($value)
{
    $time = strtotime((string) $value);
    return $time ? date('d.m.', $time) . ' u ' . date('H:i', $time) : '';
}