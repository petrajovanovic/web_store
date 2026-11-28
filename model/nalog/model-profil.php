<?php

if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

$userId = (int) $_SESSION['user_id'];

$_output['page_title'] = 'My profile';
$_output['template_name'] = DIR_VIEW . 'nalog/view-profil.php';
$_output['profile'] = null;
$_output['cities'] = [];
$_output['profile_form_open'] = false;
$_output['password_form_open'] = false;
$_output['manual_city'] = false;

// The same definition of the field is used for checking and displaying the form.
$_output['profile_fields'] = [
    'first_name' => [
        'label' => 'First name', 'type' => 'text', 'max' => 30, 'required' => true,
    ],
    'last_name' => [
        'label' => 'Last name', 'type' => 'text', 'max' => 50, 'required' => true,
    ],
    'email' => [
        'label' => 'Email', 'type' => 'email', 'max' => 255, 'required' => true,
    ],
    'phone_number' => [
        'label' => 'Phone number', 'type' => 'tel', 'max' => 20, 'required' => false,
    ],
];

// The message will be displayed once it is stored successfully.
$_output['profile_message'] = $_SESSION['profile_message'] ?? '';
unset($_SESSION['profile_message']);

// Token checks that the request was sent from the user's form.
$_SESSION['address_token'] ??= bin2hex(random_bytes(32));
$_SESSION['password_token'] ??= bin2hex(random_bytes(32));

$_output['profile_form'] = array_fill_keys(array_keys($_output['profile_fields']), '');
$_output['address_form'] = array_fill_keys([
    'street_name', 'street_number', 'city_choice', 'new_city_name', 'new_postal_code',
], '');

try {
    $rows = common_fetch_all(
        $_db,
        'SELECT u.`first_name`, u.`last_name`, u.`email`, u.`phone_number`,
                u.`adress_id`, a.`street_name`, a.`number`, a.`city_id`,
                c.`name` AS `city_name`, c.`postal_code`
         FROM `user` u
         LEFT JOIN `adress` a ON a.`id` = u.`adress_id`
         LEFT JOIN `city` c ON c.`id` = a.`city_id`
         WHERE u.`id` = ?',
        'i',
        [$userId]
    );

    if (empty($rows)) {
        unset($_SESSION['user_id']);
        common_redirect(FILE_INDEX . '?modul=login');
    }

    $profile = $rows[0];
    $_output['profile'] = $profile;

    $_output['cities'] = common_fetch_all(
        $_db,
        'SELECT `id`, `name`, `postal_code`
         FROM `city`
         ORDER BY `name`, `postal_code`'
    );
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Cannot load data at this time.';
    return;
}

// We're filling in the form in advance with current data.
foreach ($_output['profile_fields'] as $name => $settings) {
    $_output['profile_form'][$name] = $profile[$name] ?? '';
}

$_output['address_form'] = [
    'street_name' => $profile['street_name'] ?? '',
    'street_number' => $profile['number'] ?? '',
    'city_choice' => $profile['city_name'] !== null
        ? $profile['city_name'] . ' — ' . $profile['postal_code']
        : '',
    'new_city_name' => '',
    'new_postal_code' => '',
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

$action = common_post_text('action');
if ($action === 'change_password') {
    // Special form and action: changing the password does not change the address or profile.
    $_output['password_form_open'] = true;
    if (!hash_equals($_SESSION['password_token'], common_post_text('password_token'))) {
        $_output['app_errors'][] = 'The request is invalid. Please refresh the profile and try again.';
        return;
    }
    require_once DIR_CORE . 'functions_account.php';
    // We only accept strings and keep the exact entry, including the spacing.
    $passwords = [];
    foreach (['current_password', 'new_password', 'new_password_confirm'] as $name) {
        $passwords[] = is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
    }
    try {
        $_output['app_errors'] = account_change_password($_db, $userId, ...$passwords);
        if (!$_output['app_errors']) {
            // The user remains logged in, with the new session ID and form token.
            session_regenerate_id(true);
            $_SESSION['password_token'] = bin2hex(random_bytes(32));
            $_SESSION['profile_message'] = 'Password has been successfully changed.';
            common_redirect(FILE_INDEX . '?modul=profil');
        }
    } catch (mysqli_sql_exception $error) {
        $_output['app_errors'][] = 'The password has not been changed. Please try again.';
    }
    // Entered passwords are never forwarded to the display or stored in the session.
    return;
}
$isProfileSave = $action === 'save_profile';
// We recognize previously separate forms that can be opened in another card.
$isAddressSave = in_array($action, ['add_address', 'save_address'], true)
    || ($isProfileSave && common_post_text('address_included') === '1');

if (!$isProfileSave && !$isAddressSave) {
    return;
}

// We keep the entries in the same form and after the mistake.
foreach (['profile_form' => $isProfileSave, 'address_form' => $isAddressSave] as $formKey => $submitted) {
    if ($submitted) {
        foreach ($_output[$formKey] as $name => $value) {
            $_output[$formKey][$name] = common_post_text($name);
        }
    }
}

$_output['profile_form_open'] = true;
$_output['manual_city'] = $isAddressSave && common_post_text('other_city') === '1';

$token = common_post_text('address_token');

if (!hash_equals($_SESSION['address_token'], $token)) {
    $_output['app_errors'][] = 'Request not valid. Please refresh the profile.';
    return;
}

// Proveravamo osnovne podatke pre bilo kakvog upisa.
if ($isProfileSave) {
    $form = $_output['profile_form'];

    foreach ($_output['profile_fields'] as $name => $settings) {
        $value = $form[$name];

        if (($settings['required'] && $value === '')
            || mb_strlen($value, 'UTF-8') > $settings['max']) {
            $_output['app_errors'][] =
                $settings['label'] . ' Check the entry. '
                . $settings['max'] . ' characters.';
        }
    }

    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $_output['app_errors'][] = 'Please enter a valid email address.';
    }
}

