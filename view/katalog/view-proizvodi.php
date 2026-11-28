<?php
// kraca funkcija za bezbedan ispis teksta u HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
 
$selectedCategories = $_output['selected_categories'] ?? [];
$selectedColors = $_output['selected_colors'] ?? [];
$query = $_output['query'] ?? [];
$page = $_output['page'];
$totalPages = $_output['total_pages'];
$total = $_output['total'];
$from = $total > 0 ? ($page - 1) * $_output['per_page'] + 1 : 0;
$to = min($page * $_output['per_page'], $total);
$activeFilters = $_output['active_filter_count'] ?? 0;
$searchText = $_output['search_text'] ?? '';
?>
<section class="shop">
    <div class="shop_container">
 
        <!-- putanja -->
        <nav class="shop_breadcrumb" aria-label="Breadcrumb">
            <a href="<?= FILE_INDEX ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= $e($_output['heading']) ?></span>
        </nav>
 
        <h1 class="shop_title"><?= $e($_output['heading']) ?></h1>
 
        <?php if ($searchText !== ''): ?>
            <!-- sta je korisnik trazio + link da se pretraga ukloni (filteri ostaju) -->
            <p class="shop_search_info">
                <span>Rezultati za „<strong><?= $e($searchText) ?></strong>“</span>
                <a href="<?= $e(products_url(array_diff_key($query, ['q' => true]))) ?>" class="shop_search_clear">Clear search</a>
            </p>
        <?php endif; ?>
 
        <?php if (!empty($_output['app_errors'])): ?>
            <ul class="shop_errors" role="alert">
                <?php foreach ($_output['app_errors'] as $error): ?>
                    <li><?= $e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
 
        <div class="shop_layout">
 
            <!-- FILTERI - leva kolona -->
            <aside class="shop_filters" id="shop-filters" aria-label="Filters">
                <form id="filter-form" method="get" action="<?= FILE_INDEX ?>">
                    <input type="hidden" name="modul" value="proizvodi">
                    <?php if ($searchText !== ''): ?>
                        <!-- da pretraga ostane i kad se promene filteri -->
                        <input type="hidden" name="q" value="<?= $e($searchText) ?>">
                    <?php endif; ?>
 
                    <div class="filters_head">
                        <h2 class="filters_title">Filters</h2>
                        <div class="filters_head_actions">
                            <?php if ($activeFilters > 0): ?>
                                <a href="<?= FILE_INDEX ?>?modul=proizvodi" class="filters_reset">Clear all</a>
                            <?php endif; ?>
                            <button type="button" class="filters_close" aria-label="Close filters">&times;</button>
                        </div>
                    </div>
 
                    <!-- kategorija -->
                    <fieldset class="filter_group">
                        <legend class="filter_legend">Category</legend>
                        <?php foreach ($_output['categories'] as $slug => $category): ?>
                            <label class="filter_option">
                                <input type="checkbox" name="kategorija[]" value="<?= $e($slug) ?>"
                                    <?= in_array($slug, $selectedCategories, true) ? 'checked' : '' ?>>
                                <span class="filter_check" aria-hidden="true"></span>
                                <span class="filter_label"><?= $e($category['name']) ?></span>
                                <span class="filter_count"><?= $category['count'] ?></span>
                            </label>
                        <?php endforeach; ?>
                        <?php if (count($selectedCategories) > 1): ?>
                            <p class="filter_category_total">Total results <strong><?= $total ?></strong></p>
                        <?php endif; ?>
                    </fieldset>
 
                    <!-- boja -->
                    <?php if (!empty($_output['colors'])): ?>
                        <fieldset class="filter_group">
                            <legend class="filter_legend">Color</legend>
                            <div class="filter_colors">
                                <?php foreach ($_output['colors'] as $colorId => $color): ?>
                                    <?php
                                    $isPattern = common_color_is_pattern($color['name']);
                                    // kod boje iz baze; ako ga nema, koristi se dosadasnja lista boja
                                    $hex = $color['hex'] ?: common_color_hex($color['name']);
                                    ?>
                                    <label class="filter_color" title="<?= $e($color['name']) ?>">
                                        <input type="checkbox" name="boja[]" value="<?= $colorId ?>"
                                            <?= in_array($colorId, $selectedColors, true) ? 'checked' : '' ?>>
                                        <span class="swatch<?= $isPattern ? ' swatch_pattern' : '' ?>"
                                              style="--swatch: <?= $e($hex) ?>" aria-hidden="true"></span>
                                        <span class="filter_label"><?= $e(mb_convert_case($color['name'], MB_CASE_TITLE, 'UTF-8')) ?></span>
                                        <span class="filter_count"><?= $color['count'] ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    <?php endif; ?>
 
                    <!-- cena -->
                    <fieldset class="filter_group">
                        <legend class="filter_legend">Price (RSD)</legend>
                        <div class="filter_price">
                            <label>
                                <span class="filter_price_label">From</span>
                                <input type="number" name="cena_od" min="0" step="100" inputmode="numeric"
                                       placeholder="<?= $e($_output['price_min'] ?? 0) ?>"
                                       value="<?= $e($_output['price_from'] ?? '') ?>">
                            </label>
                            <span class="filter_price_dash" aria-hidden="true">–</span>
                            <label>
                                <span class="filter_price_label">To</span>
                                <input type="number" name="cena_do" min="0" step="100" inputmode="numeric"
                                       placeholder="<?= $e($_output['price_max'] ?? '') ?>"
                                       value="<?= $e($_output['price_to'] ?? '') ?>">
                            </label>
                        </div>
                        <button type="submit" class="filter_apply">Apply</button>
                    </fieldset>
                </form>
            </aside>
 
            <!-- PROIZVODI - desna kolona -->
            <div class="shop_content">
 
                <div class="shop_toolbar">
                    <button type="button" class="filters_toggle" aria-controls="shop-filters" aria-expanded="false">
                        Filters<?= $activeFilters > 0 ? ' (' . $activeFilters . ')' : '' ?>
                    </button>
 
                    <p class="shop_count">
                        <?php if ($total > 0): ?>
                            Prikazano <?= $from ?>–<?= $to ?> od <?= $total ?> proizvoda
                        <?php else: ?>
                            0 proizvoda
                        <?php endif; ?>
                    </p>
 
                    <label class="shop_sort">
                        <span>Sort by:</span>
                        <!-- form="filter-form" povezuje ovaj select sa formom za filtere iako nije unutar nje -->
                        <select name="sort" form="filter-form">
                            <?php foreach ($_output['sort_options'] as $key => $option): ?>
                                <option value="<?= $e($key) ?>" <?= ($_output['sort'] ?? 'najnovije') === $key ? 'selected' : '' ?>>
                                    <?= $e($option['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
 
                <?php if (empty($_output['items'])): ?>
                    <div class="shop_empty">
                        <h2>No products found</h2>
                        <?php if ($searchText !== ''): ?>
                            <p>Nismo pronašli proizvode za „<?= $e($searchText) ?>“. Proverite da li je reč dobro napisana ili probajte opštiji pojam.</p>
                        <?php else: ?>
                            <p>No products match the selected filters.</p>
                        <?php endif; ?>
                        <a href="<?= FILE_INDEX ?>?modul=proizvodi" class="home_btn">Shop all clothing</a>
                    </div>
                <?php else: ?>
                    <div class="shop_grid">
                        <?php foreach ($_output['items'] as $item): ?>
                            <article class="product_card" id="proizvod-<?= (int) $item['id'] ?>">
                                <a href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $item['id'] ?>" class="product_card_link">
                                    <div class="product_card_image">
                                        <img src="<?= DIR_PUBLIC_PRODUCTS . $e($item['photo']) ?>"
                                             alt="<?= $e($item['name']) ?>" loading="lazy">
                                        <?php if ((int) $item['stock'] === 0): ?>
                                            <span class="product_card_badge">Sold out</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product_card_info">
                                        <h3 class="product_card_name"><?= $e($item['name']) ?></h3>
                                        <p class="product_card_price"><?= number_format((float) $item['price'], 0, ',', '.') ?> RSD</p>
                                    </div>
                                </a>
                                <!-- srce - dodaje u omiljeno / uklanja iz omiljenog -->
                                <?php $favoriteItem = $item; include(DIR_VIEW . 'omiljeno/favorite-button.php'); ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
 
                    <!-- stranicenje -->
                    <?php if ($totalPages > 1): ?>
                        <nav class="pagination" aria-label="Pages">
                            <?php if ($page > 1): ?>
                                <a href="<?= $e(products_url($query + ['strana' => $page - 1])) ?>" class="pagination_arrow" aria-label="Previous page">&lsaquo;</a>
                            <?php else: ?>
                                <span class="pagination_arrow is-disabled" aria-hidden="true">&lsaquo;</span>
                            <?php endif; ?>
 
                            <?php
                            $visiblePages = $totalPages <= 7
                                ? range(1, $totalPages)
                                : array_unique(array_merge([1], range(max(2, $page - 1), min($totalPages - 1, $page + 1)), [$totalPages]));
                            $previousPage = 0;
                            ?>
                            <?php foreach ($visiblePages as $n): ?>
                                <?php if ($n > $previousPage + 1): ?>
                                    <span class="pagination_gap" aria-hidden="true">…</span>
                                <?php endif; ?>
                                <?php $previousPage = $n; ?>
                                <?php if ($n === $page): ?>
                                    <span class="pagination_page is-current" aria-current="page"><?= $n ?></span>
                                <?php else: ?>
                                    <a href="<?= $e(products_url($query + ['strana' => $n])) ?>" class="pagination_page"><?= $n ?></a>
                                <?php endif; ?>
                            <?php endforeach; ?>
 
                            <?php if ($page < $totalPages): ?>
                                <a href="<?= $e(products_url($query + ['strana' => $page + 1])) ?>" class="pagination_arrow" aria-label="Next page">&rsaquo;</a>
                            <?php else: ?>
                                <span class="pagination_arrow is-disabled" aria-hidden="true">&rsaquo;</span>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
 
            </div>
        </div>
    </div>
</section>
 
<script src="<?= DIR_PUBLIC_JS ?>products.js"></script>
