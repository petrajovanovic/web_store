<?php
// Functions for admin pages with products (addition and modification).
// Not every website, but only models that need:
//     require_once(DIR_CORE . 'functions_admin.php');

// Checks the flow from the form (protection from false requirements from other sites - CSRF).
// The necks are true if the flow of the form matches the flow of the session.
function admin_check_token()
{
    $sessionToken = $_SESSION['admin_token'] ?? '';
    $formToken = common_post_text('admin_token');

    // hash_equals compares two text at always the same speed, so the attacker can't guess the token by the sign
    return $sessionToken !== '' && hash_equals($sessionToken, $formToken);
}

// Read the form fields for the product from $_POST.
// Restores a string of the same format as $_output['form'], so that the view can return entered values to the fields.
// $sizes are the size of the base -- we're only reading the state for them, and everything else that gets to $_POST['stock'] we're ignoring.
function admin_read_product_form($sizes)
{
    $postedStock = $_POST['stock'] ?? [];
    $stock = [];

    foreach ($sizes as $size) {
        $sizeId = (int) $size['id'];
        $value = is_array($postedStock) ? ($postedStock[$sizeId] ?? '') : '';
        $stock[$sizeId] = is_string($value) ? trim($value) : '';
    }

    return [
        'name' => common_post_text('name'),
        'description' => common_post_text('description'),
        'price' => common_post_text('price'),
        'category_id' => common_post_text('category_id'),
        'color_id' => common_post_text('color_id'),
        'stock' => $stock,
    ];
}

// He's checking the product data.
// Bringing back a string of errors - an empty string means everything is right.
// $categories and $colors are lists from the base: we only accept IDs that really exist.
function admin_validate_product($form, $categories, $colors)
{
    $errors = [];

    // name: column name is varchar(30)
    $nameLength = mb_strlen($form['name'], 'UTF-8');
    if ($nameLength < 2 || $nameLength > 30) {
        $errors[] = 'The name must have 2 to 30 characters.';
    }

    // opis
    $descriptionLength = mb_strlen($form['description'], 'UTF-8');
    if ($descriptionLength < 10 || $descriptionLength > 2000) {
        $errors[] = 'The description must have 10 to 2000 characters.';
    }

    // price: whole number or 2 decimals, and we accept the comma (7200,50)
    $price = str_replace(',', '.', $form['price']);
    if (!preg_match('/\A[0-9]{1,6}(\.[0-9]{1,2})?\z/', $price) || (float) $price <= 0) {
        $errors[] = 'Enter a price higher than 0, max. 999,999.99 RSD.';
    }

    // category and colour: ID must exist in the base (white list)
    $categoryIds = array_map('intval', array_column($categories, 'id'));
    if (!in_array(filter_var($form['category_id'], FILTER_VALIDATE_INT), $categoryIds, true)) {
        $errors[] = 'Choose a category.';
    }

    $colorIds = array_map('intval', array_column($colors, 'id'));
    if (!in_array(filter_var($form['color_id'], FILTER_VALIDATE_INT), $colorIds, true)) {
        $errors[] = 'Choose a color.';
    }

    // State: for each size integer from 0 to 999
    foreach ($form['stock'] as $value) {
        $stock = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);
        if ($stock === false) {
            $errors[] = 'The stock for each size must be a whole number from 0 to 999.';
            break; // one message is sufficient for all fields
        }
    }

    return $errors;
}

