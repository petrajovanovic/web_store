<?php
// Add to your favorite and remove from your favorite (?module=favorite-change).
// It only takes POST out of the form with a heart (product list, home page of the product) or with a bucket (preferred page).
//
// The form fields: favorites_token, item_id, action ("add" or "remove") and return (the address of the page from which the click is clicked).
// When a request is sent by JavaScript (public/js/favorites.js), the answer is JSON and the page is not loaded again.
// Without JavaScript works normally sending form and redirecting back to the same page.

require_once(DIR_CORE . 'functions_favorites.php');

// If requested, favorites.js sends the header X-Requested-With: Fetch
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

// JavaScript response: HTTP status + JSON, then abort (page is not drawn).
function favorites_json($status, $data)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    common_exit();
}

// 1. only sending form - opening address in browser changes nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect(FILE_INDEX . '?modul=omiljeno');
}

// return address - only pages of our site
$returnUrl = favorites_return_url(common_post_text('povratak'));
// messages after the action only shows the favorites page
$backToFavorites = str_contains($returnUrl, 'modul=omiljeno');

// 2. favorite have only registered users - guest goes to login
$loginUrl = FILE_INDEX . '?modul=login';
if (!isset($_SESSION['user_id'])) {
    if ($isAjax) {
        favorites_json(401, ['ok' => false, 'login' => $loginUrl]);
    }
    common_redirect($loginUrl);
}

$userId = (int) $_SESSION['user_id'];

// Error: JavaScript receives a message and without JavaScript messages go into session and we go back.
function favorites_fail($isAjax, $backToFavorites, $returnUrl, $status, $message)
{
    if ($isAjax) {
        favorites_json($status, ['ok' => false, 'message' => $message]);
    }
    if ($backToFavorites) {
        $_SESSION['favorites_error'] = $message;
    }
    common_redirect($returnUrl);
}

// 3rd token - the demand must come from our form
$sessionToken = $_SESSION['favorites_token'] ?? '';
if ($sessionToken === '' || !hash_equals($sessionToken, common_post_text('favorites_token'))) {
    favorites_fail($isAjax, $backToFavorites, $returnUrl, 403, 'This request is invalid. Refresh the page and try again.');
}

// 4. which product and what to do
$itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$action = common_post_text('akcija');

if (!is_int($itemId) || !in_array($action, ['dodaj', 'ukloni'], true)) {
    favorites_fail($isAjax, $backToFavorites, $returnUrl, 400, 'Invalid request.');
}

try {
    mysqli_begin_transaction($_db);

    // We're locking down the user order (the same as the basket) so that two quick clicks don't make two lists.
    $users = common_fetch_all($_db, 'SELECT `id` FROM `user` WHERE `id` = ? FOR UPDATE', 'i', [$userId]);
    if (empty($users)) {
        mysqli_rollback($_db);
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        if ($isAjax) {
            favorites_json(401, ['ok' => false, 'login' => $loginUrl]);
        }
        common_redirect($loginUrl);
    }

    // list of favorites of this user
    $lists = common_fetch_all($_db, 'SELECT `id` FROM `wish_list` WHERE `user_id` = ? ORDER BY `id` LIMIT 1', 'i', [$userId]);
    $listId = empty($lists) ? null : (int) $lists[0]['id'];

    if ($action === 'dodaj') {
        // only a product that exists and can be seen in the store
        $items = common_fetch_all($_db, 'SELECT `id` FROM `item` WHERE `id` = ? AND `is_active` = 1', 'i', [$itemId]);
        if (empty($items)) {
            throw new RuntimeException('This product is no longer available.');
        }

        // The user still has no list - we make it
        if ($listId === null) {
            common_execute($_db, 'INSERT INTO `wish_list` (`user_id`) VALUES (?)', 'i', [$userId]);
            $listId = (int) mysqli_insert_id($_db);
        }

        // add only if the product is not already in the list (second click on the heart does not make a duplicate)
        $existing = common_fetch_all(
            $_db,
            'SELECT `id` FROM `wish_list_has_item` WHERE `wish_list_id` = ? AND `item_id` = ?',
            'ii',
            [$listId, $itemId]
        );
        if (empty($existing)) {
            common_execute(
                $_db,
                'INSERT INTO `wish_list_has_item` (`wish_list_id`, `item_id`) VALUES (?, ?)',
                'ii',
                [$listId, $itemId]
            );
        }
    } elseif ($listId !== null) {
        // removal - if the product is not in the list, DELETE only deletes nothing
        common_execute(
            $_db,
            'DELETE FROM `wish_list_has_item` WHERE `wish_list_id` = ? AND `item_id` = ?',
            'ii',
            [$listId, $itemId]
        );
    }

    // how many products are in your favorite (for message)
    $count = $listId === null ? 0 : (int) common_fetch_all(
        $_db,
        'SELECT COUNT(*) AS `total` FROM `wish_list_has_item` WHERE `wish_list_id` = ?',
        'i',
        [$listId]
    )[0]['total'];

    mysqli_commit($_db);
} catch (RuntimeException $error) {
    mysqli_rollback($_db);
    favorites_fail($isAjax, $backToFavorites, $returnUrl, 409, $error->getMessage());
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    favorites_fail($isAjax, $backToFavorites, $returnUrl, 500, 'Favorites could not be updated. Try again.');
}

$isFavorite = $action === 'dodaj';
$message = $isFavorite ? 'Added to favorites.' : 'Removed from favorites.';

// 5. odgovor
if ($isAjax) {
    favorites_json(200, ['ok' => true, 'favorite' => $isFavorite, 'count' => $count, 'message' => $message]);
}

if ($backToFavorites) {
    $_SESSION['favorites_message'] = $message;
}
// #product-5 - after reloading the page returns to the tab to which it is clicked
common_redirect($returnUrl . '#proizvod-' . $itemId);