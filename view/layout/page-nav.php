    <header class="header">
        <div class="header_elements">

            <a href="<?= FILE_INDEX ?>" class="logo" title="Home Page">
                <img src="<?= DIR_PUBLIC_IMAGES ?>braon_logo.svg" alt="Logo">
            </a>

            <!-- responsive meni - vidi se samo na mobilnim uredjajima -->
            <input type="checkbox" id="menu_check" class="menu_check" aria-label="Open menu">
            <label for="menu_check" class="hamburger" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </label>

            <!-- glavni meni - navigacija -->
            <nav class="navigation" aria-label="Main navigation">
                <ul>
                    <li><a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=skirts-and-dresses">Dresses</a></li>
                    <li><a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=shirts-and-blouses">Blouses</a></li>
                    <li><a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=trousers">Trousers</a></li>
                    <li><a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=accessories">Accessories</a></li>
                    <li><a href="<?= FILE_INDEX ?>?modul=proizvodi&amp;kategorija=footwear">Footwear</a></li>
                    <li><a href="<?= FILE_INDEX ?>?modul=proizvodi">All clothing</a></li>
                </ul>
            </nav>

            <div class="icons">
            <!-- pretraga: dok se kuca prikazuju se predlozi (public/js/search.js),
        a Enter vodi na stranicu sa proizvodima i filterima -->
            <form class="header_search_form" action="<?= FILE_INDEX ?>" method="get" role="search">
            <input type="hidden" name="modul" value="proizvodi">
            <input type="search" class="header_search" name="q"
            placeholder="Search" aria-label="Search products"
            value="<?= htmlspecialchars(is_string($_GET['q'] ?? null) ? $_GET['q'] : '', ENT_QUOTES, 'UTF-8') ?>"
            autocomplete="off" role="combobox" aria-autocomplete="list"
        aria-expanded="false" aria-controls="search-results">
            <div class="search_results" id="search-results" hidden></div>
</form>
                <div class="account">
                    <?php $isLoggedIn = isset($_SESSION['user_id']); ?>
                    <?php if ($isLoggedIn): ?>
                        <button type="button" class="icon account_trigger" aria-label="Account menu" onclick="this.focus()">
                            <img src="<?= DIR_PUBLIC_IMAGES ?>account.png" alt="">
                        </button>
                    <?php else: ?>
                        <a href="<?= FILE_INDEX ?>?modul=login" class="icon account_login" aria-label="Sign in">
                            <img src="<?= DIR_PUBLIC_IMAGES ?>account.png" alt="">
                        </a>
                    <?php endif; ?>

                    <ul class="account_dropdown">
                        <?php if ($isLoggedIn): //ako je korisnik ulogovan prikazuju mu se odjava i moj profil?>
                            <?php if (($_SESSION['user_role'] ?? '') === 'admin'): // link vidi samo admin (zastita je u common_require_admin) ?>
                                <li>
                                    <a href="<?= FILE_INDEX ?>?modul=admin">Admin dashboard</a>
                                </li>
                            <?php endif; ?>
                            <li>
                            <a href="<?= FILE_INDEX ?>?modul=profil">My profile</a>
                            </li>
                            <li>
                                <a href="<?= FILE_INDEX ?>?modul=moje-porudzbine">My orders</a>
                            </li>
                            <?php $_SESSION['logout_token'] ??= bin2hex(random_bytes(32)); ?>
                            <li>
                                <form method="post" action="<?= FILE_INDEX ?>?modul=logout">
                                    <input type="hidden" name="logout_token"
                                           value="<?= htmlspecialchars($_SESSION['logout_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit">Log out</button>
                                </form>
                            </li>
                        <?php else: ?>
                            <li><a href="<?= FILE_INDEX ?>?modul=login">Sign in</a></li>
                            <li><a href="<?= FILE_INDEX ?>?modul=register">Sign up</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Klik na srce otvara stranicu Favorites (gost se prvo prijavljuje). -->
                <a href="<?= FILE_INDEX ?>?modul=omiljeno" class="icon" title="Favorites" aria-label="Favorites">
                    <img src="<?= DIR_PUBLIC_IMAGES ?>like.png" alt="">
                </a>
                <!-- Klik na ikonicu otvara modul korpa. -->
                <a href="<?= FILE_INDEX ?>?modul=korpa"
                    class="icon"
                    title="My cart"
                    aria-label="My cart">

                    <img src="<?= DIR_PUBLIC_IMAGES ?>shopping-bag.png" alt="">
                </a>
            </div>

        </div>
    </header>
