<?php
// Admin - kategorije i boje (?modul=admin-kategorije).
// These are the filters in the store (page "All clothes"): anything the admin adds or deletes here,
// You can see all the visitors to the site immediately, because the store of category and color reads from the base.
//
// Ista stranica prima i forme (POST) - polje "akcija" kaze sta se radi:
//   add-category, delete-category, add-color, paint-mark
//
// Delete rule: the category or colour used by at least one product (and hidden) is NOT deleted,
// because the product would have lost its category/color (it does not allow a foreign key in the base).

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin.php');

$_output['page_title'] = 'Categories and colors - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-kategorije.php';
$_output['admin_page'] = 'kategorije';

$pageUrl = FILE_INDEX . '?modul=admin-kategorije';
$nameMaxLength = 20; // columns category.name and color are VARCHAR(20)

// Categories led by links in the main menu, on the starting page and in the footer
// (page-nav.php, view-home.php, page-footer.php) We don't allow them to be deleted, because these links would stop working.
$menuCategorySlugs = ['skirts-and-dresses', 'shirts-and-blouses', 'trousers', 'accessories'];
$_output['menu_category_slugs'] = $menuCategorySlugs;

// Forming token (the same as on other admin pages)
$_SESSION['admin_token'] ??= bin2hex(random_bytes(32));

// blank forms and errors (only fill in if the addition does not pass the check)
$_output['category_form'] = ['name' => ''];
$_output['category_error'] = '';
$_output['color_form'] = ['name' => '', 'hex' => '#c8a27a'];
$_output['color_error'] = '';
$_output['categories'] = [];
$_output['colors'] = [];


// He's got the name: erases the spaces from the edges and multiple spaces turns into one.
function admin_clean_name($text)
{
    return preg_replace('/\s+/u', ' ', trim($text));
}

// Checks the category or colour name. Returns the error text or '' if everything is ok.
// $existingSlugs - servants of existing names (e.g. "skull-i-buzzles"), that the same name does not exist twice,
// not when it differs only in capital letters or in square brackets (beige = without).
function admin_check_filter_name($name, $maxLength, $existingSlugs, $what)
{
    $length = mb_strlen($name, 'UTF-8');

    if ($length < 2 || $length > $maxLength) {
        return "Naziv mora imati od 2 do {$maxLength} characters.";
    }

    // Any letter (i.e., c., s., d.) is allowed.
    if (!preg_match('/^\p{L}[\p{L} \-]*$/u', $name)) {
        return 'The name can only contain letters, spaces and lines.';
    }

    if (in_array(common_slug($name), $existingSlugs, true)) {
        return ucfirst($what) . ' With this name already exists.';
    }

    return '';
}


