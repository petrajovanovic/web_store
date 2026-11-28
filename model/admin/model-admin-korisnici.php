<?php
// Admin - lista registrovanih korisnika (?modul=admin-korisnici):
// brojevi na vrhu, pretraga, filter po ulozi, sortiranje i stranicenje. Parametri stizu iz URL-a ($_GET).
// Stranica samo prikazuje podatke - nista se ne menja u bazi.
 
// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}
 
$_output['page_title'] = 'Users - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-korisnici.php';
$_output['admin_page'] = 'korisnici';
 
$perPage = 15; // broj korisnika po stranici
 
// filter po ulozi: kljuc ide u URL, a vrednost je ono sto pise u koloni role u bazi
$roleOptions = [
    'kupci'  => ['label' => 'Kupci',  'role' => 'customer'],
    'admini' => ['label' => 'Admini', 'role' => 'admin'],
];
 
// sortiranje: kljuc ide u URL, a SQL je napisan ovde (tekst iz URL-a nikad ne ide direktno u SQL)
$sortOptions = [
    'najnoviji' => ['label' => 'Najnoviji',     'sql' => 'u.`registration_date` DESC, u.`id` DESC'],
    'najstariji' => ['label' => 'Najstariji',   'sql' => 'u.`registration_date` ASC, u.`id` ASC'],
    'ime'       => ['label' => 'Prezime: A-Z',  'sql' => 'u.`last_name` ASC, u.`first_name` ASC, u.`id` ASC'],
    'email'     => ['label' => 'Email: A-Z',    'sql' => 'u.`email` ASC'],
];
 
// Pravi adresu ove stranice sa zadatim parametrima (za stranicenje u view-u).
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
 
// 1. citanje parametara iz URL-a (prihvatamo samo poznate vrednosti)
$searchText = common_search_text($_GET['q'] ?? '');
 
$role = $_GET['uloga'] ?? '';
if (!is_string($role) || !isset($roleOptions[$role])) {
    $role = '';   // sve uloge
}
 
$sort = $_GET['sort'] ?? 'najnoviji';
if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'najnoviji';
}
 
$page = filter_input(INPUT_GET, 'strana', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = is_int($page) ? $page : 1;
 
try {
    // 2. brojevi za kartice - svaki podupit vraca jedan broj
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
 
    // 4. ukupan broj za izabrane filtere (za stranicenje)
    $total = (int) common_fetch_all($_db, "SELECT COUNT(*) AS `total` FROM `user` u {$whereSql}", $types, $params)[0]['total'];
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
 
    // 5. korisnici za trenutnu stranicu
    //    LEFT JOIN - korisnik se prikazuje i ako nema adresu ili korpu
    //    cart_items = ukupno komada u korpi tog korisnika
    //    Lozinku (hes) nikad ne citamo - ovde nam ne treba.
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
    $_output['app_errors'][] = 'Korisnike trenutno nije moguće prikazati.';
}
 
// 6. izabrani filteri - za formu i za linkove stranicenja
$_output['search_text'] = $searchText;
$_output['role'] = $role;
$_output['sort'] = $sort;
 
$query = [];
if ($searchText !== '') $query['q'] = $searchText;
if ($role !== '') $query['uloga'] = $role;
if ($sort !== 'najnoviji') $query['sort'] = $sort;
$_output['query'] = $query;
 