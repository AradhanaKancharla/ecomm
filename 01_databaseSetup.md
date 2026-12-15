# Step-by-Step Documentation for Database Setup

## Step 1: Creating the Database

1. Open **phpMyAdmin** or any database management tool.
2. Create a new database named `ecomm`.
3. Run the following SQL commands to create the necessary tables (or import the
   included `database.sql` file via the **Import** tab):

### Users Table

```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Products Table (Books)

```sql
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Cart Table

```sql
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Wishlist Table

```sql
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Orders Table

```sql
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('Placed','Processing','Shipped','Delivered') DEFAULT 'Placed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Order Items Table

```sql
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL
);
```

> **Note:** Adjust column names/types to match your actual `database.sql` if
> they differ.

---

## Step 2: Setting Up `db.php`

The project uses a config template so real credentials are never committed.

1. Go to the `includes/` folder in your project:
   ```
   ecomm/includes/
   ```
2. Copy `db.example.php` and rename the copy to `db.php`:
   ```
   ecomm/includes/db.php
   ```
   On Windows (Command Prompt):
   ```bash
   copy includes\db.example.php includes\db.php
   ```
   On macOS/Linux:
   ```bash
   cp includes/db.example.php includes/db.php
   ```
3. Open `includes/db.php` in your editor and update the connection values:
   ```php
   <?php
   $host = "localhost";
   $user = "root";          // default XAMPP user
   $pass = "";              // default XAMPP password is empty
   $dbname = "ecomm";       // must match the database you created
   $port = 3306;            // change to 3307 if your MySQL runs on that port

   $conn = new mysqli($host, $user, $pass, $dbname, $port);

   if ($conn->connect_error) {
       die("Connection failed: " . $conn->connect_error);
   }
   ?>
   ```
4. Save the file.

> **Important:** `includes/db.php` should be listed in `.gitignore` so your
> local password/port is never pushed to GitHub. Keep `db.example.php` in the
> repo as the template.

---

## Step 3: Testing the Database Connection

Before using the site, confirm PHP can connect to MySQL.

1. Create a temporary file in the project root, e.g. `test_db.php`:
   ```php
   <?php
   require_once 'includes/db.php';

   if ($conn) {
       echo "Database connection successful!";
   } else {
       echo "Database connection failed.";
   }
   ?>
   ```
2. Make sure **Apache** and **MySQL** are running in XAMPP.
3. Open your browser and visit:
   ```
   http://localhost/ecomm/test_db.php
   ```
4. You should see:
   ```
   Database connection successful!
   ```
5. If you see an error instead, check:
   - Database name is exactly `ecomm`
   - MySQL port matches XAMPP (3306 default, 3307 if changed)
   - `db.php` exists inside `includes/`
   - `root` user has no password (XAMPP default) or matches your setup
6. **Delete `test_db.php`** after testing so it isn't left in the repo.

---

## Step 4: Creating an Admin Account

1. Register a normal account at:
   ```
   http://localhost/ecomm/pages/register.php
   ```
2. In phpMyAdmin, run:
   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'your@email.com';
   ```
3. Open the welcome page (`http://localhost/ecomm/index.php`) and sign in
   through the **Admin portal** (`admin/login.php`).

---

## Step 5: Next Steps

Now that the database is ready:

1. **Run the app:** Open `http://localhost/ecomm/` and test the user flow:
   - Register → Login → Browse `shop.php` → Add to cart → Checkout → View `pages/orders.php`
2. **Test the admin flow:**
   - Admin login → `admin/dashboard.php` → Add a book → Manage stock → Update order status
3. **Add sample data (optional):** Insert a few books into `products` so the
   shop isn't empty on first run.
4. **Document the pages:** Create setup docs for the user portal and admin
   portal (e.g., `02_userPortalSetup.md`, `03_adminPortalSetup.md`) similar to
   `00_documentation.md`.
5. **Security check before submission:**
   - Confirm `includes/db.php` is in `.gitignore`
   - Confirm passwords are hashed and queries use prepared statements
   - Confirm image uploads are limited to JPG/PNG/GIF/WEBP
