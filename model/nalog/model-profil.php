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

// Ista definicija polja koristi se za proveru i prikaz forme.
$_output['profile_fields'] = [
    'first_name' => [
        'label' => 'Ime', 'type' => 'text', 'max' => 30, 'required' => true,
    ],
    'last_name' => [
        'label' => 'Prezime', 'type' => 'text', 'max' => 50, 'required' => true,
    ],
    'email' => [
        'label' => 'Email', 'type' => 'email', 'max' => 255, 'required' => true,
    ],
    'phone_number' => [
        'label' => 'Broj telefona', 'type' => 'tel', 'max' => 20, 'required' => false,
    ],
];

// Poruka se prikazuje jednom posle uspešnog čuvanja.
$_output['profile_message'] = $_SESSION['profile_message'] ?? '';
unset($_SESSION['profile_message']);

// Token proverava da je zahtev poslat iz korisnikove forme.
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
    $_output['app_errors'][] = 'Podatke trenutno nije moguće učitati.';
    return;
}

// Formu unapred popunjavamo trenutnim podacima.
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
    // Posebna forma i radnja: promena lozinke ne pokreće izmenu adrese ili profila.
    $_output['password_form_open'] = true;
    if (!hash_equals($_SESSION['password_token'], common_post_text('password_token'))) {
        $_output['app_errors'][] = 'Zahtev nije važeći. Osvežite profil i pokušajte ponovo.';
        return;
    }
    require_once DIR_CORE . 'functions_account.php';
    // Prihvatamo samo stringove i čuvamo tačan unos, uključujući razmake.
    $passwords = [];
    foreach (['current_password', 'new_password', 'new_password_confirm'] as $name) {
        $passwords[] = is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
    }
    try {
        $_output['app_errors'] = account_change_password($_db, $userId, ...$passwords);
        if (!$_output['app_errors']) {
            // Korisnik ostaje prijavljen, sa novim ID-em sesije i tokenom forme.
            session_regenerate_id(true);
            $_SESSION['password_token'] = bin2hex(random_bytes(32));
            $_SESSION['profile_message'] = 'Lozinka je uspešno promenjena.';
            common_redirect(FILE_INDEX . '?modul=profil');
        }
    } catch (mysqli_sql_exception $error) {
        $_output['app_errors'][] = 'Lozinka trenutno nije promenjena. Pokušajte ponovo.';
    }
    // Unete lozinke nikada ne prosleđujemo prikazu niti ih čuvamo u sesiji.
    return;
}
$isProfileSave = $action === 'save_profile';
// Prepoznajemo i ranije odvojene forme koje mogu biti otvorene u drugoj kartici.
$isAddressSave = in_array($action, ['add_address', 'save_address'], true)
    || ($isProfileSave && common_post_text('address_included') === '1');

if (!$isProfileSave && !$isAddressSave) {
    return;
}

// Zadržavamo unose u istoj formi i posle greške.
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
    $_output['app_errors'][] = 'Zahtev nije važeći. Osvežite profil.';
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
                $settings['label'] . ' — proverite unos. Najviše '
                . $settings['max'] . ' znakova.';
        }
    }

    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $_output['app_errors'][] = 'Unesite ispravnu email adresu.';
    }
}

$form = $_output['address_form'];
$manualCity = $_output['manual_city'];
$hasAddress = $form['street_name'] !== '' || $form['street_number'] !== ''
    || ($manualCity
        ? $form['new_city_name'] !== '' || $form['new_postal_code'] !== ''
        : $form['city_choice'] !== '');
$cityId = null;

// Adresa je opciona. Započeta adresa mora da bude potpuna.
if ($isAddressSave && $hasAddress) {
    foreach (['street_name' => 70, 'street_number' => 8] as $name => $max) {
        if ($form[$name] === '' || mb_strlen($form[$name], 'UTF-8') > $max) {
            $_output['app_errors'][] = $name === 'street_name'
                ? 'Unesite ulicu do 70 znakova.'
                : 'Unesite broj do 8 znakova.';
        }
    }

    if ($manualCity) {
        if ($form['new_city_name'] === ''
            || mb_strlen($form['new_city_name'], 'UTF-8') > 30) {
            $_output['app_errors'][] = 'Unesite naziv mesta do 30 znakova.';
        }

        if (!preg_match('/\A[0-9]{5}\z/', $form['new_postal_code'])) {
            $_output['app_errors'][] = 'Poštanski broj mora imati pet cifara.';
        }
    } else {
        // Proveravamo puni izbor i određujemo ID na serveru.
        $choice = mb_strtolower($form['city_choice'], 'UTF-8');

        foreach ($_output['cities'] as $city) {
            $label = $city['name'] . ' — ' . $city['postal_code'];
            if (mb_strtolower($label, 'UTF-8') === $choice) {
                $cityId = (int) $city['id'];
                break;
            }
        }

        if ($cityId === null) {
            $_output['app_errors'][] = 'Izaberite mesto iz ponuđene liste.';
        }
    }
}

if (!empty($_output['app_errors'])) {
    return;
}

try {
    mysqli_begin_transaction($_db);

    // Čitamo trenutno stanje i zaključavamo korisnika tokom čuvanja.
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

    // Ako se adresa nije promenila, koristimo postojeći zapis.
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

    // Podatke korisnika i adresu potvrđujemo jednom transakcijom.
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

    $_SESSION['profile_message'] = 'Podaci su sačuvani.';
    common_redirect(FILE_INDEX . '?modul=profil');
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    $_output['app_errors'][] = $error->getCode() === 1062
        ? 'Email ili broj telefona već koristi drugi nalog.'
        : 'Podaci trenutno nisu sačuvani. Pokušajte ponovo.';
}
