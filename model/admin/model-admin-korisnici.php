<?php
// Admin - list of registered users (?module=admin-users):
// numbers at the top, search, filter at the stake, sorting and page. Parameters are coming from the URL ($_GET).
// The page just shows the data - nothing changes in the database.
 
// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}
 
$_output['page_title'] = 'Users - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-korisnici.php';
$_output['admin_page'] = 'korisnici';
 
$perPage = 15; // number of users per page
 
// filter by role: key goes to URL, and value is what it says in column role in base
$roleOptions = [
    'kupci'  => ['label' => 'Customers',  'role' => 'customer'],
    'admini' => ['label' => 'Admins', 'role' => 'admin'],
];
 
// sort: key goes to URL, and SQL is written here (text from URL never goes directly to SQL)
$sortOptions = [
    'najnoviji' => ['label' => 'Newest first',     'sql' => 'u.`registration_date` DESC, u.`id` DESC'],
    'najstariji' => ['label' => 'Oldest first',   'sql' => 'u.`registration_date` ASC, u.`id` ASC'],
    'ime'       => ['label' => 'Last name: A-Z',  'sql' => 'u.`last_name` ASC, u.`first_name` ASC, u.`id` ASC'],
    'email'     => ['label' => 'Email: A-Z',    'sql' => 'u.`email` ASC'],
];
 
// The actual address of this page with the specified parameters (for the page in the view).
function admin_users_url($query)
{
    return FILE_INDEX . '?' . http_build_query(['modul' => 'admin-korisnici'] + $query);
}
 
$_output['role_options'] = $roleOptions;
$_output['sort_options'] = $sortOptions;
$_output['stats'] = null;
$_output['users'] = [];
$_output['total'] = 0;
$_output['page'] = 1;
$_output['total_pages'] = 1;
$_output['per_page'] = $perPage;
$_output['current_user_id'] = (int) $_SESSION['user_id'];
 
// 1. Reading parameters from a URL (accepting only known values)
$searchText = common_search_text($_GET['q'] ?? '');
 
$role = $_GET['uloga'] ?? '';
if (!is_string($role) || !isset($roleOptions[$role])) {
    $role = '';   // all roles
}
 
$sort = $_GET['sort'] ?? 'najnoviji';
if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'najnoviji';
}
 
$page = filter_input(INPUT_GET, 'strana', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = is_int($page) ? $page : 1;
 
try {
    // 2. numbers for cards - each subset returns one number
    $_output['stats'] = common_fetch_all(
        $_db,
        "SELECT
            (SELECT COUNT(*) FROM `user`)                                AS `total`,
            (SELECT COUNT(*) FROM `user` WHERE `role` = 'customer')      AS `customers`,
            (SELECT COUNT(*) FROM `user` WHERE `role` = 'admin')         AS `admins`,
            (SELECT COUNT(*) FROM `user`
             WHERE `registration_date` >= CURDATE() - INTERVAL 30 DAY)   AS `new_users`"
    )[0];
 
    // 3. WHERE deo - svaka vrednost ide kroz ?
    $where = [];
    $types = '';
    $params = [];
 
    if ($searchText !== '') {
        // trazimo u imenu, prezimenu, "ime prezime", emailu i telefonu
        // % i _ imaju posebno znacenje u LIKE, pa ispred njih stavljamo \
        $like = '%' . addcslashes($searchText, '%_\\') . '%';
        $where[] = "(u.`first_name` LIKE ? OR u.`last_name` LIKE ?
                     OR CONCAT(u.`first_name`, ' ', u.`last_name`) LIKE ?
                     OR u.`email` LIKE ? OR u.`phone_number` LIKE ?)";
        $types .= 'sssss';
        array_push($params, $like, $like, $like, $like, $like);
    }
 
    if ($role !== '') {
        $where[] = 'u.`role` = ?';
        $types .= 's';
        $params[] = $roleOptions[$role]['role'];
    }
 
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
 
    // 4. Total number for selected filters (for site)
    $total = (int) common_fetch_all($_db, "SELECT COUNT(*) AS `total` FROM `user` u {$whereSql}", $types, $params)[0]['total'];
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
 
    // 5 users for the current page
    //    LEFT JOIN - user is displayed even if there is no address or basket
    //    cart_items = total pieces in a basket of this user
    //    Password (hes) we never read - we don't need it here.
    $_output['users'] = common_fetch_all(
        $_db,
        "SELECT u.`id`, u.`first_name`, u.`last_name`, u.`email`, u.`phone_number`,
                u.`role`, u.`registration_date`,
                c.`name` AS `city_name`,
                COALESCE(SUM(ci.`quantity`), 0) AS `cart_items`
         FROM `user` u
         LEFT JOIN `adress` a ON a.`id` = u.`adress_id`
         LEFT JOIN `city` c ON c.`id` = a.`city_id`
         LEFT JOIN `cart` ca ON ca.`user_id` = u.`id`
         LEFT JOIN `cart_has_items` ci ON ci.`cart_id` = ca.`id`
         {$whereSql}
         GROUP BY u.`id`, u.`first_name`, u.`last_name`, u.`email`, u.`phone_number`,
                  u.`role`, u.`registration_date`, c.`name`
         ORDER BY {$sortOptions[$sort]['sql']}
         LIMIT ? OFFSET ?",
        $types . 'ii',
        array_merge($params, [$perPage, $offset])
    );
 
    $_output['total'] = $total;
    $_output['page'] = $page;
    $_output['total_pages'] = $totalPages;
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'The users are not currently visible.';
}
 
// 6. selected filters - for form and link pages
$_output['search_text'] = $searchText;
$_output['role'] = $role;
$_output['sort'] = $sort;
 
$query = [];
if ($searchText !== '') $query['q'] = $searchText;
if ($role !== '') $query['uloga'] = $role;
if ($sort !== 'najnoviji') $query['sort'] = $sort;
$_output['query'] = $query;
 