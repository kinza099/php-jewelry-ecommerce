# Aurélia Fine Jewelry — Luxury PHP & MySQL E-Commerce Platform

A complete, production-grade luxury fine jewelry e-commerce storefront and atelier management suite built with **pure PHP 8+**, **MySQL (PDO)**, **HTML5**, **CSS3**, and **Vanilla JavaScript** — zero frameworks, zero external package managers required.

---

## Brand & Aesthetic Vision

**Aurélia Fine Jewelry** embodies editorial high-jewelry craftsmanship across five signature collections: *Bridal & Engagement*, *Rings*, *Necklaces*, *Earrings*, and *Bracelets*.

- **Dual Luxury Theme System**: Seamless Light Mode (*Warm Ivory, Champagne & Obsidian*) and Dark Mode (*Deep Charcoal, Onyx & Burnished Gold*) persisted in `localStorage` with zero flash of unstyled content (FOUC).
- **Editorial Typography & Iconography**: `Cormorant Garamond` serif display headings paired with `DM Sans` body typography and **Google Material Symbols Outlined** icons throughout.

---

## Core Features

### Storefront Experience
- **Editorial Homepage (`index.php`)**: Full-bleed luxury hero, curated collections showcase, featured pieces with metal/karat badges and one-click wishlist toggle, craftsmanship & authenticity pillars, and bespoke consultation CTA.
- **Advanced Fine Jewelry Catalog (`collections.php`)**: Multi-facet filtering by **Collection**, **Metal Type** (`18K Yellow Gold`, `18K Rose Gold`, `Platinum`, `Sterling Silver`), **Gemstone** (`Diamond`, `Emerald`, `Sapphire`, `Pearl`, `Ruby`), **Price Range**, **Keyword Search**, sorting, and clean pagination.
- **High-Jewelry Product Detail (`jewelry.php`)**: Full specifications table (SKU, Metal, Karat, Gemstone, Carat Weight, Gram Weight), interactive **Ring / Bracelet Size Selector**, complimentary signature gift box toggle, custom **Engraving Note** field, expandable Care & Certification accordion, AJAX Add to Bag & Wishlist, and curated related pieces.
- **Wishlist (`wishlist.php`)**: Authenticated client wishlist with instant AJAX heart toggles and one-click "Move to Bag".
- **Shopping Bag (`bag.php`)**: Persistent database-backed bag (supports both guest sessions and logged-in clients with automatic merge on login), displays selected size, gift box, and engraving details, quantity controls, and complimentary insured courier calculation (free over \$2,500).
- **Insured Checkout (`checkout.php` & `order_confirmation.php`)**: Insured delivery address form, personal gift message, payment selection (Credit/Debit Card, Bank Wire Transfer, Private Client Account), atomic PDO transaction order creation, real-time stock verification & deduction, and printable luxury order receipt.
- **Bespoke Atelier Inquiries (`bespoke.php`)**: Custom jewelry and bridal consultation request form saved directly to `custom_inquiries`.
- **Client Account (`account.php`, `login.php`, `register.php`)**: Profile updates, complete order history with live crafting/shipping status badges, and saved wishlist shortcut.

### Atelier Admin Control Panel (`admin/`)
- **Executive Dashboard (`admin/index.php`)**: Total revenue, order count, catalog size, pending bespoke inquiries, low-stock alerts, and recent orders table.
- **Inventory Management (`admin/inventory.php` & `admin/item_form.php`)**: Full CRUD for jewelry pieces including metal, karat, gemstone, carat weight, gram weight, SKU, price, stock, featured/bestseller flags, care instructions, and imagery.
- **Order Fulfillment (`admin/orders.php`)**: Inspect order line items (including sizes & engraving notes) and advance status through `pending` → `crafting` → `insured_shipping` → `delivered` / `cancelled`.
- **Bespoke Inquiries (`admin/inquiries.php`)**: Review client consultation requests and update status (`new`, `reviewed`, `scheduled`, `completed`).

---

## Security Architecture

- **SQL Injection Prevention**: 100% PDO prepared statements with emulated prepares disabled (`PDO::ATTR_EMULATE_PREPARES => false`).
- **Authentication**: `password_hash()` (bcrypt) and `password_verify()`, session ID regeneration on login (`session_regenerate_id(true)`), and HttpOnly/SameSite session cookies.
- **CSRF Protection**: Cryptographically secure per-session tokens (`random_bytes(32)`) validated via `hash_equals()` on every POST form and AJAX mutation.
- **XSS Prevention**: Consistent `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` output escaping via `e()`.
- **Role-Based Access Control (RBAC)**: `require_login()` and `require_admin()` guards protecting account and `/admin` routes.

---

## Database Schema Overview

Defined in [`database/schema.sql`](database/schema.sql):

| Table | Purpose |
| :--- | :--- |
| `users` | Client and admin accounts with hashed credentials and shipping profiles |
| `collections` | Curated jewelry collections with slugs, taglines, and hero imagery |
| `jewelry_items` | Fine jewelry catalog with `metal_type`, `karat`, `gemstone`, `weight_grams`, `sku`, `price`, `stock`, `is_featured`, `is_bestseller` |
| `wishlist` | User-to-jewelry saved favorites (unique constraint per user/item) |
| `cart_items` | Guest (`session_id`) and client (`user_id`) bag items with size, gift box, and engraving |
| `orders` | Placed orders with insured shipping details, totals, gift messages, and fulfillment status |
| `order_items` | Immutable line-item snapshots captured at checkout |
| `custom_inquiries` | Bespoke jewelry and private atelier appointment requests |

---

## Local Setup Guide

1. **Requirements**: PHP 8.0+ (with `pdo_mysql` extension) and MySQL 8.0+ / MariaDB 10.4+.
2. **Import Database**:
   ```sql
   CREATE DATABASE aurelia_jewelry CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Import `database/schema.sql` using phpMyAdmin, MySQL Workbench, or the MySQL CLI:
   ```bash
   mysql -u root -p aurelia_jewelry < database/schema.sql
   ```
3. **Configure Credentials**:
   Edit `config/database.php` (or set environment variables `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) to match your local MySQL server.
4. **Serve the Application**:
   Point Apache/Nginx/XAMPP/Laragon document root to the project folder (or run PHP's built-in server locally) and visit `http://localhost/php-jewelry-ecommerce/` (or `http://localhost:8000/`).

### Seeded Demo Accounts
- **Atelier Admin**: `atelier@aureliajewelry.com` / `password`
- **Client Account**: `claire.vance@example.com` / `password`
