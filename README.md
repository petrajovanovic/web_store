# Web Store

Web Store is a fashion e-commerce demo built with PHP, MySQL/MariaDB, HTML, CSS, and JavaScript. This portfolio edition is based on a team project. This repository contains the English portfolio edition.

## Features

- Product browsing with live search, filters, sorting, and size availability
- Customer accounts, favorites, a shopping cart, and checkout
- Order history and status tracking
- An administration dashboard for managing products, stock, orders, and customer messages, with sales reports

## Run locally

1. Place the repository in the Apache document root. On XAMPP, use the `htdocs` directory.
2. Start Apache and MySQL in the XAMPP control panel.
3. Create an empty database named `senorita_fashion_en` using the `utf8mb4` character set.
4. Import `baza/struktura.sql`, followed by `baza/proizvodi.sql`, into that database.
5. Open `http://localhost/web-store/` if the repository is directly under `htdocs`. For the nested local copy under `pocetna`, open `http://localhost/pocetna/web-store/`.

The database connection in `index.php` uses the default local XAMPP settings. The schema includes a demo administrator account for local testing.

## Translation status

The English translation is in progress. Some storefront and administration screens, product descriptions and names, and the original project documentation still contain Serbian.
