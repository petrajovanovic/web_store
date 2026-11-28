<?php
// Admin - detalji jedne porudžbine (?modul=admin-porudzbina&id=12):
// proizvodi, kupac, adresa za dostavu, plaćanje i promena statusa.
//
// Promena statusa stiže kao POST sa iste stranice (polje "status").
// Dozvoljeni prelazi su u admin_order_next_statuses() (core/functions_admin_orders.php):
//   Primljena -> U pripremi -> Poslata -> Isporučena, a otkazati se može dok paket nije poslat.
// Kod otkazivanja se komadi iz porudžbine vraćaju na lager.

// Zaštita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin.php');
require_once(DIR_CORE . 'functions_admin_orders.php');
require_once(DIR_CORE . 'functions_order_tracking.php');

$_output['admin_page'] = 'porudzbine';
$statuses = admin_order_statuses();

// token za formu promene statusa (isti kao na ostalim admin stranicama)
$_SESSION['admin_token'] ??= bin2hex(random_bytes(32));

// 1. koja porudžbina - ID mora biti pozitivan ceo broj
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$orderUrl = FILE_INDEX . '?modul=admin-porudzbina&id=' . (int) $orderId;

// 2. PROMENA STATUSA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_int($orderId)) {
    if (!admin_check_token()) {
        $_SESSION['admin_flash'] = admin_flash_error('Zahtev nije važeći. Osvežite stranicu i pokušajte ponovo.');
        common_redirect($orderUrl);
    }

    $newStatus = common_post_text('status');

    try {
        mysqli_begin_transaction($_db);

        // FOR UPDATE zaključava porudžbinu dok ne završimo - dva admina ne mogu istovremeno da je menjaju
        $rows = common_fetch_all($_db, 'SELECT `status` FROM `orders` WHERE `id` = ? FOR UPDATE', 'i', [$orderId]);
        if (empty($rows)) {
            mysqli_rollback($_db);
            common_redirect(FILE_INDEX . '?modul=admin-porudzbine');
        }
        $oldStatus = $rows[0]['status'];

        // novi status mora biti jedan od dozvoljenih iz trenutnog (npr. isporučena se ne može vratiti na "u pripremi")
        if (!in_array($newStatus, admin_order_next_statuses($oldStatus), true)) {
            mysqli_rollback($_db);
            $_SESSION['admin_flash'] = admin_flash_error('Status porudžbine je u međuvremenu promenjen ili ovaj prelaz nije dozvoljen. Proverite trenutni status.');
            common_redirect($orderUrl);
        }

        // otkazivanje: svaki komad iz porudžbine se vraća na lager svoje veličine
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

        // istorija: kada je porudžbina dobila ovaj status (kupac datum vidi u "Praćenje porudžbine")
        common_execute($_db, 'INSERT INTO `order_status_history` (`order_id`, `status`) VALUES (?, ?)', 'is', [$orderId, $newStatus]);

        mysqli_commit($_db);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($_db);
        $_SESSION['admin_flash'] = admin_flash_error('Status trenutno ne može da se promeni. Pokušajte ponovo.');
        common_redirect($orderUrl);
    }

    $_SESSION['admin_flash'] = [
        'title' => $newStatus === 'cancelled' ? 'Porudžbina je otkazana' : 'Status je promenjen',
        'text' => $newStatus === 'cancelled'
            ? 'Order #' . $orderId . ' je otkazana, a svi komadi su vraćeni na lager.'
            : 'Order #' . $orderId . ' je sada „' . $statuses[$newStatus]['label'] . '“. Kupac novi status vidi u „Moje porudžbine“.',
    ];
    // Post/Redirect/Get - osvežavanje stranice ne šalje formu ponovo
    common_redirect($orderUrl);
}

// 3. PRIKAZ - porudžbina sa podacima kupca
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

// porudžbina ne postoji (pogrešan ID) - stranica 404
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
// datum svakog koraka (Primljena, U pripremi, Poslata...) - prikazuje se ispod koraka
$_output['status_dates'] = tracking_dates($_db, $orderId, $order['created_at']);

// 4. proizvodi iz porudžbine - naziv, veličina, boja, slika i cena su sačuvani u trenutku kupovine,
//    a LEFT JOIN do proizvoda služi samo za link "Izmeni proizvod" (ako proizvod još postoji)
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
    $_output['app_errors'][] = 'Proizvodi iz porudžbine trenutno nisu dostupni.';
}

// poruka posle promene statusa (prozor preko stranice)
$_output['flash'] = admin_take_flash();