// Proverava otpremljenu sliku ($_FILES['photo']).
// Returns the error text, or an empty text if the image is correct.
function admin_validate_image($file, $maxBytes, $allowedTypes)
{
    // field not sent or someone planted a string of files
    if (!is_array($file) || !isset($file['error']) || !is_int($file['error'])) {
        return 'Select the image of the product.';
    }

    // PHP reports for each file on upload
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return 'Select the image of the product.';
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'It\'s too big.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Image not uploaded. Try again.';
    }

    // our limit (less than in PHP settings)
    if ($file['size'] > $maxBytes) {
        return 'Image is bigger than ' . round($maxBytes / 1024 / 1024) . ' MB.';
    }

    // The file must really come from the form (protection from planting the path to another file)
    if (!is_uploaded_file($file['tmp_name'])) {
        return 'The image did not upload correctly.';
    }

    // We don't believe the name of the file or the guy who sends the browser -- we read the contents of the file ourselves.
    // getimagesize returns false if the file is not an image (@prevents a warning for such files).
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !in_array($info['mime'], $allowedTypes, true)) {
        return 'The file must be an image in JPG, PNG or WEBP format.';
    }

    return '';
}

// Cuva otpremljenu sliku u folder public/images/products/ pod novim, nasumicnim imenom.
// It's only called after the admin_validate_image, when we know the file is the correct image.
// Returns a new file name (e.g. "Lena-Khalina-3f9a1c2b.webp") or an empty text if the save failed.
function admin_save_image($file, $productName)
{
    // The extension is determined according to the correct image type, not the name sent by the user
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !isset($extensions[$info['mime']])) {
        return '';
    }

    // name: part of product name + 8 random characters, never match two images
    $base = substr(common_slug($productName), 0, 40);
    if ($base === '') {
        $base = 'proizvod';
    }
    $fileName = $base . '-' . bin2hex(random_bytes(4)) . '.' . $extensions[$info['mime']];

    // Image folder must exist and may be written in it
    $folder = DIR_ROOT . DIR_PUBLIC_PRODUCTS;
    if (!is_dir($folder) || !is_writable($folder)) {
        return '';
    }

    // move_uploaded_file moves file from temporary folder of PHP to us folder
    if (!move_uploaded_file($file['tmp_name'], $folder . $fileName)) {
        return '';
    }

    return $fileName;
}


// ---------------------------------------------------------------------
// Common for the addition and modification of products (cell 8)
// ---------------------------------------------------------------------

// Empty form for product - same form of use and view.
function admin_empty_product_form()
{
    return [
        'name' => '',
        'description' => '',
        'price' => '',
        'category_id' => '',
        'color_id' => '',
        'stock' => [],   // state by size: [id size => number of pieces]
    ];
}

// Prepares all form for the product: token, image limits,
// categories, colors and sizes from the base, empty form and message of success (if any).
// He's returning false information if the database data couldn't be read.
function admin_prepare_product_form($db, &$output)
{
    // Token protects the form of admin panel from false requests from other sites (CSRF).
    $_SESSION['admin_token'] ??= bin2hex(random_bytes(32));

    // image limits - use both the view (text below the field) and check
    $output['image_max_mb'] = 2;
    $output['image_types'] = ['image/jpeg', 'image/png', 'image/webp'];

    $output['categories'] = [];
    $output['colors'] = [];
    $output['sizes'] = [];
    $output['form'] = admin_empty_product_form();

    // The success message arrives through the session, after the redirection.
    $output['flash'] = admin_take_flash();

    try {
        $output['categories'] = common_fetch_all($db, 'SELECT `id`, `name` FROM `category` ORDER BY `name`');
        $output['colors'] = common_fetch_all($db, 'SELECT `id`, `color` FROM `color` ORDER BY `color`');
        $output['sizes'] = common_fetch_all($db, 'SELECT `id`, `name` FROM `size` ORDER BY `order`');
    } catch (mysqli_sql_exception $error) {
        $output['app_errors'][] = 'No form data available at the moment.';
        return false;
    }

    return true;
}

// Did the admin choose the image? When changing the image, the image is optional.
function admin_image_was_sent($file)
{
    return is_array($file) && isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE;
}

