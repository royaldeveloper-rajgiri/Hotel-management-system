<?php
require_once 'config.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_guest'])) {
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);
        $id_proof_type = sanitize($_POST['id_proof_type']);
        $id_proof_number = sanitize($_POST['id_proof_number']);
        $nationality = sanitize($_POST['nationality']);

        $db->query("INSERT INTO guests (full_name, email, phone, address, id_proof_type, id_proof_number, nationality) 
                   VALUES (:name, :email, :phone, :address, :id_type, :id_number, :nationality)");
        $db->bind(':name', $full_name);
        $db->bind(':email', $email);
        $db->bind(':phone', $phone);
        $db->bind(':address', $address);
        $db->bind(':id_type', $id_proof_type);
        $db->bind(':id_number', $id_proof_number);
        $db->bind(':nationality', $nationality);

        if ($db->execute()) {
            flashMessage('success', 'Guest added successfully!');
            redirect('guests.php');
        }
    }

    if (isset($_POST['update_guest'])) {
        $guest_id = intval($_POST['guest_id']);
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);
        $id_proof_type = sanitize($_POST['id_proof_type']);
        $id_proof_number = sanitize($_POST['id_proof_number']);
        $nationality = sanitize($_POST['nationality']);

        $db->query("UPDATE guests SET full_name = :name, email = :email, phone = :phone, 
                   address = :address, id_proof_type = :id_type, id_proof_number = :id_number, 
                   nationality = :nationality WHERE id = :id");
        $db->bind(':name', $full_name);
        $db->bind(':email', $email);
        $db->bind(':phone', $phone);
        $db->bind(':address', $address);
        $db->bind(':id_type', $id_proof_type);
        $db->bind(':id_number', $id_proof_number);
        $db->bind(':nationality', $nationality);
        $db->bind(':id', $guest_id);
        $db->execute();

        flashMessage('success', 'Guest updated successfully!');
        redirect('guests.php');
    }
}

