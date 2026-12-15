# NeoCraft Market — Full-Stack Web Application

**NeoCraft Market** is a modern online marketplace for custom gadgets, handmade crafts, indie streetwear brands, and digital assets. Built for the Web Programming course (Midterm Frontend & End-term Full-Stack Project).

---

##  Project Team & Individual Contributions
- **Margulan**: User Authentication (`login`, `register`, `logout`), Web Security (Bcrypt password hashing, XSS protection, Session & Role checks), User Profile Management (`profile.php`), and Unified UI/UX Design (`style.css`, Dark/Light Theme).
- **Ramazan**: Product Catalog (`catalog.php`), Asynchronous Live Search, Filtering & Sorting via Fetch API (`api/ajax_search_filter.php`), Product Details (`details.php`), and Customer Reviews & Ratings (`actions/add_review_action.php`).
- **Almas**: Asynchronous Shopping Cart (`api/ajax_cart.php`), Transactional Order Checkout (`checkout.php`, `actions/create_order_action.php`), Order Confirmation (`confirmation.php`), Admin Panel CRUD & Live Order Status Management (`admin.php`, `api/ajax_order_status.php`), and Advanced SQL Analytics.

---

##  Technology Stack
- **Frontend**: Semantic HTML5, CSS3 (Bento Grid, Soft Glassmorphism, CSS Grid, Flexbox, Media Queries for Desktop/Tablet/Mobile), Vanilla JavaScript (`addEventListener`, DOM Manipulation, Fetch API).
- **Backend**: Procedural PHP 8.x with PDO (`PDO::ATTR_EMULATE_PREPARES => false`).
- **Database**: MySQL / MariaDB (10 related InnoDB tables, Primary/Foreign Keys, `ON DELETE CASCADE` / `RESTRICT`, `CHECK` constraints, Indexes, 12 Advanced SQL Queries, ACID Transactions).

---

##  Project Structure
```text
Online_marketplace_project/
├── midterm/                  # Stage 1: Frontend Prototype (HTML, CSS, Vanilla JS)
│   ├── index.html, login.html, register.html, catalog.html, details.html
│   ├── checkout.html, confirmation.html, profile.html, admin.html, about.html
│   ├── css/style.css
│   ├── js/ (main.js, data.js, validation.js, auth.js, catalog.js, shop.js, admin.js)
│   └── images/
│
└── endterm/                  # Stage 2: Full-Stack Web Application (PHP + MySQL + AJAX)
    ├── index.php, login.php, register.php, catalog.php, details.php
    ├── checkout.php, confirmation.php, profile.php, admin.php, about.php
    ├── config/db_connect.php
    ├── includes/ (header.php, footer.php, session_auth.php, validators.php, order_functions.php)
    ├── actions/ (login, register, logout, profile, product CRUD, transactional order, review)
    ├── api/ (ajax_search_filter.php, ajax_cart.php, ajax_order_status.php)
    ├── css/style.css
    ├── js/endterm_app.js
    ├── images/
    ├── schema.sql, advanced_queries.sql
    └── README.md
```

## Setup & Installation Instructions
Open XAMPP Control Panel and start Apache and MySQL.
Copy the Online_marketplace_project folder into your XAMPP htdocs directory:
C:\xampp\htdocs\Online_marketplace_project\ (or D:\xampp\htdocs\Online_marketplace_project\).
Open phpMyAdmin (http://localhost/phpmyadmin):
Go to the SQL or Import tab and run endterm/schema.sql (this creates the neocraft_market database, all 10 tables, and populates realistic English test data).
Check database connection settings in endterm/config/db_connect.php (default: host localhost, user root, password "").
Open the project in your browser:
End-term (Full-Stack PHP + MySQL): http://localhost/Online_marketplace_project/endterm/index.php
Midterm (Static Frontend): http://localhost/Online_marketplace_project/midterm/index.html

## Test Accounts (for Examiner Evaluation)
Role	Email	Password	Access Permissions
Administrator	admin@neocraft.kz	admin123	Full access: Admin Panel, Product CRUD, Live Order Status, SQL Reports
Buyer (Customer)	student@email.com	123456	Browse catalog, AJAX cart, place orders, write reviews, edit profile
Seller	alex@neocraft.kz	123456	Seller account linked to marketplace products

## Formal Test Cases (Section 8: Testing & Error Handling)
ID	Feature / Module	Case Type	Input / Action	Expected Result	Status
TC-01	User Registration	Valid Input	Name: Marat Aslanov, Email: marat@email.com, Pass: 123456, Terms: Checked	User inserted into users with 60-char bcrypt hash; session started; redirected to index.php	✅ PASS
TC-02	User Registration	Duplicate Email	Email: student@email.com (already exists in DB)	Server validation rejects registration and displays: "An account with this email already exists"	✅ PASS
TC-03	User Registration	Boundary / Invalid	Empty First Name, Password: 123 (< 6 chars), Terms unchecked	Form rejected; field-level error messages shown for each invalid input	✅ PASS
TC-04	User Login	Invalid Password	Email: student@email.com, Password: wrongpassword	password_verify() returns false; error message: "Invalid email or password"	✅ PASS
TC-05	Catalog Search & Filter	Dynamic AJAX	Keyword: Keyboard, Category: Gadgets, Sort: Price: Low to High	api/ajax_search_filter.php returns JSON; product grid updates dynamically without page reload	✅ PASS
TC-06	AJAX Shopping Cart	Boundary Case (Stock)	Attempt to add/update quantity to 50 when product stock is 10	api/ajax_cart.php checks stock and returns HTTP 400 JSON error: "Only 10 items left in stock"	✅ PASS
TC-07	Checkout Transaction	Valid ACID Transaction	Valid shipping address, Delivery: Courier, Payment: Card (16 digits)	Transaction commits: inserts address, order, order_items, payment, decrements products.stock, clears cart	✅ PASS
TC-08	Checkout Validation	Missing / Invalid Data	Empty street address, Card number: 12345 (invalid length)	Server validation halts checkout before transaction begins; displays field error messages	✅ PASS
TC-09	Role-Based Access (RBAC)	Unauthorized Access	Logged in as Buyer (student@email.com) and navigating to /admin.php	requireAdmin() blocks access on the server and returns HTTP 403 Forbidden	✅ PASS
TC-10	Web Security (XSS / SQLi)	Malicious Input	Review text: <script>alert(1)</script>, Search: ' OR 1=1 --	PDO Prepared Statements neutralize SQLi; e() (htmlspecialchars) renders script tag safely as plain text	✅ PASS
TC-11	Admin CRUD (Delete)	Foreign Key Integrity	Admin attempts to delete a product that already exists in order_items	ON DELETE RESTRICT prevents data corruption; catches PDOException and displays friendly error toast	✅ PASS
TC-12	Admin Order Status	Edge Case / Rollback	Admin changes order status to cancelled via Live AJAX dropdown	changeOrderStatus() transaction updates order status to cancelled and restores item quantities to products.stock	✅ PASS