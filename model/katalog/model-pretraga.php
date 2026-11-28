<?php
// Quick search for dropdown menu in header (?module=search&q=hal).
// This module does NOT display a page, but returns a JSON which reads public/js/search.js
// i zavrsava rad pre nego sto index.php iscrta header i footer.
 
$maxResults = 6; // how many products are displayed in a drop down menu
 
$searchText = common_search_text($_GET['q'] ?? '');
 
$response = [
    'query' => $searchText,
    'total' => 0,
    'items' => [],
    // link "Show all results" leads to filter pages
    'all_url' => FILE_INDEX . '?' . http_build_query(['modul' => 'proizvodi', 'q' => $searchText]),
];
 
if (mb_strlen($searchText, 'UTF-8') >= 2) {
    try {
        [$searchSql, $types, $params] = common_search_condition($searchText);
 
        $response['total'] = (int) common_fetch_all(
            $_db,
            "SELECT COUNT(*) AS `total` FROM `item` i WHERE i.`is_active` = 1 AND {$searchSql}",
            $types,
            $params
        )[0]['total'];
 
        $rows = common_fetch_all(
            $_db,
            "SELECT i.`id`, i.`name`, i.`price`, i.`photo`, c.`name` AS `category_name`
             FROM `item` i
             JOIN `category` c ON c.`id` = i.`category_id`
             WHERE i.`is_active` = 1 AND {$searchSql}
             ORDER BY i.`date_created` DESC, i.`id` DESC
             LIMIT {$maxResults}",
            $types,
            $params
        );
 
        // send only what is needed to display, with finished links and price
        foreach ($rows as $row) {
            $response['items'][] = [
                'name' => $row['name'],
                'category' => $row['category_name'],
                'price' => number_format((float) $row['price'], 0, '.', ',') . ' RSD',
                'image' => DIR_PUBLIC_PRODUCTS . $row['photo'],
                'url' => FILE_INDEX . '?modul=proizvod&id=' . (int) $row['id'],
            ];
        }
    } catch (mysqli_sql_exception $error) {
        http_response_code(500);
        $response['error'] = 'The search is currently unavailable.';
    }
}
 
header('Content-Type: application/json; charset=utf-8');
echo json_encode($response, JSON_UNESCAPED_UNICODE);
common_exit(); // not showing header, footer no view