// Get all guests with booking count
$db->query("SELECT g.*, 
            (SELECT COUNT(*) FROM bookings WHERE guest_id = g.id) as total_bookings,
            (SELECT MAX(check_in) FROM bookings WHERE guest_id = g.id) as last_visit
            FROM guests g ORDER BY g.created_at DESC");
$guests = $db->resultSet();

// Get guest statistics
$db->query("SELECT COUNT(*) as total_guests FROM guests");
$guestStats = $db->single();

$flash = flashMessage('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guests - <?php echo APP_NAME; ?></title>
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
        .stat-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); text-align: center; }
        .table-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); }
        .guest-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); transition: all 0.3s; }
        .guest-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(15, 23, 42, 0.1); }
        .guest-avatar { width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #0d7377, #0a5c5f); color: white; display: flex; align-items: center; justify-content: center; font-size: 24px; margin: 0 auto 15px; }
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
            <a href="guests.php" class="nav-link active"><i class="fas fa-users"></i> Guests</a>
            <a href="billing.php" class="nav-link"><i class="fas fa-file-invoice-dollar"></i> Billing</a>
            <a href="food-management.php" class="nav-link"><i class="fas fa-utensils"></i> Food & Restaurant</a>
            <a href="staff.php" class="nav-link"><i class="fas fa-user-tie"></i> Staff Management</a>
            <a href="salary.php" class="nav-link"><i class="fas fa-money-bill-wave"></i> Salary & Payroll</a>
            <a href="gst-reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> GST Reports</a>
            <a href="profit-loss.php" class="nav-link"><i class="fas fa-chart-line"></i> Profit & Loss</a>
            <a href="payments.php" class="nav-link"><i class="fas fa-credit-card"></i> Payment Gateway</a>
            <a href="notifications.php" class="nav-link"><i class="fas fa-bell"></i> Notifications</a>
            <a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> Settings</a>
            <a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <div class="topbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <button class="btn btn-sm btn-outline-secondary d-md-none me-3" id="sidebarToggle"><i class="fas fa-bars"></i></button>
                <h4 class="mb-0"><i class="fas fa-users me-2 text-primary"></i>Guest Management</h4>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted">Welcome, <?php echo $_SESSION['full_name']; ?></span>
                <a href="logout.php" class="btn btn-sm btn-outline-danger"><i class="fas fa-sign-out-alt"></i></a>
            </div>
        </div>

        <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['class']; ?> alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo $flash['message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <h3 class="text-primary"><?php echo $guestStats['total_guests']; ?></h3>
                    <p class="text-muted mb-0">Total Guests</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <h3 class="text-success"><?php echo count(array_filter($guests, function($g) { return $g['total_bookings'] > 0; })); ?></h3>
                    <p class="text-muted mb-0">Returning Guests</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <h3 class="text-info"><?php echo count(array_filter($guests, function($g) { return $g['last_visit'] && strtotime($g['last_visit']) > strtotime('-30 days'); })); ?></h3>
                    <p class="text-muted mb-0">Recent Visitors</p>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">All Guests</h5>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGuestModal">
                <i class="fas fa-plus me-2"></i>Add Guest
            </button>
        </div>

        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Guest</th>
                            <th>Contact</th>
                            <th>ID Proof</th>
                            <th>Bookings</th>
                            <th>Last Visit</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($guests as $guest): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-teal text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width:35px;height:35px;font-size:14px;">
                                        <?php echo strtoupper(substr($guest['full_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <strong><?php echo $guest['full_name']; ?></strong><br>
                                        <small class="text-muted"><?php echo $guest['nationality']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <small><i class="fas fa-phone me-1"></i> <?php echo $guest['phone']; ?></small><br>
                                <small><i class="fas fa-envelope me-1"></i> <?php echo $guest['email']; ?></small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark"><?php echo $guest['id_proof_type']; ?></span><br>
                                <small class="text-muted"><?php echo $guest['id_proof_number']; ?></small>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?php echo $guest['total_bookings']; ?></span>
                            </td>
                            <td>
                                <?php echo $guest['last_visit'] ? formatDate($guest['last_visit']) : '<span class="text-muted">Never</span>'; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editGuestModal<?php echo $guest['id']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="bookings.php?guest=<?php echo $guest['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-calendar-plus"></i>
                                </a>
                            </td>
                        </tr>

                        <!-- Edit Guest Modal -->
                        <div class="modal fade" id="editGuestModal<?php echo $guest['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header bg-primary text-white">
                                        <h5 class="modal-title">Edit Guest</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="guest_id" value="<?php echo $guest['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Full Name</label>
                                                <input type="text" name="full_name" class="form-control" value="<?php echo $guest['full_name']; ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Email</label>
                                                <input type="email" name="email" class="form-control" value="<?php echo $guest['email']; ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Phone</label>
                                                <input type="tel" name="phone" class="form-control" value="<?php echo $guest['phone']; ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Address</label>
                                                <textarea name="address" class="form-control" rows="2"><?php echo $guest['address']; ?></textarea>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-6">
                                                    <label class="form-label">ID Proof Type</label>
                                                    <select name="id_proof_type" class="form-select">
                                                        <option value="Aadhar" <?php echo $guest['id_proof_type'] == 'Aadhar' ? 'selected' : ''; ?>>Aadhar</option>
                                                        <option value="PAN" <?php echo $guest['id_proof_type'] == 'PAN' ? 'selected' : ''; ?>>PAN</option>
                                                        <option value="Passport" <?php echo $guest['id_proof_type'] == 'Passport' ? 'selected' : ''; ?>>Passport</option>
                                                        <option value="Driving License" <?php echo $guest['id_proof_type'] == 'Driving License' ? 'selected' : ''; ?>>Driving License</option>
                                                        <option value="Voter ID" <?php echo $guest['id_proof_type'] == 'Voter ID' ? 'selected' : ''; ?>>Voter ID</option>
                                                    </select>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label">ID Number</label>
                                                    <input type="text" name="id_proof_number" class="form-control" value="<?php echo $guest['id_proof_number']; ?>">
                                                </div>
                                            </div>
                                            <div class="mb-3 mt-3">
                                                <label class="form-label">Nationality</label>
                                                <input type="text" name="nationality" class="form-control" value="<?php echo $guest['nationality']; ?>">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_guest" class="btn btn-primary">Update Guest</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Guest Modal -->
    <div class="modal fade" id="addGuestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New Guest</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone *</label>
                            <input type="tel" name="phone" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label">ID Proof Type</label>
                                <select name="id_proof_type" class="form-select">
                                    <option value="Aadhar">Aadhar Card</option>
                                    <option value="PAN">PAN Card</option>
                                    <option value="Passport">Passport</option>
                                    <option value="Driving License">Driving License</option>
                                    <option value="Voter ID">Voter ID</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">ID Number</label>
                                <input type="text" name="id_proof_number" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3 mt-3">
                            <label class="form-label">Nationality</label>
                            <input type="text" name="nationality" class="form-control" value="Indian">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_guest" class="btn btn-primary"><i class="fas fa-save me-2"></i>Add Guest</button>
                    </div>
                </form>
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