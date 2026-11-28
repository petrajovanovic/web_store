<?php

// One field definition is used for HTML form and check on the server.
// The data refer only to the delivery of this order; they do not change the user profile.
function order_fields()
{
    return [
        'first_name' => ['label' => 'First name', 'max' => 30, 'autocomplete' => 'given-name'],
        'last_name' => ['label' => 'Last name', 'max' => 50, 'autocomplete' => 'family-name'],
        'phone_number' => ['label' => 'Phone number', 'max' => 20, 'autocomplete' => 'tel', 'type' => 'tel'],
        'city_name' => ['label' => 'City or town', 'max' => 30, 'autocomplete' => 'address-level2'],
        'postal_code' => ['label' => 'Postal code', 'max' => 5, 'autocomplete' => 'postal-code'],
        'street_name' => ['label' => 'Street', 'max' => 70, 'autocomplete' => 'address-line1'],
        'street_number' => ['label' => 'Number', 'max' => 8, 'autocomplete' => 'off'],
        'note' => ['label' => 'Intercom, floor, and apartment', 'max' => 250, 'autocomplete' => 'address-line2', 'optional' => true],
    ];
}

function order_validate($form)
{
    $errors = [];
    foreach (order_fields() as $key => $settings) {
        $value = $form[$key] ?? '';
        if ((empty($settings['optional']) && $value === '')
            || mb_strlen($value, 'UTF-8') > $settings['max']) {
            $errors[] = $settings['label'] . ' — enter up to ' . $settings['max'] . ' characters.';
        }
    }
    if (!preg_match('/\A[0-9]{5}\z/', $form['postal_code'])) {
        $errors[] = 'The postal code must be five digits.';
    }
    $phone = preg_replace('/[\s()\-]/u', '', $form['phone_number']);
    if (!preg_match('/\A\+?[0-9]{6,15}\z/', $phone)) {
        $errors[] = 'Enter the correct phone number (6 to 15 digits, plus optional).';
    }
    if (($form['payment_method'] ?? '') !== 'cash_on_delivery') {
        $errors[] = 'Select cash on delivery.';
    }
    return $errors;
}

// Both the display and the confirmation read the same basket, chosen by the same rule as the basket module.
// On the confirmation of FOR UPDATE, the lines shall be locked until the transaction is completed:
// The other buyer cannot spend the same remaining pieces at the same time.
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

// The signature links the certificate to the prices and quantities that the customer has seen.
// If the basket or price changes in the other card, we're looking for a new pre-purchase review.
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
        return ['Your cart is empty. Add items before checking out.'];
    }
    $errors = [];
    foreach ($cart['items'] as $item) {
        if ((int) $item['is_active'] !== 1) {
            $errors[] = $item['name'] . ' is no longer available. Remove it from your cart.';
        } elseif ((int) $item['quantity'] < 1 || (int) $item['quantity'] > 10
            || (int) $item['quantity'] > (int) $item['in_stock']) {
            $errors[] = $item['name'] . ' (' . $item['size_name'] . ') — there is insufficient stock for this size. Update your cart.';
        }
    }
    return $errors;
}

// The price is stored as a DECIMAL string, without counting the money by decimal float numbers.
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

// Only this function writes the order. All changes belong to the same transaction.
// The exception cancels both the address and order and the lager, and the basket remains preserved.
function order_place($db, $userId, $form, $key, $signature, $token)
{
    $errors = order_validate($form);
    if ($errors) {
        throw new RuntimeException(implode(' ', $errors));
    }
    mysqli_begin_transaction($db);
    try {
        // The same lock uses adding/ modifying the basket of this user.
        $users = common_fetch_all($db, 'SELECT `id` FROM `user` WHERE `id` = ? FOR UPDATE', 'i', [$userId]);
        if (!$users) {
            throw new RuntimeException('The user account is no longer available. Please log in again.');
        }
        // Repeat click returns the already saved order, without downloading the lager again.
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
            throw new RuntimeException('The basket or prices have changed. Please check your new view and confirm the order again.');
        }
        if ($cart['total'] > 9999999999) {
            throw new RuntimeException('The total amount of the order exceeds the limit allowed. Reduce the amount.');
        }

        // We use the existing place again; a new place is added without doubling.
        common_execute($db,
            'INSERT INTO `city` (`name`, `postal_code`) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE `id` = LAST_INSERT_ID(`id`)',
            'ss', [$form['city_name'], $form['postal_code']]);
        $cityId = (int) mysqli_insert_id($db);
        // Special address line: Changing this delivery does not change the address from the profile.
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
            // The additional condition protects the lager and at the UPDATE level itself.
            $updated = common_execute($db,
                'UPDATE `item_size` SET `in_stock` = `in_stock` - ? WHERE `id` = ? AND `in_stock` >= ?',
                'iii', [(int) $item['quantity'], (int) $item['item_size_id'], (int) $item['quantity']]);
            if ($updated !== 1) {
                throw new RuntimeException('Stock has changed. Check your cart and try again.');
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
