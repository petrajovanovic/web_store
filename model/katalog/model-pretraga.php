<?php
// Brza pretraga za padajuci meni u headeru (?modul=pretraga&q=hal).
// Ovaj modul NE prikazuje stranicu, vec vraca JSON koji cita public/js/search.js
// i zavrsava rad pre nego sto index.php iscrta header i footer.
 
$maxResults = 6; // koliko proizvoda se prikazuje u padajucem meniju
 
$searchText = common_search_text($_GET['q'] ?? '');
 
$response = [
    'query' => $searchText,
    'total' => 0,
    'items' => [],
    // link "Prikaži sve rezultate" vodi na stranicu sa filterima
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
 
        // saljemo samo ono sto je potrebno za prikaz, sa gotovim linkovima i cenom
        foreach ($rows as $row) {
            $response['items'][] = [
                'name' => $row['name'],
                'category' => $row['category_name'],
                'price' => number_format((float) $row['price'], 0, ',', '.') . ' RSD',
                'image' => DIR_PUBLIC_PRODUCTS . $row['photo'],
                'url' => FILE_INDEX . '?modul=proizvod&id=' . (int) $row['id'],
            ];
        }
    } catch (mysqli_sql_exception $error) {
        http_response_code(500);
        $response['error'] = 'Pretraga trenutno nije dostupna.';
    }
}
 
header('Content-Type: application/json; charset=utf-8');
echo json_encode($response, JSON_UNESCAPED_UNICODE);
common_exit(); // ne prikazujemo header, footer ni view