<?php

// Jedna definicija polja koristi se za HTML formu i proveru na serveru.
// Podaci se odnose samo na dostavu ove porudžbine; ne menjaju korisnički profil.
function order_fields()
{
    return [
        'first_name' => ['label' => 'Ime', 'max' => 30, 'autocomplete' => 'given-name'],
        'last_name' => ['label' => 'Prezime', 'max' => 50, 'autocomplete' => 'family-name'],
        'phone_number' => ['label' => 'Broj telefona', 'max' => 20, 'autocomplete' => 'tel', 'type' => 'tel'],
        'city_name' => ['label' => 'Grad / mesto', 'max' => 30, 'autocomplete' => 'address-level2'],
        'postal_code' => ['label' => 'Poštanski broj', 'max' => 5, 'autocomplete' => 'postal-code'],
        'street_name' => ['label' => 'Ulica', 'max' => 70, 'autocomplete' => 'address-line1'],
        'street_number' => ['label' => 'Broj', 'max' => 8, 'autocomplete' => 'off'],
        'note' => ['label' => 'Interfon, sprat i broj stana', 'max' => 250, 'autocomplete' => 'address-line2', 'optional' => true],
    ];
}

function order_validate($form)
{
    $errors = [];
    foreach (order_fields() as $key => $settings) {
        $value = $form[$key] ?? '';
        if ((empty($settings['optional']) && $value === '')
            || mb_strlen($value, 'UTF-8') > $settings['max']) {
            $errors[] = $settings['label'] . ' — unesite podatak do ' . $settings['max'] . ' znakova.';
        }
    }
    if (!preg_match('/\A[0-9]{5}\z/', $form['postal_code'])) {
        $errors[] = 'Poštanski broj mora imati pet cifara.';
    }
    $phone = preg_replace('/[\s()\-]/u', '', $form['phone_number']);
    if (!preg_match('/\A\+?[0-9]{6,15}\z/', $phone)) {
        $errors[] = 'Unesite ispravan broj telefona (6 do 15 cifara, uz opcioni +).';
    }
    if (($form['payment_method'] ?? '') !== 'cash_on_delivery') {
        $errors[] = 'Izaberite plaćanje pouzećem u gotovini.';
    }
    return $errors;
}

// I prikaz i potvrda čitaju istu korpu, izabranu istim pravilom kao modul korpa.
// Pri potvrdi FOR UPDATE zaključava redove do završetka transakcije:
// drugi kupac ne može istovremeno da potroši iste preostale komade.
function order_cart($db, $userId, $lock = false)
{
    $carts = common_fetch_all($db,
        'SELECT `id` FROM `cart` WHERE `user_id` = ? ORDER BY `id` LIMIT 1', 'i', [$userId]);
    if (!$carts) {
        return ['id' => null, 'items' => [], 'total' => 0];
    }
    $items = common_fetch_all($db,
        'SELECT ci.`id`, ci.`item_size_id`, ci.`quantity`, v.`in_stock`,
                i.`id` AS `item_id`, i.`name`, i.`photo`, i.`is_active`,
                CAST(i.`price` * 100 AS UNSIGNED) AS `unit_cents`,
                s.`name` AS `size_name`, co.`color` AS `color_name`
         FROM `cart_has_items` ci
         JOIN `item_size` v ON v.`id` = ci.`item_size_id`
         JOIN `item` i ON i.`id` = v.`item_id`
         JOIN `size` s ON s.`id` = v.`size_id`
         JOIN `color` co ON co.`id` = i.`color_id`
         WHERE ci.`cart_id` = ? ORDER BY v.`id`' . ($lock ? ' FOR UPDATE' : ''),
        'i', [(int) $carts[0]['id']]);
    $total = 0;
    foreach ($items as $item) {
        $total += (int) $item['quantity'] * (int) $item['unit_cents'];
    }
    return ['id' => (int) $carts[0]['id'], 'items' => $items, 'total' => $total];
}

// Potpis povezuje potvrdu sa cenama i količinama koje je kupac video.
// Ako se korpa ili cena promene u drugoj kartici, tražimo novi pregled pre kupovine.
function order_cart_signature($cart, $token)
{
    $snapshot = [$cart['id']];
    foreach ($cart['items'] as $item) {
        $snapshot[] = [$item['item_size_id'], $item['quantity'], $item['unit_cents']];
    }
    return hash_hmac('sha256', json_encode($snapshot), $token);
}

function order_cart_errors($cart)
{
    if (!$cart['items']) {
        return ['Korpa je prazna. Dodajte proizvode pre poručivanja.'];
    }
    $errors = [];
    foreach ($cart['items'] as $item) {
        if ((int) $item['is_active'] !== 1) {
            $errors[] = $item['name'] . ' više nije dostupan. Uklonite ga iz korpe.';
        } elseif ((int) $item['quantity'] < 1 || (int) $item['quantity'] > 10
            || (int) $item['quantity'] > (int) $item['in_stock']) {
            $errors[] = $item['name'] . ' (' . $item['size_name'] . ') — nema tražene količine na lageru. Izmenite korpu.';
        }
    }
    return $errors;
}

