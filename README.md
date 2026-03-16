# E-Shopping Website

An online shopping platform built with HTML, CSS, JavaScript, and PHP.

## Setup Instructions

### Prerequisites
- **XAMPP** (or WAMP/MAMP) with Apache and MySQL
- PHP 7.4+

### Installation

1. **Copy the project** to your XAMPP `htdocs` folder:
   ```
   C:\xampp\htdocs\e-shopping\
   ```

2. **Start Apache and MySQL** from the XAMPP control panel.

3. **Create the database**:
   - Open **phpMyAdmin** at `http://localhost/phpmyadmin`
   - Click "Import" and select `database.sql`
   - Or create a new database called `e_shopping` and run the SQL file

4. **Configure the database connection** in `config/db.php` if needed (default: root with no password).

5. **Open the website**: `http://localhost/e-shopping/`

### Default Admin Login
- **Email:** admin@eshop.com
- **Password:** password

## Pages (12 total)

| # | Page | Description |
|---|------|-------------|
| 1 | `index.php` | Homepage with featured products and features |
| 2 | `login.php` | User login |
| 3 | `register.php` | User registration (Customer or Seller) |
| 4 | `products.php` | Product listing with search & filter |
| 5 | `product_detail.php` | Product details, download docs, comments/reviews |
| 6 | `cart.php` | Shopping cart |
| 7 | `checkout.php` | Order checkout |
| 8 | `seller_dashboard.php` | Seller dashboard (products, orders, stats) |
| 9 | `add_product.php` | Add new product (photo, document, location) |
| 10 | `admin_dashboard.php` | Admin panel (users, products, orders, messages) |
| 11 | `profile.php` | User profile management + order history |
| 12 | `contact.php` | Contact form |

## User Roles

- **Admin**: Full access — manage users, products, orders, and messages
- **Seller**: Login, upload product photos and documents, set location, manage own products
- **Customer**: Browse products, download documents, add to cart, place orders, leave reviews/comments

## Tech Stack
- **Frontend**: HTML5, CSS3, JavaScript
- **Backend**: PHP (PDO)
- **Database**: MySQL
