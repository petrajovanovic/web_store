<?php
// kraca funkcija za bezbedan ispis teksta u HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// broj sa tackom za hiljade: 1250 -> 1.250
$number = fn($value) => number_format((int) $value, 0, ',', '.');

$stats = $_output['stats'];
$statuses = $_output['statuses'];
$counts = $_output['status_counts'];
$query = $_output['query'];
$page = $_output['page'];
$totalPages = $_output['total_pages'];
$total = $_output['total'];
$from = $total > 0 ? ($page - 1) * $_output['per_page'] + 1 : 0;
$to = min($page * $_output['per_page'], $total);
$isFiltered = $_output['search_text'] !== '' || $_output['tab'] !== '';
// jezičci zadržavaju pretragu i sortiranje, a menjaju samo status (i vraćaju se na 1. stranu)
$tabQuery = array_diff_key($query, ['status' => true]);
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <header class="admin_head">
                <h1 class="admin_title">Porudžbine</h1>
                <p class="admin_subtitle">Sve porudžbine kupaca, od najnovije. Klik na porudžbinu otvara detalje i promenu statusa.</p>
            </header>

            <?php if (!empty($_output['app_errors'])): ?>
                <ul class="admin_errors" role="alert">
                    <?php foreach ($_output['app_errors'] as $error): ?>
                        <li><?= $e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($stats !== null): ?>
                <!-- KARTICE SA BROJEVIMA -->
                <div class="admin_stats">
                    <div class="admin_stat">
                        <p class="admin_stat_label">Ukupno porudžbina</p>
                        <p class="admin_stat_value"><?= $number($stats['total']) ?></p>
                    </div>
                    <div class="admin_stat<?= (int) $stats['received'] > 0 ? ' is-highlight' : '' ?>">
                        <p class="admin_stat_label">Nove</p>
                        <p class="admin_stat_value"><?= $number($stats['received']) ?></p>
                        <p class="admin_stat_note">čekaju obradu</p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">U pripremi</p>
                        <p class="admin_stat_value"><?= $number($stats['processing']) ?></p>
                        <p class="admin_stat_note">treba ih poslati</p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Vrednost porudžbina</p>
                        <p class="admin_stat_value admin_stat_money"><?= $e(admin_order_money($stats['revenue'])) ?></p>
                        <p class="admin_stat_note">bez otkazanih</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- JEZIČCI PO STATUSU (sa brojem porudžbina) -->
            <nav class="admin_tabs" aria-label="Status porudžbine">
                <a href="<?= $e(admin_orders_url($tabQuery)) ?>"
                   class="admin_tab<?= $_output['tab'] === '' ? ' is-current' : '' ?>"
                   <?= $_output['tab'] === '' ? 'aria-current="page"' : '' ?>>
                    Sve <span class="admin_tab_count"><?= $number(array_sum($counts)) ?></span>
                </a>
                <?php foreach ($_output['status_tabs'] as $key => $status): ?>
                    <a href="<?= $e(admin_orders_url($tabQuery + ['status' => $key])) ?>"
                       class="admin_tab<?= $_output['tab'] === $key ? ' is-current' : '' ?>"
                       <?= $_output['tab'] === $key ? 'aria-current="page"' : '' ?>>
                        <?= $e($statuses[$status]['label']) ?> <span class="admin_tab_count"><?= $number($counts[$status] ?? 0) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- PRETRAGA I SORTIRANJE (GET forma - parametri idu u adresu) -->
            <form class="admin_toolbar" method="get" action="<?= FILE_INDEX ?>">
                <input type="hidden" name="modul" value="admin-porudzbine">
                <?php if ($_output['tab'] !== ''): ?>
                    <input type="hidden" name="status" value="<?= $e($_output['tab']) ?>">
                <?php endif; ?>

                <label class="admin_field admin_field_grow">
                    <span class="admin_field_label">Search</span>
                    <input type="search" name="q" value="<?= $e($_output['search_text']) ?>"
                           placeholder="Broj porudžbine, kupac, email, telefon ili mesto" maxlength="50">
                </label>

                <label class="admin_field">
                    <span class="admin_field_label">Sortiranje</span>
                    <select name="sort">
                        <?php foreach ($_output['sort_options'] as $key => $option): ?>
                            <option value="<?= $e($key) ?>" <?= $_output['sort'] === $key ? 'selected' : '' ?>>
                                <?= $e($option['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <div class="admin_toolbar_actions">
                    <button type="submit" class="admin_btn">Primeni</button>
                    <?php if ($isFiltered): ?>
                        <a href="<?= FILE_INDEX ?>?modul=admin-porudzbine" class="admin_link">Poništi</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- TABELA PORUDŽBINA (ako baza nije odgovorila, gore je već poruka o grešci) -->
            <?php if (empty($_output['app_errors'])): ?>
            <section class="admin_panel" aria-labelledby="orders-title">
                <div class="admin_panel_head">
                    <h2 id="orders-title" class="admin_panel_title">Lista porudžbina</h2>
                    <p class="admin_panel_note">
                        <?php if ($total > 0): ?>
                            Prikazano <?= $from ?>–<?= $to ?> od <?= $total ?>
                        <?php else: ?>
                            0 porudžbina
                        <?php endif; ?>
                    </p>
                </div>

                <?php if (empty($_output['orders'])): ?>
                    <p class="admin_empty">
                        <?= $isFiltered ? 'Nema porudžbina za izabrane filtere.' : 'Još nema porudžbina.' ?>
                    </p>
                <?php else: ?>
                    <div class="admin_table_wrap">
                        <table class="admin_table admin_orders_table">
                            <thead>
                                <tr>
                                    <th scope="col">Porudžbina</th>
                                    <th scope="col">Kupac</th>
                                    <th scope="col">Mesto</th>
                                    <th scope="col" class="admin_num">Komada</th>
                                    <th scope="col" class="admin_num">Iznos</th>
                                    <th scope="col">Status</th>
                                    <th scope="col"><span class="admin_sr_only">Radnje</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_output['orders'] as $order): ?>
                                    <?php
                                    $orderUrl = FILE_INDEX . '?modul=admin-porudzbina&id=' . (int) $order['id'];
                                    $status = $statuses[$order['status']] ?? ['label' => $order['status'], 'class' => ''];
                                    $createdAt = strtotime($order['created_at']);
                                    ?>
                                    <tr>
                                        <td class="admin_nowrap">
                                            <a href="<?= $e($orderUrl) ?>" class="admin_order_number">#<?= (int) $order['id'] ?></a>
                                            <span class="admin_order_date"><?= $e(date('d.m.Y.', $createdAt)) ?> u <?= $e(date('H:i', $createdAt)) ?></span>
                                        </td>
                                        <td>
                                            <span class="admin_user_name"><?= $e($order['name_surname']) ?></span>
                                            <span class="admin_order_email"><?= $e($order['email']) ?></span>
                                        </td>
                                        <td><?= $e($order['city_name'] ?? '') ?></td>
                                        <td class="admin_num"><?= (int) $order['pieces'] ?></td>
                                        <td class="admin_num admin_order_price"><?= $e(admin_order_money($order['price'])) ?></td>
                                        <td><span class="admin_status <?= $e($status['class']) ?>"><?= $e($status['label']) ?></span></td>
                                        <td class="admin_actions">
                                            <a href="<?= $e($orderUrl) ?>" class="admin_action">Detalji</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- STRANIČENJE -->
            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Stranice">
                    <?php if ($page > 1): ?>
                        <a href="<?= $e(admin_orders_url($query + ['strana' => $page - 1])) ?>" class="pagination_arrow" aria-label="Prethodna stranica">&lsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&lsaquo;</span>
                    <?php endif; ?>

                    <?php for ($n = 1; $n <= $totalPages; $n++): ?>
                        <?php if ($n === $page): ?>
                            <span class="pagination_page is-current" aria-current="page"><?= $n ?></span>
                        <?php else: ?>
                            <a href="<?= $e(admin_orders_url($query + ['strana' => $n])) ?>" class="pagination_page"><?= $n ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= $e(admin_orders_url($query + ['strana' => $page + 1])) ?>" class="pagination_arrow" aria-label="Sledeća stranica">&rsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&rsaquo;</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

    </div>
</section>