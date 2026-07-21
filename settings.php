<?php
require_once 'config.php';
requireLogin();

// Ensure session has full_name
if (!isset($_SESSION['full_name'])) {
    $_SESSION['full_name'] = $_SESSION['username'] ?? 'User';
}

$message = '';
$messageClass = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_hotel'])) {
        $hotel_name = sanitize($_POST['hotel_name']);
        $hotel_address = sanitize($_POST['hotel_address']);
        $hotel_phone = sanitize($_POST['hotel_phone']);
        $hotel_email = sanitize($_POST['hotel_email']);
        $gst_number = sanitize($_POST['gst_number']);
        $logo_path = $hotel['logo'] ?? '';

        // Handle logo upload
        if (isset($_FILES['hotel_logo']) && $_FILES['hotel_logo']['error'] == UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/logo/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileTmp = $_FILES['hotel_logo']['tmp_name'];
            $fileName = basename($_FILES['hotel_logo']['name']);
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            // Validate file type
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($fileTmp);
            $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

            if (in_array($fileExt, $allowedTypes) && in_array($mimeType, $allowedMimes)) {
                // Delete old logo if exists
                if (!empty($logo_path)) {
                    $oldLogoPaths = [
                        __DIR__ . '/' . $logo_path,
                        dirname(__DIR__) . '/' . $logo_path
                    ];
                    foreach ($oldLogoPaths as $oldLogo) {
                        if (file_exists($oldLogo)) {
                            unlink($oldLogo);
                            break;
                        }
                    }
                }

                // Generate safe filename
                $safeName = 'hotel_logo_' . uniqid() . '.' . $fileExt;
                $destination = $uploadDir . $safeName;

                if (move_uploaded_file($fileTmp, $destination)) {
                    $logo_path = 'uploads/logo/' . $safeName;
                } else {
                    $message = 'Failed to upload logo. Please check directory permissions.';
                    $messageClass = 'danger';
                }
            }
        }

        $db->query("UPDATE hotels SET name = :name, address = :address, phone = :phone, email = :email, gst_number = :gst, logo = :logo WHERE id = 1");
        $db->bind(':name', $hotel_name);
        $db->bind(':address', $hotel_address);
        $db->bind(':phone', $hotel_phone);
        $db->bind(':email', $hotel_email);
        $db->bind(':gst', $gst_number);
        $db->bind(':logo', $logo_path);

        if ($db->execute()) {
            $message = 'Hotel information updated successfully!';
            $messageClass = 'success';
        } else {
            $message = 'Failed to update hotel information.';
            $messageClass = 'danger';
        }
    }

    if (isset($_POST['update_gst'])) {
        $gst_rate = floatval($_POST['gst_rate']);
        $cgst_rate = floatval($_POST['cgst_rate']);
        $sgst_rate = floatval($_POST['sgst_rate']);

        // Note: GST rates are defined in config.php. To change them permanently,
        // you need to edit the config.php file directly.
        // These values are stored in PHP constants (GST_RATE, CGST_RATE, SGST_RATE)

        $message = 'GST rates are defined in config.php. Current rates: GST ' . GST_RATE . '%, CGST ' . CGST_RATE . '%, SGST ' . SGST_RATE . '%. To change, edit config.php file.';
        $messageClass = 'info';
    }

    if (isset($_POST['update_upi'])) {
        $upi_id = sanitize($_POST['upi_id']);
        $upi_payee_name = sanitize($_POST['upi_payee_name']);

        // Ensure payment_settings table exists
        try {
            $db->query("CREATE TABLE IF NOT EXISTS payment_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) UNIQUE NOT NULL,
                setting_value TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
            $db->execute();
        } catch (Exception $e) {
            // Table may already exist
        }

        // Insert or update UPI ID
        $db->query("INSERT INTO payment_settings (setting_key, setting_value) VALUES ('upi_id', :val) ON DUPLICATE KEY UPDATE setting_value = :val2");
        $db->bind(':val', $upi_id);
        $db->bind(':val2', $upi_id);
        $db->execute();

        // Insert or update UPI Payee Name
        $db->query("INSERT INTO payment_settings (setting_key, setting_value) VALUES ('upi_payee_name', :val) ON DUPLICATE KEY UPDATE setting_value = :val2");
        $db->bind(':val', $upi_payee_name);
        $db->bind(':val2', $upi_payee_name);
        $db->execute();

        $message = 'Payment settings (UPI ID) updated successfully!';
        $messageClass = 'success';
    }
}

