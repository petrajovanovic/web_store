# Senorita Fashion

Technical documentation for a web store selling women's clothing, footwear, and accessories.

| Item | Description |
|---|---|
| Scope | Product catalog, online ordering, and store administration |
| Stack | PHP, MySQL/MariaDB, HTML, CSS, and JavaScript |
| Local environment | XAMPP with Apache and phpMyAdmin |
| Database | `senorita_fashion_en` |

## Contents

1. [Overview](#1-overview)
2. [Features](#2-features)
3. [Access control](#3-access-control)
4. [Database model](#4-database-model)
5. [Dashboard and reporting](#5-dashboard-and-reporting)
6. [Architecture](#6-architecture)
7. [Workflows](#7-workflows)
8. [Search, sorting, and pagination](#8-search-sorting-and-pagination)
9. [Security](#9-security)
10. [Local setup](#10-local-setup)

## 1. Overview

Visitors can find products, check size availability, and see product details. Signed-in customers can save favorites, manage their cart, place orders, and track their progress. Administrators maintain the catalog and stock, process orders, and review customer accounts and contact messages.

## 2. Features

| Area | Functionality |
|---|---|
| Catalog | Home page, product listing, search, filters, sorting, and product details |
| Account | Registration, sign-in, sign-out, profile editing, and password changes |
| Favorites | Add and remove products from a personal wishlist |
| Cart and checkout | Choose a size, change quantities, enter delivery information, and confirm an order |
| Orders | View purchase history, order details, and order status |
| Administration | Dashboard, products and stock, categories and colors, orders, users, and messages |
| Store information | Contact, frequently asked questions, terms of use, and shipping and returns |

## 3. Access control

Guests can browse the public storefront. A customer's session links requests to their account after sign-in. Administrators also have access to the admin panel. The database stores the roles as `customer` and `admin`.

| Action | Guest | Customer | Administrator |
|---|:---:|:---:|:---:|
| Browse the catalog and store information | Yes | Yes | Yes |
| Register or sign in | Yes | | |
| Manage the cart, favorites, and checkout | | Yes | |
| Access own profile and orders | | Yes | |
| Manage the catalog and process orders | | | Yes |
| View accounts, contact messages, and reports | | | Yes |

Admin modules call `common_require_admin()` on the server. Customer order queries are scoped to the signed-in user. Missing orders and orders belonging to another account return HTTP 404.

## 4. Database model

| Area | Tables | Data |
|---|---|---|
| Accounts and addresses | `user`, `adress`, `city` | Account details, password hash, role, address, and city |
| Catalog and stock | `item`, `category`, `color`, `size`, `item_size` | Name, description, price, image, category, color, and stock by size |
| Cart | `cart`, `cart_has_items` | Cart owner, selected variants, and quantities |
| Favorites | `wish_list`, `wish_list_has_item` | Saved products and when they were added |
| Orders | `orders`, `order_item`, `order_status_history` | Delivery, payment, totals, line items, and status change history |
| Contact | `contact_message` | Contact form submissions |

Each product has one category and one color. The `item_size` table links a product to a size and stores the stock for that variant. Cart and order items reference the variant, so different sizes can have different stock levels.

An account can have multiple orders, each with multiple line items and status changes. Checkout saves delivery details and snapshots of line-item details, including the name and price at purchase time. This keeps order history accurate after changes to profiles or products.

The schema, reference data, and demo administrator are in [struktura.sql](../baza/struktura.sql). The initial products and stock levels are in [proizvodi.sql](../baza/proizvodi.sql).

## 5. Dashboard and reporting

The admin dashboard shows active and hidden products, total units in stock for active products, customer and contact-message counts, up to ten variants with three or fewer units available, the five most recent orders, and the count of received orders awaiting processing.

The orders page summarizes counts by status. Its total order value excludes cancelled orders.

**Reports** shows monthly order counts and delivered order value, a breakdown by status, and up to eight bestselling products by delivered quantity. The date filter uses the order creation date and includes both endpoints. The default range spans the current month and the previous eleven calendar months.

Chart.js renders patterned bars with labels, arrows, and numeric values. An HTML table accompanies each chart.

## 6. Architecture

The application uses [index.php](../index.php) as its entry point. The `modul` query parameter selects a PHP module. A missing parameter opens the home page. An unknown module returns the 404 page.

| Location | Responsibility |
|---|---|
| `index.php` | Database connection, session initialization, routing, and page assembly |
| `model/` | Request handling, access checks, input validation, queries, and view selection |
| `core/` | Shared database, account, checkout, admin, and tracking functions |
| `view/` | HTML and PHP templates and components |
| `public/` | CSS, JavaScript, and images |
| `baza/` | Database schema, reference data, and seed catalog |

The `model/` and `view/` directories group files by feature. Templates in `view/layout/` form the shared layout, and `view/zajednicko/` contains the shared progress-step component.

For example, `index.php?modul=proizvodi` loads the [catalog module](../model/katalog/model-proizvodi.php), which reads filters, queries the database, and passes the results in `$_output`. The [catalog view](../view/katalog/view-proizvodi.php) renders the product cards.

## 7. Workflows

### 7.1 Registration and checkout

1. The customer registers and signs in.
2. They choose a product and an available size and add it to their cart.
3. They verify items and quantities, then enter or confirm contact and delivery details. The payment method is cash on delivery.
4. The server checks the cart and stock again. Creating the order, saving its items, decrementing stock, and clearing the cart run in one transaction.
5. The customer receives a confirmation and can find the order later under **My orders**. A unique confirmation key prevents duplicate purchases if a request is repeated.

### 7.2 Order processing and tracking

New orders start as **Received**. The regular sequence is **Received → Processing → Shipped → Delivered**. Administrators can cancel orders in the first two states. Delivered and cancelled orders have reached their final state. Customers can see the current status and the recorded times of status changes.

### 7.3 Product management

Administrators can enter or update product names, descriptions, prices, categories, colors, images, and stock by size. The add and edit workflows use the same form and validation. A new product requires an image. An existing product can keep its current image.

Deleting a product referenced by a cart or order hides it from the catalog. An administrator can restore it later. An unreferenced product can be deleted permanently. The catalog loads product images from `public/images/products/`.

## 8. Search, sorting, and pagination

| Page | Options | Per page |
|---|---|---:|
| Catalog | Search, filter, and sort products | 9 |
| Admin products | Search, filter, and sort the catalog | 15 |
| Admin orders | Search, status tabs, and sorting | 15 |
| Admin users | Search, sort, and view users | 15 |
| Admin messages | Search, sort, and view contact messages | 10 |

The storefront has its own navigation, and the admin area has a sidebar. Breadcrumbs on the add and edit product pages link back to the admin product list.

## 9. Security

- Server-side role checks restrict administrative actions. Ownership checks restrict access to orders.
- Passwords are stored as hashes. PHP verifies submitted passwords with `password_verify()` and rotates the session ID after sign-in.
- Queries pass user inputs as prepared-statement parameters. Sorting uses predefined options.
- State-changing actions, including order confirmation, password changes, and deleting products, use POST requests and token checks. Templates escape text with `htmlspecialchars()` where applicable.
- Image uploads are checked for size and content type. Stored images receive generated names for display in the public catalog.

## 10. Local setup

1. Put the project in the Apache document root and start Apache and MySQL in XAMPP.
2. Create and select an empty `senorita_fashion_en` database with the `utf8mb4` character set in phpMyAdmin.
3. Import [struktura.sql](../baza/struktura.sql), followed by [proizvodi.sql](../baza/proizvodi.sql). The first script creates the tables, reference data, and demo administrator. The second inserts products and stock levels.
4. Open the storefront, or add `index.php?modul=admin` to the project URL to open the admin panel. The local demo administrator credentials are at the top of the schema file. Customers can register through the storefront. Adjust the database connection in `index.php` if your local settings differ.
