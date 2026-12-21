# 🍔 FoodHub — Online Food Ordering & Delivery System

A full-stack food ordering and delivery web app built from scratch with **PHP 8, MySQL, HTML5, CSS3 and vanilla JavaScript** (no framework). It has three panels: **Customer**, **Admin** and **Rider**.

> Web Technologies semester project (5th Semester)

🌐 **Live demo:** https://onlinefood.rf.gd  *(hosted on InfinityFree)*

![Home page](screenshots/01_home.png)

---

## ✨ Features

### 🧑‍💻 Customer
- Register / login (bcrypt passwords, rate-limited login)
- Browse restaurants, search by restaurant **or dish**, filter by category / open now, sort by rating, time or fee
- Restaurant menu grouped by category with **AJAX cart** (no page reload)
- One-restaurant cart rule with "replace cart?" confirmation
- **Coupon engine** — percent / flat, min order, max discount, usage limit, expiry
- Checkout with 5% GST, free delivery above Rs. 2,000, COD / Card / Easypaisa / JazzCash (demo)
- **Live order tracking** — 5-step tracker, auto refresh every 10 s, rider details, full timeline
- Cancel while pending, rate & review after delivery, profile & password change

### 🛠️ Admin
- Dashboard: today's revenue, live orders, 7-day revenue chart, top items, orders by status
- Orders: status tabs, search, rider assignment, **state-machine** status buttons
- CRUD: restaurants, menu items, categories, coupons
- Users & riders: block / unblock, create riders
- Reviews moderation with rating distribution
- Sales reports with date filter, revenue by restaurant & payment method, **CSV export**

### 🛵 Rider
- Active deliveries with pickup & drop-off, cash to collect
- Mark picked up / delivered, delivery history & earnings

## 🔒 Security
PDO prepared statements · `password_hash()` · CSRF tokens on every form & AJAX call · output escaping (XSS) · `session_regenerate_id()` · HttpOnly / SameSite cookies · role-based access · login rate limit · `.htaccess` blocks `config/`, `includes/`, `database/` · checkout inside a SQL **transaction**

## 🗄️ Database
9 tables (`users, restaurants, categories, menu_items, coupons, orders, order_items, order_status_history, reviews`) and 2 views (`v_daily_sales`, `v_restaurant_performance`) with foreign keys and indexes.

## 🚀 Run locally (XAMPP)
1. Copy the `foodhub` folder into `htdocs/`.
2. Open **phpMyAdmin** → create database `foodhub` → import `database/foodhub.sql`.
3. Check `config/config.php` (default: `localhost`, `root`, no password).
4. Visit `http://localhost/foodhub/`.

## ☁️ Deploy on InfinityFree
1. Create a hosting account → **MySQL Databases** → create a DB.
2. phpMyAdmin → import `database/foodhub.sql`.
3. Put your `sqlXXX.infinityfree.com` host, DB name, user and password in `config/config.php`.
4. Upload all files into `htdocs/` using File Manager or FileZilla.

## 👤 Demo accounts
| Role | Email | Password |
|---|---|---|
| Admin | admin@foodhub.com | admin123 |
| Rider | rider@foodhub.com | rider123 |
| Customer | ali@foodhub.com | customer123 |

Coupons: `WELCOME20`, `FLAT150`, `FOODIE10`

## 📸 Screenshots
| Menu & cart | Live tracking |
|---|---|
| ![](screenshots/04_restaurant_menu.png) | ![](screenshots/07_order_tracking.png) |
| **Admin dashboard** | **Rider panel** |
| ![](screenshots/11_admin_dashboard.png) | ![](screenshots/19_rider_deliveries.png) |

## 📁 Structure
```
foodhub/
├── index.php, restaurants.php, restaurant.php, cart.php, checkout.php
├── orders.php, order.php, profile.php, login.php, register.php, logout.php
├── admin/      dashboard, orders, restaurants, menu, categories, coupons, users, reviews, reports
├── rider/      active deliveries, history
├── api/        cart.php, order_status.php  (JSON)
├── includes/   db.php, functions.php, layouts
├── config/     config.php
├── assets/     css/style.css, js/app.js
└── database/   foodhub.sql
```

## 🔮 Future work
Real payment gateway · GPS rider map · email/SMS notifications · restaurant owner panel · food image uploads · mobile app

---
Made with ❤️ for the Web Technologies course.
