<?php
// Admin - poruke poslate preko kontakt forme (?modul=admin-poruke):
// brojevi na vrhu, pretraga, filter po temi, sortiranje i stranicenje. Parametri stizu iz URL-a ($_GET).
// Stranica samo prikazuje poruke - nista se ne menja u bazi.

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

$_output['page_title'] = 'Messages - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-poruke.php';
$_output['admin_page'] = 'poruke';

$perPage = 10; // broj poruka po stranici

// teme poruka - isti kljucevi kao u model-kontakt.php (u bazi se cuva kljuc, ovde je tekst za prikaz)
$subjects = [
    'porudzbina' => 'Pitanje o porudžbini',
    'proizvod'   => 'Pitanje o proizvodu',
    'povrat'     => 'Zamena ili povrat',
    'saradnja'   => 'Saradnja',
    'ostalo'     => 'Ostalo',
];

// sortiranje: kljuc ide u URL, a SQL je napisan ovde (tekst iz URL-a nikad ne ide direktno u SQL)
$sortOptions = [
    'najnovije'  => ['label' => 'Newest',  'sql' => 'm.`created_at` DESC, m.`id` DESC'],
    'najstarije' => ['label' => 'Najstarije', 'sql' => 'm.`created_at` ASC, m.`id` ASC'],
];

// Pravi adresu ove stranice sa zadatim parametrima (za stranicenje u view-u).
function admin_messages_url($query)
{
    return FILE_INDEX . '?' . http_build_query(['modul' => 'admin-poruke'] + $query);
}

$_output['subjects'] = $subjects;
$_output['sort_options'] = $sortOptions;
$_output['stats'] = null;
$_output['messages'] = [];
$_output['total'] = 0;
$_output['page'] = 1;
$_output['total_pages'] = 1;
$_output['per_page'] = $perPage;

// 1. citanje parametara iz URL-a (prihvatamo samo poznate vrednosti)
$searchText = common_search_text($_GET['q'] ?? '');

$subject = $_GET['tema'] ?? '';
if (!is_string($subject) || !isset($subjects[$subject])) {
    $subject = '';   // sve teme
}

$sort = $_GET['sort'] ?? 'najnovije';
if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'najnovije';
}

$page = filter_input(INPUT_GET, 'strana', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = is_int($page) ? $page : 1;

try {
    // 2. brojevi za kartice (COALESCE - kad nema nijedne poruke, SUM vraca NULL, a mi zelimo 0)
    $_output['stats'] = common_fetch_all(
        $_db,
        "SELECT COUNT(*)                                                      AS `total`,
                COALESCE(SUM(`created_at` >= NOW() - INTERVAL 7 DAY), 0)     AS `last_week`,
                COALESCE(SUM(`user_id` IS NOT NULL), 0)                      AS `registered`,
                COALESCE(SUM(`user_id` IS NULL), 0)                          AS `guests`
         FROM `contact_message`"
    )[0];

    // 3. WHERE deo - svaka vrednost ide kroz ?
    $where = [];
    $types = '';
    $params = [];

    if ($searchText !== '') {
        // trazimo u imenu, emailu i tekstu poruke
        // % i _ imaju posebno znacenje u LIKE, pa ispred njih stavljamo \
        $like = '%' . addcslashes($searchText, '%_\\') . '%';
        $where[] = '(m.`name` LIKE ? OR m.`email` LIKE ? OR m.`message` LIKE ?)';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }

    if ($subject !== '') {
        $where[] = 'm.`subject` = ?';
        $types .= 's';
        $params[] = $subject;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    // 4. ukupan broj za izabrane filtere (za stranicenje)
    $total = (int) common_fetch_all($_db, "SELECT COUNT(*) AS `total` FROM `contact_message` m {$whereSql}", $types, $params)[0]['total'];
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    // 5. poruke za trenutnu stranicu
    //    LEFT JOIN - poruka se prikazuje i kad ju je poslao gost (user_id je NULL)
    $_output['messages'] = common_fetch_all(
        $_db,
        "SELECT m.`id`, m.`name`, m.`email`, m.`subject`, m.`message`, m.`user_id`, m.`created_at`,
                u.`first_name`, u.`last_name`, u.`email` AS `account_email`
         FROM `contact_message` m
         LEFT JOIN `user` u ON u.`id` = m.`user_id`
         {$whereSql}
         ORDER BY {$sortOptions[$sort]['sql']}
         LIMIT ? OFFSET ?",
        $types . 'ii',
        array_merge($params, [$perPage, $offset])
    );

    $_output['total'] = $total;
    $_output['page'] = $page;
    $_output['total_pages'] = $totalPages;
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Poruke trenutno nije moguće prikazati.';
}

// 6. izabrani filteri - za formu i za linkove stranicenja
$_output['search_text'] = $searchText;
$_output['subject'] = $subject;
$_output['sort'] = $sort;

$query = [];
if ($searchText !== '') $query['q'] = $searchText;
if ($subject !== '') $query['tema'] = $subject;
if ($sort !== 'najnovije') $query['sort'] = $sort;
$_output['query'] = $query;