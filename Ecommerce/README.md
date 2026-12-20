# BlueCart — Multi-Vendor E-Commerce Demo (PHP + MS Access)

A clean, modern Blue & White e-commerce web application built with **PHP 8.3** and a real **Microsoft Access (`.accdb`)** database via **PDO ODBC**.

## Features

- **User Authentication** — Registration (Buyer or Seller), Login, Logout, bcrypt password hashing (`password_hash` / `password_verify`), CSRF tokens, and password change.
- **Storefront & Product Catalog** — Hero banner, live search, category chips, sorting (newest, price, name), responsive product grid, and detailed product pages with related items.
- **Shopping Cart System** — Persistent cart stored in MS Access (`cart_items`) for signed-in users, guest session cart that automatically merges on login, quantity stepper controls with live stock checks, item removal, and cart clear.
- **Order System** — Checkout with shipping info and demo payment options (Cash on Delivery, Demo Card, Bank Transfer), transactional order creation (`orders` + `order_items`), automatic stock deduction, printable order receipt (`order_success.php`), and buyer order history (`orders.php`).
- **Personal Dashboard for Each User** (`dashboard.php`) — Personalized greeting, KPIs (Orders Placed, Total Spent, Cart Items, Seller Revenue if seller), recent orders, default shipping details, account settings (`profile.php`), and a 1-click **Become a Seller** upgrade for buyers.
- **Seller Panel** (`seller_panel.php` & `seller_orders.php`) — Store revenue, units sold, active listings, low stock alerts, product management table (edit, hide/show, delete/archive), and incoming order fulfillment with live status updates synced back to buyers.
- **Adding / Editing Item Panel for Sellers** (`seller_add_product.php`) — Full product form with image file upload (`uploads/products/`), external URL input, built-in illustration picker, publish toggle, and a **live storefront card preview**.

## Demo Accounts

| Role | Email | Password | Store |
|------|-------|----------|-------|
| Buyer | `buyer@bluecart.demo` | `Buyer@123` | — |
| Seller | `seller@bluecart.demo` | `Seller@123` | Azure Tech Store |
| Seller | `studio@bluecart.demo` | `Studio@123` | Cobalt Living Studio |

## Database (MS Access)

- **File:** `database/ecommerce.accdb` (protected from HTTP downloads via `.htaccess`)
- **Tables:** `users`, `categories`, `products`, `cart_items`, `orders`, `order_items`
- **Connection:** `config/db.php` using `PDO_ODBC` (`Microsoft Access Driver (*.mdb, *.accdb)`)

### Requirements
- Windows with **Microsoft Access Database Engine (ACE OLEDB / ODBC 64-bit for 64-bit PHP)** installed.
- PHP with `pdo_odbc` (and `fileinfo`, `mbstring`) enabled — included in XAMPP.

### Reset / Recreate the Database
```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File database\setup_access_db.ps1 -Force
C:\xampp\php\php.exe database\seed_data.php
```

## Running Locally with XAMPP

1. Start **Apache** in the XAMPP Control Panel (no MySQL needed — database is MS Access!).
2. Open your browser to: `http://localhost/Ecommerce/`

Or run PHP's built-in server:
```powershell
C:\xampp\php\php.exe -S localhost:8000 -t c:\xampp\htdocs\Ecommerce
```