// Get current hotel info
$db->query("SELECT * FROM hotels WHERE id = 1");
$hotel = $db->single();

// Fetch payment settings (UPI ID, etc.)
$paymentSettings = [];
try {
    $db->query("SELECT setting_key, setting_value FROM payment_settings WHERE setting_key IN ('upi_id', 'upi_payee_name')");
    $settings = $db->resultSet();
    foreach ($settings as $s) {
        $paymentSettings[$s['setting_key']] = $s['setting_value'];
    }
} catch (Exception $e) {
    // Table may not exist yet
}
$upiId = $paymentSettings['upi_id'] ?? 'royalhotel@upi';
$upiPayeeName = $paymentSettings['upi_payee_name'] ?? ($hotel['name'] ?? 'Royal Hotel');

// Debug info for logo
$logoDebug = '';
if (!empty($hotel['logo'])) {
    $testPaths = [
        'Current dir' => __DIR__ . '/' . $hotel['logo'],
        'Parent dir' => dirname(__DIR__) . '/' . $hotel['logo'],
        'Doc root' => ($_SERVER['DOCUMENT_ROOT'] ?? '') . '/' . $hotel['logo']
    ];
    foreach ($testPaths as $name => $path) {
        $logoDebug .= "$name: " . (file_exists($path) ? 'EXISTS' : 'NOT FOUND') . " ($path)<br>";
    }
}

if (!$hotel) {
    // Insert default if not exists
    $db->query("INSERT INTO hotels (id, name, address, phone, email, gst_number) VALUES (1, 'Royal Hotel & Resorts', '123 Main Street, City Center', '9876543210', 'info@royalhotel.com', '27AABCU9603R1ZM')");
    $db->execute();
    $db->query("SELECT * FROM hotels WHERE id = 1");
    $hotel = $db->single();
}

