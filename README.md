# Bookstore: Online Book Buying App

A full-stack e-commerce web app for buying books, built with **PHP, MySQL and vanilla HTML/CSS/JavaScript**. It has a customer portal and a separate admin portal, with stock tracking, wishlists and order management.

![Welcome page](screenshots/welcome.png)

## Features

### User portal
- Browse and search books by title or description
- Book detail page with cover, description and stock status
- Wishlist (heart button on every book)
- Cart with + / - quantity controls, limited by available stock
- Checkout that saves the order and reduces stock
- Order history with live status (Placed, Processing, Shipped, Delivered)
- Account page: update name, change password
- Register and login with show/hide password

### Admin portal
- Separate admin login
- Dashboard with totals for books, customers and orders
- Add, edit and delete books, with cover upload and live preview
- Stock quantity management
- View all customer orders, filter by status, and update status

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8 (mysqli, prepared statements) |
| Database | MySQL / MariaDB |
| Frontend | HTML5, CSS3, vanilla JavaScript |
| Server | Apache (XAMPP) |

## Security

- Passwords hashed with `password_hash()` and checked with `password_verify()`
- All queries use prepared statements (protects against SQL injection)
- Output escaped with `htmlspecialchars()` (protects against XSS)
- Admin pages protected by session checks
- Image uploads limited to JPG, PNG, GIF and WEBP, with unique file names
- Checkout runs in a database transaction

## Project structure

```
ecomm/
├── index.php              Welcome page (User / Admin portal)
├── shop.php               Book listing with search
├── book.php               Book detail page
├── admin/                 Admin portal
│   ├── login.php
│   ├── dashboard.php
│   ├── add_product.php
│   ├── edit_product.php
│   ├── delete_product.php
│   ├── manage_products.php
│   ├── orders.php
│   └── logout.php
├── pages/                 Customer pages
│   ├── login.php
│   ├── register.php
│   ├── account.php
│   ├── cart.php
│   ├── checkout.php
│   ├── orders.php
│   ├── wishlist.php
│   └── logout.php
├── includes/
│   ├── db.example.php     Database config template
│   └── store_header.php   Shared storefront header
├── css/                   style.css, admin.css
├── images/                Book covers (uploads)
├── screenshots/
└── database.sql           Database structure
```

## Screenshots

| Shop | Book page |
|---|---|
| ![Shop](screenshots/shop.png) | ![Book](screenshots/book.png) |

| Cart | Admin dashboard |
|---|---|
| ![Cart](screenshots/cart.png) | ![Admin](screenshots/admin-dashboard.png) |

![Admin orders](screenshots/admin-orders.png)

## Run it locally

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Clone the project into `C:\xampp\htdocs\`:
   ```
   cd C:\xampp\htdocs
   git clone https://github.com/AradhanaKancharla/ecomm.git
   ```
3. Open phpMyAdmin (`http://localhost/phpmyadmin`), create a database named `ecomm`, then use **Import** to load `database.sql`.
4. Copy `includes/db.example.php` to `includes/db.php` and set your MySQL port and password.
5. Open `http://localhost/ecomm/`.

### Create an admin account

1. Register a normal account at `pages/register.php`.
2. In phpMyAdmin, run:
   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'your@email.com';
   ```
3. Sign in through the **Admin portal** on the welcome page.

## What I learned

- Designing a relational database (users, products, cart, orders, wishlist)
- Session-based authentication and role-based access
- Migrating from PDO to mysqli, and writing secure prepared statements
- Transactions to keep orders and stock consistent
- Building a clean, responsive UI without a framework

## Author

Built as a student project to practice PHP and MySQL.

**Aradhana**: [GitHub](https://github.com/AradhanaKancharla)