// Processing sent form for product: token, reading fields and all checks.
// $imageRequired: true when adding (image is required), false when editing (image is optional).
// Restore true if all is correct; otherwise there are errors in $output[app_errors'].
function admin_handle_product_post(&$output, $imageRequired)
{
    $output['form_sent'] = true;

    // If more information is sent than PHP allows (post_max_size in php.ini),
    // PHP isprazni i $_POST i $_FILES - tada ne mozemo ni da procitamo token.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $output['app_errors'][] = 'The data sent is too large. Please select a smaller picture.';
        return false;
    }

    // 1st token - the requirement must come from our form
    if (!admin_check_token()) {
        $output['app_errors'][] = 'This request is invalid. Refresh the page and try again.';
        return false;
    }

    // 2. We read the fields and return them in form (that the admin does not knock again if there are errors)
    $output['form'] = admin_read_product_form($output['sizes']);

    // 3. provera polja
    $errors = admin_validate_product($output['form'], $output['categories'], $output['colors']);

    // 4. image check - change only if new one is selected
    $file = $_FILES['photo'] ?? null;
    if ($imageRequired || admin_image_was_sent($file)) {
        $imageError = admin_validate_image($file, $output['image_max_mb'] * 1024 * 1024, $output['image_types']);
        if ($imageError !== '') {
            $errors[] = $imageError;
        }
    }

    $output['app_errors'] = array_merge($output['app_errors'], $errors);
    return empty($output['app_errors']);
}

// Price from base to form for field: 7200.00 -> 7200, and 7200.50 remains 7200.50
function admin_price_for_form($price)
{
    $price = number_format((float) $price, 2, '.', '');
    return str_ends_with($price, '.00') ? substr($price, 0, -3) : $price;
}

// They remove the old image from the disk after the replacement, but only if:
//  - is shipped through the admin panel (name is 8 random characters, e.g. "dress-3f9a1c2b.jpg") -
//    originalne slike projekta (npr. "dress1.webp") delimo preko Git-a i koristi ih i druga baza,
//    pa ih nikad ne brisemo automatski
//  - is no longer used by any product or saved item
function admin_delete_photo_if_unused($db, $photo)
{
    // protection: only file name is allowed, no path (e.g. "./index.php")
    if ($photo === '' || basename($photo) !== $photo) {
        return;
    }

    // only images created by the admin_save_image
    if (!preg_match('/-[0-9a-f]{8}\.(jpg|png|webp)\z/', $photo)) {
        return;
    }

    // Orders keep the picture from the moment you buy and after the product change.
    $rows = common_fetch_all($db,
        'SELECT (SELECT COUNT(*) FROM `item` WHERE `photo` = ?)
              + (SELECT COUNT(*) FROM `order_item` WHERE `photo` = ?) AS `total`',
        'ss', [$photo, $photo]);
    if ((int) $rows[0]['total'] === 0) {
        @unlink(DIR_ROOT . DIR_PUBLIC_PRODUCTS . $photo);
    }
}


// ---------------------------------------------------------------------
// Poruke u prozoru (celina 9)
// ---------------------------------------------------------------------

// The error message for the window (flash). The success message is a simple string ['title'=> ..., 'text'=> ...].
function admin_flash_error($text)
{
    return ['type' => 'error', 'title' => 'Operation failed', 'text' => $text];
}

// Reads the message from the session and deletes it immediately, to show only once.
function admin_take_flash()
{
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return is_array($flash) ? $flash : null;
}

// Recalculates the price of each basket in which this product is (cart.price).
// It is called upon when the admin hides, returns or changes the price of the product, as the amount of those baskets is then changed.
// common_cart_recalculate is in core/functions_common.php (use it and basket).
function admin_recalculate_carts_with_item($db, $itemId)
{
    $carts = common_fetch_all(
        $db,
        'SELECT DISTINCT ci.`cart_id`
         FROM `cart_has_items` ci
         JOIN `item_size` s ON s.`id` = ci.`item_size_id`
         WHERE s.`item_id` = ?',
        'i',
        [$itemId]
    );

    foreach ($carts as $cart) {
        common_cart_recalculate($db, (int) $cart['cart_id']);
    }
}
