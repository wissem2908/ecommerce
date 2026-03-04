# ShopDZ — E-Commerce Website

A complete, modern PHP/MySQL e-commerce platform for Algeria with full customer-facing features.

---

## 🚀 Quick Setup

### Requirements
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Apache 2.4+ with `mod_rewrite`
- (Optional) Composer for dependency management

### 1. Place files
Copy the `/ecommerce` folder into your web server root:
```
htdocs/ecommerce/   (XAMPP)
www/ecommerce/      (WAMP / Laragon)
/var/www/html/ecommerce/  (Linux Apache)
```

### 2. Create the database
Open phpMyAdmin or MySQL CLI and run:
```sql
SOURCE /path/to/ecommerce/database.sql;
```
This creates the `ecommerce_db` database, all tables, and seeds demo data.

### 3. Configure connection
Edit `config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ecommerce_db');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password
```

### 4. Set site URL
Edit `config/config.php`:
```php
define('SITE_URL', 'http://localhost/ecommerce');
```

### 5. Enable mod_rewrite (Apache)
Ensure `AllowOverride All` is set in your VirtualHost or `httpd.conf`.

### 6. Visit the site
Open: `http://localhost/ecommerce/`

---

## 📁 Project Structure

```
ecommerce/
├── index.php                  ← Homepage
├── database.sql               ← Full DB schema + seed data
├── .htaccess                  ← Apache rules & security headers
│
├── config/
│   ├── config.php             ← App config, helpers, session start
│   └── db.php                 ← PDO singleton connection
│
├── assets/
│   ├── css/
│   │   ├── main.css           ← Design system & shared styles
│   │   ├── navbar.css         ← Navigation styles
│   │   ├── home.css           ← Homepage styles
│   │   ├── shop.css           ← Shop page styles
│   │   ├── product.css        ← Product detail styles
│   │   ├── cart.css           ← Cart page styles
│   │   └── checkout.css       ← Checkout styles
│   ├── js/
│   │   ├── main.js            ← Core JS (cart, wishlist, search, toasts)
│   │   ├── home.js            ← Homepage JS
│   │   ├── shop.js            ← Shop filters, sort, view toggle
│   │   ├── product.js         ← Gallery, variants, review form
│   │   ├── cart.js            ← Cart AJAX updates
│   │   └── checkout.js        ← Wilaya selector, form validation
│   └── images/
│       ├── placeholder.jpg    ← Fallback product image (SVG)
│       └── products/          ← Add your product images here
│
├── includes/
│   ├── header.php             ← HTML head + scripts/styles loading
│   ├── navbar.php             ← Topbar, main nav, category nav, mobile drawer
│   ├── footer.php             ← Footer with links, scripts
│   └── product_card.php       ← Reusable product card component
│
├── ajax/
│   ├── auth/
│   │   └── logout.php
│   ├── cart/
│   │   ├── add.php            ← Add item to cart
│   │   ├── update.php         ← Update quantity
│   │   ├── remove.php         ← Remove item
│   │   ├── clear.php          ← Clear cart
│   │   └── count.php          ← Get cart + wishlist count
│   ├── wishlist/
│   │   ├── toggle.php         ← Add/remove wishlist item
│   │   ├── check.php          ← Check if product is wishlisted
│   │   └── clear.php          ← Clear all wishlist items
│   ├── checkout/
│   │   ├── place_order.php    ← Create order, clear cart
│   │   └── delivery_price.php ← Get delivery price by wilaya
│   └── products/
│       ├── search.php         ← Live product search
│       ├── recently_viewed.php← Load recently viewed products
│       └── review.php         ← Submit product review
│
└── pages/
    ├── shop.php               ← Product listing with filters
    ├── product.php            ← Product detail page
    ├── cart.php               ← Shopping cart
    ├── checkout.php           ← Checkout with wilaya selector
    ├── order_confirmation.php ← Post-order confirmation
    ├── order_tracking.php     ← Track any order by number
    ├── wishlist.php           ← Wishlist (guest + logged-in)
    ├── login.php              ← Login page
    ├── register.php           ← Registration page
    ├── account.php            ← Account: profile, orders, password
    └── contact.php            ← Contact form
```

