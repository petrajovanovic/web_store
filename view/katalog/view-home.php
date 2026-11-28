<!-- HERO - veliki uvodni deo -->
<section class="home_hero">
    <div class="home_hero_text">
        <h1 class="home_title">Elegance in every stitch</h1>
        <p class="home_hero_description">
            Discover our spring collection, inspired by
            natural tones and timeless silhouettes.
        </p>
        <a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=nova-kolekcija" class="home_btn">Explore the collection</a>
    </div>

    <div class="home_hero_image">
        <img src="<?= DIR_PUBLIC_IMAGES ?>home/hero.webp" alt="Model wearing a light shirt and trousers from the new collection">
    </div>
</section>


<!-- KATEGORIJE -->
<section class="home_section home_section_light" aria-labelledby="categories-title">
    <div class="home_container">
        <h2 id="categories-title" class="home_section_title">Shop by category</h2>

        <div class="home_categories">
            <a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=skirts-and-dresses" class="home_category">
                <img src="<?= DIR_PUBLIC_IMAGES ?>home/kategorija-haljine.webp" alt="">
                <span class="home_category_label">Dresses</span>
            </a>

            <a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=shirts-and-blouses" class="home_category">
                <img src="<?= DIR_PUBLIC_IMAGES ?>home/kategorija-bluze.webp" alt="">
                <span class="home_category_label">Blouses</span>
            </a>

            <a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=accessories" class="home_category">
                <img src="<?= DIR_PUBLIC_IMAGES ?>home/kategorija-aksesoari.webp" alt="">
                <span class="home_category_label">Accessories</span>
            </a>
        </div>
    </div>
</section>


<!-- IZDVOJENI MODELI - 4 najnovija proizvoda iz baze (model-home.php) -->
<?php if (!empty($_output['featured'])): ?>
<section class="home_section" aria-labelledby="featured-title">
    <div class="home_container">
        <h2 id="featured-title" class="home_section_title">Featured styles</h2>

        <div class="home_products">
            <?php foreach ($_output['featured'] as $item): ?>
                <article class="product_card" id="proizvod-<?= (int) $item['id'] ?>">
                    <a href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $item['id'] ?>" class="product_card_link">
                        <div class="product_card_image">
                            <img src="<?= DIR_PUBLIC_PRODUCTS . htmlspecialchars($item['photo'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        </div>
                        <div class="product_card_info">
                            <h3 class="product_card_name"><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="product_card_price"><?= number_format((float) $item['price'], 0, ',', '.') ?> RSD</p>
                        </div>
                    </a>
                    <!-- srce - dodaje u omiljeno / uklanja iz omiljenog -->
                    <?php $favoriteItem = $item; include(DIR_VIEW . 'omiljeno/favorite-button.php'); ?>
                </article>
            <?php endforeach; ?>
        </div>

        <p class="home_section_more">
            <a href="<?= FILE_INDEX ?>?modul=proizvodi" class="home_btn">Shop all clothing</a>
        </p>
    </div>
</section>
<?php endif; ?>