<?php
$item = $_output['item'];
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <header class="admin_head">
                <nav class="admin_breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= FILE_INDEX ?>?modul=admin-proizvodi">Products</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Edit product</span>
                </nav>
                <h1 class="admin_title">Edit product</h1>
                <p class="admin_subtitle">
                    #<?= (int) $item['id'] ?>
                    · Add <?= htmlspecialchars(date('M j, Y', strtotime($item['date_created'])), ENT_QUOTES, 'UTF-8') ?>
                    <?php if ((int) $item['is_active'] === 1): ?>
                        &middot; <a href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $item['id'] ?>" class="admin_link" target="_blank" rel="noopener">Look at the site</a>
                    <?php else: ?>
                        &middot; <span class="admin_badge admin_badge_hidden">Hidden</span>
                        not shown in the store (you can return it on the product list)
                    <?php endif; ?>
                </p>
            </header>

            <?php
            // setting up for common form (view/admin-product-form.php)
            $formAction = FILE_INDEX . '?modul=admin-proizvod-izmeni&id=' . (int) $item['id'];
            $submitLabel = 'Save changes';
            $errorTitle = 'The changes have not been saved. Please correct the following:';
            $currentPhoto = $item['photo'];   // Current image displayed in form
            include(DIR_VIEW . 'admin/admin-product-form.php');
            ?>
        </div>

    </div>
</section>
