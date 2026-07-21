Here is a comprehensive `README.md` file created from analyzing the provided codebase. It follows a standard technical documentation format, explaining the project structure, setup, features, and technical details.

---

# Royal Hotel Management System
**Version:** 2.0
**Created:** 2026-06-16
**Developer:** Royal Web Service (RWS)

A comprehensive, self-hosted Hotel Management System built with PHP, MySQL, and Bootstrap. It manages rooms, bookings, guests, billing (with GST), food & restaurant orders, staff, payroll, and includes a powerful self-hosted payment gateway.

---

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [System Requirements](#system-requirements)
- [Installation & Setup](#installation--setup)
- [Database Configuration](#database-configuration)
- [File Structure](#file-structure)
- [Core Modules](#core-modules)
- [Security & Authentication](#security--authentication)
- [GST & Billing System](#gst--billing-system)
- [Self-Hosted Payment Gateway](#self-hosted-payment-gateway)
- [Screenshots (Conceptual)](#screenshots-conceptual)
- [Troubleshooting & Common Issues](#troubleshooting--common-issues)

## Overview
This system is a complete hotel management solution. It provides a unified dashboard to manage daily hotel operations, from room occupancy and guest check-ins/check-outs to generating tax-compliant bills and managing staff payroll.

## Features

### Core Management
- **Room Management:** Add, update, and change status (Available, Occupied, Maintenance) of rooms.
- **Bookings:** Create new bookings with guest details, check-in/out, and auto-calculate total amounts based on room price and nights.
- **Guest Management:** Maintain a database of guests, including ID proof and contact details.
- **Billing:** Generate GST-compliant invoices (with CGST/SGST breakdown), track payments (paid, partial, unpaid), and print bills.

### Food & Restaurant
- **Menu Management:** Categorize food items, set prices (selling and cost prices), and track availability.
- **Order Management:** Place food orders (dine-in, room service, takeaway) and update their status.
- **Revenue Tracking:** Revenue from food orders is tracked separately in reports.

### Staff & Payroll
- **Staff Management:** Manage employee profiles, departments, and designations.
- **Attendance:** Mark staff attendance with check-in/out times and calculate overtime hours.
- **Salary & Payroll:** Auto-calculate salary breakdowns (per minute, hour, day, etc.), process monthly salaries with allowances/deductions, and mark payments.

### Financial & Reporting
- **GST Reports:** View a summary of GST collected (CGST, SGST) and net GST payable based on sales and expenses.
- **Profit & Loss:** View a monthly statement of income (room revenue + food revenue) vs expenses (operating costs + salaries).
- **Self-Hosted Payment Gateway:** A fully integrated, third-party-free payment system. It can generate payment orders and QR codes for UPI payments.

### Payment Gateway
- **Self-Hosted & Secure:** No third-party APIs (Razorpay/Stripe) are used. All transactions are internal.
- **QR Code Payments:** Generate dynamic UPI QR codes for walk-in guests.
- **Manual Payment Entry:** Record offline payments.
- **Transaction Management:** View a complete history of all transactions (success, pending, failed, refunded).
- **API Key Management:** As an admin, you can generate and revoke API keys for external access.

## System Requirements

- **PHP:** 7.4 or higher (8.x recommended)
- **Database:** MySQL 5.7 / MariaDB 10.4 or higher
- **Web Server:** Apache / Nginx
- **PHP Extensions:** `mysqli`, `pdo_mysql`, `openssl`, `fileinfo`, `json`, `session`
- **Composer:** (Optional) Not required as the project uses no external PHP libraries.

## Installation & Setup

1.  **Clone/Download the Project:**
    Download all the files to your web server's document root (e.g., `/var/www/html/` or `public_html/`).

2.  **Configure the Database:**
    - Create a new MySQL database and user.
    - Import the `ktqagbbg_hater.sql` file into your new database. This will create all necessary tables and seed some initial data (admin user, rooms, food categories, etc.).

3.  **Update Configuration:**
    Open the `config.php` file and update the database credentials with your own.
    ```php
    // config.php
    define('DB_HOST', 'localhost');
    define('DB_USER', 'your_database_username');
    define('DB_PASS', 'your_database_password');
    define('DB_NAME', 'your_database_name');
    ```

4.  **File Permissions:**
    - Ensure the `uploads/` directory (and its subfolders like `uploads/logo/`, `uploads/food/`) is writable by your web server. This is where the system will store uploaded images.
    - Create the `logs/` directory in the root of the project and make it writable (for SMS and error logging).

5.  **Base URL:**
    Update the `BASE_URL` constant in `config.php` to point to your installation's root URL.
    ```php
    define('BASE_URL', 'http://your-domain.com/');
    ```

6.  **Default Admin Login:**
    The system comes with a pre-seeded administrator account.

    - **Username:** `admin`
    - **Password:** `admin123`

## Database Configuration

The database includes the following key tables:

- `users`: System users.
- `rooms`: Room inventory and details.
- `guests`: Guest profiles.
- `bookings`: Booking records.
- `bills` & `bill_items`: Invoices and their line items.
- `food_categories` & `food_items`: Restaurant menu.
- `food_orders` & `food_order_items`: Food orders.
- `staff`: Staff records.
- `staff_attendance`: Daily attendance.
- `salary_payments`: Payroll records.
- `payment_orders`, `payment_logs`, `api_keys`: Self-hosted payment gateway tables.
- `hotels`: Hotel information (name, address, GST, logo).

## File Structure

```
/
├── billing.php
├── bookings.php
├── config.php
├── dashboard.php
├── food-management.php
├── gst-reports.php
├── guests.php
├── ktqagbbg_hater.sql
├── login.php
├── logout.php
├── notifications.php
├── payments.php
├── print-bill.php
├── profile.php
├── profit-loss.php
├── register.php
├── rooms.php
├── salary.php
├── settings.php
├── staff.php
├── PAYMENT_GATEWAY_README.md
├── payment_schema.sql
├── .htaccess (if any)
├── logs/
│   └── sms.log
└── uploads/
    ├── food/
    ├── logo/
    └── ...
```

## Core Modules

### Dashboard
The main landing page after login. It provides quick statistics on room occupancy, today's bookings, revenue, staff count, and pending salaries. It also includes a chart for revenue trends and quick action buttons for common tasks.

### Room & Booking Management
- Create new rooms and manage their status.
- Create bookings for guests, automatically marking rooms as 'occupied'.
- Check-in and check-out guests, which generates a bill and frees up the room.

### Guest Management
- Store and manage guest profiles, including contact details and ID proof.
- Track a guest's booking history and last visit.

### Billing & Invoices
- Bills are generated based on a booking. The system automatically calculates the room charge.
- You can manually add extra items (like food, services) to a bill before generation.
- Bills include a complete GST breakdown (CGST & SGST) as per Indian tax laws.

### Food Management
- Categorize food items (Breakfast, Lunch, etc.).
- Add items with selling price, cost price, and an image.
- Place orders against a guest/room or as a walk-in.
- Track and update the order's status (Placed, Preparing, Ready, Delivered).

### Staff & Payroll
- Staff profiles are linked to attendance and salary.
- The salary module automatically calculates financial breakdowns (per minute/hour/day) for accurate payroll processing.
- It supports allowances (HRA, DA, TA), deductions, and overtime calculations.

## Security & Authentication

- **Login System:** Uses password hashing (`password_hash()`/`password_verify()`) for secure authentication.
- **Session Management:** Persistent sessions with `session_start()`.
- **Access Control:** The system checks for user roles (`admin`, `manager`, `receptionist`, `staff`).
- **Input Sanitization:** User inputs are sanitized using a custom `sanitize()` function to prevent XSS attacks.
- **SQL Injection:** The system uses **PDO prepared statements** throughout the codebase to prevent SQL injection.
- **API Key Security:** API keys and secrets are hashed (SHA-256 + bcrypt) before being stored in the database.

## GST & Billing System

- The system is pre-configured for Indian GST with a default rate of 18% (9% CGST + 9% SGST).
- These rates are defined as constants in `config.php`:
  ```php
  define('GST_RATE', 18.00);
  define('CGST_RATE', 9.00);
  define('SGST_RATE', 9.00);
  ```
- Bills display a clear breakdown of the subtotal, discount, CGST, SGST, and grand total.
- The system can generate a formal tax invoice with the hotel's GSTIN.

## Self-Hosted Payment Gateway

This is a unique feature of this system, designed for hotel owners who want full control over their payment process without relying on third-party providers like Razorpay.

### Key Concepts
- **No Third-Party APIs:** All transactions are recorded internally. You are the primary authority.
- **Transaction Verification:** Security is ensured via a SHA-256 token-based system, verifying that internal transactions haven't been tampered with.
- **Payment Orders:** An admin creates a payment order (which can be linked to a specific bill or be an ad-hoc payment). A unique `order_id` and `transaction_token` are generated.
- **QR Payments:** The system can generate a dynamic UPI QR code for the customer to scan. The admin later verifies the payment by entering the UTR number.
- **Manual Payments:** You can also record offline payments (cash, cheque, bank transfer) directly into the system.

### API Access (Optional)
- As the owner, you can generate API keys (with read/write/admin permissions) to integrate with mobile apps, POS systems, or other partner hotels.

## Troubleshooting & Common Issues

### 1. Error: `Connection failed`
- **Solution:** Double-check your database credentials (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`) in `config.php`. Ensure the MySQL service is running.

### 2. `404 Not Found` on sub-pages
- **Solution:** Ensure the `BASE_URL` in `config.php` is set correctly to the root directory of your installation.

### 3. Logo not uploading/appearing
- **Solution:** Check the permissions of the `uploads/logo/` directory. It must be writable by the web server. Also, verify the file size is under 5MB and the file type is allowed (JPG, PNG, GIF, WEBP).

### 4. Payment Gateway - QR Code not generating
- **Solution:** Ensure the UPI ID is correctly set in `Settings > Payment Settings`. The default is `royalhotel@upi`. If the QR code doesn't appear, ensure the `qrcode.min.js` library is loading from the CDN.

### 5. Login fails with "Invalid username or password"
- **Solution:** Use the default credentials: `admin` / `admin123`. If you have changed the password, use the "Forgot Password" link or manually reset it via phpMyAdmin by hashing a new password with `password_hash('new_password', PASSWORD_DEFAULT)`.

---

### Made with ❤️ by Royal Web Service (RWS)
