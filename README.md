readme_content = """# 🏨 Hotel Management System

A comprehensive, open-source web-based Hotel Management System built with **PHP**, **MySQL**, **JavaScript**, and **Bootstrap**. Designed to streamline hotel operations from room bookings to billing and reporting.

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue.svg)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-orange.svg)](https://mysql.com)

---

## 📋 Table of Contents

- [Features](#-features)
- [Demo](#-demo)
- [Tech Stack](#-tech-stack)
- [Installation](#-installation)
- [Database Setup](#-database-setup)
- [Configuration](#-configuration)
- [Usage](#-usage)
- [Screenshots](#-screenshots)
- [Project Structure](#-project-structure)
- [API Endpoints](#-api-endpoints)
- [Contributing](#-contributing)
- [License](#-license)
- [Contact](#-contact)

---

## ✨ Features

### 🛎️ Admin Panel
- **Dashboard** — Real-time overview of bookings, revenue, occupancy rates, and guest statistics
- **Room Management** — Add, edit, and categorize rooms with pricing, amenities, and availability status
- **Booking Management** — Approve, reject, modify, or cancel reservations with instant status updates
- **Check-in / Check-out** — Streamlined guest arrival and departure tracking with automated billing triggers
- **Guest Management** — Maintain guest profiles, booking history, and contact details
- **Billing & Invoicing** — Generate professional bills with UPI/QR code payment integration (configurable from database)
- **Payment Settings** — Dynamic UPI ID configuration via admin settings (no hardcoding required)
- **Staff Management** — Role-based user accounts (Admin, Receptionist, Manager)
- **Reports & Analytics** — Booking reports, revenue summaries, occupancy trends, and exportable data
- **Gallery & CMS** — Manage hotel photos, descriptions, and public-facing content

### 🌐 Guest Portal
- **Room Browsing** — Filter rooms by type, price, capacity, and availability with photo galleries
- **Online Booking** — Real-time reservation system with date picker and instant confirmation
- **User Registration / Login** — Secure guest accounts with booking history and profile management
- **Booking Status Tracking** — View current and past reservation statuses
- **Contact & Enquiry** — Reach hotel staff directly through integrated contact forms
- **Responsive Design** — Fully mobile-optimized interface for booking on any device

### 🔒 Security & Performance
- **Password Hashing** — Secure bcrypt encryption for all user credentials
- **Session Management** — Secure PHP sessions with timeout protection
- **SQL Injection Prevention** — Prepared statements and input sanitization throughout
- **XSS Protection** — Output encoding and Content Security Policy headers
- **Responsive UI** — Bootstrap 5 framework with custom hotel-themed styling

---

## 🎥 Demo

| Role | URL | Username | Password |
|------|-----|----------|----------|
| **Admin** | `/admin/` | `admin` | `admin123` |
| **Guest** | `/` | Sign up or use demo account | — |

> ⚠️ **Note:** Change default credentials immediately after first login for security.

---

## 🛠️ Tech Stack

| Layer | Technology | Version |
|-------|-----------|---------|
| **Backend** | PHP | 7.4+ |
| **Database** | MySQL / MariaDB | 5.7+ / 10.4+ |
| **Frontend** | HTML5, CSS3, JavaScript | — |
| **Framework** | Bootstrap | 5.x |
| **Icons** | Font Awesome | 6.x |
| **Charts** | Chart.js | 3.x |
| **Server** | Apache / Nginx | 2.4+ / 1.18+ |

---

## 🚀 Installation

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) / [WAMP](https://www.wampserver.com/) / [MAMP](https://www.mamp.info/) or any LAMP stack
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web browser (Chrome, Firefox, Edge, Safari)

### Step-by-Step Setup

```bash
# 1. Clone the repository
git clone https://github.com/yourusername/hotel-management-system.git

# 2. Move to your web server directory (XAMPP example)
cd hotel-management-system
mv * /opt/lampp/htdocs/hotel/        # Linux
# OR copy to C:\xampp\htdocs\hotel\  # Windows

# 3. Start Apache and MySQL via XAMPP Control Panel

# 4. Open phpMyAdmin (http://localhost/phpmyadmin)
#    Create a new database named 'hotel_db'

# 5. Import the database schema
#    File: database/hotel_db.sql

# 6. Configure database connection (see Configuration section)

# 7. Access the application
#    Admin: http://localhost/hotel/admin/
#    Guest: http://localhost/hotel/
```

---

## 🗄️ Database Setup

### Option 1: Import SQL File (Recommended)
1. Open **phpMyAdmin** (`http://localhost/phpmyadmin`)
2. Create database: `hotel_db` (or your preferred name)
3. Select the database → **Import** tab
4. Choose `database/hotel_db.sql` from the project folder
5. Click **Go**

### Option 2: Manual Setup
```sql
CREATE DATABASE hotel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_db;
-- Run table creation scripts from /database/schema.sql
```

### Key Tables
| Table | Purpose |
|-------|---------|
| `users` | Admin and staff accounts |
| `guests` | Registered guest profiles |
| `rooms` | Room inventory and details |
| `room_types` | Room categories and pricing |
| `bookings` | Reservation records |
| `payments` | Transaction and billing data |
| `payment_settings` | Configurable UPI/payment details |
| `gallery` | Hotel images and media |
| `enquiries` | Guest contact form submissions |

---

## ⚙️ Configuration

### Database Connection (`config/database.php`)
```php
<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // Your MySQL username
define('DB_PASS', '');              // Your MySQL password
define('DB_NAME', 'hotel_db');      // Your database name

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
```

### Payment Settings (Admin Panel)
Navigate to **Admin → Settings → Payment** to configure:
- **UPI ID** — Your business UPI address (e.g., `hotel@upi`)
- **Brand Logo** — Displayed on bills and QR codes
- **Tax Rates** — GST / service tax percentages
- **Currency** — Default currency symbol and format

> 💡 **Pro Tip:** All payment settings are stored in the `payment_settings` table and fetched dynamically — no hardcoded values needed!

---

## 📖 Usage

### Admin Workflow
1. **Login** to admin panel with provided credentials
2. **Add Room Types** — Define categories (Deluxe, Suite, Standard) with pricing
3. **Add Rooms** — Assign room numbers to categories
4. **Manage Bookings** — Approve incoming reservations or create walk-in bookings
5. **Check-in Guests** — Verify bookings and mark rooms as occupied
6. **Generate Bills** — Auto-calculate room charges, taxes, and extras
7. **Process Check-out** — Finalize billing and free up room inventory

### Guest Workflow
1. **Browse** available rooms by date and type
2. **Book** selected room with guest details
3. **Receive Confirmation** — Booking ID and status via email/SMS (if configured)
4. **Check Status** — Login anytime to view booking progress
5. **Contact Hotel** — Use enquiry form for special requests

---

## 📸 Screenshots

| Dashboard | Room Management | Booking Calendar |
|-----------|-------------------|------------------|
| ![Dashboard](screenshots/dashboard.png) | ![Rooms](screenshots/rooms.png) | ![Calendar](screenshots/calendar.png) |

| Guest Booking | Admin Billing | Payment QR |
|---------------|-------------|----------|
| ![Booking](screenshots/booking.png) | ![Billing](screenshots/billing.png) | ![QR](screenshots/qr.png) |

---

## 📁 Project Structure

```
hotel-management-system/
├── admin/                      # Admin panel files
│   ├── index.php              # Admin dashboard
│   ├── rooms.php              # Room management
│   ├── bookings.php           # Booking management
│   ├── checkin.php            # Check-in interface
│   ├── checkout.php           # Check-out & billing
│   ├── payments.php           # Payment processing
│   ├── settings.php           # System configuration
│   ├── reports.php            # Analytics & reports
│   ├── guests.php             # Guest directory
│   ├── staff.php              # User management
│   ├── includes/
│   │   ├── header.php         # Admin header template
│   │   ├── sidebar.php        # Navigation sidebar
│   │   ├── footer.php         # Admin footer template
│   │   └── auth_check.php     # Session authentication
│   └── assets/
│       ├── css/               # Admin stylesheets
│       ├── js/                # Admin JavaScript
│       └── images/            # Admin assets
│
├── assets/                     # Public assets
│   ├── css/                   # Main stylesheet (bootstrap, custom)
│   ├── js/                    # Main JavaScript files
│   ├── images/                # Hotel photos, logos
│   └── uploads/               # User-generated uploads
│
├── config/                     # Configuration files
│   ├── database.php           # Database connection
│   └── constants.php          # Global constants
│
├── database/                   # Database files
│   ├── hotel_db.sql           # Full database dump
│   └── schema.sql             # Table structure only
│
├── includes/                   # Shared PHP components
│   ├── functions.php          # Helper functions
│   ├── db_connect.php         # Connection wrapper
│   └── session.php            # Session handling
│
├── pages/                      # Public pages
│   ├── index.php              # Home page
│   ├── rooms.php              # Room listing
│   ├── booking.php            # Booking form
│   ├── about.php              # About hotel
│   ├── gallery.php            # Photo gallery
│   ├── contact.php            # Contact form
│   └── login.php              # Guest login
│
├── print/                      # Printable documents
│   ├── bill.php               # Invoice template
│   ├── receipt.php            # Payment receipt
│   └── report.php             # Report print view
│
├── api/                        # AJAX endpoints
│   ├── check_availability.php
│   ├── get_room_details.php
│   ├── update_booking_status.php
│   └── process_payment.php
│
├── .htaccess                   # URL rewriting & security
├── README.md                   # This file
└── LICENSE                     # MIT License
```

---

## 🔌 API Endpoints

### Room Availability
```http
GET /api/check_availability.php?checkin=2026-07-25&checkout=2026-07-28&room_type=1
```
**Response:**
```json
{
  "available": true,
  "rooms": [
    {"id": 101, "type": "Deluxe", "price": 2500},
    {"id": 102, "type": "Deluxe", "price": 2500}
  ]
}
```

### Create Booking
```http
POST /api/create_booking.php
Content-Type: application/x-www-form-urlencoded

room_id=101&guest_name=John+Doe&email=john@example.com&checkin=2026-07-25&checkout=2026-07-28
```

### Update Payment Status
```http
POST /api/process_payment.php
Content-Type: application/x-www-form-urlencoded

booking_id=BK001&amount=7500&payment_method=upi&transaction_id=TXN123456
```

---

## 🤝 Contributing

We welcome contributions! Please follow these steps:

1. **Fork** the repository
2. **Create** a feature branch: `git checkout -b feature/amazing-feature`
3. **Commit** your changes: `git commit -m 'Add amazing feature'`
4. **Push** to the branch: `git push origin feature/amazing-feature`
5. **Open** a Pull Request

### Contribution Guidelines
- Follow PHP PSR-12 coding standards
- Write meaningful commit messages
- Update documentation for any new features
- Ensure backward compatibility with PHP 7.4+
- Test database migrations on MySQL 5.7

---

## 📄 License

This project is licensed under the **MIT License** — see the [LICENSE](LICENSE) file for details.

```
MIT License

Copyright (c) 2026 [Your Name / Organization]

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

---

## 📞 Contact

For support, feature requests, or bug reports:

- **Email:** support@yourhotel.com
- **GitHub Issues:** [Open an Issue](https://github.com/yourusername/hotel-management-system/issues)
- **Discussions:** [GitHub Discussions](https://github.com/yourusername/hotel-management-system/discussions)

---

## 🙏 Acknowledgments

- [Bootstrap](https://getbootstrap.com/) — Frontend framework
- [Font Awesome](https://fontawesome.com/) — Icons library
- [Chart.js](https://www.chartjs.org/) — Analytics charts
- [jQuery](https://jquery.com/) — DOM manipulation
- [DataTables](https://datatables.net/) — Advanced table features

---

<div align="center">

⭐ **Star this repository if you find it helpful!** ⭐

Made with ❤️ for the hospitality industry

</div>
"""

# Save to file
with open('/mnt/agents/output/README.md', 'w', encoding='utf-8') as f:
    f.write(readme_content)

print("README.md created successfully!")
print(f"File size: {len(readme_content)} characters")
