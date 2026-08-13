# StockSync — Complete Project Guide

*An inventory management system built with plain HTML, CSS, JavaScript, PHP and MySQL, running on XAMPP.*

This guide explains the whole project from the very beginning — what it is, what it's built from, how the pieces talk to each other, and what every important concept means in plain English. No prior knowledge assumed.

---

## Table of contents

1. [What this project is](#1-what-this-project-is)
2. [The technology stack](#2-the-technology-stack)
3. [How it runs through XAMPP](#3-how-it-runs-through-xampp)
4. [Folder structure](#4-folder-structure)
5. [How the pieces connect](#5-how-the-pieces-connect)
6. [Key concepts in plain English](#6-key-concepts-in-plain-english)
7. [The database](#7-the-database)
8. [The API reference](#8-the-api-reference)
9. [The Floor Staff journey](#9-the-floor-staff-journey)
10. [The Store Manager journey](#10-the-store-manager-journey)
11. [Authentication and permissions](#11-authentication-and-permissions)
12. [Product images](#12-product-images)
13. [Running it yourself](#13-running-it-yourself)
14. [Common tasks](#14-common-tasks)
15. [Troubleshooting](#15-troubleshooting)

---

## 1. What this project is

StockSync is an **inventory management system**, built to the project proposal. It is **not** a shop — nothing is sold to customers. It helps a business keep track of what it holds in stock.

It has **three roles**, exactly as the proposal defines:

| Role | Who they are | What they do |
|---|---|---|
| **Administrator** | System owner | Everything, plus managing user accounts and company settings |
| **Store Manager** | Runs the stockroom | Products, categories, suppliers, stock audits, restock orders, reports |
| **Floor Staff** | Works the floor | View product details, update product records, receive deliveries, act on low-stock alerts |

There are **two portals**, and both read and write the **same database**:

| Portal | Folder | Who signs in |
|---|---|---|
| **Management portal** | `admin side/` | Administrators and Store Managers |
| **Staff portal** | `staff side/` | Floor Staff |

### The use cases from the proposal, and where they live

| Use case | Actor | Where it is |
|---|---|---|
| Login | All | `admin-login.php` / `userlogin.php` |
| View Product Details | Staff, Manager | `staff side/productdetail.php` |
| Update Product Record | Floor Staff | same page, "Update Product Record" |
| Receive Product | Floor Staff | `staff side/receive.php` |
| Receive / Review Low Stock Alert | Staff, Manager | `staff side/lowstock.php`, notifications |
| Perform Stock Audit | Store Manager | `admin side/audit.php` |
| Process Restock Order | Store Manager | `admin side/restock.php` |
| Manage Suppliers | Store Manager | `admin side/supplier.php` |
| Generate Reports | Store Manager | `admin side/report.php` |

---

## 2. The technology stack

Think of a web application as a restaurant:

| Restaurant | StockSync | What it actually is |
|---|---|---|
| The dining room you sit in | **HTML + CSS** | The pages you see and their styling |
| The waiter who takes your order | **JavaScript** | Runs in your browser, reacts to clicks, sends requests |
| The kitchen | **PHP** | Runs on the server, does the real work |
| The pantry where ingredients are stored | **MySQL** | The database where all the data lives |
| The building itself | **Apache (XAMPP)** | The web server that hosts everything |

### The exact versions in use

| Layer | Technology | Version |
|---|---|---|
| Web server | Apache | 2.4.58 |
| Server language | PHP | 8.2.12 |
| Database | MariaDB (a drop-in replacement for MySQL) | 10.4.32 |
| Database driver | `mysqli` (PHP's MySQL extension) | built in |
| Frontend | HTML5, CSS3, vanilla JavaScript (ES6) | no framework |
| Icons | Font Awesome 6.5.1, Tabler Icons 2.44.0 | loaded from CDN |
| Bundle | XAMPP for Linux | at `/opt/lampp` |

### What is deliberately *not* used

There is **no React, no Vue, no jQuery, no Bootstrap, no Composer, no npm, no build step**. Every file you edit is the file the browser receives. This keeps the project simple and easy to reason about.

### A note on the proposal's stack

The proposal's *Software Requirements* section lists the **MERN stack** — ReactJS, Node.js, Express, MongoDB and JWT tokens. This build uses **PHP, MySQL and PHP sessions** instead.

Every **functional** requirement in the proposal is met — the three roles, role-based authorisation, full CRUD for products/categories/suppliers, automatic low-stock alerts, stock audits and restock orders. The difference is only in the tools used to build it:

| Proposal says | This build uses | Same job? |
|---|---|---|
| MongoDB | MySQL / MariaDB | Yes — both store the data |
| Node.js + Express | PHP | Yes — both run the server logic |
| ReactJS | Plain JavaScript | Yes — both update the page without reloading |
| JWT tokens | PHP sessions | Yes — both remember who is signed in, securely |
| bcrypt hashing | `password_hash()` (bcrypt) | **Identical** — PHP uses bcrypt too |

If the submitted report must match the proposal word for word, the Software Requirements section is the part to update.

---

## 3. How it runs through XAMPP

This is the part people most often find confusing, so here it is step by step.

### What XAMPP is

XAMPP is a bundle that installs three separate programs at once:

```
XAMPP (installed at /opt/lampp)
│
├── Apache  ──► the web server. Listens on port 80. Serves web pages.
├── MariaDB ──► the database server. Listens on port 3306. Stores data.
└── PHP     ──► a plugin loaded INTO Apache, so Apache can run .php files
```

**Apache and MariaDB are two completely separate programs.** They run as different system users, start at different times, and use different ports. They are *not* inside each other. Apache simply opens a network connection to MariaDB when PHP asks it to.

### The `htdocs` rule

Apache will only serve files from one folder, called the **document root**:

```
/opt/lampp/htdocs        ← Apache serves ONLY from here
```

This is set in `/opt/lampp/etc/httpd.conf` on the line `DocumentRoot "/opt/lampp/htdocs"`.

If your files aren't in there, **no URL can reach them**. That's the whole rule.

### How this project gets there — the symlink

The project lives in your home folder, not in `htdocs`. Rather than moving it, there is a **symlink** (a shortcut) connecting the two:

```bash
/opt/lampp/htdocs/stocksync  ──►  /home/hribhu/project/Prototype 2 project
```

That single shortcut is what makes the whole thing reachable. You edit files in `~/project/`, and Apache sees them at `htdocs/stocksync`.

Two things had to be true for this to work:

1. **`Options FollowSymLinks`** must be enabled in `httpd.conf` — it is, by default in XAMPP.
2. **Apache must be able to walk into your home folder.** Apache runs as the user `daemon`, and `/home/hribhu` was set to `drwxr-x---` (owner only). It was changed to `drwxr-x--x` — the extra `x` means *"others may pass through this folder"*, but they still **cannot list its contents**. This is the standard, minimal fix.

### Putting a URL together

```
http://localhost/stocksync/admin side/product.php
       └───┬───┘ └───┬───┘ └───────┬──────────┘
           │         │              │
    Apache on   the symlink    the actual PHP file
     port 80    into htdocs    on your disk
```

### The full request, start to finish

```
1. You type a URL and hit Enter
             │
             ▼
2. Apache (port 80) receives the request
             │
             ▼
3. Apache sees ".php", so it hands the file to the PHP module
             │
             ▼
4. PHP runs the code top to bottom.
   It opens a connection to MariaDB on port 3306,
   runs SQL, and gets rows back.
             │
             ▼
5. PHP produces plain HTML text
             │
             ▼
6. Apache sends that HTML back to your browser
             │
             ▼
7. Your browser draws the page, then runs the JavaScript,
   which may make more requests to the API for fresh data
```

**Important:** the browser never sees PHP code. By the time anything reaches your browser, PHP has already finished and only HTML, CSS and JavaScript remain. This is why you can safely put database passwords in a `.php` file.

---

## 4. Folder structure

```
Prototype 2 project/
│
├── admin side/          the MANAGEMENT portal (Admin + Store Manager)
│   ├── admin-login.php          sign in
│   ├── admin-register.php       create a management account
│   ├── admin-logout.php         sign out
│   ├── admin-dashboard.php      Total Products, Inventory Value, Low Stock, Suppliers
│   ├── product.php              products + image upload   (full CRUD)
│   ├── category.php             categories                (full CRUD)
│   ├── supplier.php             suppliers                 (full CRUD)
│   ├── inventory.php            stock levels + manual adjustments
│   ├── audit.php                PERFORM STOCK AUDIT
│   ├── restock.php              PROCESS RESTOCK ORDER
│   ├── report.php               inventory / low stock / restock reports
│   ├── notificationadmin.php    system alerts
│   ├── user.php                 user accounts        (admin only)
│   └── settings.php             company settings     (admin only)
│
├── staff side/          the FLOOR STAFF portal
│   ├── userlogin.php            sign in
│   ├── register.php             create a staff account
│   ├── logout.php               sign out
│   ├── dashboard.php            products, deliveries waiting, low stock, units held
│   ├── products.php             product list with photos and search
│   ├── productdetail.php        VIEW PRODUCT DETAILS + UPDATE PRODUCT RECORD
│   ├── receive.php              RECEIVE PRODUCT (checks in deliveries)
│   ├── lowstock.php             LOW STOCK ALERTS
│   ├── inventory.php            stock levels (read only)
│   ├── notification.php         alerts
│   └── setting.php              own profile, password, preferences
│
├── api/                 the JSON back end
│   ├── _init.php                shared setup + the permission guards
│   ├── products.php             list/get/create/update/update_record/delete
│   ├── categories.php           suppliers.php      inventory.php
│   ├── restock.php              RESTOCK ORDERS: create, receive, suggest
│   ├── audits.php               STOCK AUDITS: start, save_counts, complete
│   ├── users.php                settings.php       notifications.php
│   ├── dashboard.php            reports.php        upload.php
│
├── includes/            shared PHP
│   ├── db.php                   the one place database credentials live
│   ├── auth.php                 sessions + the three roles + guards
│   ├── helpers.php              small reusable functions
│   ├── admin-sidebar.php        management navigation
│   └── staff-sidebar.php        staff navigation
│
├── assets/
│   ├── css/user-theme.css       shared buttons, cards, tables, forms
│   └── js/api.js                the helper that talks to the API
│
├── database/
│   ├── schema.sql               the original core tables
│   ├── schema-cart.sql          product images + description columns
│   ├── schema-ims.sql           roles, restock orders, stock audits
│   ├── seed.sql                 starter data
│   └── migrate-users.php        one-off script, already run
│
├── uploads/
│   ├── products/                product photos
│   └── profiles/                profile photos
│
├── proposal.pdf         the project proposal this system implements
└── GUIDE.md             this file
```

### Why the folders are split this way

- **`includes/`** — anything used by more than one page. Change it once, every page gets the change. The sidebars live here, which is why navigation is identical everywhere.
- **`api/`** — the only files that JavaScript talks to. They return data, never HTML.
- **`assets/`** — files the browser downloads directly (CSS and JS).
- **`uploads/`** — user-supplied files, kept out of the code folders on purpose.

---

## 5. How the pieces connect

### The chain, in one picture

```
┌──────────────────────────────────────────────────────────────┐
│  YOUR BROWSER                                                │
│                                                              │
│   HTML  ── what you see                                      │
│   CSS   ── how it looks                                      │
│   JS    ── what happens when you click                       │
└───────────────────────────┬──────────────────────────────────┘
                            │  fetch()  — an invisible request
                            │  sends JSON, gets JSON back
                            ▼
┌──────────────────────────────────────────────────────────────┐
│  APACHE + PHP  (the server)                                  │
│                                                              │
│   api/*.php  ── receives the request                         │
│      │                                                       │
│      ├─ includes/auth.php     "is this person allowed?"      │
│      ├─ includes/helpers.php  small shared jobs              │
│      └─ includes/db.php       the database connection        │
└───────────────────────────┬──────────────────────────────────┘
                            │  SQL over port 3306
                            ▼
┌──────────────────────────────────────────────────────────────┐
│  MariaDB — database "stocksync_db"                           │
│  12 tables: users, products, restock_orders,                 │
│             stock_audits, stock_movements, …                 │
└──────────────────────────────────────────────────────────────┘
```

### A concrete example: a staff member receives a delivery

Let's follow one button press all the way down and back.

**Step 1 — Floor Staff press the button** on `staff side/receive.php`:

```html
<button onclick="receiveDelivery(3, this)">Receive Into Stock</button>
```

**Step 2 — JavaScript gathers what actually arrived**:

```js
await apiPost('restock', {
    action: 'receive',
    id: 3,
    received: [{ item_id: 7, quantity: 40 }]
});
```

**Step 3 — The helper sends the request** (`assets/js/api.js`). It builds a `fetch()` call to `../api/restock.php`, attaching your session cookie so the server knows who you are.

**Step 4 — PHP receives it** (`api/restock.php`):

```php
require_once '_init.php';   // loads db, auth, helpers
api_require_login();        // stops here if not signed in
$userId = $_SESSION['user_id'];   // who you are, from the server's memory
```

**Step 5 — PHP checks the rules.** Does the order exist? Has it already been received? Was it cancelled? Is the quantity more than was ordered?

**Step 6 — PHP writes to MySQL, inside a transaction**:

```sql
UPDATE restock_order_items SET quantity_received = 40 WHERE id = 7;
UPDATE products SET stock = stock + 40 WHERE id = 2;
INSERT INTO stock_movements (product_id, type, source, quantity, note, user_id)
       VALUES (2, 'in', 'restock', 40, 'Received on RO001', 5);
UPDATE restock_orders SET status = 'Received', received_by = 5 WHERE id = 3;
```

**Step 7 — PHP answers in JSON**:

```json
{ "success": true, "message": "Stock from RO001 has been received.", "data": null }
```

**Step 8 — JavaScript updates the page** — the delivery disappears from the waiting list and a confirmation appears. **The page never reloads.**

That exact pattern — *click → JS → API → PHP → MySQL → JSON → JS updates the page* — is used by every interactive feature in the project.

### Two ways pages get their data

The project uses both, on purpose:

| Method | When it's used | Example |
|---|---|---|
| **Server-side rendering** — PHP builds the HTML before sending it | For content that must be there immediately, and for permission checks | `productdetail.php` loads the product in PHP so the page has real content instantly |
| **Client-side fetching** — the page loads empty, then JavaScript fills it | For lists that change, get searched, or get filtered | `browseproduct.php` loads the catalogue via the API so searching doesn't reload the page |

---

## 6. Key concepts in plain English

### Server vs client

- **Client** = your browser. Anyone can open developer tools and change what's there. **Never trust it.**
- **Server** = PHP and MySQL. The user can't touch this. **All real checks happen here.**

This is why hiding a Delete button in the interface is *not* security. The API checks permissions again on every request.

### Sessions — how the site remembers you

HTTP has no memory. Every request is a stranger knocking at the door. Sessions solve this:

```
1. You log in with the right password
2. The server creates a locked box on the server and writes "user_id = 23" inside
3. The server gives your browser a ticket number (a cookie called PHPSESSID)
4. Every later request, your browser shows the ticket
5. The server looks in the matching box and knows who you are
```

Your identity is stored **on the server**, not in your browser. The browser only holds a meaningless ticket number. That's why you can't edit a cookie to become an admin.

The cookie is set `httponly` (JavaScript can't read it) and `samesite=Lax` (it isn't sent from other websites).

In code (`includes/auth.php`):

```php
login_user($user);   // puts the user id in the session box
current_user();      // reads it back and fetches the person's details
logout_user();       // empties and destroys the box
```

### Password hashing — why passwords aren't stored

The database never contains your actual password. It stores a **hash**: a scrambled version that cannot be unscrambled.

```
"mypassword123"  ──password_hash()──►  "$2y$10$N9qo8uLOickgx2ZMRZo..."
```

When you log in, PHP hashes what you typed and compares the two scrambles. If someone stole the whole database, they still wouldn't have anyone's password.

```php
$hash = password_hash($password, PASSWORD_DEFAULT);   // when registering
password_verify($typed, $hash);                       // when logging in
```

### SQL injection and prepared statements

The single most important security idea here.

**The dangerous way** — gluing user input into a query:

```php
$sql = "SELECT * FROM users WHERE email = '$email'";   // NEVER do this
```

If someone types `' OR '1'='1` as their email, the query becomes `WHERE email = '' OR '1'='1'` — which matches every user. They're in.

**The safe way** — a prepared statement:

```php
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
```

The `?` is a placeholder. You send the query and the data **separately**, so the database always treats the input as a plain value, never as commands. Whatever the user types, it can only ever be a value.

This project uses prepared statements for **every** query that touches user input.

### XSS and escaping

If a product were named `<script>alert('hi')</script>` and you printed it straight onto a page, the browser would *run* it. That's **cross-site scripting**.

The fix is escaping — turning `<` into `&lt;` so it displays as text instead of running:

```php
<?php echo e($product['name']); ?>        // PHP side ("e" is short for escape)
```
```js
${escapeHtml(product.name)}               // JavaScript side
```

### What an "API" is here

An API is just a PHP file that returns **data instead of a web page**. Open `api/products.php?action=list` in your browser and you'll see raw text like:

```json
{"success":true,"message":"","data":[{"id":1,"code":"P001","name":"Wireless Mouse",...}]}
```

That's JSON — a plain-text way of writing structured data that both PHP and JavaScript understand.

**Every endpoint in this project answers in the same shape**, which is why one small helper can talk to all of them:

```json
{ "success": true,  "message": "...", "data": ... }
{ "success": false, "message": "why it failed" }
```

### Foreign keys — how tables stay honest

A foreign key is a rule the database enforces: *"this column must point at a real row in that other table."*

```sql
CONSTRAINT fk_audit_item_product FOREIGN KEY (product_id)
    REFERENCES products(id) ON DELETE CASCADE
```

That says: an audit line must point at a real product, **and** if the product is deleted, delete its audit lines too (`CASCADE`). This is why deleting a product can't leave orphaned audit rows behind — the database itself refuses to allow it.

The other setting used here is `ON DELETE SET NULL`: when a user is deleted, their orders survive but the `user_id` becomes empty, so sales history isn't lost.

### Transactions — all or nothing

Receiving a delivery does several things at once:

1. Record how many units of each line arrived
2. Increase the stock of each product
3. Write a stock movement for each one
4. Mark the order Received, stamped with who and when

If step 2 failed halfway, you would have stock that no record explains. A **transaction** wraps them so either *all* succeed or *none* do:

```php
$conn->begin_transaction();
try {
    // ... all five steps ...
    $conn->commit();      // make it permanent
} catch (Exception $e) {
    $conn->rollback();    // undo everything, as if it never happened
}
```

### Why `includes/` matters

Before this pattern, the sidebar was copy-pasted into every page. Changing one link meant editing 29 files, and pages drifted apart — some had 8 links, some 10, three had none at all.

Now there is one file:

```php
<?php $activePage = 'product'; include '../includes/admin-sidebar.php'; ?>
```

`include` literally pastes that file's output in at that spot, while the page runs. One file, one sidebar, every page identical.

---

## 7. The database

**Database name:** `stocksync_db` · **Host:** `127.0.0.1:3306` · **User:** `root` (XAMPP default, no password)

Browse it any time at `http://localhost/phpmyadmin`.

### The 12 tables

| Table | Holds | Key relationships |
|---|---|---|
| `users` | Accounts, hashed passwords, **role**, profile photos | — |
| `products` | Name, description, price, cost price, stock, reorder level, warehouse, **image path** | — |
| `categories` | Product groupings | products reference by name |
| `suppliers` | Supplier contacts and addresses | products reference by name |
| `restock_orders` | Orders raised **to a supplier** to replenish stock | → `suppliers`, → `users` (raised by / received by) |
| `restock_order_items` | The lines: how many ordered, how many actually arrived | → `restock_orders` (CASCADE), → `products` |
| `stock_audits` | One physical stock-take | → `users` (who performed it) |
| `stock_audit_items` | Per product: system count, physical count, discrepancy | → `stock_audits` (CASCADE), → `products` |
| `stock_movements` | Every stock change in or out, with its source | → `products` (CASCADE) |
| `notifications` | Alerts; `user_id NULL` means everyone sees it | → `users` (CASCADE) |
| `settings` | Key/value store; `user_id NULL` means a global setting | → `users` (CASCADE) |
| `activity_log` | Audit trail of who did what | → `users` (SET NULL) |

### How they fit together

```
                    suppliers
                        │
                        ▼
users ──raises──► restock_orders ──► restock_order_items ──┐
  │                                                        │
  │                                                        ▼
  ├──performs──► stock_audits ──► stock_audit_items ───► products
  │                                                        ▲
  ├──► notifications                                       │
  ├──► settings                        stock_movements ────┘
  └──► activity_log                    (every in/out, with a reason)
                                                            │
                                       categories ──────────┘
```

### The two ways stock changes

This is the heart of the system. Stock only ever moves for a recorded reason:

```
STOCK GOES UP                          STOCK GOES DOWN
─────────────                          ───────────────
Receive a restock order                Manual adjustment "out"
  (Floor Staff, receive.php)             (Manager, inventory.php)

Manual adjustment "in"                 Stock audit correction
  (Manager, inventory.php)               when the shelf holds LESS
                                         than the system believed
Stock audit correction
  when the shelf holds MORE
  than the system believed
```

Every one of those writes a row to `stock_movements` recording the type
(`in`/`out`), the source (`manual`/`restock`/`audit`), the quantity, a note and
who did it. That is why any stock figure can always be explained.

### The stock status rule

Stock status isn't stored — it's worked out from two numbers every time, so it can never be stale:

```php
if ($stock <= 0)               → "Out of Stock"  (red)
elseif ($stock <= $reorder)    → "Low Stock"     (amber)
else                           → "In Stock"      (green)
```

This lives in one function, `stock_status()` in `includes/helpers.php`, so the admin table, the user catalogue and the reports always agree.

---

## 8. The API reference

All endpoints live in `api/`. All require you to be signed in. Anything that changes data checks your role again on the server.

| Endpoint | Actions | Who can use it |
|---|---|---|
| `products.php` | `list`, `get`, `create`, `update`, `delete` | read: any user · write: **Manager** |
| `products.php` | `update_record` | **Floor Staff** — description, warehouse, reorder level only |
| `categories.php` | `list`, `create`, `update`, `delete` | read: any user · write: **Manager** |
| `suppliers.php` | `list`, `get`, `create`, `update`, `delete` | read: any user · write: **Manager** |
| `inventory.php` | `list`, `history` | any signed-in user |
| `inventory.php` | `adjust` | **Manager** |
| `restock.php` | `list`, `get` | any signed-in user |
| `restock.php` | `create`, `update_status`, `delete`, `suggest` | **Manager** |
| `restock.php` | `receive` | **Floor Staff** — this is their use case |
| `audits.php` | `list`, `get`, `start`, `save_counts`, `complete`, `cancel`, `delete` | **Manager only** |
| `users.php` | `list`, `create`, `update`, `delete` | **Admin only** |
| `settings.php` | `save_company`, `save_system` | **Admin only** |
| `settings.php` | `get`, `save_profile`, `change_password`, `reset`, `delete_account` | your own account |
| `notifications.php` | `list`, `unread_count`, `mark_read`, `mark_all_read`, `delete`, `clear` | your own + system-wide |
| `dashboard.php` | `stats`, `activity`, `chart` | **Manager** |
| `dashboard.php` | `my_stats` | any signed-in user |
| `reports.php` | `inventory`, `restock`, `product-movement`, `summary`, `export` | **Manager** |
| `reports.php` | `low-stock` | any user — staff need their alerts |
| `upload.php` | profile photo | any user |
| `upload.php` | product photo | **Manager** |

### Calling one from JavaScript

```js
// read
const products = await apiGet('products', { search: 'mouse' });

// write
await apiPost('restock', { action: 'receive', id: 3 });
```

If the call fails, it throws an `Error` carrying the server's message, so pages can show a real explanation rather than failing silently.

---

## 9. The Floor Staff journey

```
   Login at  staff side/userlogin.php
         │
         ▼
   Dashboard  ── products held · deliveries waiting · low stock · units in stock
         │
         ├──► Products  ── search the catalogue, see photos and stock
         │        │
         │        ▼
         │    Product Detail  ── VIEW PRODUCT DETAILS
         │        │              photo, description, stock, supplier,
         │        │              and the recent movement history
         │        │
         │        └──► UPDATE PRODUCT RECORD
         │             description · warehouse · reorder level
         │             (price is the Manager's job, not editable here)
         │
         ├──► Receive Product  ── RECEIVE PRODUCT
         │        every restock order still waiting to arrive is listed.
         │        Type in what actually turned up, press Receive,
         │        and the stock goes UP immediately.
         │
         └──► Low Stock Alerts  ── RECEIVE LOW STOCK ALERT
                  everything at or below its reorder level
```

**What happens when staff receive a delivery** — all inside one transaction:

1. Each line records how many actually arrived
2. Each product's stock **increases** by that amount
3. A `stock_movement` is written with source `restock` and the order code
4. The restock order becomes **Received**, stamped with who received it and when
5. Anything still below its threshold raises a fresh low-stock alert

A delivery cannot be received twice, and a cancelled order cannot be received at all.

---

## 10. The Store Manager journey

```
   Login at  admin side/admin-login.php
         │
         ▼
   Dashboard  ── Total Products · Inventory Value · Low Stock · Suppliers
         │        (the four figures the proposal's mock-up shows)
         │
         ├──► Products     full CRUD + photo upload + reorder level
         ├──► Categories   full CRUD (blocked if products still use it)
         ├──► Suppliers    full CRUD — MANAGE SUPPLIERS
         ├──► Stock Levels  manual in/out adjustments with a reason
         │
         ├──► Stock Audit   ── PERFORM STOCK AUDIT
         │        │
         │        ▼
         │    Start audit → the system snapshots every product's count
         │        │
         │        ▼
         │    Count sheet → type the physical count for each item;
         │        │         the discrepancy is worked out as you type
         │        │
         │        ▼
         │    Complete → stock is corrected to the physical count,
         │               every correction is logged, report is saved
         │
         ├──► Restock Orders ── PROCESS RESTOCK ORDER
         │        │
         │        ▼
         │    Raise an order to a supplier. "Fill from low-stock
         │    suggestions" adds everything below its reorder level
         │    with a sensible quantity already worked out.
         │        │
         │        ▼
         │    Floor Staff receive it later → stock goes up
         │
         └──► Reports      ── GENERATE REPORTS
                  inventory valuation · low stock · restock orders
                  each one exportable as CSV
```

### The stock audit, step by step

The proposal spells this use case out in detail. Here is how the code follows it:

| Proposal step | What the system does |
|---|---|
| 1. Manager initiates Stock Audit | `audits.php?action=start` |
| 2–4. System verifies credentials | `require_manager()` on the page and the API |
| 5. System displays a digital list of all products | The audit snapshots every product with its system count |
| 6. Manager enters the physical count | The count sheet on `audit.php` |
| 7. System compares physical to database count | `discrepancy = physical − system` |
| 8. System calculates discrepancies | Shown live, coloured green/red as you type |
| 9. Manager reviews and saves the audit log | "Save Progress" — you can leave and come back |
| 10. System updates the inventory state | "Complete" corrects the stock and logs every change |
| 11. System terminates the audit session | The audit becomes **Completed** and read-only |

Only one audit can be open at a time, so counts can never get mixed up. A completed audit is a permanent record and cannot be deleted.

---

## 11. Authentication and permissions

### Three roles

| Role | Can do |
|---|---|
| `staff` | View product details, update the operational part of a product record, receive deliveries, see low-stock alerts, manage their own profile |
| `manager` | Everything staff can, plus full CRUD on products / categories / suppliers, stock adjustments, stock audits, restock orders and reports |
| `admin` | Everything a manager can, plus user accounts and company settings |

The roles nest — an admin passes every manager check, and a manager passes every staff check. That is handled in `includes/auth.php`:

```php
is_admin()    // role === 'admin'
is_manager()  // role === 'manager' OR 'admin'
is_staff()    // role === 'staff' OR 'manager' OR 'admin'
```

### Three layers of protection

**Layer 1 — the page.** Every protected page starts with a guard. If you fail it, you're redirected before a single byte of the page is sent:

```php
require_admin();                    // user accounts, company settings
require_manager();                  // all the management screens
require_login('userlogin.php');     // staff portal pages
```

**Layer 2 — the API.** Every endpoint checks again, because JavaScript can be bypassed entirely:

```php
api_require_admin();     // admin only
api_require_manager();   // manager or admin
api_require_login();     // any signed-in user
```

Each returns `403 Forbidden` as JSON if the check fails. Hiding a button is never the protection — the server refuses the request regardless.

**Layer 3 — the query.** Where data belongs to one person — notifications, personal settings — the user id comes from the session and is built into the SQL, so there is no way to ask for someone else's data.

### Email restrictions on registration

Registration only accepts addresses from recognised mailbox providers. Made-up domains like `test@123.com` or `123@123.com` are rejected.

The list lives in `allowed_email_domains()` in `includes/helpers.php` and covers Gmail, Outlook/Hotmail/Live, Yahoo, iCloud, Proton, AOL, Zoho, GMX, Mail.com, Yandex, Tutanota and Fastmail.

The rule is enforced in **four** places, so there's no way around it:

- the user registration form
- the admin registration form
- the admin "Add / Edit User" screen
- a user changing their own email in Settings

**To allow another provider**, add it to that one array:

```php
function allowed_email_domains() {
    return [
        'gmail.com', 'outlook.com', /* … */,
        'yourcompany.com',        // ← add here
    ];
}
```

---

## 12. Product images

### The full path an image takes

```
1. Admin picks a file in the Add/Edit Product modal
        │  (a preview appears immediately, using the browser's FileReader)
        ▼
2. The product is saved first, so it has an id
        ▼
3. The file is POSTed to api/upload.php with kind=product
        ▼
4. PHP checks: is the caller an admin? is it really a JPG/PNG/GIF/WEBP? is it under 3MB?
        │  (the file's real content is checked, not just its name)
        ▼
5. Saved to uploads/products/ under a new, safe name:
        product_10_1786435239.png
        ▼
6. The path is written to the products.image column
        ▼
7. Every page that shows products reads that column and builds an <img>
```

### Why the filename is changed

Original filenames are never trusted. A file called `../../evil.php` could otherwise escape the uploads folder. The name is rebuilt from the product id and a timestamp, and the extension comes from the file's verified type — not from whatever the user called it.

### Missing images never break

Products without a photo show a neutral icon tile, not a broken image box. There are two safety nets:

```js
// if the file is somehow gone, swap the <img> for an icon
onerror="this.outerHTML='<i class=\'fas fa-box-open\'></i>'"
```

and PHP checks the file actually exists before writing an `<img>` tag at all.

### Housekeeping

- Uploading a **replacement** deletes the old file
- Deleting a **product** deletes its image file
- So the uploads folder never fills with orphans

---

## 13. Running it yourself

### Starting up

```bash
sudo /opt/lampp/lampp start          # starts Apache + MariaDB together
sudo /opt/lampp/lampp startapache    # or just one of them
sudo /opt/lampp/lampp startmysql
```

Check they're running:

```bash
ss -lntp | grep -E ':80|:3306'       # you should see both ports listening
```

### The URLs

| What | URL |
|---|---|
| Management portal (Admin + Store Manager) | `http://localhost/stocksync/admin side/admin-login.php` |
| Staff portal (Floor Staff) | `http://localhost/stocksync/staff side/userlogin.php` |
| phpMyAdmin | `http://localhost/phpmyadmin` |

### The default accounts

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@stocksync.com` | `admin123` |
| Store Manager | `manager@stocksync.com` | `manager123` |

Change these passwords before anyone else uses the system.

**To promote somebody to Store Manager**, open Users in the management portal (admin only) and change their role, or run:

```sql
UPDATE users SET role = 'manager' WHERE email = 'someone@gmail.com';
```

### Setting up on a fresh machine

```bash
# 1. link the project into htdocs
sudo ln -s "/path/to/Prototype 2 project" /opt/lampp/htdocs/stocksync

# 2. let Apache walk into your home folder
chmod o+x /home/YOURNAME

# 3. create the database
/opt/lampp/bin/mysql -u root -e "CREATE DATABASE stocksync_db"

# 4. build the tables and add starter data
cd "/path/to/Prototype 2 project/database"
/opt/lampp/bin/mysql -u root stocksync_db < schema.sql
/opt/lampp/bin/mysql -u root stocksync_db < schema-cart.sql
/opt/lampp/bin/mysql -u root stocksync_db < schema-ims.sql
/opt/lampp/bin/mysql -u root stocksync_db < seed.sql

# 5. create the default admin account
/opt/lampp/bin/php migrate-users.php

# 6. make the upload folders writable
chmod 777 ../uploads/products ../uploads/profiles
```

---

## 14. Common tasks

### Change the database password

One file only — `includes/db.php`:

```php
define('DB_PASS', 'your-new-password');
```

### Add a page to the navigation

Open `includes/staff-sidebar.php` (or `admin-sidebar.php`) and add a line to the array:

```php
['key' => 'reports', 'href' => 'reports.php', 'icon' => 'ti-file', 'label' => 'Reports'],
```

Every page picks it up at once.

### Add a new API endpoint

Create `api/something.php`:

```php
<?php
require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {
    case 'list':
        api_require_login();
        // …query the database…
        json_ok($rows);
        break;

    default:
        json_error('Unknown action.');
}
```

### Change the low-stock threshold

It's per product — the `reorder_level` column. A Store Manager edits it in the Add/Edit Product modal; Floor Staff can also adjust it from Update Product Record.

Anything with `stock <= reorder_level` counts as low stock and raises an alert automatically.

### Make a link visible only to admins

In `includes/admin-sidebar.php`, add `'admin_only' => true` to the link's array entry. Store Managers will not see it.

### Back up everything

```bash
/opt/lampp/bin/mysqldump -u root stocksync_db > backup.sql
tar -czf uploads-backup.tar.gz uploads/
```

### Restore a backup

```bash
/opt/lampp/bin/mysql -u root stocksync_db < backup.sql
```

---

## 15. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| **403 Forbidden** on every page | Apache can't get through your home folder | `chmod o+x /home/YOURNAME` |
| **404 Not Found** | The symlink is missing | Recreate the `ln -s` into `htdocs` |
| **"Database connection failed"** | MariaDB isn't running | `sudo /opt/lampp/lampp startmysql` |
| **Blank white page** | A PHP fatal error | Check `/opt/lampp/logs/error_log` |
| **Login always fails** | Password was inserted without hashing | Re-create the user through the register form |
| **Redirected to login in a loop** | The session cookie isn't sticking | Check the browser allows cookies for `localhost` |
| **Uploads fail** | The uploads folder isn't writable | `chmod 777 uploads/products uploads/profiles` |
| **Images don't appear** | The file was deleted but the DB row remains | Re-upload it; the fallback icon shows meanwhile |
| **Changes don't show** | The browser cached the CSS or JS | Hard refresh with `Ctrl+Shift+R` |

### Useful commands

```bash
# watch errors as they happen
tail -f /opt/lampp/logs/error_log

# check a file for syntax errors before loading it
/opt/lampp/bin/php -l "admin side/product.php"

# open a database prompt
/opt/lampp/bin/mysql -u root stocksync_db

# confirm both services are up
ss -lntp | grep -E ':80|:3306'
```

### Reading an error message

PHP errors name the file and the line:

```
PHP Fatal error: Uncaught mysqli_sql_exception: Unknown column 'quantity'
in /home/…/api/products.php:43
```

That says: line 43 of `api/products.php` asked for a column called `quantity` that doesn't exist in the table. Check the real column names in phpMyAdmin — in this project the products table uses `stock`, not `quantity`.

---

## A short glossary

| Term | Plain meaning |
|---|---|
| **Apache** | The program that answers web requests |
| **API** | A URL that returns data instead of a web page |
| **CASCADE** | "When the parent row is deleted, delete the children too" |
| **CDN** | Someone else's server hosting a shared file, e.g. icon fonts |
| **Cookie** | A small note the browser stores and sends back on each request |
| **CRUD** | Create, Read, Update, Delete — the four basic data operations |
| **Discrepancy** | The gap between what the shelf holds and what the system believed |
| **Goods in** | Stock arriving from a supplier and being added to the system |
| **Reorder level** | The threshold that triggers a low-stock alert |
| **Restock order** | An order raised **to a supplier** to replenish stock |
| **Stock audit** | A physical count, compared against the system's figures |
| **Endpoint** | One specific API URL |
| **Foreign key** | A rule that a column must point at a real row in another table |
| **Hash** | A one-way scramble; used so passwords are never stored readably |
| **htdocs** | The only folder Apache will serve files from |
| **JSON** | A plain-text way to write structured data |
| **MariaDB** | The database engine; a drop-in replacement for MySQL |
| **Prepared statement** | A query with `?` placeholders — the defence against SQL injection |
| **Session** | The server's memory of who you are between requests |
| **SQL** | The language used to ask the database questions |
| **Symlink** | A shortcut that makes a folder appear in two places at once |
| **Transaction** | A group of database changes that all succeed or all get undone |
| **XSS** | An attack where user input gets executed as code; prevented by escaping |

---

*StockSync — Inventory Management System*
*HTML · CSS · JavaScript · PHP 8.2 · MariaDB 10.4 · Apache 2.4 · XAMPP*
