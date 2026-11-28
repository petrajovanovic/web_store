<?php
// kraca funkcija za bezbedan ispis teksta u HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// "1 proizvod", "21 proizvod", ali "2 proizvoda", "11 proizvoda", "25 proizvoda"
$productsLabel = fn($count) => $count . ($count % 10 === 1 && $count % 100 !== 11 ? ' proizvod' : ' proizvoda');

$token = $_SESSION['admin_token'];
$categories = $_output['categories'];
$colors = $_output['colors'];
$categoryError = $_output['category_error'];
$colorError = $_output['color_error'];

// ikonica kante (ista kao na listi proizvoda)
$trashIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 12.5h9l1-12.5M10 11v5.5M14 11v5.5"/></svg>';
// ikonica "otvori na sajtu"
$externalIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>';
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <header class="admin_head">
                <h1 class="admin_title">Kategorije i boje</h1>
                <p class="admin_subtitle">Filteri po kojima kupci biraju odeću na stranici „All clothing“. Promene se odmah vide u prodavnici.</p>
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
                        <h2 id="categories-title" class="admin_panel_title">Kategorije</h2>
                        <p class="admin_panel_note"><?= count($categories) ?> ukupno</p>
                    </div>

                    <!-- dodavanje: forma se salje na istu stranicu, polje "akcija" kaze modelu sta da radi -->
                    <form class="admin_add_form" method="post" action="<?= FILE_INDEX ?>?modul=admin-kategorije">
                        <input type="hidden" name="admin_token" value="<?= $e($token) ?>">
                        <input type="hidden" name="akcija" value="dodaj-kategoriju">

                        <label class="admin_field admin_field_grow">
                            <span class="admin_field_label">Nova kategorija</span>
                            <input type="text" name="name" id="category-name" value="<?= $e($_output['category_form']['name']) ?>"
                                   placeholder="npr. Kaputi" minlength="2" maxlength="20" required
                                   <?= $categoryError !== '' ? 'aria-invalid="true" aria-describedby="category-error" autofocus' : '' ?>>
                        </label>
                        <button type="submit" class="admin_btn">Dodaj</button>

                        <?php if ($categoryError !== ''): ?>
                            <p class="admin_add_error" id="category-error" role="alert"><?= $e($categoryError) ?></p>
                        <?php endif; ?>
                    </form>

                    <?php if (empty($categories)): ?>
                        <p class="admin_empty">Još nema kategorija.</p>
                    <?php else: ?>
                        <div class="admin_table_wrap">
                            <table class="admin_table admin_filter_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Naziv</th>
                                        <th scope="col">Proizvodi</th>
                                        <th scope="col"><span class="admin_sr_only">Radnje</span></th>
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
                                                    <span class="admin_badge admin_badge_menu" title="Link na ovu kategoriju je u glavnom meniju sajta">u meniju</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($itemCount > 0): ?>
                                                    <!-- link vodi na listu proizvoda u adminu, filtriranu po ovoj kategoriji -->
                                                    <a href="<?= FILE_INDEX ?>?modul=admin-proizvodi&amp;kategorija=<?= (int) $category['id'] ?>" class="admin_plain_link">
                                                        <?= $productsLabel($itemCount) ?>
                                                    </a>
                                                    <?php if ($hiddenCount > 0): ?>
                                                        <small class="admin_filter_note">sakrivenih: <?= $hiddenCount ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="admin_muted_text">Nema proizvoda</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="admin_actions">
                                                <!-- otvara filter u prodavnici, u novom tabu -->
                                                <a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=<?= $e($slug) ?>" class="admin_icon_btn"
                                                   target="_blank" rel="noopener" title="Pogledaj u prodavnici" aria-label="Pogledaj kategoriju <?= $e($category['name']) ?> u prodavnici">
                                                    <?= $externalIcon ?>
                                                </a>

                                                <?php if ($inMenu): ?>
                                                    <!-- kategorija iz glavnog menija ne moze da se obrise -->
                                                    <span class="admin_icon_btn is-disabled" role="img"
                                                          title="U glavnom meniju sajta - ne može da se obriše"
                                                          aria-label="Kategorija <?= $e($category['name']) ?> je u glavnom meniju i ne može da se obriše">
                                                        <?= $trashIcon ?>
                                                    </span>
                                                <?php elseif ($itemCount === 0): ?>
                                                    <!-- brisanje: POST forma; admin.js pre slanja pita "Da li ste sigurni?" -->
                                                    <form method="post" action="<?= FILE_INDEX ?>?modul=admin-kategorije" class="admin_inline_form"
                                                          data-confirm-delete data-name="<?= $e($category['name']) ?>">
                                                        <input type="hidden" name="admin_token" value="<?= $e($token) ?>">
                                                        <input type="hidden" name="akcija" value="obrisi-kategoriju">
                                                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                                        <button type="submit" class="admin_icon_btn admin_icon_danger"
                                                                aria-label="Obriši kategoriju <?= $e($category['name']) ?>" title="Obriši">
                                                            <?= $trashIcon ?>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <!-- kategorija sa proizvodima ne moze da se obrise - kanta je bleda i ne radi nista -->
                                                    <span class="admin_icon_btn is-disabled" role="img"
                                                          title="Ne može da se obriše dok ima proizvoda"
                                                          aria-label="Kategorija <?= $e($category['name']) ?> ne može da se obriše dok ima proizvoda">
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

                    <p class="admin_panel_foot">Kategorija koja ima proizvode ne može da se obriše. Prvo te proizvode prebacite u drugu kategoriju. Ne brišu se ni kategorije iz glavnog menija sajta.</p>
                </section>

                <!-- ============ BOJE ============ -->
                <section class="admin_panel" aria-labelledby="colors-title">
                    <div class="admin_panel_head">
                        <h2 id="colors-title" class="admin_panel_title">Boje</h2>
                        <p class="admin_panel_note"><?= count($colors) ?> ukupno</p>
                    </div>

                    <form class="admin_add_form" method="post" action="<?= FILE_INDEX ?>?modul=admin-kategorije">
                        <input type="hidden" name="admin_token" value="<?= $e($token) ?>">
                        <input type="hidden" name="akcija" value="dodaj-boju">

                        <label class="admin_field admin_field_grow">
                            <span class="admin_field_label">Nova boja</span>
                            <input type="text" name="name" id="color-name" value="<?= $e($_output['color_form']['name']) ?>"
                                   placeholder="npr. maslinasta" minlength="2" maxlength="20" required
                                   <?= $colorError !== '' ? 'aria-invalid="true" aria-describedby="color-error" autofocus' : '' ?>>
                        </label>

                        <!-- type="color" otvara biranje boje; salje kod oblika #rrggbb -->
                        <label class="admin_field admin_color_field">
                            <span class="admin_field_label">Kružić</span>
                            <input type="color" name="hex" value="<?= $e($_output['color_form']['hex']) ?>" title="Izaberite boju kružića">
                        </label>
                        <button type="submit" class="admin_btn">Dodaj</button>

                        <?php if ($colorError !== ''): ?>
                            <p class="admin_add_error" id="color-error" role="alert"><?= $e($colorError) ?></p>
                        <?php endif; ?>
                    </form>

                    <?php if (empty($colors)): ?>
                        <p class="admin_empty">Još nema boja.</p>
                    <?php else: ?>
                        <div class="admin_table_wrap">
                            <table class="admin_table admin_filter_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Boja</th>
                                        <th scope="col">Proizvodi</th>
                                        <th scope="col"><span class="admin_sr_only">Radnje</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($colors as $color): ?>
                                        <?php
                                        $itemCount = (int) $color['item_count'];
                                        $activeCount = (int) $color['active_count'];
                                        // kod iz baze; ako ga nema (stari red), koristi se dosadasnja lista boja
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
                                                        <small class="admin_filter_note">sakrivenih: <?= $itemCount - $activeCount ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="admin_muted_text">Nema proizvoda</span>
                                                    <small class="admin_filter_note">nije u filteru dok nema proizvoda</small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="admin_actions">
                                                <?php if ($activeCount > 0): ?>
                                                    <a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;boja%5B%5D=<?= (int) $color['id'] ?>" class="admin_icon_btn"
                                                       target="_blank" rel="noopener" title="Pogledaj u prodavnici" aria-label="Pogledaj boju <?= $e($color['name']) ?> u prodavnici">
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
                                                                aria-label="Obriši boju <?= $e($color['name']) ?>" title="Obriši">
                                                            <?= $trashIcon ?>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="admin_icon_btn is-disabled" role="img"
                                                          title="Ne može da se obriše dok ima proizvoda"
                                                          aria-label="Boja <?= $e($color['name']) ?> ne može da se obriše dok ima proizvoda">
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

                    <p class="admin_panel_foot">Boja koju nosi neki proizvod ne može da se obriše. Nova boja se u filteru prodavnice pojavljuje čim je dobije bar jedan proizvod.</p>
                </section>

            </div>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- PROZOR ZA POTVRDU BRISANJA - jedan za obe tabele; admin.js upisuje naziv i salje izabranu formu -->
<dialog class="admin_dialog is-danger" id="confirm-delete" aria-labelledby="confirm-delete-title">
    <div class="admin_dialog_inner">
        <div class="admin_dialog_icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 12.5h9l1-12.5M10 11v5.5M14 11v5.5"/></svg>
        </div>
        <h2 id="confirm-delete-title" class="admin_dialog_title">Da li ste sigurni?</h2>
        <p class="admin_dialog_text">
            „<strong data-confirm-name></strong>“ biće obrisana iz baze i uklonjena iz filtera u prodavnici.
        </p>
        <div class="admin_dialog_buttons">
            <button type="button" class="admin_btn admin_btn_light" data-confirm-no>Otkaži</button>
            <button type="button" class="admin_btn admin_btn_danger" data-confirm-yes>Obriši</button>
        </div>
    </div>
</dialog>

<?php include(DIR_VIEW . 'admin/admin-flash.php'); // poruka posle dodavanja ili brisanja ?>

<script src="<?= DIR_PUBLIC_JS ?>admin.js?v=<?= filemtime(DIR_ROOT . 'public/js/admin.js') ?>"></script>