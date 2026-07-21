<?php
require_once 'config.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$booking_id = $_GET['booking'] ?? 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['generate_bill'])) {
        $booking_id = intval($_POST['booking_id']);
        $subtotal = floatval($_POST['subtotal']);
        $discount = floatval($_POST['discount'] ?? 0);

        // Calculate GST
        $gstData = calculateGST($subtotal - $discount);
        $total_amount = $gstData['total'] - $discount;

        $bill_number = generateBillNumber();

        $db->query("INSERT INTO bills (booking_id, bill_number, subtotal, gst_rate, gst_amount, cgst_amount, sgst_amount, discount, total_amount, bill_date) 
                   VALUES (:booking_id, :bill_number, :subtotal, :gst_rate, :gst_amount, :cgst_amount, :sgst_amount, :discount, :total_amount, CURDATE())");
        $db->bind(':booking_id', $booking_id);
        $db->bind(':bill_number', $bill_number);
        $db->bind(':subtotal', $subtotal);
        $db->bind(':gst_rate', GST_RATE);
        $db->bind(':gst_amount', $gstData['gst']);
        $db->bind(':cgst_amount', $gstData['cgst']);
        $db->bind(':sgst_amount', $gstData['sgst']);
        $db->bind(':discount', $discount);
        $db->bind(':total_amount', $total_amount);

        if ($db->execute()) {
            $bill_id = $db->lastInsertId();

            // Add bill items
            if (isset($_POST['items'])) {
                foreach ($_POST['items'] as $item) {
                    $db->query("INSERT INTO bill_items (bill_id, description, quantity, unit_price, total_price, item_type) 
                               VALUES (:bill_id, :desc, :qty, :price, :total, :type)");
                    $db->bind(':bill_id', $bill_id);
                    $db->bind(':desc', sanitize($item['description']));
                    $db->bind(':qty', intval($item['quantity']));
                    $db->bind(':price', floatval($item['unit_price']));
                    $db->bind(':total', floatval($item['total_price']));
                    $db->bind(':type', sanitize($item['type']));
                    $db->execute();
                }
            }

            flashMessage('success', 'Bill generated successfully! Bill #: ' . $bill_number);
            redirect('billing.php');
        }
    }

    if (isset($_POST['process_payment'])) {
        $bill_id = intval($_POST['bill_id']);
        $paid_amount = floatval($_POST['paid_amount']);
        $payment_method = sanitize($_POST['payment_method']);
        $transaction_id = sanitize($_POST['transaction_id'] ?? '');

        $db->query("UPDATE bills SET paid_amount = paid_amount + :paid, payment_method = :method, transaction_id = :trans_id,
                   status = CASE WHEN paid_amount + :paid2 >= total_amount THEN 'paid' ELSE 'partial' END
                   WHERE id = :id");
        $db->bind(':paid', $paid_amount);
        $db->bind(':method', $payment_method);
        $db->bind(':trans_id', $transaction_id);
        $db->bind(':paid2', $paid_amount);
        $db->bind(':id', $bill_id);
        $db->execute();

        flashMessage('success', 'Payment processed successfully!');
        redirect('billing.php');
    }
}

// Get all bills with details
$db->query("SELECT b.*, bk.guest_id, g.full_name as guest_name, g.phone as guest_phone,
            r.room_number, r.room_type,
            DATEDIFF(bk.check_out, bk.check_in) as nights
            FROM bills b
            JOIN bookings bk ON b.booking_id = bk.id
            JOIN guests g ON bk.guest_id = g.id
            JOIN rooms r ON bk.room_id = r.id
            ORDER BY b.created_at DESC");
$bills = $db->resultSet();

// Get pending bookings for billing
$db->query("SELECT b.*, g.full_name as guest_name, r.room_number, r.price_per_night,
            DATEDIFF(b.check_out, b.check_in) as nights
            FROM bookings b
            JOIN guests g ON b.guest_id = g.id
            JOIN rooms r ON b.room_id = r.id
            WHERE b.booking_status IN ('checked_in', 'checked_out')
            AND b.id NOT IN (SELECT booking_id FROM bills WHERE status != 'cancelled')
            ORDER BY b.check_out DESC");
$pendingBills = $db->resultSet();

// Get bill statistics
$db->query("SELECT 
            COUNT(*) as total_bills,
            SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_bills,
            SUM(CASE WHEN status = 'unpaid' THEN 1 ELSE 0 END) as unpaid_bills,
            SUM(CASE WHEN status = 'partial' THEN 1 ELSE 0 END) as partial_bills,
            SUM(CASE WHEN DATE(bill_date) = CURDATE() THEN total_amount ELSE 0 END) as today_total,
            SUM(total_amount) as grand_total
            FROM bills");
$billStats = $db->single();

$flash = flashMessage('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing - <?php echo APP_NAME; ?></title>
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
        .bill-card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); }
        .bill-header { border-bottom: 2px solid #0d7377; padding-bottom: 20px; margin-bottom: 20px; }
        .bill-item-row { padding: 10px 0; border-bottom: 1px dashed #e2e8f0; }
        .gst-breakdown { background: #f1f5f9; padding: 15px; border-radius: 10px; margin: 15px 0; }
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
            <a href="billing.php" class="nav-link active"><i class="fas fa-file-invoice-dollar"></i> Billing</a>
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
                <h4 class="mb-0"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Billing & Invoices</h4>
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
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <h3 class="text-primary"><?php echo $billStats['total_bills']; ?></h3>
                    <p class="text-muted mb-0">Total Bills</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <h3 class="text-success"><?php echo formatCurrency($billStats['today_total']); ?></h3>
                    <p class="text-muted mb-0">Today's Revenue</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <h3 class="text-warning"><?php echo $billStats['unpaid_bills'] + $billStats['partial_bills']; ?></h3>
                    <p class="text-muted mb-0">Pending Payments</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <h3 class="text-info"><?php echo formatCurrency($billStats['grand_total']); ?></h3>
                    <p class="text-muted mb-0">Grand Total</p>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">All Bills</h5>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateBillModal">
                <i class="fas fa-plus me-2"></i>Generate Bill
            </button>
        </div>

        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Bill #</th>
                            <th>Guest</th>
                            <th>Room</th>
                            <th>Subtotal</th>
                            <th>GST (<?php echo GST_RATE; ?>%)</th>
                            <th>Total</th>
                            <th>Paid</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bills as $bill): ?>
                        <tr>
                            <td><strong class="text-primary"><?php echo $bill['bill_number']; ?></strong></td>
                            <td>
                                <?php echo $bill['guest_name']; ?><br>
                                <small class="text-muted"><?php echo $bill['guest_phone']; ?></small>
                            </td>
                            <td><span class="badge bg-secondary"><?php echo $bill['room_number']; ?></span></td>
                            <td><?php echo formatCurrency($bill['subtotal']); ?></td>
                            <td>
                                <small>CGST: <?php echo formatCurrency($bill['cgst_amount']); ?></small><br>
                                <small>SGST: <?php echo formatCurrency($bill['sgst_amount']); ?></small>
                            </td>
                            <td><strong><?php echo formatCurrency($bill['total_amount']); ?></strong></td>
                            <td><?php echo formatCurrency($bill['paid_amount']); ?></td>
                            <td>
                                <?php if ($bill['status'] == 'paid'): ?>
                                <span class="badge bg-success">Paid</span>
                                <?php elseif ($bill['status'] == 'partial'): ?>
                                <span class="badge bg-warning">Partial</span>
                                <?php else: ?>
                                <span class="badge bg-danger">Unpaid</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="print-bill.php?id=<?php echo $bill['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    <?php if ($bill['status'] != 'paid'): ?>
                                    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#paymentModal<?php echo $bill['id']; ?>">
                                        <i class="fas fa-rupee-sign"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <!-- Payment Modal -->
                        <div class="modal fade" id="paymentModal<?php echo $bill['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header bg-success text-white">
                                        <h5 class="modal-title"><i class="fas fa-rupee-sign me-2"></i>Process Payment</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="bill_id" value="<?php echo $bill['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Total Amount</label>
                                                <input type="text" class="form-control" value="<?php echo formatCurrency($bill['total_amount']); ?>" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Already Paid</label>
                                                <input type="text" class="form-control" value="<?php echo formatCurrency($bill['paid_amount']); ?>" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Remaining Amount</label>
                                                <input type="text" class="form-control" value="<?php echo formatCurrency($bill['total_amount'] - $bill['paid_amount']); ?>" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Payment Amount *</label>
                                                <input type="number" name="paid_amount" class="form-control" step="0.01" max="<?php echo $bill['total_amount'] - $bill['paid_amount']; ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Payment Method</label>
                                                <select name="payment_method" class="form-select" required>
                                                    <option value="cash">Cash</option>
                                                    <option value="card">Card</option>
                                                    <option value="upi">UPI</option>
                                                    <option value="netbanking">Net Banking</option>
                                                    <option value="wallet">Wallet</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Transaction ID</label>
                                                <input type="text" name="transaction_id" class="form-control" placeholder="Optional">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="process_payment" class="btn btn-success"><i class="fas fa-check me-2"></i>Process Payment</button>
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

    <!-- Generate Bill Modal -->
    <div class="modal fade" id="generateBillModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-file-invoice me-2"></i>Generate New Bill</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="billForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Booking *</label>
                            <select name="booking_id" class="form-select" id="bookingSelect" required>
                                <option value="">Select a booking</option>
                                <?php foreach ($pendingBills as $pb): 
                                    $roomTotal = $pb['price_per_night'] * $pb['nights'];
                                ?>
                                <option value="<?php echo $pb['id']; ?>" data-nights="<?php echo $pb['nights']; ?>" data-price="<?php echo $pb['price_per_night']; ?>" data-guest="<?php echo $pb['guest_name']; ?>" data-room="<?php echo $pb['room_number']; ?>">
                                    <?php echo $pb['guest_name']; ?> - Room <?php echo $pb['room_number']; ?> (<?php echo $pb['nights']; ?> nights @ <?php echo formatCurrency($pb['price_per_night']); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="billPreview" style="display:none;">
                            <h6 class="text-primary mb-3"><i class="fas fa-list me-2"></i>Bill Items</h6>
                            <div id="billItems">
                                <div class="row g-2 bill-item">
                                    <div class="col-md-5">
                                        <input type="text" name="items[0][description]" class="form-control" value="Room Charges" readonly>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" name="items[0][quantity]" class="form-control qty" value="1" min="1" id="roomNights">
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" name="items[0][unit_price]" class="form-control price" step="0.01" id="roomPrice">
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" name="items[0][total_price]" class="form-control total" step="0.01" id="roomTotal" readonly>
                                    </div>
                                    <div class="col-md-1">
                                        <input type="hidden" name="items[0][type]" value="room">
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addItem()">
                                <i class="fas fa-plus me-1"></i>Add Item
                            </button>

                            <div class="row mt-4">
                                <div class="col-md-6 offset-md-6">
                                    <div class="gst-breakdown">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Subtotal:</span>
                                            <strong id="subtotalDisplay">₹0.00</strong>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Discount:</span>
                                            <input type="number" name="discount" class="form-control form-control-sm" style="width:100px;" value="0" step="0.01" id="discountInput">
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>CGST (<?php echo CGST_RATE; ?>%):</span>
                                            <span id="cgstDisplay">₹0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>SGST (<?php echo SGST_RATE; ?>%):</span>
                                            <span id="sgstDisplay">₹0.00</span>
                                        </div>
                                        <hr>
                                        <div class="d-flex justify-content-between">
                                            <span class="h5">Total:</span>
                                            <strong class="h5 text-primary" id="totalDisplay">₹0.00</strong>
                                        </div>
                                    </div>
                                    <input type="hidden" name="subtotal" id="subtotalInput">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="generate_bill" class="btn btn-primary"><i class="fas fa-file-invoice me-2"></i>Generate Bill</button>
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

        const gstRate = <?php echo GST_RATE; ?>;
        const cgstRate = <?php echo CGST_RATE; ?>;
        const sgstRate = <?php echo SGST_RATE; ?>;

        document.getElementById('bookingSelect').addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            if (this.value) {
                document.getElementById('billPreview').style.display = 'block';
                document.getElementById('roomNights').value = option.dataset.nights;
                document.getElementById('roomPrice').value = option.dataset.price;
                calculateTotals();
            } else {
                document.getElementById('billPreview').style.display = 'none';
            }
        });

        function calculateTotals() {
            let subtotal = 0;
            document.querySelectorAll('.bill-item').forEach(row => {
                const qty = parseFloat(row.querySelector('.qty').value) || 0;
                const price = parseFloat(row.querySelector('.price').value) || 0;
                const total = qty * price;
                row.querySelector('.total').value = total.toFixed(2);
                subtotal += total;
            });

            const discount = parseFloat(document.getElementById('discountInput').value) || 0;
            const taxableAmount = Math.max(0, subtotal - discount);
            const cgst = taxableAmount * cgstRate / 100;
            const sgst = taxableAmount * sgstRate / 100;
            const total = taxableAmount + cgst + sgst;

            document.getElementById('subtotalDisplay').textContent = '₹' + subtotal.toFixed(2);
            document.getElementById('cgstDisplay').textContent = '₹' + cgst.toFixed(2);
            document.getElementById('sgstDisplay').textContent = '₹' + sgst.toFixed(2);
            document.getElementById('totalDisplay').textContent = '₹' + total.toFixed(2);
            document.getElementById('subtotalInput').value = subtotal.toFixed(2);
        }

        document.getElementById('discountInput').addEventListener('input', calculateTotals);

        let itemCount = 1;
        function addItem() {
            const container = document.getElementById('billItems');
            const div = document.createElement('div');
            div.className = 'row g-2 bill-item mt-2';
            div.innerHTML = `
                <div class="col-md-5">
                    <input type="text" name="items[${itemCount}][description]" class="form-control" placeholder="Item description" required>
                </div>
                <div class="col-md-2">
                    <input type="number" name="items[${itemCount}][quantity]" class="form-control qty" value="1" min="1" onchange="calculateTotals()">
                </div>
                <div class="col-md-2">
                    <input type="number" name="items[${itemCount}][unit_price]" class="form-control price" step="0.01" value="0" onchange="calculateTotals()">
                </div>
                <div class="col-md-2">
                    <input type="number" name="items[${itemCount}][total_price]" class="form-control total" step="0.01" readonly>
                </div>
                <div class="col-md-1">
                    <input type="hidden" name="items[${itemCount}][type]" value="other">
                    <button type="button" class="btn btn-sm btn-danger" onclick="this.closest('.bill-item').remove(); calculateTotals();"><i class="fas fa-trash"></i></button>
                </div>
            `;
            container.appendChild(div);
            itemCount++;
        }

        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('qty') || e.target.classList.contains('price')) {
                calculateTotals();
            }
        });
    </script>
</body>
</html>