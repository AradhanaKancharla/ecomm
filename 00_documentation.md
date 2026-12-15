# Project Overview

This e-commerce platform is designed for **Customers and Admins** to handle
book shopping and store management functionalities. Below are concise,
sectioned explanations for each part of the project.

---

## 1. User Section

This section explains how customers interact with the bookstore website.

### 1.1. How can users register on the platform?

- **Answer:** Users can create an account on the `pages/register.php` page by
  providing their name, email, and password. Passwords are hashed with
  `password_hash()`, and the form includes a show/hide password toggle.

### 1.2. How can users log in and log out?

- **Login:** Users log in on the `pages/login.php` page using their email and
  password, verified with `password_verify()`.
- **Logout:** The `pages/logout.php` page ends the session and clears user data.

### 1.3. How do users browse and search books?

- The `shop.php` page lists all books and allows searching by title or
  description.
- The `book.php` page shows the cover, description, price, and live stock status
  for a single book.

### 1.4. How does the wishlist work?

- Users can toggle a heart button on any book to add/remove it from their
  wishlist. The wishlist is stored in the `wishlist` table and viewed at
  `pages/wishlist.php`.

### 1.5. How does the cart work?

- The `pages/cart.php` page allows users to increase/decrease quantity with
  `+` / `-` controls, limited by available stock. Cart items are stored in the
  `cart` table.

### 1.6. How does checkout work?

- The `pages/checkout.php` page saves the order and reduces product stock inside
  a **database transaction**, keeping orders and inventory consistent.

### 1.7. How do users view orders and manage their account?

- **Orders:** `pages/orders.php` shows order history with live status
  (Placed, Processing, Shipped, Delivered).
- **Account:** `pages/account.php` lets users update their name and change
  their password.

---

## 2. Admin Section

This section explains how administrators manage the bookstore.

### 2.1. How do admins log in and log out?

- Admins log in through `admin/login.php` (separate from the customer portal).
- Admin pages are protected by session checks and role-based access.
- `admin/logout.php` ends the admin session.

### 2.2. What does the admin dashboard show?

- `admin/dashboard.php` displays totals for books, customers, and orders.

### 2.3. How do admins manage books?

- `admin/add_product.php` — add a book with cover upload and live preview.
- `admin/edit_product.php` — edit book details and stock quantity.
- `admin/delete_product.php` — remove a book.
- `admin/manage_products.php` — view and manage all books.

### 2.4. How do admins manage orders?

- `admin/orders.php` lists all customer orders, allows filtering by status, and
  lets admins update the order status.

---

## 3. Security Notes

- Passwords hashed with `password_hash()` / verified with `password_verify()`.
- All queries use prepared statements (SQL injection protection).
- Output escaped with `htmlspecialchars()` (XSS protection).
- Admin pages protected by session checks.
- Image uploads limited to JPG, PNG, GIF, WEBP with unique file names.
- Checkout runs in a database transaction.
