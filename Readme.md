# WarrantyVault

A clean, self-hosted product warranty management system built with PHP and MySQL. Track all your product warranties in one place — store purchase bills, monitor expiry dates, and print warranty cards from a simple, polished web interface.

---

## Features

- **Secure Login** — Session-based authentication with protected pages
- **Product Management** — Add, edit, and delete product warranty records
- **Product Categories** — Organise products into categories (Electronics, Appliances, Kitchen, Mobile, Furniture, Vehicles, Tools, and more)
- **Auto Expiry Calculation** — Expiry date is calculated automatically from purchase date and warranty duration
- **Warranty Progress Bar** — Visual indicator showing elapsed warranty time with colour-coded status
- **Status Tracking** — Products are marked as Active, Expiring Soon (within 30 days), or Expired
- **Bill Upload** — Attach purchase receipts as JPG, PNG, or PDF (up to 5 MB per file)
- **Notes / Remarks** — Add custom notes or model details to any product record
- **Printable Warranty Card** — Generate and print a formatted warranty certificate for any product
- **Search & Filter** — Search by product name; filter by status (Active / Expiring Soon / Expired) or by category
- **Dashboard Insights** — At-a-glance stats, an expiring-soon panel, and a category usage breakdown chart

---

## Requirements

- PHP 7.4 or higher (`mysqli` extension must be enabled)
- MySQL 5.7+ or MariaDB 10.3+
- Apache, Nginx, or PHP's built-in development server

---

## Installation

### 1. Place the Project Files

Copy the project folder into your web server's document root:

```
/var/www/html/warrantyvault/       ← Linux / Apache
/Applications/MAMP/htdocs/         ← MAMP (macOS)
C:\xampp\htdocs\warrantyvault\     ← XAMPP (Windows)
```

### 2. Set Up the Database

Open phpMyAdmin or a MySQL CLI and run:

```sql
SOURCE setup.sql;
```

Or paste the contents of `setup.sql` directly into phpMyAdmin's SQL tab.

This will create the `warranty_system` database, the `categories` and `products` tables, and seed eight default product categories.

### 3. Configure the Database Connection

Open `db.php` and update the values to match your environment:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password
define('DB_NAME', 'warranty_system');
```

### 4. Create the Uploads Directory

```bash
mkdir uploads
chmod 755 uploads
```

On Windows, simply create an `uploads/` folder inside the project directory manually.

### 5. Start the Application

**Using PHP's built-in server:**
```bash
cd warrantyvault
php -S localhost:8000
```
Then open `http://localhost:8000` in your browser.

**Using XAMPP / WAMP / LAMP:**  
Navigate to `http://localhost/warrantyvault`.

---

## Login Credentials

| Field    | Value      |
|----------|------------|
| Username | `admin`    |
| Password | `admin123` |

To change credentials, update the validation logic in `index.php`.

---

## File Structure

```
warrantyvault/
│
├── index.php         Login page
├── dashboard.php     Main dashboard — stats, expiring soon, category chart
├── add.php           Add a new product warranty record
├── edit.php          Edit an existing product record
├── view.php          Browse, search, filter, and manage all products
├── navbar.php        Shared navigation bar
├── logout.php        Destroys the session and redirects to login
│
├── db.php            Database connection settings
├── setup.sql         Database schema and default category seed data
├── style.css         Full stylesheet
│
└── uploads/          Uploaded bill and receipt files (create this folder manually)
```

---

## Database Schema

### `categories`

| Column     | Type         | Description            |
|------------|--------------|------------------------|
| id         | INT          | Primary key            |
| name       | VARCHAR(100) | Category label         |
| icon       | VARCHAR(10)  | Emoji icon             |
| created_at | TIMESTAMP    | Record creation time   |

### `products`

| Column          | Type         | Description                          |
|-----------------|--------------|--------------------------------------|
| id              | INT          | Primary key                          |
| product_name    | VARCHAR(255) | Name of the product                  |
| category_id     | INT          | Foreign key → categories             |
| purchase_date   | DATE         | Date the product was purchased       |
| warranty_months | INT          | Warranty duration in months          |
| expiry_date     | DATE         | Calculated expiry date               |
| bill_file       | VARCHAR(255) | Stored filename of the uploaded bill |
| notes           | TEXT         | Optional remarks or model details    |
| created_at      | TIMESTAMP    | Record creation time                 |

---

## Usage

### Adding a Product
1. Click **Add Product** in the navigation bar
2. Enter the product name and select a category
3. Set the purchase date and warranty duration in months — the expiry date and days remaining update live as you type
4. Optionally attach a bill or receipt file and add any notes
5. Click **Save Product**

### Printing a Warranty Card
1. Go to **Products** from the navigation bar
2. Locate the product row and click **🖨 Card**
3. A formatted warranty certificate opens in a modal
4. Click **Print Card** to send it to your printer

### Filtering and Searching
Use the status filter tabs (All, Active, Expiring Soon, Expired), the category dropdown, or the search bar to find specific products. Filters can be combined.

---

## Security Considerations

This application is designed for personal or internal private network use. For deployment on a public-facing server, the following improvements are recommended:

- Replace hardcoded credentials with database-stored, bcrypt-hashed passwords
- Add CSRF protection to all forms
- Restrict direct access to the `uploads/` directory via your web server configuration
- Enable HTTPS

---

## License

This project is open source and free to use for personal and internal business purposes.