<?php
// kraca funkcija za bezbedan ispis teksta u HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$query = $_output['query'];
$page = $_output['page'];
$totalPages = $_output['total_pages'];
$total = $_output['total'];
$from = $total > 0 ? ($page - 1) * $_output['per_page'] + 1 : 0;
$to = min($page * $_output['per_page'], $total);
$isFiltered = $_output['search_text'] !== '' || $_output['category_id'] !== null;
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <header class="admin_head admin_head_row">
                <div>
                    <h1 class="admin_title">Proizvodi</h1>
                    <p class="admin_subtitle">Svi proizvodi iz prodavnice, sa cenom i stanjem na lageru.</p>
                </div>
                <a href="<?= FILE_INDEX ?>?modul=admin-proizvod-dodaj" class="admin_btn">+ Dodaj proizvod</a>
            </header>

            <?php if (!empty($_output['app_errors'])): ?>
                <ul class="admin_errors" role="alert">
                    <?php foreach ($_output['app_errors'] as $error): ?>
                        <li><?= $e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <!-- PRETRAGA, FILTER I SORTIRANJE (GET forma - parametri idu u adresu) -->
            <form class="admin_toolbar" method="get" action="<?= FILE_INDEX ?>">
                <input type="hidden" name="modul" value="admin-proizvodi">

                <label class="admin_field admin_field_grow">
                    <span class="admin_field_label">Search</span>
                    <input type="search" name="q" value="<?= $e($_output['search_text']) ?>"
                           placeholder="Naziv, kategorija ili boja" maxlength="50">
                </label>

                <label class="admin_field">
                    <span class="admin_field_label">Kategorija</span>
                    <select name="kategorija">
                        <option value="">Sve kategorije</option>
                        <?php foreach ($_output['categories'] as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"
                                <?= $_output['category_id'] === (int) $category['id'] ? 'selected' : '' ?>>
                                <?= $e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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
                        <a href="<?= FILE_INDEX ?>?modul=admin-proizvodi" class="admin_link">Poništi</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- TABELA PROIZVODA -->
            <section class="admin_panel" aria-labelledby="products-title">
                <div class="admin_panel_head">
                    <h2 id="products-title" class="admin_panel_title">Lista proizvoda</h2>
                    <p class="admin_panel_note">
                        <?php if ($total > 0): ?>
                            Prikazano <?= $from ?>–<?= $to ?> od <?= $total ?>
                        <?php else: ?>
                            0 proizvoda
                        <?php endif; ?>
                    </p>
                </div>

                <?php if (empty($_output['items'])): ?>
                    <p class="admin_empty">
                        <?= $isFiltered ? 'Nema proizvoda za izabrane filtere.' : 'U prodavnici još nema proizvoda.' ?>
                    </p>
                <?php else: ?>
                    <div class="admin_table_wrap">
                        <table class="admin_table">
                            <thead>
                                <tr>
                                    <th scope="col">Proizvod</th>
                                    <th scope="col">Kategorija</th>
                                    <th scope="col">Boja</th>
                                    <th scope="col" class="admin_num">Cena</th>
                                    <th scope="col" class="admin_num">Na lageru</th>
                                    <th scope="col" class="admin_col_date">Dodat</th>
                                    <th scope="col"><span class="admin_sr_only">Akcije</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_output['items'] as $item): ?>
                                    <?php
                                    $stock = (int) $item['stock'];
                                    $soldOutSizes = (int) $item['sold_out_sizes'];
                                    $isHidden = (int) $item['is_active'] !== 1;
                                    ?>
                                    <tr<?= $isHidden ? ' class="is-hidden"' : '' ?>>
                                        <td>
                                            <!-- klik na proizvod vodi na izmenu -->
                                            <a href="<?= FILE_INDEX ?>?modul=admin-proizvod-izmeni&amp;id=<?= (int) $item['id'] ?>" class="admin_product">
                                                <img src="<?= DIR_PUBLIC_PRODUCTS . $e($item['photo']) ?>" alt="" class="admin_thumb" loading="lazy">
                                                <span>
                                                    <?= $e($item['name']) ?>
                                                    <small class="admin_product_id">#<?= (int) $item['id'] ?></small>
                                                    <?php if ($isHidden): ?>
                                                        <small class="admin_badge admin_badge_hidden" title="Obrisan dok je bio u korpi kupca - ne prikazuje se u prodavnici">Sakriven</small>
                                                    <?php endif; ?>
                                                </span>
                                            </a>
                                        </td>
                                        <td><?= $e($item['category_name']) ?></td>
                                        <td>
                                            <span class="admin_color">
                                                <span class="swatch<?= common_color_is_pattern($item['color_name']) ? ' swatch_pattern' : '' ?>"
                                                      style="--swatch: <?= $e($item['color_hex'] ?: common_color_hex($item['color_name'])) ?>" aria-hidden="true"></span>
                                                <?= $e(mb_convert_case($item['color_name'], MB_CASE_TITLE, 'UTF-8')) ?>
                                            </span>
                                        </td>
                                        <td class="admin_num"><?= number_format((float) $item['price'], 0, ',', '.') ?> RSD</td>
                                        <td class="admin_num">
                                            <?php if ($stock === 0): ?>
                                                <span class="admin_badge admin_badge_out">Rasprodato</span>
                                            <?php else: ?>
                                                <?= $stock ?> kom.
                                                <?php if ($soldOutSizes > 0): ?>
                                                    <small class="admin_stock_note">
                                                        <?= $soldOutSizes ?> <?= $soldOutSizes === 1 ? 'veličina rasprodata' : 'veličine rasprodate' ?>
                                                    </small>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="admin_date admin_col_date"><?= $e(date('d.m.Y.', strtotime($item['date_created']))) ?></td>
                                        <td class="admin_actions">
                                            <a href="<?= FILE_INDEX ?>?modul=admin-proizvod-izmeni&amp;id=<?= (int) $item['id'] ?>" class="admin_action">Izmeni</a>

                                            <?php if ($isHidden): ?>
                                                <!-- sakriven proizvod: dugme za vracanje u prodavnicu -->
                                                <form method="post" action="<?= FILE_INDEX ?>?modul=admin-proizvod-vrati" class="admin_inline_form">
                                                    <input type="hidden" name="admin_token" value="<?= $e($_SESSION['admin_token']) ?>">
                                                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                                    <button type="submit" class="admin_action admin_action_quiet" title="Ponovo prikaži u prodavnici">Vrati</button>
                                                </form>
                                            <?php else: ?>
                                                <!-- ikonica: otvara stranicu proizvoda na sajtu, u novom tabu -->
                                                <a href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $item['id'] ?>" class="admin_icon_btn"
                                                   target="_blank" rel="noopener" title="Pogledaj na sajtu" aria-label="Pogledaj <?= $e($item['name']) ?> na sajtu">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                                        <path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>
                                                    </svg>
                                                </a>
                                            <?php endif; ?>

                                            <!-- brisanje: POST forma; admin.js pre slanja pita "Da li ste sigurni?" -->
                                            <form method="post" action="<?= FILE_INDEX ?>?modul=admin-proizvod-obrisi" class="admin_inline_form"
                                                  data-confirm-delete data-name="<?= $e($item['name']) ?>">
                                                <input type="hidden" name="admin_token" value="<?= $e($_SESSION['admin_token']) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                                <button type="submit" class="admin_icon_btn admin_icon_danger"
                                                        aria-label="Obriši proizvod <?= $e($item['name']) ?>" title="Obriši">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                                        <path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 12.5h9l1-12.5M10 11v5.5M14 11v5.5"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <!-- STRANICENJE (isti izgled kao na stranici sa proizvodima) -->
            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Stranice">
                    <?php if ($page > 1): ?>
                        <a href="<?= $e(admin_products_url($query + ['strana' => $page - 1])) ?>" class="pagination_arrow" aria-label="Prethodna stranica">&lsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&lsaquo;</span>
                    <?php endif; ?>

                    <?php for ($n = 1; $n <= $totalPages; $n++): ?>
                        <?php if ($n === $page): ?>
                            <span class="pagination_page is-current" aria-current="page"><?= $n ?></span>
                        <?php else: ?>
                            <a href="<?= $e(admin_products_url($query + ['strana' => $n])) ?>" class="pagination_page"><?= $n ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= $e(admin_products_url($query + ['strana' => $page + 1])) ?>" class="pagination_arrow" aria-label="Sledeća stranica">&rsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&rsaquo;</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- PROZOR ZA POTVRDU BRISANJA - jedan za celu tabelu; admin.js upisuje naziv proizvoda i salje izabranu formu -->
<dialog class="admin_dialog is-danger" id="confirm-delete" aria-labelledby="confirm-delete-title">
    <div class="admin_dialog_inner">
        <div class="admin_dialog_icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 12.5h9l1-12.5M10 11v5.5M14 11v5.5"/></svg>
        </div>
        <h2 id="confirm-delete-title" class="admin_dialog_title">Da li ste sigurni?</h2>
        <p class="admin_dialog_text">
            Proizvod „<strong data-confirm-name></strong>“ biće obrisan iz prodavnice i iz baze.
            Ako je u korpi nekog kupca, biće samo sakriven.
        </p>
        <div class="admin_dialog_buttons">
            <button type="button" class="admin_btn admin_btn_light" data-confirm-no>Otkaži</button>
            <button type="button" class="admin_btn admin_btn_danger" data-confirm-yes>Obriši</button>
        </div>
    </div>
</dialog>

<?php include(DIR_VIEW . 'admin/admin-flash.php'); // poruka posle brisanja ili vracanja ?>

<script src="<?= DIR_PUBLIC_JS ?>admin.js?v=<?= filemtime(DIR_ROOT . 'public/js/admin.js') ?>"></script>