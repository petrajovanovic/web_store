<?php
// COMMON FORM FOR PRODUCTION - use it view-admin-product-add.php and view-admin-product-change.php.
// Pre ukljucivanja ovog fajla, view postavlja:
//   $formAction - the address to which the form is sent
//   $submitLabel - text on the button ("Save product" / "Save changes")
//   $errorTitle - title above error
//   $currentPhoto - current image name (change code) or null (add code)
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

<!-- Enctype="multipart/form-data" is required when the form sends a file (image) -->
<form class="admin_form" method="post" action="<?= $e($formAction) ?>" enctype="multipart/form-data">
    <input type="hidden" name="admin_token" value="<?= $e($_SESSION['admin_token']) ?>">

    <!-- LEVA COLONEL: Basic data -->
    <div class="admin_panel admin_form_main">
        <div class="admin_panel_head">
            <h2 class="admin_panel_title">Basic information</h2>
        </div>

        <div class="admin_form_body">
            <div class="admin_field">
                <label class="admin_field_label" for="product-name">Name</label>
                <input type="text" id="product-name" name="name" maxlength="30" required
                       value="<?= $e($form['name']) ?>" placeholder="e.g. Sofia Linen Dress">
                <small class="admin_hint">Up to 30 characters.</small>
            </div>

            <div class="admin_field">
                <label class="admin_field_label" for="product-description">Description</label>
                <textarea id="product-description" name="description" rows="5" maxlength="2000" required
                          placeholder="Fabric, fit, and how to wear it"><?= $e($form['description']) ?></textarea>
            </div>

            <div class="admin_form_row">
                <div class="admin_field">
                    <label class="admin_field_label" for="product-price">Price (RSD)</label>
                    <input type="number" id="product-price" name="price" min="1" max="999999" step="0.01"
                           inputmode="decimal" required value="<?= $e($form['price']) ?>" placeholder="e.g. 7200">
                </div>

                <div class="admin_field">
                    <label class="admin_field_label" for="product-category">Category</label>
                    <select id="product-category" name="category_id" required>
                        <option value="" disabled <?= $form['category_id'] === '' ? 'selected' : '' ?>>Select an option</option>
                        <?php foreach ($_output['categories'] as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"
                                <?= (string) $form['category_id'] === (string) $category['id'] ? 'selected' : '' ?>>
                                <?= $e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin_field">
                    <label class="admin_field_label" for="product-color">Color</label>
                    <select id="product-color" name="color_id" required>
                        <option value="" disabled <?= $form['color_id'] === '' ? 'selected' : '' ?>>Select an option</option>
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
                <h2 class="admin_panel_title">Image</h2>
            </div>

            <div class="admin_form_body">
                <!-- image preview - change code is current image; public/js/admin-product-form.js is changed -->
                <div class="admin_image_preview" id="image-preview">
                    <?php if ($isEdit): ?>
                        <img src="<?= DIR_PUBLIC_PRODUCTS . $e($currentPhoto) ?>" alt="Current product image">
                    <?php else: ?>
                        <span class="admin_image_placeholder">Image not yet selected</span>
                    <?php endif; ?>
                </div>

                <div class="admin_field">
                    <label class="admin_field_label" for="product-photo"><?= $isEdit ? 'New image (optional)' : 'Image file' ?></label>
                    <!-- field change not required: if no new image is selected, it stays current -->
                    <input type="file" id="product-photo" name="photo" <?= $isEdit ? '' : 'required' ?>
                           accept="<?= $e(implode(',', $_output['image_types'])) ?>"
                           data-max-mb="<?= (int) $_output['image_max_mb'] ?>">
                    <?php if (!empty($_output['form_sent'])): ?>
                        <!-- browser for security reasons does not remember the selected file after sending the form -->
                        <small class="admin_hint admin_hint_warn">
                            <?= $isEdit ? 'If you have selected a new image, select it again.' : 'After sending the image form, you must select the image again.' ?>
                        </small>
                    <?php endif; ?>
                    <small class="admin_hint" id="image-hint">
                        <?php if ($isEdit): ?>
                            Leave empty to keep the current image.
                        <?php endif; ?>
                        JPG, PNG or WEBP, maximum <?= (int) $_output['image_max_mb'] ?> MB.
                        A portrait image (3:4) works best.
                    </small>
                </div>
            </div>
        </div>

        <div class="admin_panel">
            <div class="admin_panel_head">
                <h2 class="admin_panel_title">Stock by size</h2>
            </div>

            <div class="admin_form_body">
                <div class="admin_sizes">
                    <?php foreach ($_output['sizes'] as $size): ?>
                        <?php $sizeId = (int) $size['id']; ?>
                        <div class="admin_size">
                            <label for="stock-<?= $sizeId ?>"><?= $e($size['name']) ?></label>
                            <!-- name="stock[3]" - PHP of these fields right down to $_POST['stock'] = [id size=> pieces] -->
                            <input type="number" id="stock-<?= $sizeId ?>" name="stock[<?= $sizeId ?>]"
                                   min="0" max="999" step="1" inputmode="numeric"
                                   value="<?= $e($form['stock'][$sizeId] ?? 0) ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
                <small class="admin_hint">Enter the stock for each size. Use 0 for sold-out sizes.</small>
            </div>
        </div>
    </div>

    <!-- DUGMICI -->
    <div class="admin_form_actions">
        <button type="submit" class="admin_btn"><?= $e($submitLabel) ?></button>
        <a href="<?= FILE_INDEX ?>?modul=admin-proizvodi" class="admin_link"><?= $isEdit ? 'Back to List' : 'Cancel' ?></a>
    </div>
</form>

<?php include(DIR_VIEW . 'admin/admin-flash.php'); // Post-message window ?>

<script src="<?= DIR_PUBLIC_JS ?>admin.js?v=<?= filemtime(DIR_ROOT . 'public/js/admin.js') ?>"></script>
<script src="<?= DIR_PUBLIC_JS ?>admin-product-form.js?v=<?= filemtime(DIR_ROOT . 'public/js/admin-product-form.js') ?>"></script>
