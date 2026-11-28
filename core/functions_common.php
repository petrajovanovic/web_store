<?php
function common_exit(){
    exit;           // exit - prekida izvrsavanje PHP-a
}
 
 
// sends the user to another page
function common_redirect($location){
    if($location == '')
        return;
    header("Location: {$location}"); // Sends an HTTP header to a given address
    common_exit(); // posle preusmeravanje obavezno prekidamo PHP.
}
 
// He's making "slug" out of a text for a nice address: "Purples and blouses" -> "shirts-and-blouses"
function common_slug($text)
{
    $text = mb_strtolower($text, 'UTF-8');
    // changes the letters by list
    $text = strtr($text, ['č' => 'c', 'ć' => 'c', 'š' => 's', 'ž' => 'z', 'đ' => 'dj']);
   // anything that's not a letter put--
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    // download - from the beginning and end
    return trim($text, '-');
}
 
// Returns the color of the circle (hex) for the name of the colour from the base. Unknown colour gets gray.
function common_color_hex($colorName)
{
    $swatches = [
        'white'       => '#ffffff',
        'cream'       => '#f3e9d2',
        'beige'       => '#d9c4a9',
        'brown'       => '#7a5137',
        'black'       => '#1f1f1f',
        'gray'        => '#9e9e9e',
        'blue'        => '#3d5a80',
        'light blue'  => '#a7c4e2',
        'navy'        => '#1f2a44',
        'green'       => '#6b7b5a',
        'red'         => '#a23b2a',
        'pink'        => '#e8b4b8',
        'peach'       => '#f2c9ad',
        'bela'        => '#ffffff',
        'krem'        => '#f3e9d2',
        'bež'         => '#d9c4a9',
        'braon'       => '#7a5137',
        'crna'        => '#1f1f1f',
        'siva'        => '#9e9e9e',
        'plava'       => '#3d5a80',
        'svetloplava' => '#a7c4e2',
        'teget'       => '#1f2a44',
        'zelena'      => '#6b7b5a',
        'crvena'      => '#a23b2a',
        'roze'        => '#e8b4b8',
        'breskva'     => '#f2c9ad',
    ];
    return $swatches[mb_strtolower($colorName, 'UTF-8')] ?? '#c9c2bc';
}
 
// Whether the colour is a sari (e.g. "flower") - then the circle is drawn as a colour of the meat
function common_color_is_pattern($colorName)
{
    return in_array(mb_strtolower($colorName, 'UTF-8'), ['floral', 'multicolored', 'cvetna', 'šarena'], true);
}
 
// Performs the prepared SELECT query and returns all rows as a sequence.
// $types and $params are the same as mysqli_stmt_bind_param (e.g. 'is' and [5, 'text').
// db - database connection
// sql - upit
function common_fetch_all($db, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($db, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}
 
// Centres the search text: removes the space between spaces and reduces the search to 50 characters
function common_search_text($value)
{
    if (!is_string($value)) {
        return '';
    }
    $value = trim(preg_replace('/\s+/u', ' ', $value));
    return mb_substr($value, 0, 50, 'UTF-8');
}
 
// The real WHERE condition for the search of the product (table item must have an alias "i").
// Every word has to be found in a name, category or color, so "black dress" finds black dresses.
// Returns [sql, types, values] for the prepared query.
function common_search_condition($searchText)
{
    $words = array_slice(explode(' ', $searchText), 0, 5); // 5 words at most
    $conditions = [];
    $types = '';
    $params = [];
 
    foreach ($words as $word) {
        // % i _ imaju posebno znacenje u LIKE, pa ispred njih stavljamo \
        $like = '%' . addcslashes($word, '%_\\') . '%';
        $conditions[] = '(i.`name` LIKE ?'
            . ' OR i.`category_id` IN (SELECT `id` FROM `category` WHERE `name` LIKE ?)'
            . ' OR i.`color_id` IN (SELECT `id` FROM `color` WHERE `color` LIKE ?))';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }
 
    return ['(' . implode(' AND ', $conditions) . ')', $types, $params];
}
 
// Read the POST text box and remove spaces from the edges.
function common_post_text($name)
{
    $value = filter_input(INPUT_POST, $name);
    return is_string($value) ? trim($value) : '';
}
 
// Performs prepared INSERT, UPDATE or DELETE.
// SELECT queries continue to use existing common_fetch_all().
function common_execute($db, $sql, $types, $params)
{
    $stmt = mysqli_prepare($db, $sql);
 
    try {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        // We read the number of lines changed before the will is closed.
        // The ordering uses it to check that the lager is really reduced.
        return mysqli_stmt_affected_rows($stmt);
    } finally {
        mysqli_stmt_close($stmt);
    }
}
 
// the cost of the basket of the quantity and price of the product is calculated.
function common_cart_recalculate($db, $cartId)
{
    common_execute(
        $db,
        'UPDATE `cart`
         SET `price` = (
             SELECT COALESCE(SUM(ci.`quantity` * i.`price`), 0)
             FROM `cart_has_items` ci
             JOIN `item_size` s ON s.`id` = ci.`item_size_id`
             JOIN `item` i ON i.`id` = s.`item_id`
             WHERE ci.`cart_id` = ? AND i.`is_active` = 1   -- Exclude hidden products from the total
         )
         WHERE `id` = ?',
        'ii',
        [$cartId, $cartId]
    );
}
 
// Protecting the admin page. It is called at the very beginning of each admin model:
//
//     if (!common_require_admin($_db, $_output)) {
//         return;
//     }
//
// - unregistered user is sent to the login page
// - registered user not receiving admin page 403 (Access denied)
// - admin prolazi, funkcija vraca true
// The role is always checked at BASA, not just in the session, because it could have changed after the application.
// & Before $output means the function changes bass $_output from the model, not its copy.
function common_require_admin($db, &$output)
{
    // 1. not reported
    if (!isset($_SESSION['user_id'])) {
        common_redirect(FILE_INDEX . '?modul=login');
    }
 
    // 2. We're reading the current role from the database
    try {
        $rows = common_fetch_all($db, 'SELECT `role` FROM `user` WHERE `id` = ?', 'i', [(int) $_SESSION['user_id']]);
    } catch (mysqli_sql_exception $error) {
        $rows = null; // baza ne radi - ne mozemo da proverimo, pa ne pustamo nikoga
    }
 
    // The 3rd order no longer exists (deleted) - we log out the user
    if ($rows === []) {
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        common_redirect(FILE_INDEX . '?modul=login');
    }
 
    // update the role in the session to show me the exact state
    if ($rows !== null) {
        $_SESSION['user_role'] = $rows[0]['role'];
    }
 
    // 4. is not admin (or base not working) - page 403
    if ($rows === null || $rows[0]['role'] !== 'admin') {
        http_response_code(403);
        $output['page_title'] = 'Pristup odbijen';
        $output['template_name'] = DIR_VIEW . 'greske/view-error-403.php';
        return false;
    }
 
    // 5th Admin is - can go on
    return true;
}
 
?>
