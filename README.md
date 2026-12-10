<div align="center">

# Aurélia Fine Jewelry

**A Luxury Fine Jewelry E-commerce Platform & Atelier Admin Suite in PHP 8+ and MySQL**

[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![PDO](https://img.shields.io/badge/Database-Strict%20PDO-B8964E?style=for-the-badge)](https://www.php.net/manual/en/book.pdo.php)
[![Theme](https://img.shields.io/badge/Theme-Ivory%20Light%20%26%20Onyx%20Dark-1C1917?style=for-the-badge)](#light--dark-mode-showcase)
[![Icons](https://img.shields.io/badge/Icons-Google%20Material%20Symbols-4285F4?style=for-the-badge&logo=google&logoColor=white)](https://fonts.google.com/icons)

*Haute joaillerie storefront featuring precious metal & gemstone filtering, interactive ring/bracelet sizing, complimentary hand engraving, wishlist curation, insured transactional checkout, bespoke consultations, and a dedicated Atelier Admin Suite.*

[Features](#-key-features) • [Screenshots](#-interface-showcase) • [Architecture](#-project-structure) • [Security](#-security-architecture) • [Database](#-database-schema) • [Setup](#-local-setup-guide)

</div>

---

## Overview

**Aurélia Fine Jewelry** is a full-stack luxury e-commerce application engineered with **pure PHP 8+**, **MySQL (PDO)**, **HTML5**, **CSS3**, and **Vanilla JavaScript**.

Crafted with a refined editorial aesthetic (`Cormorant Garamond` display serif + `DM Sans` UI + Google Material Symbols), the platform delivers a dual-theme experience — **Warm Ivory / Champagne / Obsidian** in Light Mode and **Deep Onyx / Charcoal / Burnished Gold** in Dark Mode — paired with real jewelry-store workflows from faceted vault discovery to insured armored-courier checkout and atelier administration.

---

## Interface Showcase

### Light & Dark Mode Showcase

| Luxury Storefront — Warm Ivory Light Mode | Luxury Storefront — Deep Onyx Dark Mode |
| :---: | :---: |
| ![Aurélia Storefront Light Mode](docs/screenshots/01-storefront-home-light.png) | ![Aurélia Storefront Dark Mode](docs/screenshots/02-storefront-home-dark.png) |

### Collections & Faceted Vault Filter (`collections.php`)
*Filter fine jewelry creations by collection, precious metal (`18K Yellow Gold`, `18K Rose Gold`, `950 Platinum`, `Sterling Silver`), gemstone (`Diamond`, `Emerald`, `Sapphire`, `Pearl`, `Ruby`), keyword/SKU, price range, and sort order.*

![Aurélia Collections Filter](docs/screenshots/03-collections-filter.png)

### Fine Jewelry Configurator & Specifications (`jewelry.php`)
*Interactive ring/bracelet/necklace size selector, complimentary hand-engraving input, signature ivory velvet presentation box toggle, vault stock badge, AJAX add-to-bag & wishlist, and care accordion.*

![Aurélia Jewelry Product Detail](docs/screenshots/04-jewelry-detail.png)

### Shopping Bag & Insured Delivery (`bag.php`)
*Displays selected size, SKU, engraving note, and presentation coffret with live quantity steppers and automatic complimentary armored insured courier qualification.*

![Aurélia Shopping Bag](docs/screenshots/05-shopping-bag.png)

### Atelier Admin Suite — Executive Overview (`admin/index.php`)
*Dark-mode ready administration dashboard featuring total revenue, orders placed, vault creations, active bespoke inquiries, recent client orders, and low-inventory vault alerts.*

![Aurélia Atelier Admin Dashboard](docs/screenshots/06-admin-atelier-dashboard.png)

---

## Key Features

### Luxury Storefront
- **Editorial Homepage (`index.php`)** — Full-bleed luxury hero, curated collection chapters, featured creations grid with karat/icon badges, instant AJAX wishlist heart buttons, and savoir-faire provenance showcase.
- **Faceted Collection Discovery (`collections.php`)** — Filter by Collection, Precious Metal, Gemstone, Price Range, and Keyword/SKU with sorting and pagination.
- **Jewelry Configurator (`jewelry.php`)** — Detailed metal, karat, gemstone, and gram-weight specifications, interactive size selector, optional hand engraving (up to 24 characters), complimentary gift box option, and care instructions.
- **Wishlist & Shopping Bag (`wishlist.php`, `bag.php`)** — Persistent favorites with one-click move-to-bag, guest-to-account bag merging on login, live quantity updates, and complimentary insured courier threshold tracking.
- **Transactional Checkout (`checkout.php`, `order_confirmation.php`)** — Atomic MySQL transaction with stock verification and deduction, gift message support, and a printable luxury order dossier receipt.
- **Bespoke Atelier Consultations (`bespoke.php`)** — Private bridal and custom jewelry consultation request form stored directly in `custom_inquiries`.
- **Client Account Portal (`account.php`)** — Profile editor, order tracking history, bespoke inquiry status, and wishlist shortcut.

### Atelier Admin Suite (`admin/`)
- **Executive Overview (`admin/index.php`)** — Revenue, order volume, vault count, open bespoke inquiries, recent orders, and low-stock vault alerts.
- **Jewelry Vault Inventory (`admin/inventory.php`, `admin/item_form.php`)** — Full CRUD for jewelry pieces including SKU, collection, metal type, karat, gemstone, gram weight, stock, pricing, and featured/bestseller flags.
- **Order Fulfillment (`admin/orders.php`)** — Filter and update luxury order statuses (`Pending`, `In Crafting`, `Insured Shipping`, `Delivered`, `Cancelled`) with full line-item, size, and engraving inspection.
- **Bespoke Inquiry Manager (`admin/inquiries.php`)** — Review client design briefs and update consultation statuses (`New`, `Reviewed`, `Scheduled`, `Completed`).

---

## Security Architecture

| Layer | Implementation |
| :--- | :--- |
| **SQL Injection Prevention** | Native PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`) across all storefront and admin queries. |
| **Authentication & Sessions** | `password_hash()` / `password_verify()`, `HttpOnly` + `SameSite=Lax` session cookies, session ID regeneration, and seamless guest-bag merge on login. |
| **CSRF Protection** | Cryptographically secure synchronizer tokens verified via `hash_equals()` on every state-changing `POST` and AJAX endpoint. |
| **XSS Protection** | Strict output encoding via `e()` (`htmlspecialchars` with `ENT_QUOTES \| ENT_SUBSTITUTE`) throughout all templates. |
| **Role-Based Access Control** | Dedicated `require_admin()` guard isolating the entire `admin/` Atelier Suite from customer accounts. |

---

## Project Structure

```text
php-jewelry-ecommerce/
├── admin/
│   ├── includes/
│   │   ├── admin_header.php    # Atelier sidebar, topbar & Light/Dark theme toggle
│   │   └── admin_footer.php    # Admin layout footer
│   ├── index.php               # Executive KPIs, recent orders & low-stock alerts
│   ├── inventory.php           # Searchable jewelry vault table
│   ├── item_form.php           # Create/edit jewelry piece with full specifications
│   ├── orders.php              # Order status management & engraving inspection
│   └── inquiries.php           # Bespoke consultation request manager
├── assets/
│   ├── css/style.css           # Ivory Light & Onyx Dark design system + responsive grid
│   └── js/app.js               # Theme switcher, AJAX bag/wishlist, toasts & size picker
├── config/
│   ├── app.php                 # Currency, insured shipping threshold & jewelry constants
│   └── database.php            # Strict PDO MySQL connection
├── database/
│   └── schema.sql              # Complete 8-table InnoDB schema + 14 seeded luxury pieces
├── docs/screenshots/           # High-resolution storefront & admin UI screenshots
├── includes/
│   ├── auth.php                # Session hardening, login/logout & guest-bag merge
│   ├── csrf.php                # CSRF token generation & validation
│   ├── helpers.php             # Currency formatting, flash messages & bag calculators
│   ├── header.php              # Announcement bar, navbar, search overlay & badges
│   └── footer.php              # Luxury editorial footer & authenticity strip
├── index.php                   # Luxury storefront homepage
├── collections.php             # Faceted catalog with metal/karat/gemstone filters
├── jewelry.php                 # Jewelry detail configurator (size, engraving, gift box)
├── wishlist.php / wishlist_action.php
├── bag.php / bag_action.php
├── checkout.php / order_confirmation.php
├── bespoke.php                 # Private custom jewelry consultation form
├── login.php / register.php / logout.php / account.php
└── README.md
```

---

## Database Schema

Full relational schema and realistic seed data are included in [`database/schema.sql`](database/schema.sql):

| Table | Purpose |
| :--- | :--- |
| `users` | Customer & admin accounts with bcrypt password hashes and roles |
| `collections` | Curated jewelry chapters (Bridal, Rings, Necklaces, Earrings, Bracelets) |
| `jewelry_items` | Fine jewelry catalog with `metal_type`, `karat`, `gemstone`, `weight_grams`, `sku`, `price`, `stock`, `is_featured`, `is_bestseller` |
| `wishlist` | Persistent client favorites |
| `cart_items` | Shopping bag items storing `selected_size`, `engraving_note`, and `gift_box` preference |
| `orders` | Client orders with insured delivery details and fulfillment status |
| `order_items` | Line-item snapshots including size, engraving, and unit price |
| `custom_inquiries` | Bespoke & bridal atelier consultation requests |

---

## Local Setup Guide

### Prerequisites
- **PHP 8.1+** with `pdo_mysql` enabled
- **MySQL 8.0+** or **MariaDB 10.6+**

### Installation Steps

1. **Clone the repository**
   ```bash
   git clone https://github.com/kinza099/php-jewelry-ecommerce.git
   cd php-jewelry-ecommerce
   ```

2. **Import the database schema & sample vault**
   ```bash
   mysql -u root -p < database/schema.sql
   ```
   *(Or import `database/schema.sql` using phpMyAdmin / MySQL Workbench.)*

3. **Configure database credentials**
   Update `config/database.php` (or set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` environment variables).

4. **Start the local PHP server**
   ```bash
   php -S localhost:8000
   ```
   Open `http://localhost:8000` in your browser.

---

## Demo Accounts

All seeded demo accounts use the password: **`password`**

| Role | Email | Access Level |
| :--- | :--- | :--- |
| **Atelier Admin** | `atelier@aureliajewelry.com` | Full access to storefront & Atelier Admin Suite (`admin/`) |
| **Client** | `claire.vance@example.com` | Customer account with sample wishlist, order history & inquiries |

---

<div align="center">
  Crafted with PHP 8+, MySQL, and haute joaillerie attention to detail.
</div>
