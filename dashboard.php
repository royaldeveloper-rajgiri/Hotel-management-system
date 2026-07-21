<?php
require_once 'config.php';
requireLogin();

// Get dashboard statistics
$db->query("SELECT COUNT(*) as total FROM rooms");
$totalRooms = $db->single()['total'];

$db->query("SELECT COUNT(*) as occupied FROM rooms WHERE status = 'occupied'");
$occupiedRooms = $db->single()['occupied'];

$db->query("SELECT COUNT(*) as available FROM rooms WHERE status = 'available'");
$availableRooms = $db->single()['available'];

$db->query("SELECT COUNT(*) as total FROM bookings WHERE DATE(created_at) = CURDATE()");
$todayBookings = $db->single()['total'];

$db->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM bills WHERE DATE(bill_date) = CURDATE() AND status = 'paid'");
$todayRevenue = $db->single()['total'];

$db->query("SELECT COUNT(*) as total FROM staff WHERE status = 'active'");
$totalStaff = $db->single()['total'];

$db->query("SELECT COUNT(*) as pending FROM salary_payments WHERE status = 'pending' AND month = MONTH(CURDATE()) AND year = YEAR(CURDATE())");
$pendingSalaries = $db->single()['pending'];

// Monthly revenue for chart
$db->query("SELECT DATE_FORMAT(bill_date, '%Y-%m') as month, SUM(total_amount) as revenue 
            FROM bills WHERE status = 'paid' AND bill_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY month ORDER BY month");
$monthlyRevenue = $db->resultSet();

// Monthly food revenue for chart
$db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(final_amount) as revenue 
            FROM food_orders WHERE payment_status = 'paid' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY month ORDER BY month");
$monthlyFoodRevenue = $db->resultSet();

// Recent bookings
$db->query("SELECT b.*, g.full_name as guest_name, r.room_number 
            FROM bookings b 
            JOIN guests g ON b.guest_id = g.id 
            JOIN rooms r ON b.room_id = r.id 
            ORDER BY b.created_at DESC LIMIT 5");
$recentBookings = $db->resultSet();

// Recent bills
$db->query("SELECT b.*, bk.guest_id, g.full_name as guest_name 
            FROM bills b 
            JOIN bookings bk ON b.booking_id = bk.id 
            JOIN guests g ON bk.guest_id = g.id 
            ORDER BY b.created_at DESC LIMIT 5");
$recentBills = $db->resultSet();

// Notifications
$db->query("SELECT * FROM notifications WHERE user_id = :uid OR user_id IS NULL ORDER BY created_at DESC LIMIT 5");
$db->bind(':uid', $_SESSION['user_id']);
$notifications = $db->resultSet();

$flash = flashMessage('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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


        :root {
            --sidebar-width: 260px;
            --primary: #0d7377;
            --secondary: #0a5c5f;
        }
        body { background: #f0f7f7; font-family: 'Segoe UI', sans-serif; }

        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            color: white;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s;
        }
        .sidebar-brand {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        .sidebar-brand i { font-size: 40px; color: var(--primary); }
        .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 14px 25px;
            border-left: 4px solid transparent;
            transition: all 0.3s;
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        .nav-link:hover, .nav-link.active {
            color: white;
            background: rgba(13, 115, 119, 0.1);
            border-left-color: var(--primary);
        }
        .nav-link i { width: 25px; margin-right: 10px; }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
        }

        .topbar {
            background: white;
            padding: 15px 25px;
            border-radius: 15px;
            box-shadow: 0 2px 20px rgba(15, 23, 42, 0.05);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05);
            transition: all 0.3s;
            border: none;
            position: relative;
            overflow: hidden;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(15, 23, 42, 0.1); }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
        }
        .stat-card.primary::before { background: linear-gradient(to bottom, #0d7377, #0a5c5f); }
        .stat-card.success::before { background: linear-gradient(to bottom, #0d7377, #14ffec); }
        .stat-card.warning::before { background: linear-gradient(to bottom, #f59e0b, #f43f5e); }
        .stat-card.info::before { background: linear-gradient(to bottom, #0ea5e9, #14ffec); }
        .stat-card.danger::before { background: linear-gradient(to bottom, #f43f5e, #f59e0b); }
        .stat-card.dark::before { background: linear-gradient(to bottom, #334155, #0f172a); }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        .stat-icon.primary { background: linear-gradient(135deg, #0d7377, #0a5c5f); color: white; }
        .stat-icon.success { background: linear-gradient(135deg, #0d7377, #14ffec); color: white; }
        .stat-icon.warning { background: linear-gradient(135deg, #f59e0b, #f43f5e); color: white; }
        .stat-icon.info { background: linear-gradient(135deg, #0ea5e9, #14ffec); color: white; }
        .stat-icon.danger { background: linear-gradient(135deg, #f43f5e, #f59e0b); color: white; }
        .stat-icon.dark { background: linear-gradient(135deg, #334155, #0f172a); color: white; }

        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05);
        }

        .table-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05);
        }
        .table-card table { margin-bottom: 0; }
        .table-card th { background: #f1f5f9; font-weight: 600; border: none; }
        .table-card td { border: none; padding: 15px 12px; vertical-align: middle; }
        .table-card tbody tr:hover { background: #f1f5f9; }

        .badge-custom {
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-paid { background: #d1fae5; color: #064e3b; }
        .badge-pending { background: #fef3c7; color: #78350f; }
        .badge-unpaid { background: #ffe4e6; color: #881337; }
        .badge-confirmed { background: #e0f2fe; color: #0c4a6e; }
        .badge-checked { background: #d1fae5; color: #064e3b; }

        .notification-dropdown {
            max-height: 300px;
            overflow-y: auto;
        }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-hotel"></i>
            <h5 class="mt-2 mb-0">Royal Hotel</h5>
            <small class="text-muted">Management System</small>
        </div>

        <nav class="mt-3">
            <a href="dashboard.php" class="nav-link active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="rooms.php" class="nav-link">
                <i class="fas fa-bed"></i> Room Management
            </a>
            <a href="bookings.php" class="nav-link">
                <i class="fas fa-calendar-check"></i> Bookings
            </a>
            <a href="guests.php" class="nav-link">
                <i class="fas fa-users"></i> Guests
            </a>
            <a href="billing.php" class="nav-link">
                <i class="fas fa-file-invoice-dollar"></i> Billing
            </a>
            <a href="food-management.php" class="nav-link">
                <i class="fas fa-utensils"></i> Food & Restaurant
            </a>
            <a href="staff.php" class="nav-link">
                <i class="fas fa-user-tie"></i> Staff Management
            </a>
            <a href="salary.php" class="nav-link">
                <i class="fas fa-money-bill-wave"></i> Salary & Payroll
            </a>
            <a href="gst-reports.php" class="nav-link">
                <i class="fas fa-chart-bar"></i> GST Reports
            </a>
            <a href="profit-loss.php" class="nav-link">
                <i class="fas fa-chart-line"></i> Profit & Loss
            </a>
            <a href="payments.php" class="nav-link">
                <i class="fas fa-credit-card"></i> Payment Gateway
            </a>
            <a href="notifications.php" class="nav-link">
                <i class="fas fa-bell"></i> Notifications
            </a>
            <a href="settings.php" class="nav-link">
                <i class="fas fa-cog"></i> Settings
            </a>
            <a href="logout.php" class="nav-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar">
            <div class="d-flex align-items-center">
                <button class="btn btn-sm btn-outline-secondary d-md-none me-3" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h4 class="mb-0">Dashboard</h4>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="dropdown">
                    <button class="btn btn-light position-relative" data-bs-toggle="dropdown">
                        <i class="fas fa-bell"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo count($notifications); ?>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notification-dropdown p-0" style="width: 350px;">
                        <div class="p-3 border-bottom">
                            <h6 class="mb-0">Notifications</h6>
                        </div>
                        <?php foreach ($notifications as $notif): ?>
                        <div class="p-3 border-bottom">
                            <small class="text-muted"><?php echo formatDate($notif['created_at'], 'd M Y H:i'); ?></small>
                            <p class="mb-0 mt-1"><?php echo $notif['message']; ?></p>
                        </div>
                        <?php endforeach; ?>
                        <div class="p-2 text-center">
                            <a href="notifications.php" class="text-decoration-none small">View All</a>
                        </div>
                    </div>
                </div>
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle fa-lg"></i>
                        <span><?php echo $_SESSION['full_name']; ?></span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a>
                        <a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['class']; ?> alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo $flash['message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card primary">
                    <div class="stat-icon primary"><i class="fas fa-bed"></i></div>
                    <h3 class="mb-1"><?php echo $totalRooms; ?></h3>
                    <p class="text-muted mb-0">Total Rooms</p>
                    <small class="text-success"><i class="fas fa-arrow-up"></i> <?php echo $availableRooms; ?> Available</small>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card success">
                    <div class="stat-icon success"><i class="fas fa-calendar-check"></i></div>
                    <h3 class="mb-1"><?php echo $todayBookings; ?></h3>
                    <p class="text-muted mb-0">Today's Bookings</p>
                    <small class="text-success"><i class="fas fa-plus"></i> New today</small>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card warning">
                    <div class="stat-icon warning"><i class="fas fa-rupee-sign"></i></div>
                    <h3 class="mb-1"><?php echo formatCurrency($todayRevenue); ?></h3>
                    <p class="text-muted mb-0">Today's Revenue</p>
                    <small class="text-success"><i class="fas fa-chart-line"></i> Real-time</small>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card info">
                    <div class="stat-icon info"><i class="fas fa-user-tie"></i></div>
                    <h3 class="mb-1"><?php echo $totalStaff; ?></h3>
                    <p class="text-muted mb-0">Total Staff</p>
                    <small class="text-warning"><i class="fas fa-clock"></i> <?php echo $pendingSalaries; ?> Pending Salary</small>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card danger">
                    <div class="stat-icon danger"><i class="fas fa-utensils"></i></div>
                    <h3 class="mb-1">Food</h3>
                    <p class="text-muted mb-0">Restaurant</p>
                    <small class="text-info"><i class="fas fa-concierge-bell"></i> Room Service</small>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card dark">
                    <div class="stat-icon dark"><i class="fas fa-percentage"></i></div>
                    <h3 class="mb-1">GST</h3>
                    <p class="text-muted mb-0">Reports</p>
                    <small class="text-info"><i class="fas fa-file-alt"></i> Auto Calculate</small>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="chart-container" style="height: 280px;">
                    <h5 class="mb-3"><i class="fas fa-chart-bar me-2 text-primary"></i>Revenue Overview (Last 6 Months) - Room & Food</h5>
                    <canvas id="revenueChart" height="200"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="chart-container" style="height: 280px;">
                    <h5 class="mb-3"><i class="fas fa-chart-pie me-2 text-primary"></i>Room Occupancy</h5>
                    <canvas id="occupancyChart" height="200"></canvas>
                </div>
            </div>
        </div>

        <!-- Tables Row -->
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="table-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0"><i class="fas fa-calendar-check me-2 text-primary"></i>Recent Bookings</h5>
                        <a href="bookings.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Guest</th>
                                    <th>Room</th>
                                    <th>Check In</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentBookings as $booking): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-teal text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width:35px;height:35px;font-size:14px;">
                                                <?php echo strtoupper(substr($booking['guest_name'], 0, 1)); ?>
                                            </div>
                                            <span><?php echo $booking['guest_name']; ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-secondary"><?php echo $booking['room_number']; ?></span></td>
                                    <td><?php echo formatDate($booking['check_in']); ?></td>
                                    <td><?php echo formatCurrency($booking['total_amount']); ?></td>
                                    <td>
                                        <span class="badge-custom badge-<?php echo $booking['booking_status']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $booking['booking_status'])); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="table-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Recent Bills</h5>
                        <a href="billing.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Bill #</th>
                                    <th>Guest</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentBills as $bill): ?>
                                <tr>
                                    <td><span class="fw-bold text-primary"><?php echo $bill['bill_number']; ?></span></td>
                                    <td><?php echo $bill['guest_name']; ?></td>
                                    <td><?php echo formatCurrency($bill['total_amount']); ?></td>
                                    <td><?php echo formatDate($bill['bill_date']); ?></td>
                                    <td>
                                        <span class="badge-custom badge-<?php echo $bill['status']; ?>">
                                            <?php echo ucfirst($bill['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row g-4 mt-2">
            <div class="col-12">
                <div class="chart-container">
                    <h5 class="mb-4"><i class="fas fa-bolt me-2 text-primary"></i>Quick Actions</h5>
                    <div class="row g-3">
                        <div class="col-md-3 col-6">
                            <a href="bookings.php?action=new" class="btn btn-outline-primary w-100 py-3">
                                <i class="fas fa-plus-circle fa-2x mb-2 d-block"></i>
                                New Booking
                            </a>
                        </div>
                        <div class="col-md-3 col-6">
                            <a href="billing.php?action=new" class="btn btn-outline-success w-100 py-3">
                                <i class="fas fa-file-invoice fa-2x mb-2 d-block"></i>
                                Generate Bill
                            </a>
                        </div>
                        <div class="col-md-3 col-6">
                            <a href="food-management.php?action=order" class="btn btn-outline-warning w-100 py-3">
                                <i class="fas fa-utensils fa-2x mb-2 d-block"></i>
                                Food Order
                            </a>
                        </div>
                        <div class="col-md-3 col-6">
                            <a href="staff.php?action=attendance" class="btn btn-outline-info w-100 py-3">
                                <i class="fas fa-clipboard-check fa-2x mb-2 d-block"></i>
                                Attendance
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Combined Revenue Overview Chart - Room + Food Revenue
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');

        <?php
        // Prepare room revenue data
        $roomLabels = [];
        $roomData = [];
        if (!empty($monthlyRevenue)) {
            foreach ($monthlyRevenue as $m) {
                $roomLabels[] = "'" . date('M Y', strtotime($m['month'] . '-01')) . "'";
                $roomData[] = floatval($m['revenue']);
            }
        }

        // Prepare food revenue data - align with same months
        $foodData = [];
        if (!empty($monthlyRevenue)) {
            foreach ($monthlyRevenue as $m) {
                $monthKey = $m['month'];
                $foodFound = false;
                if (!empty($monthlyFoodRevenue)) {
                    foreach ($monthlyFoodRevenue as $fm) {
                        if ($fm['month'] == $monthKey) {
                            $foodData[] = floatval($fm['revenue']);
                            $foodFound = true;
                            break;
                        }
                    }
                }
                if (!$foodFound) {
                    $foodData[] = 0;
                }
            }
        }
        ?>

        const revenueLabels = [<?php echo !empty($roomLabels) ? implode(',', $roomLabels) : "'No Data'"; ?>];
        const roomRevenueData = [<?php echo !empty($roomData) ? implode(',', $roomData) : '0'; ?>];
        const foodRevenueData = [<?php echo !empty($foodData) ? implode(',', $foodData) : '0'; ?>];

        if (roomRevenueData.length > 0 && (roomRevenueData[0] !== 0 || foodRevenueData[0] !== 0)) {
            // Create gradients
            const roomGradient = revenueCtx.createLinearGradient(0, 0, 0, 200);
            roomGradient.addColorStop(0, 'rgba(13, 115, 119, 0.9)');
            roomGradient.addColorStop(1, 'rgba(13, 115, 119, 0.4)');

            const foodGradient = revenueCtx.createLinearGradient(0, 0, 0, 200);
            foodGradient.addColorStop(0, 'rgba(250, 112, 154, 0.9)');
            foodGradient.addColorStop(1, 'rgba(250, 112, 154, 0.4)');

            new Chart(revenueCtx, {
                type: 'bar',
                data: {
                    labels: revenueLabels,
                    datasets: [
                        {
                            label: 'Room Revenue',
                            data: roomRevenueData,
                            backgroundColor: roomGradient,
                            borderColor: '#0d7377',
                            borderWidth: 1,
                            borderRadius: 4,
                            barPercentage: 0.7,
                            categoryPercentage: 0.8
                        },
                        {
                            label: 'Food Revenue',
                            data: foodRevenueData,
                            backgroundColor: foodGradient,
                            borderColor: '#f43f5e',
                            borderWidth: 1,
                            borderRadius: 4,
                            barPercentage: 0.7,
                            categoryPercentage: 0.8
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'rectRounded',
                                padding: 15,
                                font: { size: 12 }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.8)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            cornerRadius: 6,
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ₹' + context.parsed.y.toLocaleString('en-IN');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            stacked: false,
                            grid: { 
                                color: 'rgba(15, 23, 42, 0.05)',
                                drawBorder: false
                            },
                            ticks: {
                                callback: function(value) {
                                    return '₹' + (value >= 1000 ? (value/1000) + 'k' : value);
                                },
                                font: { size: 10 }
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: {
                                font: { size: 10 }
                            }
                        }
                    },
                    animation: {
                        duration: 1000,
                        easing: 'easeOutQuart'
                    }
                }
            });
        } else {
            revenueCtx.font = 'bold 14px Segoe UI';
            revenueCtx.fillStyle = '#999';
            revenueCtx.textAlign = 'center';
            revenueCtx.fillText('No revenue data available', revenueCtx.canvas.width / 2, revenueCtx.canvas.height / 2);
        }

        // Occupancy Chart
        const occupancyCtx = document.getElementById('occupancyChart').getContext('2d');
        const occData = [<?php echo intval($occupiedRooms); ?>, <?php echo intval($availableRooms); ?>, <?php echo max(0, intval($totalRooms) - intval($occupiedRooms) - intval($availableRooms)); ?>];
        const occTotal = occData.reduce((a, b) => a + b, 0);

        if (occTotal > 0) {
            new Chart(occupancyCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Occupied', 'Available', 'Maintenance'],
                    datasets: [{
                        data: occData,
                        backgroundColor: ['#f43f5e', '#14ffec', '#f59e0b'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { padding: 20, usePointStyle: true }
                        }
                    }
                }
            });
        } else {
            occupancyCtx.font = '14px Arial';
            occupancyCtx.fillStyle = '#999';
            occupancyCtx.textAlign = 'center';
            occupancyCtx.fillText('No room data', occupancyCtx.canvas.width / 2, occupancyCtx.canvas.height / 2);
        }

        // Sidebar Toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
    </script>
</body>
</html>