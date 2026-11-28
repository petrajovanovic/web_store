<section class="admin">
    <div class="admin_container">
 
        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>
 
        <div class="admin_content">
            <header class="admin_head">
                <nav class="admin_breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= FILE_INDEX ?>?modul=admin-proizvodi">Products</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">New product</span>
                </nav>
                <h1 class="admin_title">New product</h1>
                <p class="admin_subtitle">Fill in the product information, add the image and enter stock levels by size.</p>
            </header>
 
            <?php
            // setting up for common form (view/admin-product-form.php)
            $formAction = FILE_INDEX . '?modul=admin-proizvod-dodaj';
            $submitLabel = 'Save Product';
            $errorTitle = 'The product was not saved. Please correct the following:';
            $currentPhoto = null;   // new product still has no image
            include(DIR_VIEW . 'admin/admin-product-form.php');
            ?>
        </div>
 
    </div>
</section>
 