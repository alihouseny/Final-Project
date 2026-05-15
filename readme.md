# 🛍️ ShopNest — E-Commerce Platform

> Designed and developed by **Ali Houseny**, Software Engineer.

ShopNest is a fully custom-built e-commerce web application — no frameworks, no shortcuts. Every line of code was written from scratch with performance, security, and clean architecture in mind. It's the kind of project that shows what a skilled engineer can build without relying on ready-made platforms like Shopify or WooCommerce.

---

## 🛠️ Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 7.4+ |
| Database | MySQL with PDO |
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Icons | Font Awesome 6 |
| Server | Apache |
| Image Storage | Local filesystem |

No frameworks. No shortcuts. Just clean, handwritten code.

---

## ✨ What It Does

### Storefront
- Full product catalog with categories, search, and filtering
- Featured products and New Arrivals sections
- Sale pricing with automatic discount calculation
- Product detail pages with image gallery and customer reviews
- Shopping cart with real-time updates
- Wishlist for saved products
- Coupon code support at checkout
- Guest checkout — no account required

### User Accounts
- Secure registration and login
- Order history and account management
- Wishlist management
- Role-based system: customers and admins

### Admin Dashboard
- Full product and category management with image upload
- Order tracking and status updates
- Customer account management
- Discount coupon creation and management
- Review moderation system
- Newsletter subscriber management
- Sales analytics overview

---

## 🔒 Security

Security wasn't an afterthought — it was built in from day one:

- **PDO prepared statements** — zero SQL injection risk
- **bcrypt password hashing** — industry-standard encryption
- **XSS prevention** — all output properly escaped
- **Session-based authentication** with role protection
- **Admin routes** fully protected from unauthorized access

---

## 🗂️ Architecture

The project follows a clean, modular structure:

- **`/admin`** — protected dashboard for store management
- **`/api`** — AJAX endpoints for cart, wishlist, and search
- **`/includes`** — reusable components: header, footer, DB connection, helpers
- **`/css` & `/js`** — organized stylesheets and scripts
- **`/uploads`** — product image storage

---

## 💡 Why ShopNest?

Most developers reach for WordPress or a SaaS platform when building an online store. ShopNest was built differently — from the ground up, with full control over every feature, every query, and every pixel. The result is a lightweight, fast, and fully customizable platform that does exactly what it needs to do — nothing more, nothing less.

---

*© ShopNest — Built by Ali Houseny. All rights reserved.*