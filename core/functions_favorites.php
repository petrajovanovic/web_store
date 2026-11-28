<?php
// Favorite products ( Desire List) - functions used by product list, starting,
// product page and page Favourites.
// Tables in the database: wish_list (one list per user) and wish_list_has_item (produced in that list).

// The heart-forming token - the same for all hearts on the site, kept in session.
function favorites_token()
{
    $_SESSION['favorites_token'] ??= bin2hex(random_bytes(32));
    return $_SESSION['favorites_token'];
}

// The product IDs that the registered user added to their favorite - to show their heart full.
// The guest doesn't have a favorite, so he gets an empty string.
function favorites_item_ids($db)
{
    if (!isset($_SESSION['user_id'])) {
        return [];
    }

    try {
        $rows = common_fetch_all(
            $db,
            'SELECT w.`item_id`
             FROM `wish_list` l
             JOIN `wish_list_has_item` w ON w.`wish_list_id` = l.`id`
             WHERE l.`user_id` = ?',
            'i',
            [(int) $_SESSION['user_id']]
        );
    } catch (mysqli_sql_exception $error) {
        return [];
    }

    return array_map('intval', array_column($rows, 'item_id'));
}

// The address of the current page (e.g. "index.php?module=produced&page=2").
// It's sent to the heart to get the user back exactly where he was after the click.
function favorites_current_url()
{
    $query = $_SERVER['QUERY_STRING'] ?? '';
    return FILE_INDEX . ($query !== '' ? '?' . $query : '');
}

// Checks address to return: we accept only the addresses of our site (index.php or index.php?...),
// We're returning the favorite page for everything else.
function favorites_return_url($value)
{
    $pattern = '/\A' . preg_quote(FILE_INDEX, '/') . '(\?[^\s<>"\'\\\\]*)?\z/';

    if (is_string($value) && preg_match($pattern, $value)) {
        return $value;
    }
    return FILE_INDEX . '?modul=omiljeno';
}