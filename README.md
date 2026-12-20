<div align="center">

# LUXE FASHION

**A full-stack luxury fashion e-commerce store built with plain PHP, MySQL and vanilla JavaScript.**
Storefront, customer accounts, AJAX cart, coupons, Google sign-in and a complete admin panel, with zero Composer dependencies.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-PDO-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-vanilla-F7DF1E?logo=javascript&logoColor=black)
![XAMPP](https://img.shields.io/badge/runs%20on-XAMPP-FB7A24?logo=xampp&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

</div>

<p align="center">
  <img src="docs/screenshots/admin-dashboard.webp" alt="Admin dashboard with revenue chart, top products and recent orders">
</p>

> **About the images.** This repository intentionally ships **without product photos or banners**, because the original demo photos were third-party material. The store runs fine without them: products show a branded **LUXE placeholder** and the hero slider falls back to a dark gradient. The admin dashboard above is the only screenshot, since it contains no photos. See [Images](#images) to add your own.


## Highlights

- **No framework, no Composer.** Hand-written PHP with a clean multi-folder structure; drop it into XAMPP and it runs.
- **Complete shopping flow.** Browse, filter, add to cart, apply a coupon, check out, track the order.
- **Real admin panel.** Dashboard with revenue and top products, full CRUD for products, categories, banners, coupons, plus orders, users and contact messages.
- **Smooth UX without page reloads.** AJAX cart, wishlist, coupon and newsletter, toasts and a hero slider, all in vanilla JS.
- **Runs without photos.** Missing product and banner images fall back to a branded placeholder, so the repo needs no copyrighted assets.
- **Security-minded.** PDO prepared statements (real, not emulated), CSRF tokens, bcrypt password hashing, MIME-checked image uploads, secrets kept out of git.

## Features

### Storefront
| Area | What it does |
|------|--------------|
| Catalogue | Filter by category, brand, gender, price range, sale and featured; search; sorting; pagination |
| Product page | Image gallery, size and colour selection, tabs, ratings and reviews |
| Cart and coupons | AJAX cart with live totals, coupon codes, free-shipping threshold, tax calculation |
| Checkout | Shipping form with validation and payment options (Cash on Delivery, Card, PayPal) |
| Orders | Order confirmation, order history, order tracking page |
| Accounts | Register / login, profile, wishlist, password reset by e-mail, **Continue with Google** |
| Content | Newsletter signup, contact form, FAQ, shipping, returns, size guide, privacy, terms |

> Payment gateways are **not** integrated. Card and PayPal are selectable options only; this is a demo project.

### Admin panel (`/admin`)
Dashboard (revenue, orders, top products, charts), Products (gallery, sizes, colours, SKU, stock), Categories, Banners, Coupons, Orders (status workflow), Users, Messages.

## Pages at a glance

Since the storefront screenshots are not included, here is what each page does. URLs are relative to `http://localhost/luxe-fashion/`.

### Customer pages

| Page | URL | What it shows |
|------|-----|---------------|
| Home | `/` | Hero slider, *Shop by Category*, *Shop by Style*, *Featured Collection*, a promo banner, *New Arrivals* and a trust-badges strip |
| Shop | `/pages/products.php` | Product grid with filters (category, brand, gender, price, sale, featured), search, sorting and pagination |
| Product | `/pages/product.php?id=1` | Gallery, size and colour selection, description tabs, ratings and reviews, add to cart / wishlist |
| Cart | `/pages/cart.php` | Line items with quantity controls, coupon field, shipping and tax in live totals |
| Checkout | `/pages/checkout.php` | Shipping form with validation, payment option, order summary |
| Order confirmation | `/pages/order-success.php` | Order number and summary after checkout |
| My orders / Track order | `/pages/orders.php`, `/pages/track-order.php` | Order history and status lookup |
| Wishlist | `/pages/wishlist.php` | Saved products |
| Profile | `/pages/profile.php` | Account details |
| Sign in / Register | `/pages/login.php`, `/pages/register.php` | E-mail login and registration, plus **Continue with Google** |
| Password reset | `/pages/forgot-password.php`, `/pages/reset-password.php` | Reset by e-mail |
| Information | `/pages/contact.php`, `faqs.php`, `shipping-information.php`, `returns-exchanges.php`, `size-guide.php`, `privacy-policy.php`, `terms-of-service.php` | Contact form and store policy pages |

### Admin pages (`/admin`)

| Page | What it does |
|------|--------------|
| Dashboard | Revenue chart for the last six months, order, customer and product counts, top-selling products, recent orders |
| Products | Create, edit and delete products with SKU, stock, sizes, colours and per-colour image galleries |
| Filters | Manage the brands and genders used by the shop filters |
| Banners | Hero slider slides: text, button, link and image |
| Orders | Order list with a status workflow |
| Customers | Registered users |
| Messages | Contact-form messages |
| Categories | Categories and sub-categories |
| Coupons | Discount codes |

## Tech stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.x (tested on 8.3), PDO |
| Database | MySQL / MariaDB (utf8mb4, foreign keys), 16 tables |
| Frontend | HTML5, custom CSS, vanilla JavaScript (no jQuery, no build step) |
| Typography | Cormorant Garamond, DM Sans (Google Fonts) |
| Auth | Sessions, bcrypt, Google OAuth 2.0 |
| Mail | Built-in SMTP client (Gmail App Password supported) |

## Quick start (XAMPP)

1. **Copy the project** to `C:\xampp\htdocs\luxe-fashion`. Keep the folder name `luxe-fashion`: the JavaScript AJAX calls currently use that path.
2. **Start** Apache and MySQL in the XAMPP control panel.
3. **Import the database.** Open `http://localhost/phpmyadmin` → *Import* → choose `database/luxe_fashion.sql` → *Go*.
   The file creates the `luxe_fashion` database itself and can be re-run safely (it recreates the tables).
4. **Open** `http://localhost/luxe-fashion/`

That's it. Defaults match stock XAMPP (`root`, empty password). Google login and e-mail stay disabled until you configure them (see below).

### Demo accounts

| Role | Login | Password |
|------|-------|----------|
| Admin (`/admin`) | `admin` | `Admin@123` |
| Customer | `emma@example.com` | `Demo@123` |

Coupon codes to try: `WELCOME10`, `SAVE20`, `LUXE15`.

> All customers, orders and reviews in the demo data are fictional. **Change the admin password before deploying anywhere public.**

## Configuration (optional)

Secrets never live in the repository. To enable Google login, e-mail sending, or a non-default database:

```bash
cp includes/config.local.example.php includes/config.local.php
```

Then uncomment and fill in the values. `config.local.php` is git-ignored.

| Feature | What you need |
|---------|---------------|
| Google sign-in | OAuth client in Google Cloud Console; redirect URI `http://localhost/luxe-fashion/pages/google-callback.php` |
| Password-reset e-mails | Gmail address + [App Password](https://support.google.com/accounts/answer/185833) |
| Custom DB | `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` |

## Project structure

```
luxe-fashion/
├── index.php              # Home page
├── pages/                 # Customer-facing pages (shop, product, cart, checkout, account...)
├── admin/                 # Admin panel (dashboard, products, orders, ...)
├── ajax/                  # JSON endpoints: cart, wishlist, coupon, newsletter
├── includes/              # config, header/footer, shared helpers, product card
│   └── config.local.example.php
├── assets/
│   ├── css/               # style.css, supplement.css
│   ├── js/                # main.js
│   └── images/            # placeholder.jpg only; add your own photos here (git-ignored)
│       └── uploads/       # product images (git-ignored, see docs/IMAGES.md)
├── database/
│   └── luxe_fashion.sql   # Schema + demo data
└── docs/
    ├── IMAGES.md          # which image files the demo data expects, and how to add yours
    └── screenshots/       # admin dashboard screenshot
```

## Images

The repository contains **no product photos or banners**. Without them:

- product cards, the product page, cart, checkout and wishlist show a **LUXE "image coming soon"** placeholder,
- the home page hero shows a dark gradient behind the banner text,
- nothing breaks, and any image you add later is picked up automatically.

To add your own, either upload them in the admin panel (**Products** and **Banners**), or copy files with the expected names into `assets/images/` and `assets/images/uploads/`. The full list of expected file names, recommended sizes and a few free image sources are in **[docs/IMAGES.md](docs/IMAGES.md)**.

`.gitignore` keeps everything in `assets/images/` out of Git (except the placeholder), so photos you add locally are never committed by accident.

## Database

16 tables with foreign keys and cascading rules:

`admins` · `users` · `password_resets` · `categories` · `brands` · `products` · `product_genders` · `product_ratings` · `cart` · `wishlist` · `coupons` · `orders` · `order_items` · `banners` · `newsletter_subscribers` · `contact_messages`

## Team

A two-person group project.

| | Role | Focus |
|---|------|-------|
| **Nikolozi** | Frontend | UI and visual design, CSS, vanilla JavaScript interactions |
| **Otari** | Backend | PHP application logic, database, authentication, server-side features |

## Roadmap

- [ ] Live search dropdown (the front-end is ready, `ajax/search.php` is still to be written)
- [ ] Remove hard-coded `/luxe-fashion/` paths from `assets/js/main.js`
- [ ] Regenerate the session ID on login and add login rate limiting
- [ ] Real payment gateway (Stripe / PayPal)
- [ ] Multi-language support
- [ ] Automated tests and CI

## License

Released under the [MIT License](LICENSE). © 2026 Nikolozi and Otari.

> No third-party photos are included in this repository. See [Images](#images).