// ============ 1. FORME (POST) ============
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Token - the requirement must come from our form
    if (!admin_check_token()) {
        $_SESSION['admin_flash'] = admin_flash_error('This request is invalid. Refresh the page and try again.');
        common_redirect($pageUrl);
    }

    $action = common_post_text('akcija');

    try {
        // ---- DODAVANJE KATEGORIJE ----
        if ($action === 'dodaj-kategoriju') {
            $name = admin_clean_name(common_post_text('name'));
            // First letter big, as in existing categories ("Sofes and dresses")
            $name = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($name, 1, null, 'UTF-8');

            $existing = common_fetch_all($_db, 'SELECT `name` FROM `category`');
            $error = admin_check_filter_name($name, $nameMaxLength, array_map(fn($row) => common_slug($row['name']), $existing), 'kategorija');

            if ($error === '') {
                common_execute($_db, 'INSERT INTO `category` (`name`) VALUES (?)', 's', [$name]);
                $_SESSION['admin_flash'] = [
                    'title' => 'Category added',
                    'text' => '„' . $name . '“ is already seen in the shop filter and can be selected when adding products.',
                ];
                common_redirect($pageUrl);
            }

            // error - we stay on the page, with the text in the box
            $_output['category_form']['name'] = $name;
            $_output['category_error'] = $error;
        }

        // ---- DODAVANJE BOJE ----
        elseif ($action === 'dodaj-boju') {
            // they are kept in small letters, as existing ("beige", "light blue")
            $name = mb_strtolower(admin_clean_name(common_post_text('name')), 'UTF-8');
            $hex = strtolower(common_post_text('hex'));

            $existing = common_fetch_all($_db, 'SELECT `color` FROM `color`');
            $error = admin_check_filter_name($name, $nameMaxLength, array_map(fn($row) => common_slug($row['color']), $existing), 'boja');

            // colour code from < input type="color"> is always #rggbb
            if ($error === '' && !preg_match('/^#[0-9a-f]{6}$/', $hex)) {
                $error = 'Select the color of the circles.';
            }

            if ($error === '') {
                common_execute($_db, 'INSERT INTO `color` (`color`, `hex`) VALUES (?, ?)', 'ss', [$name, $hex]);
                $_SESSION['admin_flash'] = [
                    'title' => 'Colour added',
                    'text' => '„' . mb_convert_case($name, MB_CASE_TITLE, 'UTF-8') . '“ can be selected from the product. In the shop filter it appears as soon as it receives at least one product.',
                ];
                common_redirect($pageUrl);
            }

            $_output['color_form'] = ['name' => $name, 'hex' => preg_match('/^#[0-9a-f]{6}$/', $hex) ? $hex : '#c8a27a'];
            $_output['color_error'] = $error;
        }

        // ----EXCLAIMS CATEGORIES OR COLORS----
        elseif ($action === 'obrisi-kategoriju' || $action === 'obrisi-boju') {
            $isCategory = $action === 'obrisi-kategoriju';
            // table names and columns are written here, they don't come from form
            $table = $isCategory ? '`category`' : '`color`';
            $nameColumn = $isCategory ? '`name`' : '`color`';
            $itemColumn = $isCategory ? '`category_id`' : '`color_id`';
            $what = $isCategory ? 'Category' : 'Color';

            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!is_int($id)) {
                $_SESSION['admin_flash'] = admin_flash_error('Invalid request.');
                common_redirect($pageUrl);
            }

            mysqli_begin_transaction($_db);

            // FOR UPDATE zakljucava red dok ne zavrsimo, da ga niko ne promeni u medjuvremenu
            $rows = common_fetch_all($_db, "SELECT {$nameColumn} AS `name` FROM {$table} WHERE `id` = ? FOR UPDATE", 'i', [$id]);
            if (empty($rows)) {
                mysqli_rollback($_db);
                $_SESSION['admin_flash'] = admin_flash_error($what . ' does not exist or has already been deleted.');
                common_redirect($pageUrl);
            }
            // the colors are in the base in small letters - in messages we write them in capital letters ("Maslinasta")
            $name = $isCategory ? $rows[0]['name'] : mb_convert_case($rows[0]['name'], MB_CASE_TITLE, 'UTF-8');

            // The category from the main menu of the site is not deleted
            if ($isCategory && in_array(common_slug($name), $menuCategorySlugs, true)) {
                mysqli_rollback($_db);
                $_SESSION['admin_flash'] = admin_flash_error('„' . $name . '“ is in the main menu of the site, so it cannot be deleted.');
                common_redirect($pageUrl);
            }

            // how many products (and hidden) are used
            $itemCount = (int) common_fetch_all($_db, "SELECT COUNT(*) AS `total` FROM `item` WHERE {$itemColumn} = ?", 'i', [$id])[0]['total'];
            if ($itemCount > 0) {
                mysqli_rollback($_db);
                $_SESSION['admin_flash'] = admin_flash_error(
                    '„' . $name . '“ has a product (' . $itemCount . '), so it can\'t be erased. '
                    . 'First, transfer these products to another ' . ($isCategory ? 'category' : 'color') . ' or delete them.'
                );
                common_redirect($pageUrl);
            }

            common_execute($_db, "DELETE FROM {$table} WHERE `id` = ?", 'i', [$id]);
            mysqli_commit($_db);

            $_SESSION['admin_flash'] = [
                'title' => $what . ' deleted',
                'text' => '„' . $name . '“ is removed from the base and no longer shown in the store.',
            ];
            common_redirect($pageUrl);
        }

        // unknown action - we're just going back to the page
        else {
            common_redirect($pageUrl);
        }
    } catch (mysqli_sql_exception $error) {
        // cancel the initial transaction (if it's not there, this does nothing)
        mysqli_rollback($_db);

        // 1062 = the same name is just added (e.g. from the second tab) - UNIQUE key in the base
        $text = $error->getCode() === 1062
            ? 'That name already exists.'
            : 'The change could not be saved at the moment. Try again.';
        $_SESSION['admin_flash'] = admin_flash_error($text);
        common_redirect($pageUrl);
    }
}


// ============= 2. PREFERENCE =======================================================
try {
    // Categories: total products (and hidden) and how many are visible in the store
    $_output['categories'] = common_fetch_all(
        $_db,
        'SELECT c.`id`, c.`name`,
                COUNT(i.`id`) AS `item_count`,
                COALESCE(SUM(i.`is_active` = 1), 0) AS `active_count`
         FROM `category` c
         LEFT JOIN `item` i ON i.`category_id` = c.`id`
         GROUP BY c.`id`, c.`name`
         ORDER BY c.`name`'
    );

    $_output['colors'] = common_fetch_all(
        $_db,
        'SELECT co.`id`, co.`color` AS `name`, co.`hex`,
                COUNT(i.`id`) AS `item_count`,
                COALESCE(SUM(i.`is_active` = 1), 0) AS `active_count`
         FROM `color` co
         LEFT JOIN `item` i ON i.`color_id` = co.`id`
         GROUP BY co.`id`, co.`color`, co.`hex`
         ORDER BY co.`color`'
    );
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Categories and colors are not currently available.';
}

// post-add or delete messages (page window)
$_output['flash'] = admin_take_flash();