<?php
// Admin - add new product (?module=admin-product-add).
// Preparation of the form and verifications are common with the change of product (core/functions_admin.php).
 
// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}
 
// product form functions - only admin pages use them
require_once(DIR_CORE . 'functions_admin.php');
 
$_output['page_title'] = 'New product - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-proizvod-dodaj.php';
$_output['admin_page'] = 'proizvodi';   // in the sidebar, the link "Products" remains marked
 
// 1st course, categories, colors, sizes, empty form and message of success
if (!admin_prepare_product_form($_db, $_output)) {
    return;
}
 
// 2. form has not yet been sent - we are only showing it
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}
 
// 3rd token and all checks (picture required when adding)
if (!admin_handle_product_post($_output, true)) {
    return; // view shows errors and form remains filled
}
 
$form = $_output['form'];
 
// 4. slika ide u public/images/products/ pod novim, nasumicnim imenom
$photo = admin_save_image($_FILES['photo'], $form['name']);
if ($photo === '') {
    $_output['app_errors'][] = 'Image cannot be saved at the moment. Try again.';
    return;
}
 
// 5. entry into the base - product and all sizes together, in one transaction
try {
    mysqli_begin_transaction($_db);
 
    // red u tabeli item
    // date_created = today's date, gender = 'female' because it's a women's store
    common_execute(
        $_db,
        "INSERT INTO `item` (`name`, `description`, `price`, `gender`, `date_created`, `photo`, `category_id`, `color_id`)
         VALUES (?, ?, ?, 'female', CURDATE(), ?, ?, ?)",
        'ssdsii',
        [
            $form['name'],
            $form['description'],
            (float) str_replace(',', '.', $form['price']),
            $photo,
            (int) $form['category_id'],
            (int) $form['color_id'],
        ]
    );
 
    // The ID that the base just gave to the new product
    $itemId = (int) mysqli_insert_id($_db);
 
    // one row at a_size for each size (and for those with 0 pieces - display as sold out)
    foreach ($form['stock'] as $sizeId => $stock) {
        common_execute(
            $_db,
            'INSERT INTO `item_size` (`item_id`, `size_id`, `in_stock`) VALUES (?, ?, ?)',
            'iii',
            [$itemId, (int) $sizeId, (int) $stock]
        );
    }
 
    mysqli_commit($_db);
} catch (mysqli_sql_exception $error) {
    // Something didn't work - we cancel all the entries and delete the saved image
    mysqli_rollback($_db);
    @unlink(DIR_ROOT . DIR_PUBLIC_PRODUCTS . $photo);
    $_output['app_errors'][] = 'The product cannot be saved at the moment. Try again.';
    return;
}
 
// 6. success: message for window + redirect to Empty form (Post/Redirect/Get).
//    The page is therefore not adding the same product again.
$_SESSION['admin_flash'] = [
    'title' => 'Product successfully added',
    'text' => '„' . $form['name'] . '“ it has been preserved and is already shown in the store.',
];
common_redirect(FILE_INDEX . '?modul=admin-proizvod-dodaj');