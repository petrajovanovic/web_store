<?php
// ZAJEDNICKA FORMA ZA PROIZVOD - koriste je view-admin-proizvod-dodaj.php i view-admin-proizvod-izmeni.php.
// Pre ukljucivanja ovog fajla, view postavlja:
//   $formAction   - adresa na koju se salje forma
//   $submitLabel  - tekst na dugmetu ("Sačuvaj proizvod" / "Sačuvaj promene")
//   $errorTitle   - naslov iznad gresaka
//   $currentPhoto - ime trenutne slike (kod izmene) ili null (kod dodavanja)
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$form = $_output['form'];
$isEdit = $currentPhoto !== null;
?>
<?php if (!empty($_output['app_errors'])): ?>
    <p class="admin_errors_title"><?= $e($errorTitle) ?></p>
    <ul class="admin_errors" role="alert">
        <?php foreach ($_output['app_errors'] as $error): ?>
            <li><?= $e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<!-- enctype="multipart/form-data" je obavezan kad forma salje fajl (sliku) -->
<form class="admin_form" method="post" action="<?= $e($formAction) ?>" enctype="multipart/form-data">
    <input type="hidden" name="admin_token" value="<?= $e($_SESSION['admin_token']) ?>">

    <!-- LEVA KOLONA: osnovni podaci -->
    <div class="admin_panel admin_form_main">
        <div class="admin_panel_head">
            <h2 class="admin_panel_title">Osnovni podaci</h2>
        </div>

        <div class="admin_form_body">
            <div class="admin_field">
                <label class="admin_field_label" for="product-name">Naziv</label>
                <input type="text" id="product-name" name="name" maxlength="30" required
                       value="<?= $e($form['name']) ?>" placeholder="npr. Lanena Haljina &quot;Sofia&quot;">
                <small class="admin_hint">Najviše 30 znakova.</small>
            </div>

            <div class="admin_field">
                <label class="admin_field_label" for="product-description">Opis</label>
                <textarea id="product-description" name="description" rows="5" maxlength="2000" required
                          placeholder="Materijal, kroj, za koju priliku..."><?= $e($form['description']) ?></textarea>
            </div>

            <div class="admin_form_row">
                <div class="admin_field">
                    <label class="admin_field_label" for="product-price">Cena (RSD)</label>
                    <input type="number" id="product-price" name="price" min="1" max="999999" step="0.01"
                           inputmode="decimal" required value="<?= $e($form['price']) ?>" placeholder="npr. 7200">
                </div>

                <div class="admin_field">
                    <label class="admin_field_label" for="product-category">Kategorija</label>
                    <select id="product-category" name="category_id" required>
                        <option value="" disabled <?= $form['category_id'] === '' ? 'selected' : '' ?>>Izaberite</option>
                        <?php foreach ($_output['categories'] as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"
                                <?= (string) $form['category_id'] === (string) $category['id'] ? 'selected' : '' ?>>
                                <?= $e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin_field">
                    <label class="admin_field_label" for="product-color">Boja</label>
                    <select id="product-color" name="color_id" required>
                        <option value="" disabled <?= $form['color_id'] === '' ? 'selected' : '' ?>>Izaberite</option>
                        <?php foreach ($_output['colors'] as $color): ?>
                            <option value="<?= (int) $color['id'] ?>"
                                <?= (string) $form['color_id'] === (string) $color['id'] ? 'selected' : '' ?>>
                                <?= $e(mb_convert_case($color['color'], MB_CASE_TITLE, 'UTF-8')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- DESNA KOLONA: slika i stanje -->
    <div class="admin_form_side">
        <div class="admin_panel">
            <div class="admin_panel_head">
                <h2 class="admin_panel_title">Slika</h2>
            </div>

            <div class="admin_form_body">
                <!-- pregled slike - kod izmene je tu trenutna slika; public/js/admin-product-form.js je menja izabranom -->
                <div class="admin_image_preview" id="image-preview">
                    <?php if ($isEdit): ?>
                        <img src="<?= DIR_PUBLIC_PRODUCTS . $e($currentPhoto) ?>" alt="Trenutna slika proizvoda">
                    <?php else: ?>
                        <span class="admin_image_placeholder">Slika još nije izabrana</span>
                    <?php endif; ?>
                </div>

                <div class="admin_field">
                    <label class="admin_field_label" for="product-photo"><?= $isEdit ? 'Nova slika (opciono)' : 'Fajl slike' ?></label>
                    <!-- kod izmene polje nije obavezno: ako se ne izabere nova slika, ostaje trenutna -->
                    <input type="file" id="product-photo" name="photo" <?= $isEdit ? '' : 'required' ?>
                           accept="<?= $e(implode(',', $_output['image_types'])) ?>"
                           data-max-mb="<?= (int) $_output['image_max_mb'] ?>">
                    <?php if (!empty($_output['form_sent'])): ?>
                        <!-- browser iz bezbednosnih razloga ne pamti izabrani fajl posle slanja forme -->
                        <small class="admin_hint admin_hint_warn">
                            <?= $isEdit ? 'Ako ste izabrali novu sliku, izaberite je ponovo.' : 'Posle slanja forme sliku treba izabrati ponovo.' ?>
                        </small>
                    <?php endif; ?>
                    <small class="admin_hint" id="image-hint">
                        <?php if ($isEdit): ?>
                            Ostavite prazno da zadržite trenutnu sliku.
                        <?php endif; ?>
                        JPG, PNG ili WEBP, najviše <?= (int) $_output['image_max_mb'] ?> MB.
                        Najbolje uspravna slika (3:4).
                    </small>
                </div>
            </div>
        </div>

        <div class="admin_panel">
            <div class="admin_panel_head">
                <h2 class="admin_panel_title">Stanje po veličinama</h2>
            </div>

            <div class="admin_form_body">
                <div class="admin_sizes">
                    <?php foreach ($_output['sizes'] as $size): ?>
                        <?php $sizeId = (int) $size['id']; ?>
                        <div class="admin_size">
                            <label for="stock-<?= $sizeId ?>"><?= $e($size['name']) ?></label>
                            <!-- name="stock[3]" - PHP od ovih polja pravi niz $_POST['stock'] = [id velicine => komada] -->
                            <input type="number" id="stock-<?= $sizeId ?>" name="stock[<?= $sizeId ?>]"
                                   min="0" max="999" step="1" inputmode="numeric"
                                   value="<?= $e($form['stock'][$sizeId] ?? 0) ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
                <small class="admin_hint">Broj komada na lageru. 0 znači da je veličina rasprodata.</small>
            </div>
        </div>
    </div>

    <!-- DUGMICI -->
    <div class="admin_form_actions">
        <button type="submit" class="admin_btn"><?= $e($submitLabel) ?></button>
        <a href="<?= FILE_INDEX ?>?modul=admin-proizvodi" class="admin_link"><?= $isEdit ? 'Nazad na listu' : 'Otkaži' ?></a>
    </div>
</form>

<?php include(DIR_VIEW . 'admin/admin-flash.php'); // prozor sa porukom posle cuvanja ?>

<script src="<?= DIR_PUBLIC_JS ?>admin.js?v=<?= filemtime(DIR_ROOT . 'public/js/admin.js') ?>"></script>
<script src="<?= DIR_PUBLIC_JS ?>admin-product-form.js?v=<?= filemtime(DIR_ROOT . 'public/js/admin-product-form.js') ?>"></script>