$flash = flashMessage('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
    /* ===== UNIFIED TEAL THEME ===== */
    :root {
        --primary: #0d7377;
        --primary-dark: #0a5c5f;
        --primary-light: #14ffec;
        --secondary: #1e293b;
        --accent: #14ffec;
        --bg-body: #f0f7f7;
        --bg-card: #ffffff;
        --bg-light: #f1f5f9;
        --text-dark: #1e293b;
        --text-muted: #64748b;
        --border: #e2e8f0;
        --success: #10b981;
        --success-light: #d1fae5;
        --success-dark: #064e3b;
        --danger: #f43f5e;
        --danger-light: #ffe4e6;
        --danger-dark: #881337;
        --warning: #f59e0b;
        --warning-light: #fef3c7;
        --warning-dark: #78350f;
        --info: #0ea5e9;
        --info-light: #e0f2fe;
        --info-dark: #0c4a6e;
    }

    body { background: var(--bg-body) !important; color: var(--text-dark); }

    /* Sidebar unified */
    .sidebar { 
        background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%) !important; 
    }
    .sidebar-brand { border-bottom: 1px solid rgba(255,255,255,0.08) !important; }
    .sidebar-brand i { color: var(--primary-light) !important; }
    .nav-link { color: rgba(255,255,255,0.65) !important; border-left: 4px solid transparent !important; }
    .nav-link:hover, .nav-link.active { 
        color: #fff !important; 
        background: rgba(13, 115, 119, 0.15) !important; 
        border-left-color: var(--primary-light) !important; 
    }
    .nav-link i { color: var(--primary-light) !important; opacity: 0.8; }
    .nav-link:hover i, .nav-link.active i { opacity: 1; }

    /* Topbar */
    .topbar { background: var(--bg-card) !important; box-shadow: 0 2px 20px rgba(15, 23, 42, 0.06) !important; }

    /* Cards */
    .stat-card, .table-card, .chart-container, .food-card, .room-card, 
    .staff-card, .guest-card, .bill-card, .profile-card, .settings-card,
    .payment-card, .salary-card, .notif-card, .order-card, .individual-sheet,
    .individual-sheet-header, .salary-breakdown-card {
        background: var(--bg-card) !important;
        border-radius: 16px !important;
        box-shadow: 0 4px 24px rgba(15, 23, 42, 0.06) !important;
        border: 1px solid var(--border) !important;
    }
    .stat-card:hover, .food-card:hover, .room-card:hover, .staff-card:hover, .guest-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 40px rgba(13, 115, 119, 0.12) !important;
    }

    /* Primary buttons and badges */
    .btn-primary, .bg-primary, .badge-primary { 
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; 
        border-color: var(--primary) !important; 
    }
    .btn-primary:hover { 
        background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%) !important;
        box-shadow: 0 6px 20px rgba(13, 115, 119, 0.35) !important;
    }
    .btn-outline-primary { 
        color: var(--primary) !important; 
        border-color: var(--primary) !important; 
    }
    .btn-outline-primary:hover { 
        background: var(--primary) !important; 
        color: #fff !important; 
    }

    /* Success */
    .btn-success, .bg-success, .badge-success, .badge.bg-success { 
        background: linear-gradient(135deg, var(--success) 0%, #059669 100%) !important; 
        border-color: var(--success) !important; 
    }
    .text-success { color: var(--success) !important; }
    .alert-success, .table-success { background: var(--success-light) !important; color: var(--success-dark) !important; }
    .badge-confirmed, .badge-checked { background: var(--success-light) !important; color: var(--success-dark) !important; }

    /* Danger */
    .btn-danger, .bg-danger, .badge-danger, .badge.bg-danger { 
        background: linear-gradient(135deg, var(--danger) 0%, #e11d48 100%) !important; 
        border-color: var(--danger) !important; 
    }
    .text-danger { color: var(--danger) !important; }
    .alert-danger, .table-danger { background: var(--danger-light) !important; color: var(--danger-dark) !important; }

    /* Warning */
    .btn-warning, .bg-warning, .badge-warning, .badge.bg-warning { 
        background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%) !important; 
        border-color: var(--warning) !important; 
        color: #fff !important;
    }
    .text-warning { color: var(--warning) !important; }
    .alert-warning, .table-warning { background: var(--warning-light) !important; color: var(--warning-dark) !important; }
    .badge-pending { background: var(--warning-light) !important; color: var(--warning-dark) !important; }

    /* Info */
    .btn-info, .bg-info, .badge-info, .badge.bg-info { 
        background: linear-gradient(135deg, var(--info) 0%, #0284c7 100%) !important; 
        border-color: var(--info) !important; 
    }
    .text-info { color: var(--info) !important; }
    .alert-info, .table-info { background: var(--info-light) !important; color: var(--info-dark) !important; }
    .badge-unpaid { background: var(--danger-light) !important; color: var(--danger-dark) !important; }

    /* Text colors */
    .text-primary { color: var(--primary) !important; }
    .text-muted { color: var(--text-muted) !important; }

    /* Forms */
    .form-control:focus, .form-select:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 0.25rem rgba(13, 115, 119, 0.15) !important;
    }

    /* Tables */
    .table thead th, .table-light th { 
        background: var(--bg-light) !important; 
        color: var(--text-dark) !important; 
        font-weight: 600;
        border-bottom: 2px solid var(--primary) !important;
    }
    .table-hover tbody tr:hover { background: rgba(13, 115, 119, 0.04) !important; }

    /* Modal headers */
    .modal-header.bg-primary { 
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; 
    }
    .modal-header.bg-success { 
        background: linear-gradient(135deg, var(--success) 0%, #059669 100%) !important; 
    }
    .modal-header.bg-danger { 
        background: linear-gradient(135deg, var(--danger) 0%, #e11d48 100%) !important; 
    }

    /* Progress bars */
    .progress-bar { background: linear-gradient(90deg, var(--primary) 0%, var(--primary-light) 100%) !important; }

    /* Section dividers */
    .section-divider { border-top-color: var(--primary) !important; }
    .section-divider::after { color: var(--primary) !important; background: var(--bg-body) !important; }

    /* Date/Time badges */
    .date-badge { 
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; 
    }
    .time-badge { background: var(--success) !important; }

    /* Attendance status badges */
    .present-badge, .badge-present { background: var(--success-light) !important; color: var(--success-dark) !important; }
    .absent-badge, .badge-absent { background: var(--danger-light) !important; color: var(--danger-dark) !important; }
    .half-badge, .badge-half { background: var(--warning-light) !important; color: var(--warning-dark) !important; }
    .leave-badge, .badge-leave { background: #e2e8f0 !important; color: var(--text-dark) !important; }

    /* Salary breakdown cards */
    .salary-breakdown-card { 
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; 
    }
    .salary-breakdown-item { background: rgba(255,255,255,0.12) !important; }

    /* Individual sheet headers */
    .individual-sheet-header { 
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%) !important; 
    }

    /* Maintenance banner */
    .maintenance-banner.maintenance-active { 
        background: linear-gradient(135deg, var(--danger) 0%, #e11d48 100%) !important; 
    }
    .maintenance-banner.maintenance-inactive { 
        background: linear-gradient(135deg, var(--success) 0%, #059669 100%) !important; 
    }

    /* Staff avatar */
    .staff-avatar, .guest-avatar, .profile-avatar, .stat-icon {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important;
    }

    /* Room image */
    .room-image { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; }

    /* Food image */
    .food-image { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; }

    /* Bill header */
    .bill-header { border-bottom-color: var(--primary) !important; }

    /* Total section */
    .total-section { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; }

    /* GST box */
    .gst-box, .gst-breakdown { border-left-color: var(--primary) !important; }

    /* Signature area */
    .signature-area { border-top-color: var(--primary) !important; }
    .signature-line { border-bottom-color: var(--text-dark) !important; }

    /* Hotel stamp */
    .hotel-stamp { border-color: var(--primary) !important; }

    /* Login/Register */
    .login-container, .register-container { box-shadow: 0 20px 60px rgba(13, 115, 119, 0.25) !important; }
    .login-left { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; }
    .btn-login, .btn-register { 
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; 
    }
    .btn-login:hover, .btn-register:hover { 
        box-shadow: 0 10px 30px rgba(13, 115, 119, 0.4) !important; 
    }

    /* Scrollbar */
    ::-webkit-scrollbar { width: 8px; }
    ::-webkit-scrollbar-track { background: var(--bg-light); }
    ::-webkit-scrollbar-thumb { background: var(--primary); border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: var(--primary-dark); }

    /* Animations */
    .stat-card, .food-card, .room-card, .staff-card, .guest-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Status badges for orders */
    .status-placed { background: var(--info-light) !important; color: var(--info-dark) !important; }
    .status-preparing { background: var(--warning-light) !important; color: var(--warning-dark) !important; }
    .status-ready { background: var(--success-light) !important; color: var(--success-dark) !important; }
    .status-delivered { background: var(--bg-light) !important; color: var(--text-dark) !important; }
    .status-cancelled { background: var(--danger-light) !important; color: var(--danger-dark) !important; }
    .payment-pending { background: var(--warning-light) !important; color: var(--warning-dark) !important; }
    .payment-paid { background: var(--success-light) !important; color: var(--success-dark) !important; }

    /* Notification cards */
    .notif-unread { border-left-color: var(--primary) !important; }
    .notif-read { border-left-color: var(--border) !important; }

    /* Chart container */
    .chart-container { background: var(--bg-card) !important; }

    /* Quick actions */
    .btn-outline-primary { color: var(--primary) !important; border-color: var(--primary) !important; }
    .btn-outline-success { color: var(--success) !important; border-color: var(--success) !important; }
    .btn-outline-warning { color: var(--warning) !important; border-color: var(--warning) !important; }
    .btn-outline-info { color: var(--info) !important; border-color: var(--info) !important; }
    .btn-outline-danger { color: var(--danger) !important; border-color: var(--danger) !important; }

    .btn-outline-primary:hover { background: var(--primary) !important; color: #fff !important; }
    .btn-outline-success:hover { background: var(--success) !important; color: #fff !important; }
    .btn-outline-warning:hover { background: var(--warning) !important; color: #fff !important; }
    .btn-outline-info:hover { background: var(--info) !important; color: #fff !important; }
    .btn-outline-danger:hover { background: var(--danger) !important; color: #fff !important; }

    /* Nav pills */
    .nav-pills .nav-link.active { 
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; 
        box-shadow: 0 4px 12px rgba(13, 115, 119, 0.3);
    }
    .nav-pills .nav-link { color: var(--text-muted) !important; }
    .nav-pills .nav-link:hover { color: var(--primary) !important; background: rgba(13, 115, 119, 0.08); }

    /* Price tags */
    .price-tag { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; }

    /* Status badges on room cards */
    .status-available { background: var(--success-light) !important; color: var(--success-dark) !important; }
    .status-occupied { background: var(--danger-light) !important; color: var(--danger-dark) !important; }
    .status-maintenance { background: var(--warning-light) !important; color: var(--warning-dark) !important; }
    .status-cleaning { background: var(--info-light) !important; color: var(--info-dark) !important; }

    /* Attendance row borders */
    .attendance-present { border-left: 4px solid var(--success) !important; }
    .attendance-absent { border-left: 4px solid var(--danger) !important; }
    .attendance-half { border-left: 4px solid var(--warning) !important; }
    .attendance-leave { border-left: 4px solid var(--text-muted) !important; }

    /* Salary stat boxes */
    .salary-stat { background: var(--bg-light) !important; border-radius: 10px; }
    .salary-stat h6 { color: var(--text-muted) !important; }

    /* Alert improvements */
    .alert { border-radius: 12px !important; border: none !important; }
    .alert-info { background: linear-gradient(135deg, var(--info-light) 0%, #dbeafe 100%) !important; }
    .alert-success { background: linear-gradient(135deg, var(--success-light) 0%, #dcfce7 100%) !important; }
    .alert-warning { background: linear-gradient(135deg, var(--warning-light) 0%, #fef9c3 100%) !important; }
    .alert-danger { background: linear-gradient(135deg, var(--danger-light) 0%, #fecdd3 100%) !important; }

    /* Dropdown menus */
    .dropdown-menu { border-radius: 12px !important; box-shadow: 0 10px 40px rgba(15, 23, 42, 0.12) !important; border: 1px solid var(--border) !important; }
    .dropdown-item:hover { background: rgba(13, 115, 119, 0.08) !important; color: var(--primary) !important; }

    /* Input groups */
    .input-group-text { border-color: var(--border) !important; background: var(--bg-light) !important; }

    /* Form labels */
    .form-label { color: var(--text-dark) !important; font-weight: 500; }

    /* Card headers */
    .card-header.bg-primary { 
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; 
    }

    /* Badge light */
    .badge.bg-light { background: var(--bg-light) !important; color: var(--text-dark) !important; border: 1px solid var(--border); }

    /* Maintenance button */
    .maintenance-btn { background: rgba(255,255,255,0.15) !important; border: 1px solid rgba(255,255,255,0.25) !important; }
    .maintenance-btn:hover { background: rgba(255,255,255,0.25) !important; }

    /* Bill print */
    .bill-container { background: var(--bg-card) !important; }
    .hotel-logo { background: linear-gradient(135deg, var(--primary), var(--primary-dark)) !important; }

    /* Print media */
    @media print {
        body { background: white !important; }
        .sidebar { display: none !important; }
        .main-content { margin-left: 0 !important; }
        .no-print { display: none !important; }
    }

    /* Mobile sidebar */
    @media (max-width: 768px) {
        .sidebar { background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%) !important; }
    }

    /* Smooth transitions */
    * { transition: background-color 0.2s, border-color 0.2s, box-shadow 0.2s; }


        body { background: #f0f7f7; font-family: 'Segoe UI', sans-serif; }
        .sidebar { width: 260px; height: 100vh; position: fixed; left: 0; top: 0; background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%); color: white; overflow-y: auto; z-index: 1000; }
        .sidebar-brand { padding: 25px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); text-align: center; }
        .sidebar-brand i { font-size: 40px; color: #0d7377; }
        .nav-link { color: rgba(255,255,255,0.7); padding: 14px 25px; border-left: 4px solid transparent; transition: all 0.3s; text-decoration: none; display: flex; align-items: center; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(13, 115, 119, 0.1); border-left-color: #0d7377; }
        .nav-link i { width: 25px; margin-right: 10px; }
        .main-content { margin-left: 260px; padding: 20px; }
        .topbar { background: white; padding: 15px 25px; border-radius: 15px; box-shadow: 0 2px 20px rgba(15, 23, 42, 0.05); margin-bottom: 25px; }
        .settings-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); }
        .form-control:focus { border-color: #0d7377; box-shadow: 0 0 0 0.2rem rgba(13, 115, 119, 0.25); }
        .btn-save { background: linear-gradient(135deg, #0d7377 0%, #0a5c5f 100%); border: none; }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(13, 115, 119, 0.4); }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .sidebar.show { transform: translateX(0); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-hotel"></i>
            <h5 class="mt-2 mb-0">Royal Hotel</h5>
            <small class="text-muted">Management System</small>
        </div>
        <nav class="mt-3">
            <a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="rooms.php" class="nav-link"><i class="fas fa-bed"></i> Room Management</a>
            <a href="bookings.php" class="nav-link"><i class="fas fa-calendar-check"></i> Bookings</a>
            <a href="guests.php" class="nav-link"><i class="fas fa-users"></i> Guests</a>
            <a href="billing.php" class="nav-link"><i class="fas fa-file-invoice-dollar"></i> Billing</a>
            <a href="food-management.php" class="nav-link"><i class="fas fa-utensils"></i> Food & Restaurant</a>
            <a href="staff.php" class="nav-link"><i class="fas fa-user-tie"></i> Staff Management</a>
            <a href="salary.php" class="nav-link"><i class="fas fa-money-bill-wave"></i> Salary & Payroll</a>
            <a href="gst-reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> GST Reports</a>
            <a href="profit-loss.php" class="nav-link"><i class="fas fa-chart-line"></i> Profit & Loss</a>
            <a href="payments.php" class="nav-link"><i class="fas fa-credit-card"></i> Payment Gateway</a>
            <a href="notifications.php" class="nav-link"><i class="fas fa-bell"></i> Notifications</a>
            <a href="settings.php" class="nav-link active"><i class="fas fa-cog"></i> Settings</a>
            <a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <div class="topbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <button class="btn btn-sm btn-outline-secondary d-md-none me-3" id="sidebarToggle"><i class="fas fa-bars"></i></button>
                <h4 class="mb-0"><i class="fas fa-cog me-2 text-primary"></i>Settings</h4>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted">Welcome, <?php echo isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Guest'; ?></span>
                <a href="logout.php" class="btn btn-sm btn-outline-danger"><i class="fas fa-sign-out-alt"></i></a>
            </div>
        </div>

        <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['class']; ?> alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo $flash['message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageClass; ?> alert-dismissible fade show">
            <i class="fas fa-<?php echo $messageClass == 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i><?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="settings-card">
                    <h5 class="mb-4"><i class="fas fa-hotel me-2 text-primary"></i>Hotel Information</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Hotel Name</label>
                            <input type="text" name="hotel_name" class="form-control" value="<?php echo htmlspecialchars($hotel['name'] ?? 'Royal Hotel & Resorts'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="hotel_address" class="form-control" rows="2" required><?php echo htmlspecialchars($hotel['address'] ?? '123 Main Street, City Center'); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="hotel_phone" class="form-control" value="<?php echo htmlspecialchars($hotel['phone'] ?? '9876543210'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="hotel_email" class="form-control" value="<?php echo htmlspecialchars($hotel['email'] ?? 'info@royalhotel.com'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">GST Number</label>
                            <input type="text" name="gst_number" class="form-control" value="<?php echo htmlspecialchars($hotel['gst_number'] ?? '27AABCU9603R1ZM'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Hotel Logo</label>
                            <?php 
                            $logoFile = $hotel['logo'] ?? '';
                            $logoFullPath = '';
                            if (!empty($logoFile)) {
                                // Try multiple path resolutions
                                $possiblePaths = [
                                    __DIR__ . '/' . $logoFile,
                                    dirname(__DIR__) . '/' . $logoFile,
                                    $_SERVER['DOCUMENT_ROOT'] . '/' . $logoFile,
                                    __DIR__ . '/../' . $logoFile
                                ];
                                foreach ($possiblePaths as $path) {
                                    if (file_exists($path)) {
                                        $logoFullPath = $path;
                                        break;
                                    }
                                }
                            }
                            ?>
                            <?php if (!empty($logoFile) && !empty($logoFullPath)): ?>
                                <div class="mb-2 p-2 border rounded">
                                    <img src="<?php echo $logoFile; ?>?v=<?php echo time(); ?>" alt="Hotel Logo" style="max-width: 150px; max-height: 100px; border-radius: 8px;">
                                    <p class="mb-0 small text-muted"><?php echo $logoFile; ?></p>
                                </div>
                            <?php else: ?>
                                <div class="mb-2 p-2 border rounded bg-light">
                                    <i class="fas fa-image fa-3x text-muted"></i>
                                    <p class="mb-0 small text-muted">No logo uploaded</p>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="hotel_logo" class="form-control" accept="image/*">
                            <small class="text-muted">Allowed: JPG, PNG, GIF, WEBP (Max 5MB)</small>
                        </div>
                        <button type="submit" name="update_hotel" class="btn btn-save btn-primary text-white">
                            <i class="fas fa-save me-2"></i>Save Hotel Info
                        </button>
                    </form>
                </div>
            </div>
            <div class="col-md-6">
                <div class="settings-card">
                    <h5 class="mb-4"><i class="fas fa-percentage me-2 text-primary"></i>GST Settings</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">GST Rate (%)</label>
                            <input type="number" name="gst_rate" class="form-control" value="<?php echo GST_RATE; ?>" step="0.01" required>
                            <small class="text-muted">Current: <?php echo GST_RATE; ?>%</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">CGST Rate (%)</label>
                            <input type="number" name="cgst_rate" class="form-control" value="<?php echo CGST_RATE; ?>" step="0.01" required>
                            <small class="text-muted">Current: <?php echo CGST_RATE; ?>%</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SGST Rate (%)</label>
                            <input type="number" name="sgst_rate" class="form-control" value="<?php echo SGST_RATE; ?>" step="0.01" required>
                            <small class="text-muted">Current: <?php echo SGST_RATE; ?>%</small>
                        </div>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i><strong>Note:</strong> Changing GST rates requires updating the config.php file manually for now.
                        </div>
                        <button type="submit" name="update_gst" class="btn btn-save btn-primary text-white">
                            <i class="fas fa-save me-2"></i>Save GST Settings
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Payment Settings Row -->
        <div class="row g-4 mt-2">
            <div class="col-md-6">
                <div class="settings-card">
                    <h5 class="mb-4"><i class="fas fa-qrcode me-2 text-primary"></i>Payment Settings</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">UPI ID (for QR Payments)</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-mobile-alt text-muted"></i></span>
                                <input type="text" name="upi_id" class="form-control" value="<?php echo htmlspecialchars($upiId); ?>" placeholder="yourhotel@upi" required>
                            </div>
                            <small class="text-muted">This UPI ID will be used for all QR code payments</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">UPI Payee Name (shown in QR)</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                                <input type="text" name="upi_payee_name" class="form-control" value="<?php echo htmlspecialchars($upiPayeeName); ?>" placeholder="Hotel Name" required>
                            </div>
                            <small class="text-muted">Name displayed when customer scans QR code</small>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i><strong>Note:</strong> These settings are used in the QR Pay page and printed on bills.
                        </div>
                        <button type="submit" name="update_upi" class="btn btn-save btn-primary text-white">
                            <i class="fas fa-save me-2"></i>Save Payment Settings
                        </button>
                    </form>
                </div>
            </div>
            <div class="col-md-6">
                <div class="settings-card">
                    <h5 class="mb-4"><i class="fas fa-image me-2 text-primary"></i>Brand Logo Preview</h5>
                    <?php 
                    $logoFile = $hotel['logo'] ?? '';
                    $logoFullPath = '';
                    if (!empty($logoFile)) {
                        $possiblePaths = [
                            __DIR__ . '/' . $logoFile,
                            dirname(__DIR__) . '/' . $logoFile,
                            $_SERVER['DOCUMENT_ROOT'] . '/' . $logoFile,
                            __DIR__ . '/../' . $logoFile
                        ];
                        foreach ($possiblePaths as $path) {
                            if (file_exists($path)) {
                                $logoFullPath = $path;
                                break;
                            }
                        }
                    }
                    ?>
                    <?php if (!empty($logoFile) && !empty($logoFullPath)): ?>
                        <div class="text-center p-3 border rounded bg-light">
                            <img src="<?php echo $logoFile; ?>?v=<?php echo time(); ?>" alt="Hotel Logo" style="max-width: 200px; max-height: 150px; border-radius: 8px;">
                            <p class="mb-0 mt-2 small text-muted">Logo will appear on bills and QR payment pages</p>
                        </div>
                    <?php else: ?>
                        <div class="text-center p-4 border rounded bg-light">
                            <i class="fas fa-image fa-4x text-muted mb-2"></i>
                            <p class="text-muted mb-0">No logo uploaded yet</p>
                            <p class="small text-muted">Upload a logo in Hotel Information section above</p>
                        </div>
                    <?php endif; ?>
                    <div class="mt-3">
                        <h6><i class="fas fa-info-circle me-2 text-primary"></i>Where your logo appears:</h6>
                        <ul class="list-unstyled small text-muted">
                            <li><i class="fas fa-check text-success me-2"></i>Printed Bills (Tax Invoices)</li>
                            <li><i class="fas fa-check text-success me-2"></i>QR Payment Pages</li>
                            <li><i class="fas fa-check text-success me-2"></i>Email receipts (future)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
    </script>
</body>
</html>