$form = $_output['address_form'];
$manualCity = $_output['manual_city'];
$hasAddress = $form['street_name'] !== '' || $form['street_number'] !== ''
    || ($manualCity
        ? $form['new_city_name'] !== '' || $form['new_postal_code'] !== ''
        : $form['city_choice'] !== '');
$cityId = null;

// The address is optional. The starting address must be complete.
if ($isAddressSave && $hasAddress) {
    foreach (['street_name' => 70, 'street_number' => 8] as $name => $max) {
        if ($form[$name] === '' || mb_strlen($form[$name], 'UTF-8') > $max) {
            $_output['app_errors'][] = $name === 'street_name'
                ? 'Enter a street name with up to 70 characters.'
                : 'Enter the number to 8 characters.';
        }
    }

    if ($manualCity) {
        if ($form['new_city_name'] === ''
            || mb_strlen($form['new_city_name'], 'UTF-8') > 30) {
            $_output['app_errors'][] = 'Enter the place name up to 30 characters.';
        }

        if (!preg_match('/\A[0-9]{5}\z/', $form['new_postal_code'])) {
            $_output['app_errors'][] = 'The postal code must be five digits.';
        }
    } else {
        // We're checking full selection and determining ID on the server.
        $choice = mb_strtolower($form['city_choice'], 'UTF-8');

        foreach ($_output['cities'] as $city) {
            $label = $city['name'] . ' — ' . $city['postal_code'];
            if (mb_strtolower($label, 'UTF-8') === $choice) {
                $cityId = (int) $city['id'];
                break;
            }
        }

        if ($cityId === null) {
            $_output['app_errors'][] = 'Choose a place from the list offered.';
        }
    }
}

if (!empty($_output['app_errors'])) {
    return;
}

try {
    mysqli_begin_transaction($_db);

    // We read the current state and lock the user down during storage.
    $currentRows = common_fetch_all(
        $_db,
        'SELECT u.`first_name`, u.`last_name`, u.`email`, u.`phone_number`,
                u.`adress_id`, a.`street_name`, a.`number`, a.`city_id`
         FROM `user` u
         LEFT JOIN `adress` a ON a.`id` = u.`adress_id`
         WHERE u.`id` = ?
         FOR UPDATE',
        'i',
        [$userId]
    );

    if (empty($currentRows)) {
        mysqli_rollback($_db);
        unset($_SESSION['user_id']);
        common_redirect(FILE_INDEX . '?modul=login');
    }

    $current = $currentRows[0];

    if ($isAddressSave && $hasAddress && $manualCity) {
        common_execute(
            $_db,
            'INSERT INTO `city` (`name`, `postal_code`)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE `id` = LAST_INSERT_ID(`id`)',
            'ss',
            [$form['new_city_name'], $form['new_postal_code']]
        );

        $cityId = (int) mysqli_insert_id($_db);
    }

    $addressId = $current['adress_id'];

    // If the address hasn't changed, we're using an existing record.
    $sameAddress = $addressId !== null
        && $current['street_name'] === $form['street_name']
        && $current['number'] === $form['street_number']
        && (int) $current['city_id'] === $cityId;

    if ($isAddressSave && !$hasAddress) {
        $addressId = null;
    } elseif ($isAddressSave && !$sameAddress) {
        common_execute(
            $_db,
            'INSERT INTO `adress` (`street_name`, `number`, `city_id`)
             VALUES (?, ?, ?)',
            'ssi',
            [$form['street_name'], $form['street_number'], $cityId]
        );

        $addressId = (int) mysqli_insert_id($_db);
    }

    $details = $isProfileSave ? $_output['profile_form'] : $current;
    $phone = $details['phone_number'] === '' ? null : $details['phone_number'];

    // We confirm the user's data and address with one transaction.
    common_execute(
        $_db,
        'UPDATE `user`
         SET `first_name` = ?, `last_name` = ?, `email` = ?,
             `phone_number` = ?, `adress_id` = ?
         WHERE `id` = ?',
        'ssssii',
        [$details['first_name'], $details['last_name'], $details['email'], $phone, $addressId, $userId]
    );

    mysqli_commit($_db);

    $_SESSION['profile_message'] = 'Data\'s been saved.';
    common_redirect(FILE_INDEX . '?modul=profil');
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    $_output['app_errors'][] = $error->getCode() === 1062
        ? 'Another account already uses this email or phone number.'
        : 'The data has not been saved at the moment. Please try again.';
}
