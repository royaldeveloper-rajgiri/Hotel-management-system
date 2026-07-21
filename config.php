<?php
/**
 * Hotel Management System - Configuration File
 * Royal Web Service (RWS)
 * Created: 2026-06-16
 */

// Error Reporting
define('DEBUG_MODE', true);
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'ktqagbbg_hater');
define('DB_PASS', 'Raj@614621');
define('DB_NAME', 'ktqagbbg_hater');

// Application Settings
define('APP_NAME', 'Royal Hotel Management System');
define('APP_VERSION', '2.0');
define('BASE_URL', 'http://radiant-tan-anteater.95-217-197-232.cpanel.site/');
define('ADMIN_EMAIL', 'admin@hotel.com');

// GST Settings (India)
define('GST_RATE', 18.00); // 18% GST (9% CGST + 9% SGST)
define('CGST_RATE', 9.00);
define('SGST_RATE', 9.00);

// Payment Gateway Settings (Razorpay - Demo Mode)
define('RAZORPAY_KEY_ID', 'rzp_test_your_key_here');
define('RAZORPAY_KEY_SECRET', 'your_secret_here');
define('PAYMENT_CURRENCY', 'INR');

// SMS API Settings (Twilio - Demo Mode)
define('SMS_ENABLED', true);
define('SMS_API_KEY', 'your_twilio_sid');
define('SMS_API_TOKEN', 'your_twilio_token');
define('SMS_FROM_NUMBER', '+1234567890');

// File Upload Settings
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);

// Session Settings
session_start();

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Database Connection Class
class Database {
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    private $conn;
    private $stmt;

    public function __construct() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $this->conn = new PDO($dsn, $this->user, $this->pass, $options);
        } catch (PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }

    public function query($sql) {
        $this->stmt = $this->conn->prepare($sql);
        return $this;
    }

    public function bind($param, $value, $type = null) {
        if (is_null($type)) {
            switch (true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }
        $this->stmt->bindValue($param, $value, $type);
        return $this;
    }

    public function execute() {
        return $this->stmt->execute();
    }

    public function resultSet() {
        $this->execute();
        return $this->stmt->fetchAll();
    }

    public function single() {
        $this->execute();
        return $this->stmt->fetch();
    }

    public function rowCount() {
        return $this->stmt->rowCount();
    }

    public function lastInsertId() {
        return $this->conn->lastInsertId();
    }

    public function beginTransaction() {
        return $this->conn->beginTransaction();
    }

    public function commit() {
        return $this->conn->commit();
    }

    public function rollback() {
        return $this->conn->rollBack();
    }
}

// Helper Functions
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

function flashMessage($name, $message = '', $class = 'success') {
    if (!empty($message)) {
        $_SESSION[$name] = ['message' => $message, 'class' => $class];
    } elseif (isset($_SESSION[$name])) {
        $msg = $_SESSION[$name];
        unset($_SESSION[$name]);
        return $msg;
    }
    return null;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        flashMessage('error', 'Please login to access this page.', 'danger');
        redirect('login.php');
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        flashMessage('error', 'Admin access required.', 'danger');
        redirect('dashboard.php');
    }
}

function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

function formatDate($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

function generateBillNumber() {
    return 'BILL-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function generateEmployeeId() {
    return 'EMP' . date('Y') . str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
}

function sendSMS($phone, $message) {
    if (!SMS_ENABLED) return false;
    // Integration with SMS gateway would go here
    // For demo, log to file
    $log = date('Y-m-d H:i:s') . " | To: $phone | Message: $message
";
    file_put_contents(__DIR__ . '/logs/sms.log', $log, FILE_APPEND);
    return true;
}

function calculateGST($amount, $rate = GST_RATE) {
    $gst = ($amount * $rate) / 100;
    $cgst = $gst / 2;
    $sgst = $gst / 2;
    return [
        'gst' => $gst,
        'cgst' => $cgst,
        'sgst' => $sgst,
        'total' => $amount + $gst
    ];
}

// Initialize Database
$db = new Database();


function numberToWords($number) {
    $number = round($number, 2);
    $whole = floor($number);
    $fraction = round(($number - $whole) * 100);

    $words = [
        0 => 'Zero', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
        5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
        10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen',
        14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen',
        18 => 'Eighteen', 19 => 'Nineteen', 20 => 'Twenty',
        30 => 'Thirty', 40 => 'Forty', 50 => 'Fifty',
        60 => 'Sixty', 70 => 'Seventy', 80 => 'Eighty', 90 => 'Ninety'
    ];

    // Helper function as closure
    $convertLessThanOneThousand = function($num) use ($words) {
        if ($num < 21) return $words[$num];
        if ($num < 100) {
            $tens = floor($num / 10) * 10;
            $units = $num % 10;
            return $words[$tens] . ($units ? ' ' . $words[$units] : '');
        }
        $hundreds = floor($num / 100);
        $remainder = $num % 100;
        $result = $words[$hundreds] . ' Hundred';
        if ($remainder > 0) {
            if ($remainder < 21) {
                $result .= ' and ' . $words[$remainder];
            } else {
                $tens = floor($remainder / 10) * 10;
                $units = $remainder % 10;
                $result .= ' and ' . $words[$tens];
                if ($units) $result .= ' ' . $words[$units];
            }
        }
        return $result;
    };

    if ($whole == 0) $result = 'Zero';
    else {
        $crores = floor($whole / 10000000);
        $lakhs = floor(($whole % 10000000) / 100000);
        $thousands = floor(($whole % 100000) / 1000);
        $remainder = $whole % 1000;

        $parts = [];
        if ($crores) $parts[] = $convertLessThanOneThousand($crores) . ' Crore';
        if ($lakhs) $parts[] = $convertLessThanOneThousand($lakhs) . ' Lakh';
        if ($thousands) $parts[] = $convertLessThanOneThousand($thousands) . ' Thousand';
        if ($remainder) $parts[] = $convertLessThanOneThousand($remainder);

        $result = implode(' ', $parts);
    }

    if ($fraction > 0) {
        $result .= ' and ' . $convertLessThanOneThousand($fraction) . ' Paise';
    }

    return $result;
}

?>