---

## ✨ Features

### 🛍️ Shopping
| Feature | Details |
|---|---|
| Product catalog | Categories, filters, sort, search |
| Product detail | Multi-image gallery, variants, reviews |
| Add to Cart | AJAX — no page reload |
| Buy Now | Skips cart, direct checkout |
| Cart | Session (guest) + DB (logged-in), auto-merge on login |
| Wishlist | Session (guest) + DB (logged-in) |
| Recently Viewed | localStorage-based, AJAX-loaded |
| Live cart counter | Updates across all pages |

### 🚚 Delivery
| Feature | Details |
|---|---|
| 58 Wilayas | All Algerian provinces seeded |
| Dynamic pricing | Price updates instantly on wilaya selection |
| Total calculation | `subtotal + delivery_price` |
| Backend validation | Re-validates price server-side on submit |

### 🔒 Security
| Feature | Implementation |
|---|---|
| SQL Injection | PDO prepared statements everywhere |
| XSS | `htmlspecialchars()` via `e()` helper |
| CSRF | Tokens on all POST forms |
| Password hashing | `password_hash(BCRYPT, cost:12)` |
| Session security | `session_regenerate_id()` on login |
| Input sanitization | `sanitize()` strips tags + trims |
| Directory listing | `Options -Indexes` in .htaccess |

### 👤 User System
- Register / Login / Logout
- Account profile update
- Password change
- Order history
- Wishlist management

---

## 🎨 Design System

| Token | Value |
|---|---|
| `--primary` | `#2563EB` |
| `--cta` | `#F59E0B` |
| `--background` | `#F8FAFC` |
| `--text` | `#111827` |
| `--radius` | `12px` |
| Font Body | Inter |
| Font Heading | Poppins |

---

## 📦 External Libraries (CDN)

| Library | Version | Purpose |
|---|---|---|
| Bootstrap | 5.3.3 | Layout & components |
| jQuery | 3.7.1 | AJAX & DOM |
| AOS | 2.3.4 | Scroll animations |
| SweetAlert2 | 11 | Beautiful alerts |
| Select2 | 4.1.0 | Wilaya dropdown |
| Font Awesome | 6.5 | Icons |

---

## 🗃️ Database Tables

| Table | Purpose |
|---|---|
| `users` | Registered customers |
| `categories` | Product categories |
| `wilayas` | 58 Algerian provinces + delivery prices |
| `products` | Product catalog |
| `product_images` | Multiple images per product |
| `product_variants` | Size, color, etc. |
| `cart` | Persistent cart for logged-in users |
| `wishlist` | Saved products |
| `orders` | Order records |
| `order_items` | Items per order |
| `reviews` | Product reviews & ratings |

---

## 🔧 Customization

### Add product images
Place images in `assets/images/products/` and update `product_images` table:
```sql
INSERT INTO product_images (product_id, image_path, is_primary, sort_order)
VALUES (1, 'assets/images/products/my-image.jpg', 1, 1);
```

### Adjust delivery prices
```sql
UPDATE wilayas SET delivery_price = 400 WHERE id = 16; -- Alger
```

### Change currency
Edit `config/config.php`:
```php
define('CURRENCY', 'DZD');
```

### Add new wilaya
```sql
INSERT INTO wilayas (name, delivery_price) VALUES ('New Wilaya', 500);
```

---

## 📧 Email (not configured)
To enable real contact form emails, edit `pages/contact.php` and replace the `$success = true` comment with:
```php
mail($to, $subject, $body, $headers);
```
Or integrate PHPMailer / SendGrid for production use.

---

## 🐛 Troubleshooting

| Problem | Solution |
|---|---|
| Blank page | Enable `display_errors` temporarily in `config/config.php` |
| 404 on pages | Check `SITE_URL` in config and `AllowOverride All` in Apache |
| Cart not saving | Ensure session works; check PHP session path permissions |
| Images not showing | Add real images to `assets/images/products/` |
| Select2 not working | Ensure jQuery loads before Select2 |

---

## 📄 License
MIT — Free to use and modify.
