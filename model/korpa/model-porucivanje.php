<?php

// Podaci naloga i korpe dostupni su samo prijavljenom korisniku.
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}
require_once DIR_CORE . 'functions_order.php';
$userId = (int) $_SESSION['user_id'];
$_output['page_title'] = 'Checkout';
$_output['template_name'] = DIR_VIEW . 'korpa/view-porucivanje.php';
$_output['order'] = null;
$_output['order_items'] = [];
$_output['checkout_cart'] = ['items' => [], 'total' => 0, 'id' => null];
$_output['checkout_blocked'] = true;
$_output['checkout_fields'] = order_fields();
$_output['checkout_form'] = array_fill_keys(array_keys(order_fields()), '');
$_output['checkout_form']['payment_method'] = 'cash_on_delivery';
$_output['cities'] = [];

// Token štiti POST zahtev. Ključ potvrde sprečava duple porudžbine.
$_SESSION['order_token'] ??= bin2hex(random_bytes(32));
$_SESSION['checkout_key'] ??= bin2hex(random_bytes(32));
$_output['checkout_key'] = $_SESSION['checkout_key'];

try {
    // Posle uspešnog POST-a ide preusmeravanje na GET potvrdu.
    // Osvežavanje potvrde zato ne šalje novu porudžbinu.
    $orderId = filter_input(INPUT_GET, 'potvrda', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (isset($_GET['potvrda'])) {
        $orders = is_int($orderId) ? common_fetch_all($_db,
            'SELECT * FROM `orders` WHERE `id` = ? AND `user_id` = ?', 'ii', [$orderId, $userId]) : [];
        if (!$orders) {
            http_response_code(404);
            $_output['app_errors'][] = 'Porudžbina nije pronađena.';
            return;
        }
        $_output['order'] = $orders[0];
        $_output['page_title'] = 'Order #' . $orderId;
        $_output['order_items'] = common_fetch_all($_db,
            'SELECT `product_name` AS `name`, `size_name`, `color_name`, `photo`, `quantity`,
                    CAST(`unit_price` * 100 AS UNSIGNED) AS `unit_cents`
             FROM `order_item` WHERE `order_id` = ? ORDER BY `id`', 'i', [$orderId]);
        return;
    }

    // Automatsko popunjavanje koristi nalog i njegovu adresu ako postoji.
    // Nedostajući broj telefona/adresa ostaju prazni i kupac ih unosi za dostavu.
    $profiles = common_fetch_all($_db,
        'SELECT u.`first_name`, u.`last_name`, u.`phone_number`,
                a.`street_name`, a.`number` AS `street_number`, c.`name` AS `city_name`, c.`postal_code`
         FROM `user` u LEFT JOIN `adress` a ON a.`id` = u.`adress_id`
         LEFT JOIN `city` c ON c.`id` = a.`city_id` WHERE u.`id` = ?', 'i', [$userId]);
    if (!$profiles) {
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        common_redirect(FILE_INDEX . '?modul=login');
    }
    foreach ($profiles[0] as $key => $value) {
        $_output['checkout_form'][$key] = $value ?? '';
    }
    $_output['cities'] = common_fetch_all($_db, 'SELECT `name`, `postal_code` FROM `city` ORDER BY `name`, `postal_code`');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Posle greške zadržavamo sve unete podatke, umesto da ih vratimo na profil.
        foreach ($_output['checkout_form'] as $key => $value) {
            $_output['checkout_form'][$key] = common_post_text($key);
        }
        $token = common_post_text('order_token');
        $key = common_post_text('checkout_key');
        if (!hash_equals($_SESSION['order_token'], $token)) {
            $_output['app_errors'][] = 'Zahtev nije važeći. Proverite podatke i ponovo potvrdite porudžbinu.';
        } elseif (!preg_match('/\A[a-f0-9]{64}\z/', $key)) {
            $_output['app_errors'][] = 'Neispravna potvrda porudžbine. Osvežite stranicu.';
        } else {
            $existing = order_existing($_db, $userId, $key);
            if ($existing !== null) {
                common_redirect(FILE_INDEX . '?modul=porucivanje&potvrda=' . $existing);
            }
            if (!hash_equals($_SESSION['checkout_key'], $key)) {
                $_output['app_errors'][] = 'Ova forma je zastarela. Proverite podatke i ponovo potvrdite porudžbinu.';
            } else {
                $_output['app_errors'] = order_validate($_output['checkout_form']);
                if (!$_output['app_errors']) {
                    try {
                        $savedId = order_place($_db, $userId, $_output['checkout_form'], $key,
                            common_post_text('cart_signature'), $_SESSION['order_token']);
                        unset($_SESSION['checkout_key']);
                        common_redirect(FILE_INDEX . '?modul=porucivanje&potvrda=' . $savedId);
                    } catch (mysqli_sql_exception $error) {
                        // SQL greške obrađuje spoljašnji catch, bez ispisa detalja baze kupcu.
                        throw $error;
                    } catch (RuntimeException $error) {
                        $_output['app_errors'][] = $error->getMessage();
                    }
                }
            }
        }
    }

    // Čitamo i posle neuspešne potvrde: pregled tada pokazuje aktuelno stanje.
    $_output['checkout_cart'] = order_cart($_db, $userId);
    $cartErrors = order_cart_errors($_output['checkout_cart']);
    $_output['checkout_blocked'] = (bool) $cartErrors;
    $_output['app_errors'] = array_unique(array_merge($_output['app_errors'], $cartErrors));
    $_output['cart_signature'] = order_cart_signature($_output['checkout_cart'], $_SESSION['order_token']);
} catch (mysqli_sql_exception $error) {
    // Greška baze ne prikazuje tehničke detalje niti potvrđuje neuspešnu kupovinu.
    $_output['checkout_blocked'] = true;
    $_output['app_errors'][] = 'Porudžbinu trenutno nije moguće obraditi. Pokušajte ponovo.';
    error_log('Poručivanje: ' . $error->getMessage());
}
