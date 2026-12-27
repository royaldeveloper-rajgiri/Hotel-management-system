<?php
// Copy this file to config.php and fill in your own values.
// Never commit the real config.php with live credentials.
define('DEBUG_MODE', false);
define('DB_HOST', 'localhost');
define('DB_USER', 'your_database_username');
define('DB_PASS', 'your_database_password');
define('DB_NAME', 'your_database_name');
define('APP_NAME', 'Royal Hotel Management System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/Hotel-management-system/');
define('ADMIN_EMAIL', 'admin@example.com');
define('GST_RATE', 18);
define('CGST_RATE', 9);
define('SGST_RATE', 9);
define('RAZORPAY_KEY_ID', 'rzp_test_your_key_id');
define('RAZORPAY_KEY_SECRET', 'your_razorpay_secret');
define('PAYMENT_CURRENCY', 'INR');
define('SMS_ENABLED', false);
define('SMS_API_KEY', 'your_sms_api_key');
define('SMS_API_TOKEN', 'your_sms_api_token');
define('SMS_FROM_NUMBER', 'your_sender_id');
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf']);
