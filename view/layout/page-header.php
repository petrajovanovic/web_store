<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($_output['page_title'], ENT_QUOTES, 'UTF-8') ?> | Senorita Fashion</title>

    <!-- fontovi -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500&family=Playfair+Display:wght@400&display=swap" rel="stylesheet">

    <?php
    // ?v=... is the time of the last file change: when CSS or JS changes, the address changes,
    // so the browser immediately loads a new version instead of the old one from the bag (Ctrl+F5)
    $asset = fn($path) => $path . '?v=' . filemtime(DIR_ROOT . $path);
    ?>
    <!-- css -->
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'styleguide.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'forms.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'home.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'products.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'product.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'search.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'pages.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'profileinfo.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'cart.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'checkout.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'favorites.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'tracking.css') ?>">
    <link rel="stylesheet" href="<?= $asset(DIR_PUBLIC_CSS . 'admin.css') ?>">

    <?php if (($_output['admin_page'] ?? '') === 'izvestaji'): ?>
        <script src="<?= $asset(DIR_PUBLIC_JS . 'chart.umd.js') ?>" defer></script>
        <script src="<?= $asset(DIR_PUBLIC_JS . 'admin-izvestaji.js') ?>" defer></script>
    <?php endif; ?>

    <!-- js (defer = ucitava se posle stranice) -->
    <!-- pretraga u headeru -->
    <script src="<?= $asset(DIR_PUBLIC_JS . 'search.js') ?>" defer></script>
    <!-- Size guide -->
    <script src="<?= $asset(DIR_PUBLIC_JS . 'size-guide.js') ?>" defer></script>
    <!-- Favorites -->
    <script src="<?= $asset(DIR_PUBLIC_JS . 'favorites.js') ?>" defer></script>
</head>
<body>