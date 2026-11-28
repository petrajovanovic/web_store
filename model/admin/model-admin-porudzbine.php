<?php
// Admin - sve porudžbine (?modul=admin-porudzbine):
// kartice sa brojevima, jezičci po statusu, pretraga, sortiranje i straničenje. Parametri stižu iz URL-a ($_GET).
// Stranica samo prikazuje porudžbine - status se menja na stranici detalja (model-admin-porudzbina.php).

// Zaštita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin_orders.php');

$_output['page_title'] = 'Orders - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-porudzbine.php';
$_output['admin_page'] = 'porudzbine';

$perPage = 15; // broj porudžbina po stranici
$statuses = admin_order_statuses();

// jezičci: ključ ide u URL (?status=nove), a vrednost je status u bazi
$statusTabs = [
    'nove'       => 'received',
    'u-pripremi' => 'processing',
    'poslate'    => 'shipped',
    'isporucene' => 'delivered',
    'otkazane'   => 'cancelled',
];

// sortiranje: ključ ide u URL, a SQL je napisan ovde (tekst iz URL-a nikad ne ide direktno u SQL)
$sortOptions = [
    'najnovije'      => ['label' => 'Newest',        'sql' => 'o.`created_at` DESC, o.`id` DESC'],
    'najstarije'     => ['label' => 'Najstarije',       'sql' => 'o.`created_at` ASC, o.`id` ASC'],
    'iznos-opadajuce' => ['label' => 'Iznos: veći ka manjem', 'sql' => 'o.`price` DESC, o.`id` DESC'],
    'iznos-rastuce'  => ['label' => 'Iznos: manji ka većem', 'sql' => 'o.`price` ASC, o.`id` ASC'],
];

// Pravi adresu ove stranice sa zadatim parametrima (jezičci, straničenje).
function admin_orders_url($query)
{
    return FILE_INDEX . '?' . http_build_query(['modul' => 'admin-porudzbine'] + $query);
}

$_output['statuses'] = $statuses;
$_output['status_tabs'] = $statusTabs;
$_output['sort_options'] = $sortOptions;
$_output['stats'] = null;
$_output['status_counts'] = [];
$_output['orders'] = [];
$_output['total'] = 0;
$_output['page'] = 1;
$_output['total_pages'] = 1;
$_output['per_page'] = $perPage;

// 1. čitanje parametara iz URL-a (prihvatamo samo poznate vrednosti)
$searchText = common_search_text($_GET['q'] ?? '');

$tab = $_GET['status'] ?? '';
if (!is_string($tab) || !isset($statusTabs[$tab])) {
    $tab = '';   // sve porudžbine
}

$sort = $_GET['sort'] ?? 'najnovije';
if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'najnovije';
}

$page = filter_input(INPUT_GET, 'strana', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = is_int($page) ? $page : 1;

try {
    // 2. brojevi za kartice (otkazane porudžbine se ne računaju u vrednost)
    $_output['stats'] = common_fetch_all(
        $_db,
        "SELECT COUNT(*)                                                         AS `total`,
                COALESCE(SUM(`status` = 'received'), 0)                          AS `received`,
                COALESCE(SUM(`status` = 'processing'), 0)                        AS `processing`,
                COALESCE(SUM(CASE WHEN `status` <> 'cancelled' THEN `price` END), 0) AS `revenue`
         FROM `orders`"
    )[0];

    // broj porudžbina po statusu - za brojeve na jezičcima
    foreach (common_fetch_all($_db, 'SELECT `status`, COUNT(*) AS `total` FROM `orders` GROUP BY `status`') as $row) {
        $_output['status_counts'][$row['status']] = (int) $row['total'];
    }

    // 3. WHERE deo - svaka vrednost ide kroz ?
    $where = [];
    $types = '';
    $params = [];

    if ($tab !== '') {
        $where[] = 'o.`status` = ?';
        $types .= 's';
        $params[] = $statusTabs[$tab];
    }

    if ($searchText !== '') {
        // pretraga po kupcu, emailu, telefonu i mestu
        // % i _ imaju posebno značenje u LIKE, pa ispred njih stavljamo \
        $like = '%' . addcslashes($searchText, '%_\\') . '%';
        $conditions = 'o.`name_surname` LIKE ? OR u.`email` LIKE ? OR o.`phone_number` LIKE ? OR o.`city_name` LIKE ?';
        $types .= 'ssss';
        array_push($params, $like, $like, $like, $like);

        // "12" ili "#12" - traži se i porudžbina sa tim brojem
        if (preg_match('/\A#?(\d{1,9})\z/', $searchText, $match)) {
            $conditions .= ' OR o.`id` = ?';
            $types .= 'i';
            $params[] = (int) $match[1];
        }
        $where[] = "({$conditions})";
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    // 4. ukupan broj za izabrane filtere (za straničenje)
    $total = (int) common_fetch_all(
        $_db,
        "SELECT COUNT(*) AS `total` FROM `orders` o JOIN `user` u ON u.`id` = o.`user_id` {$whereSql}",
        $types,
        $params
    )[0]['total'];
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    // 5. porudžbine za trenutnu stranicu
    //    podupit "items" sabira komade po porudžbini (jedan upit umesto upita za svaki red)
    $_output['orders'] = common_fetch_all(
        $_db,
        "SELECT o.`id`, o.`created_at`, o.`price`, o.`status`, o.`name_surname`, o.`city_name`,
                u.`email`, COALESCE(items.`pieces`, 0) AS `pieces`
         FROM `orders` o
         JOIN `user` u ON u.`id` = o.`user_id`
         LEFT JOIN (
             SELECT `order_id`, SUM(`quantity`) AS `pieces` FROM `order_item` GROUP BY `order_id`
         ) items ON items.`order_id` = o.`id`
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
    $_output['app_errors'][] = 'Porudžbine trenutno nije moguće prikazati.';
}

// 6. izabrani filteri - za formu, jezičke i linkove straničenja
$_output['search_text'] = $searchText;
$_output['tab'] = $tab;
$_output['sort'] = $sort;

$query = [];
if ($searchText !== '') $query['q'] = $searchText;
if ($tab !== '') $query['status'] = $tab;
if ($sort !== 'najnovije') $query['sort'] = $sort;
$_output['query'] = $query;