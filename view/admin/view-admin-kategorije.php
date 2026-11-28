<?php
// shortcut function for secure text printing in HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// "1 product", "21 product", or "2 products", "11 products", "25 products"
$productsLabel = fn($count) => $count . ($count === 1 ? ' product' : ' products');

$token = $_SESSION['admin_token'];
$categories = $_output['categories'];
$colors = $_output['colors'];
$categoryError = $_output['category_error'];
$colorError = $_output['color_error'];

// bucket icon (just like on product list)
$trashIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 12.5h9l1-12.5M10 11v5.5M14 11v5.5"/></svg>';
// "Open on Site" icon
$externalIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>';
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <header class="admin_head">
                <h1 class="admin_title">Categories and colors</h1>
                <p class="admin_subtitle">Manage the category and color filters customers use in the storefront.</p>
            </header>

            <?php if (!empty($_output['app_errors'])): ?>
                <ul class="admin_errors" role="alert">
                    <?php foreach ($_output['app_errors'] as $error): ?>
                        <li><?= $e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>

            <div class="admin_filters">

                <!-- ============ KATEGORIJE ============ -->
                <section class="admin_panel" aria-labelledby="categories-title">
                    <div class="admin_panel_head">
                        <h2 id="categories-title" class="admin_panel_title">Categories</h2>
                        <p class="admin_panel_note"><?= count($categories) ?> total</p>
                    </div>

                    <!-- addition: form is sent to the same page, field "action" tells the model what to do -->
                    <form class="admin_add_form" method="post" action="<?= FILE_INDEX ?>?modul=admin-kategorije">
                        <input type="hidden" name="admin_token" value="<?= $e($token) ?>">
                        <input type="hidden" name="akcija" value="dodaj-kategoriju">

                        <label class="admin_field admin_field_grow">
                            <span class="admin_field_label">New category</span>
                            <input type="text" name="name" id="category-name" value="<?= $e($_output['category_form']['name']) ?>"
                                   placeholder="e.g. Coats" minlength="2" maxlength="20" required
                                   <?= $categoryError !== '' ? 'aria-invalid="true" aria-describedby="category-error" autofocus' : '' ?>>
                        </label>
                        <button type="submit" class="admin_btn">Add</button>

                        <?php if ($categoryError !== ''): ?>
                            <p class="admin_add_error" id="category-error" role="alert"><?= $e($categoryError) ?></p>
                        <?php endif; ?>
                    </form>

                    <?php if (empty($categories)): ?>
                        <p class="admin_empty">No categories yet.</p>
                    <?php else: ?>
                        <div class="admin_table_wrap">
                            <table class="admin_table admin_filter_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Name</th>
                                        <th scope="col">Products</th>
                                        <th scope="col"><span class="admin_sr_only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $category): ?>
                                        <?php
                                        $itemCount = (int) $category['item_count'];
                                        $hiddenCount = $itemCount - (int) $category['active_count'];
                                        $slug = common_slug($category['name']);
                                        $inMenu = in_array($slug, $_output['menu_category_slugs'], true);
                                        ?>
                                        <tr>
                                            <td class="admin_filter_name">
                                                <?= $e($category['name']) ?>
                                                <?php if ($inMenu): ?>
                                                    <span class="admin_badge admin_badge_menu" title="Link to this category is in the main website menu">In menu</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($itemCount > 0): ?>
                                                    <!-- link leads to list of products in admin, filtered by this category -->
                                                    <a href="<?= FILE_INDEX ?>?modul=admin-proizvodi&amp;kategorija=<?= (int) $category['id'] ?>" class="admin_plain_link">
                                                        <?= $productsLabel($itemCount) ?>
                                                    </a>
                                                    <?php if ($hiddenCount > 0): ?>
                                                        <small class="admin_filter_note">Hidden: <?= $hiddenCount ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="admin_muted_text">No products</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="admin_actions">
                                                <!-- opens a filter in the store, in a new tab -->
                                                <a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=<?= $e($slug) ?>" class="admin_icon_btn"
                                                   target="_blank" rel="noopener" title="View in store" aria-label="View category <?= $e($category['name']) ?> in the store">
                                                    <?= $externalIcon ?>
                                                </a>

                                                <?php if ($inMenu): ?>
                                                    <!-- The main menu category cannot be deleted -->
                                                    <span class="admin_icon_btn is-disabled" role="img"
                                                          title="In the main menu of the site - cannot be deleted"
                                                          aria-label="Category <?= $e($category['name']) ?> is in the main menu and cannot be deleted">
                                                        <?= $trashIcon ?>
                                                    </span>
                                                <?php elseif ($itemCount === 0): ?>
                                                    <!-- delete: POST form; admin.js before sending the question "Are you sure?" -->
                                                    <form method="post" action="<?= FILE_INDEX ?>?modul=admin-kategorije" class="admin_inline_form"
                                                          data-confirm-delete data-name="<?= $e($category['name']) ?>">
                                                        <input type="hidden" name="admin_token" value="<?= $e($token) ?>">
                                                        <input type="hidden" name="akcija" value="obrisi-kategoriju">
                                                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                                        <button type="submit" class="admin_icon_btn admin_icon_danger"
                                                                aria-label="Delete category <?= $e($category['name']) ?>" title="Delete">
                                                            <?= $trashIcon ?>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <!-- Product category cannot be deleted - bucket is pale and does nothing -->
                                                    <span class="admin_icon_btn is-disabled" role="img"
                                                          title="Cannot be deleted while in use"
                                                          aria-label="Category <?= $e($category['name']) ?> cannot be deleted while products use it">
                                                        <?= $trashIcon ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <p class="admin_panel_foot">Move products to another category before deleting their current category. Categories in the main menu are protected.</p>
                </section>

                <!-- ============ BOJE ============ -->
                <section class="admin_panel" aria-labelledby="colors-title">
                    <div class="admin_panel_head">
                        <h2 id="colors-title" class="admin_panel_title">Colors</h2>
                        <p class="admin_panel_note"><?= count($colors) ?> total</p>
                    </div>

                    <form class="admin_add_form" method="post" action="<?= FILE_INDEX ?>?modul=admin-kategorije">
                        <input type="hidden" name="admin_token" value="<?= $e($token) ?>">
                        <input type="hidden" name="akcija" value="dodaj-boju">

                        <label class="admin_field admin_field_grow">
                            <span class="admin_field_label">New color</span>
                            <input type="text" name="name" id="color-name" value="<?= $e($_output['color_form']['name']) ?>"
                                   placeholder="e.g. Olive" minlength="2" maxlength="20" required
                                   <?= $colorError !== '' ? 'aria-invalid="true" aria-describedby="color-error" autofocus' : '' ?>>
                        </label>

                        <!-- type="color" otvara biranje boje; salje kod oblika #rrggbb -->
                        <label class="admin_field admin_color_field">
                            <span class="admin_field_label">Circle</span>
                            <input type="color" name="hex" value="<?= $e($_output['color_form']['hex']) ?>" title="Choose a swatch color">
                        </label>
                        <button type="submit" class="admin_btn">Add</button>

                        <?php if ($colorError !== ''): ?>
                            <p class="admin_add_error" id="color-error" role="alert"><?= $e($colorError) ?></p>
                        <?php endif; ?>
                    </form>

                    <?php if (empty($colors)): ?>
                        <p class="admin_empty">No colors yet.</p>
                    <?php else: ?>
                        <div class="admin_table_wrap">
                            <table class="admin_table admin_filter_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Color</th>
                                        <th scope="col">Products</th>
                                        <th scope="col"><span class="admin_sr_only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($colors as $color): ?>
                                        <?php
                                        $itemCount = (int) $color['item_count'];
                                        $activeCount = (int) $color['active_count'];
                                        // base code; if not present (old row), the current colour list is used
                                        $hex = $color['hex'] ?: common_color_hex($color['name']);
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="admin_color admin_filter_name">
                                                    <span class="swatch<?= common_color_is_pattern($color['name']) ? ' swatch_pattern' : '' ?>"
                                                          style="--swatch: <?= $e($hex) ?>" aria-hidden="true"></span>
                                                    <?= $e(mb_convert_case($color['name'], MB_CASE_TITLE, 'UTF-8')) ?>
                                                    <small class="admin_filter_hex"><?= $e($hex) ?></small>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($itemCount > 0): ?>
                                                    <?= $productsLabel($itemCount) ?>
                                                    <?php if ($itemCount > $activeCount): ?>
                                                        <small class="admin_filter_note">Hidden: <?= $itemCount - $activeCount ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="admin_muted_text">No products</span>
                                                    <small class="admin_filter_note">Appears in filters once a product uses it</small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="admin_actions">
                                                <?php if ($activeCount > 0): ?>
                                                    <a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;boja%5B%5D=<?= (int) $color['id'] ?>" class="admin_icon_btn"
                                                       target="_blank" rel="noopener" title="View in store" aria-label="View color <?= $e($color['name']) ?> in the store">
                                                        <?= $externalIcon ?>
                                                    </a>
                                                <?php endif; ?>

                                                <?php if ($itemCount === 0): ?>
                                                    <form method="post" action="<?= FILE_INDEX ?>?modul=admin-kategorije" class="admin_inline_form"
                                                          data-confirm-delete data-name="<?= $e(mb_convert_case($color['name'], MB_CASE_TITLE, 'UTF-8')) ?>">
                                                        <input type="hidden" name="admin_token" value="<?= $e($token) ?>">
                                                        <input type="hidden" name="akcija" value="obrisi-boju">
                                                        <input type="hidden" name="id" value="<?= (int) $color['id'] ?>">
                                                        <button type="submit" class="admin_icon_btn admin_icon_danger"
                                                                aria-label="Delete color <?= $e($color['name']) ?>" title="Delete">
                                                            <?= $trashIcon ?>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="admin_icon_btn is-disabled" role="img"
                                                          title="Cannot be deleted while in use"
                                                          aria-label="Color <?= $e($color['name']) ?> cannot be deleted while products use it">
                                                        <?= $trashIcon ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <p class="admin_panel_foot">Colors assigned to products cannot be deleted. A new color appears in the storefront filters once a product uses it.</p>
                </section>

            </div>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- WINDOW WINDOW - one for both tables; admin.js writes the name and salses of the selected form -->
<dialog class="admin_dialog is-danger" id="confirm-delete" aria-labelledby="confirm-delete-title">
    <div class="admin_dialog_inner">
        <div class="admin_dialog_icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 12.5h9l1-12.5M10 11v5.5M14 11v5.5"/></svg>
        </div>
        <h2 id="confirm-delete-title" class="admin_dialog_title">Are you sure?</h2>
        <p class="admin_dialog_text">
            „<strong data-confirm-name></strong>“ will be deleted from the database and removed from the storefront filters.
        </p>
        <div class="admin_dialog_buttons">
            <button type="button" class="admin_btn admin_btn_light" data-confirm-no>Cancel</button>
            <button type="button" class="admin_btn admin_btn_danger" data-confirm-yes>Delete</button>
        </div>
    </div>
</dialog>

<?php include(DIR_VIEW . 'admin/admin-flash.php'); // messages after addition or deletion ?>

<script src="<?= DIR_PUBLIC_JS ?>admin.js?v=<?= filemtime(DIR_ROOT . 'public/js/admin.js') ?>"></script>