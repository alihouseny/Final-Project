# 🛍️ ShopNest — Full-Stack E-Commerce Platform

> A modern, feature-rich e-commerce web application built with PHP, MySQL, and vanilla JavaScript. Designed for small to medium businesses looking for a complete, self-hosted online store solution.

---

## 📸 Preview

ShopNest offers a clean, responsive storefront with a powerful admin dashboard — everything you need to run an online store out of the box.

---

## ✨ Features

### 🛒 Storefront
- **Product catalog** with grid layout, category filtering, and search
- **Featured products** and **New Arrivals** sections on the homepage
- **Sale badges** with automatic discount percentage calculation
- **Product detail page** with image gallery, ratings, and reviews
- **Quick add to cart** directly from product cards
- **Wishlist** — save products for later (requires login)
- **Coupon codes** — apply discount codes at checkout
- **Guest checkout** — buy without creating an account
- **Responsive design** — works on desktop, tablet, and mobile

### 👤 User Accounts
- Register & login with secure password hashing (bcrypt)
- Account dashboard — manage profile, address, and orders
- Order history with detailed order view
- Wishlist management
- Role-based access: `customer` and `admin`

### 🔧 Admin Dashboard
- **Products** — add, edit, delete products with image upload
- **Categories** — manage product categories with hierarchy support
- **Orders** — view and update order status
- **Users** — manage customer accounts
- **Coupons** — create percent or fixed-amount discount codes
- **Reviews** — approve or reject customer reviews
- **Newsletter** — view newsletter subscribers
- **Analytics** — sales overview and stats

### 🛡️ Security
- PDO prepared statements — protection against SQL injection
- `htmlspecialchars` output escaping — XSS prevention
- bcrypt password hashing
- Session-based authentication
- Admin-only route protection

---

## 🗂️ Project Structure

```
ecommerce3/
├── index.php               # Homepage
├── shop.php                # Product listing & filtering
├── product.php             # Single product detail page
├── cart.php                # Shopping cart
├── checkout.php            # Checkout & order placement
├── login.php               # Login & registration
├── account.php             # User account dashboard
├── orders.php              # Order history
├── order-detail.php        # Single order detail
├── wishlist.php            # Wishlist page
├── logout.php              # Session logout
│
├── admin/
│   ├── index.php           # Admin dashboard
│   ├── products.php        # Product management
│   ├── categories.php      # Category management
│   ├── orders.php          # Order management
│   ├── users.php           # User management
│   ├── coupons.php         # Coupon management
│   ├── reviews.php         # Review moderation
│   ├── newsletter.php      # Newsletter subscribers
│   └── analytics.php       # Sales analytics
│
├── includes/
│   ├── db.php              # Database connection (PDO)
│   ├── functions.php       # Helper functions
│   ├── header.php          # Global header & navbar
│   ├── footer.php          # Global footer
│   └── product_card.php    # Reusable product card component
│
├── api/
│   ├── cart.php            # Cart AJAX endpoints
│   ├── wishlist.php        # Wishlist AJAX endpoints
│   ├── search.php          # Live search AJAX endpoint
│   └── newsletter.php      # Newsletter subscribe endpoint
│
├── css/
│   ├── style.css           # Main stylesheet
│   └── features.css        # Feature-specific styles
│
├── js/
│   ├── main.js             # Core JavaScript
│   └── features.js         # Feature-specific scripts
│
├── uploads/
│   └── products/           # Uploaded product images
│
├── images/
│   └── hero.jpg            # Homepage hero image
│
└── database.sql            # Full database schema + sample data
```

---

## 🗄️ Database Schema

| Table | Description |
|-------|-------------|
| `users` | Customer and admin accounts |
| `categories` | Product categories with parent/child hierarchy |
| `products` | Products with pricing, stock, images, and metadata |
| `orders` | Customer orders with shipping and payment info |
| `order_items` | Line items for each order |
| `reviews` | Customer product reviews with approval system |
| `wishlist` | User saved products |
| `coupons` | Discount codes (percent or fixed) |
| `newsletter` | Email newsletter subscribers |

---

## 🚀 Installation

### Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache with `mod_rewrite` enabled (XAMPP recommended)

### Steps

**1. Clone or extract the project**
```bash
# Place in your htdocs folder
C:\xampp\htdocs\ecommerce3\
```

**2. Create the database**

Open **phpMyAdmin**, create a new database called `ecommerce_db`, then import the SQL file:
```
File → Import → Select database.sql → Go
```

**3. Configure the database connection**

Edit `includes/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ecommerce_db');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password
define('SITE_URL', 'http://localhost/ecommerce3');
```

**4. Set folder permissions**

Make sure the uploads folder is writable:
```
ecommerce3/uploads/products/
```

**5. Visit the site**
```
http://localhost/ecommerce3/
```

---

## 🔐 Default Admin Account

| Field | Value |
|-------|-------|
| Email | `admin@shopnest.com` |
| Password | `admin123` |
| URL | `http://localhost/ecommerce3/admin/` |

> ⚠️ **Change the admin password immediately after first login.**

---

## 🎟️ Sample Coupon Codes

| Code | Type | Value | Min Order |
|------|------|-------|-----------|
| `WELCOME10` | 10% off | 10% | $50 |
| `SAVE20` | $20 off | $20 | $100 |

---

## 🛠️ Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 7.4+ |
| Database | MySQL + PDO |
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Icons | Font Awesome 6 |
| Server | Apache (XAMPP) |
| Image storage | Local filesystem |

---

## 📋 Sample Products Included

The database comes pre-loaded with 10 sample products across 6 categories:

- **Electronics** — Wireless Headphones, Smart Watch Pro, Bluetooth Speaker, Wireless Charging Pad
- **Fashion** — Linen Shirt
- **Home & Garden** — Minimalist Desk Lamp
- **Sports** — Running Shoes, Yoga Mat Premium
- **Books** — Coffee Table Book
- **Beauty** — Skincare Gift Set

---

## 🔄 API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `api/cart.php` | POST | Add / remove / update cart items |
| `api/wishlist.php` | POST | Toggle wishlist items |
| `api/search.php` | GET | Live product search |
| `api/newsletter.php` | POST | Subscribe to newsletter |

---

## 📝 License

This project is open-source and free to use for personal and commercial projects.

---

## 👨‍💻 Author

Built with  using PHP & MySQL.  
ShopNest — Your Modern Online Store.