// Cena se čuva kao DECIMAL string, bez računanja novca decimalnim float brojevima.
function order_decimal($cents)
{
    return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
}

function order_existing($db, $userId, $key)
{
    $rows = common_fetch_all($db,
        'SELECT `id` FROM `orders` WHERE `user_id` = ? AND `checkout_key` = ?', 'is', [$userId, $key]);
    return $rows ? (int) $rows[0]['id'] : null;
}

// Jedino ova funkcija upisuje porudžbinu. Sve promene pripadaju istoj transakciji.
// Izuzetak poništava i adresu i porudžbinu i lager, a korpa ostaje sačuvana.
function order_place($db, $userId, $form, $key, $signature, $token)
{
    $errors = order_validate($form);
    if ($errors) {
        throw new RuntimeException(implode(' ', $errors));
    }
    mysqli_begin_transaction($db);
    try {
        // Isto zaključavanje koristi dodavanje/izmena korpe ovog korisnika.
        $users = common_fetch_all($db, 'SELECT `id` FROM `user` WHERE `id` = ? FOR UPDATE', 'i', [$userId]);
        if (!$users) {
            throw new RuntimeException('Korisnički nalog više nije dostupan. Prijavite se ponovo.');
        }
        // Ponovljeni klik vraća već sačuvanu porudžbinu, bez novog skidanja lagera.
        $existing = order_existing($db, $userId, $key);
        if ($existing !== null) {
            mysqli_commit($db);
            return $existing;
        }
        $cart = order_cart($db, $userId, true);
        $errors = order_cart_errors($cart);
        if ($errors) {
            throw new RuntimeException(implode(' ', $errors));
        }
        if (!hash_equals(order_cart_signature($cart, $token), $signature)) {
            throw new RuntimeException('Korpa ili cene su promenjene. Proverite novi pregled i ponovo potvrdite porudžbinu.');
        }
        if ($cart['total'] > 9999999999) {
            throw new RuntimeException('Ukupan iznos porudžbine prelazi dozvoljeno ograničenje. Smanjite količinu.');
        }

        // Postojeće mesto koristimo ponovo; novo mesto se dodaje bez dupliranja.
        common_execute($db,
            'INSERT INTO `city` (`name`, `postal_code`) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE `id` = LAST_INSERT_ID(`id`)',
            'ss', [$form['city_name'], $form['postal_code']]);
        $cityId = (int) mysqli_insert_id($db);
        // Poseban red adrese: promena ove dostave ne menja adresu sa profila.
        common_execute($db, 'INSERT INTO `adress` (`street_name`, `number`, `city_id`) VALUES (?, ?, ?)',
            'ssi', [$form['street_name'], $form['street_number'], $cityId]);
        $addressId = (int) mysqli_insert_id($db);
        common_execute($db,
            'INSERT INTO `orders`
             (`user_id`, `date`, `price`, `name_surname`, `adress_id`, `phone_number`, `note`,
              `first_name`, `last_name`, `city_name`, `postal_code`, `street_name`, `street_number`,
              `payment_method`, `status`, `checkout_key`)
             VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'ississsssssssss',
            [$userId, order_decimal($cart['total']), $form['first_name'] . ' ' . $form['last_name'],
             $addressId, $form['phone_number'], $form['note'], $form['first_name'], $form['last_name'],
             $form['city_name'], $form['postal_code'], $form['street_name'], $form['street_number'],
             'cash_on_delivery', 'received', $key]);
        $orderId = (int) mysqli_insert_id($db);
        foreach ($cart['items'] as $item) {
            common_execute($db,
                'INSERT INTO `order_item`
                 (`order_id`, `item_size_id`, `quantity`, `unit_price`, `product_name`, `size_name`, `color_name`, `photo`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)', 'iiisssss',
                [$orderId, (int) $item['item_size_id'], (int) $item['quantity'],
                 order_decimal((int) $item['unit_cents']), $item['name'], $item['size_name'], $item['color_name'], $item['photo']]);
            // Dodatni uslov štiti lager i na nivou samog UPDATE upita.
            $updated = common_execute($db,
                'UPDATE `item_size` SET `in_stock` = `in_stock` - ? WHERE `id` = ? AND `in_stock` >= ?',
                'iii', [(int) $item['quantity'], (int) $item['item_size_id'], (int) $item['quantity']]);
            if ($updated !== 1) {
                throw new RuntimeException('Stanje na lageru je promenjeno. Proverite korpu i pokušajte ponovo.');
            }
        }
        common_execute($db, 'DELETE FROM `cart_has_items` WHERE `cart_id` = ?', 'i', [$cart['id']]);
        common_execute($db, 'UPDATE `cart` SET `price` = 0 WHERE `id` = ?', 'i', [$cart['id']]);
        mysqli_commit($db);
        return $orderId;
    } catch (Throwable $error) {
        mysqli_rollback($db);
        throw $error;
    }
}
