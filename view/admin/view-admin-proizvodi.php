<?php
// shortcut function for secure text printing in HTML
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
                    <h1 class="admin_title">Products</h1>
                    <p class="admin_subtitle">All products from the store, with pricing and stock levels.</p>
                </div>
                <a href="<?= FILE_INDEX ?>?modul=admin-proizvod-dodaj" class="admin_btn">+ Add Product</a>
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
                           placeholder="Name, category, or color" maxlength="50">
                </label>

                <label class="admin_field">
                    <span class="admin_field_label">Category</span>
                    <select name="kategorija">
                        <option value="">All categories</option>
                        <?php foreach ($_output['categories'] as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"
                                <?= $_output['category_id'] === (int) $category['id'] ? 'selected' : '' ?>>
                                <?= $e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="admin_field">
                    <span class="admin_field_label">Sort by</span>
                    <select name="sort">
                        <?php foreach ($_output['sort_options'] as $key => $option): ?>
                            <option value="<?= $e($key) ?>" <?= $_output['sort'] === $key ? 'selected' : '' ?>>
                                <?= $e($option['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <div class="admin_toolbar_actions">
                    <button type="submit" class="admin_btn">Apply</button>
                    <?php if ($isFiltered): ?>
                        <a href="<?= FILE_INDEX ?>?modul=admin-proizvodi" class="admin_link">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- PRODUCT TABLE -->
            <section class="admin_panel" aria-labelledby="products-title">
                <div class="admin_panel_head">
                    <h2 id="products-title" class="admin_panel_title">List of products</h2>
                    <p class="admin_panel_note">
                        <?php if ($total > 0): ?>
                            Showing <?= $from ?>–<?= $to ?> of <?= $total ?>
                        <?php else: ?>
                            0 products
                        <?php endif; ?>
                    </p>
                </div>

                <?php if (empty($_output['items'])): ?>
                    <p class="admin_empty">
                        <?= $isFiltered ? 'No products match the selected filters.' : 'There\'s still no product in the store.' ?>
                    </p>
                <?php else: ?>
                    <div class="admin_table_wrap">
                        <table class="admin_table">
                            <thead>
                                <tr>
                                    <th scope="col">Product</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Color</th>
                                    <th scope="col" class="admin_num">Price</th>
                                    <th scope="col" class="admin_num">In stock</th>
                                    <th scope="col" class="admin_col_date">Added</th>
                                    <th scope="col"><span class="admin_sr_only">Actions</span></th>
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
                                            <!-- Click on the product leads to change -->
                                            <a href="<?= FILE_INDEX ?>?modul=admin-proizvod-izmeni&amp;id=<?= (int) $item['id'] ?>" class="admin_product">
                                                <img src="<?= DIR_PUBLIC_PRODUCTS . $e($item['photo']) ?>" alt="" class="admin_thumb" loading="lazy">
                                                <span>
                                                    <?= $e($item['name']) ?>
                                                    <small class="admin_product_id">#<?= (int) $item['id'] ?></small>
                                                    <?php if ($isHidden): ?>
                                                        <small class="admin_badge admin_badge_hidden" title="Hidden from the storefront because it is in a customer cart">Hidden</small>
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
                                        <td class="admin_num"><?= number_format((float) $item['price'], 0, '.', ',') ?> RSD</td>
                                        <td class="admin_num">
                                            <?php if ($stock === 0): ?>
                                                <span class="admin_badge admin_badge_out">Sold out</span>
                                            <?php else: ?>
                                                <?= $stock ?> pcs.
                                                <?php if ($soldOutSizes > 0): ?>
                                                    <small class="admin_stock_note">
                                                        <?= $soldOutSizes ?> <?= $soldOutSizes === 1 ? 'Sold-out size' : 'Sold-out sizes' ?>
                                                    </small>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="admin_date admin_col_date"><?= $e(date('M j, Y', strtotime($item['date_created']))) ?></td>
                                        <td class="admin_actions">
                                            <a href="<?= FILE_INDEX ?>?modul=admin-proizvod-izmeni&amp;id=<?= (int) $item['id'] ?>" class="admin_action">Edit</a>

                                            <?php if ($isHidden): ?>
                                                <!-- hidden product: button to return to the store -->
                                                <form method="post" action="<?= FILE_INDEX ?>?modul=admin-proizvod-vrati" class="admin_inline_form">
                                                    <input type="hidden" name="admin_token" value="<?= $e($_SESSION['admin_token']) ?>">
                                                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                                    <button type="submit" class="admin_action admin_action_quiet" title="Show again in the store">Restore</button>
                                                </form>
                                            <?php else: ?>
                                                <!-- icon: opens the product page on the site, in a new tab -->
                                                <a href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $item['id'] ?>" class="admin_icon_btn"
                                                   target="_blank" rel="noopener" title="View in store" aria-label="View <?= $e($item['name']) ?> in the store">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                                        <path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>
                                                    </svg>
                                                </a>
                                            <?php endif; ?>

                                            <!-- delete: POST form; admin.js before sending the question "Are you sure?" -->
                                            <form method="post" action="<?= FILE_INDEX ?>?modul=admin-proizvod-obrisi" class="admin_inline_form"
                                                  data-confirm-delete data-name="<?= $e($item['name']) ?>">
                                                <input type="hidden" name="admin_token" value="<?= $e($_SESSION['admin_token']) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                                <button type="submit" class="admin_icon_btn admin_icon_danger"
                                                        aria-label="Delete product <?= $e($item['name']) ?>" title="Delete">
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

            <!-- STRATEGY (the same look as on the product page) -->
            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?= $e(admin_products_url($query + ['strana' => $page - 1])) ?>" class="pagination_arrow" aria-label="Previous page">&lsaquo;</a>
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
                        <a href="<?= $e(admin_products_url($query + ['strana' => $page + 1])) ?>" class="pagination_arrow" aria-label="Next page">&rsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&rsaquo;</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- WINDOW WINDOW - one for the whole table; admin.js writes the name of the product and sent the selected form -->
<dialog class="admin_dialog is-danger" id="confirm-delete" aria-labelledby="confirm-delete-title">
    <div class="admin_dialog_inner">
        <div class="admin_dialog_icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 12.5h9l1-12.5M10 11v5.5M14 11v5.5"/></svg>
        </div>
        <h2 id="confirm-delete-title" class="admin_dialog_title">Are you sure?</h2>
        <p class="admin_dialog_text">
            Product ‘<strong data-confirm-name></strong>“ It will be removed from the store and database.
            If it's in a customer cart, it'll just be hidden.
        </p>
        <div class="admin_dialog_buttons">
            <button type="button" class="admin_btn admin_btn_light" data-confirm-no>Cancel</button>
            <button type="button" class="admin_btn admin_btn_danger" data-confirm-yes>Delete</button>
        </div>
    </div>
</dialog>

<?php include(DIR_VIEW . 'admin/admin-flash.php'); // message after deleting or returning ?>

<script src="<?= DIR_PUBLIC_JS ?>admin.js?v=<?= filemtime(DIR_ROOT . 'public/js/admin.js') ?>"></script>