<?php
require_once 'config.php';
requireLogin();

$bill_id = intval($_GET['id'] ?? 0);

// Get bill details
$db->query("SELECT b.*, bk.check_in, bk.check_out, bk.adults, bk.children,
            g.full_name as guest_name, g.phone as guest_phone, g.email as guest_email, g.address as guest_address,
            r.room_number, r.room_type, r.price_per_night,
            h.name as hotel_name, h.address as hotel_address, h.phone as hotel_phone, h.email as hotel_email, h.gst_number, h.logo as hotel_logo
            FROM bills b
            JOIN bookings bk ON b.booking_id = bk.id
            JOIN guests g ON bk.guest_id = g.id
            JOIN rooms r ON bk.room_id = r.id
            JOIN hotels h ON r.hotel_id = h.id
            WHERE b.id = :id");
$db->bind(':id', $bill_id);
$bill = $db->single();

// Get bill items
$db->query("SELECT * FROM bill_items WHERE bill_id = :id");
$db->bind(':id', $bill_id);
$items = $db->resultSet();

if (!$bill) {
    die('Bill not found');
}

$nights = (new DateTime($bill['check_in']))->diff(new DateTime($bill['check_out']))->days;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill #<?php echo $bill['bill_number']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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


        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .bill-container { box-shadow: none; border: 1px solid #e2e8f0; }
        }
        body { background: #f0f7f7; padding: 20px; }
        .bill-container { max-width: 800px; margin: 0 auto; background: white; padding: 40px; box-shadow: 0 0 30px rgba(15, 23, 42, 0.1); }
        .bill-header { border-bottom: 3px solid #0d7377; padding-bottom: 20px; margin-bottom: 30px; }
        .hotel-info h2 { color: #0d7377; margin-bottom: 5px; }
        .bill-title { font-size: 28px; color: #1e293b; font-weight: bold; }
        .bill-number { color: #0d7377; font-size: 18px; }
        .info-box { background: #f1f5f9; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .table th { background: #0d7377; color: white; }
        .total-section { background: linear-gradient(135deg, #0d7377 0%, #0a5c5f 100%); color: white; padding: 20px; border-radius: 10px; margin-top: 20px; }
        .gst-box { background: #f1f5f9; padding: 15px; border-radius: 10px; margin: 15px 0; border-left: 4px solid #0d7377; }
        .signature-area { margin-top: 60px; border-top: 2px dashed #0d7377; padding-top: 30px; }
        .hotel-logo { 
            width: auto; 
            height: auto; 
            min-width: 70px;
            min-height: 70px;
            background: linear-gradient(135deg, #0d7377, #0a5c5f); 
            border-radius: 15px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            color: white; 
            overflow: hidden;
        }
        .hotel-logo img {
            max-width: 100px;
            max-height: 80px;
            object-fit: contain;
        }
        @media print {
            .hotel-logo img {
                display: block !important;
                max-width: 100px !important;
                max-height: 80px !important;
            }
        }
        .hotel-stamp {
            border: 2px dashed #0d7377;
            border-radius: 10px;
            padding: 15px;
            display: inline-block;
        }
        .signature-line {
            border-bottom: 1px solid #1e293b !important;
        }
    </style>
</head>
<body>
    <div class="bill-container">
        <div class="no-print text-center mb-4">
            <button onclick="window.print()" class="btn btn-primary btn-lg">
                <i class="fas fa-print me-2"></i>Print Bill
            </button>
            <a href="billing.php" class="btn btn-secondary btn-lg ms-2">Back</a>
        </div>

        <div class="bill-header">
            <div class="row">
                <div class="col-md-6 hotel-info">
                    <div class="d-flex align-items-center mb-3">
                        <div class="hotel-logo me-3">
                            <?php 
                            $logoPath = $bill['hotel_logo'] ?? '';
                            $logoExists = false;
                            if (!empty($logoPath)) {
                                $checkPaths = [
                                    __DIR__ . '/' . $logoPath,
                                    dirname(__DIR__) . '/' . $logoPath,
                                    $_SERVER['DOCUMENT_ROOT'] . '/' . $logoPath
                                ];
                                foreach ($checkPaths as $lp) {
                                    if (file_exists($lp)) {
                                        $logoExists = true;
                                        break;
                                    }
                                }
                            }
                            if ($logoExists): 
                            ?>
                                <img src="<?php echo $logoPath; ?>" alt="Hotel Logo" style="max-width: 100px; max-height: 80px; border-radius: 8px;">
                            <?php else: ?>
                                <i class="fas fa-hotel fa-3x text-primary"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <h2 class="mb-0"><?php echo $bill['hotel_name']; ?></h2>
                            <small class="text-muted">Luxury Hotel & Resorts</small>
                        </div>
                    </div>
                    <p class="mb-1"><?php echo nl2br($bill['hotel_address']); ?></p>
                    <p class="mb-1"><i class="fas fa-phone me-1"></i> <?php echo $bill['hotel_phone']; ?></p>
                    <p class="mb-1"><i class="fas fa-envelope me-1"></i> <?php echo $bill['hotel_email']; ?></p>
                    <p class="mb-0"><strong>GSTIN:</strong> <?php echo $bill['gst_number']; ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <div class="bill-title">TAX INVOICE</div>
                    <div class="bill-number"><?php echo $bill['bill_number']; ?></div>
                    <p class="mt-2"><strong>Date:</strong> <?php echo formatDate($bill['bill_date']); ?></p>
                    <p class="mb-0"><strong>Status:</strong> 
                        <?php if ($bill['status'] == 'paid'): ?>
                        <span class="badge bg-success">PAID</span>
                        <?php elseif ($bill['status'] == 'partial'): ?>
                        <span class="badge bg-warning">PARTIAL</span>
                        <?php else: ?>
                        <span class="badge bg-danger">UNPAID</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-6">
                <div class="info-box">
                    <h6 class="text-primary mb-3"><i class="fas fa-user me-2"></i>Bill To:</h6>
                    <p class="mb-1"><strong><?php echo $bill['guest_name']; ?></strong></p>
                    <p class="mb-1"><?php echo $bill['guest_address']; ?></p>
                    <p class="mb-1"><i class="fas fa-phone me-1"></i> <?php echo $bill['guest_phone']; ?></p>
                    <p class="mb-0"><i class="fas fa-envelope me-1"></i> <?php echo $bill['guest_email']; ?></p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="info-box">
                    <h6 class="text-primary mb-3"><i class="fas fa-bed me-2"></i>Booking Details:</h6>
                    <p class="mb-1"><strong>Room:</strong> <?php echo $bill['room_number']; ?> (<?php echo ucfirst($bill['room_type']); ?>)</p>
                    <p class="mb-1"><strong>Check In:</strong> <?php echo formatDate($bill['check_in']); ?></p>
                    <p class="mb-1"><strong>Check Out:</strong> <?php echo formatDate($bill['check_out']); ?></p>
                    <p class="mb-1"><strong>Nights:</strong> <?php echo $nights; ?></p>
                    <p class="mb-0"><strong>Guests:</strong> <?php echo $bill['adults']; ?> Adults, <?php echo $bill['children']; ?> Children</p>
                </div>
            </div>
        </div>

        <h6 class="text-primary mb-3"><i class="fas fa-list me-2"></i>Bill Items</h6>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Description</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Unit Price</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; foreach ($items as $item): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><?php echo $item['description']; ?></td>
                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                    <td class="text-end"><?php echo formatCurrency($item['unit_price']); ?></td>
                    <td class="text-end"><?php echo formatCurrency($item['total_price']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="row">
            <div class="col-md-6">
                <div class="gst-box">
                    <h6 class="mb-3">GST Breakdown</h6>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <strong><?php echo formatCurrency($bill['subtotal']); ?></strong>
                    </div>
                    <?php if ($bill['discount'] > 0): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Discount:</span>
                        <strong class="text-danger">-<?php echo formatCurrency($bill['discount']); ?></strong>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>CGST (<?php echo CGST_RATE; ?>%):</span>
                        <span><?php echo formatCurrency($bill['cgst_amount']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>SGST (<?php echo SGST_RATE; ?>%):</span>
                        <span><?php echo formatCurrency($bill['sgst_amount']); ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span class="h5">Grand Total:</span>
                        <strong class="h5 text-primary"><?php echo formatCurrency($bill['total_amount']); ?></strong>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="total-section">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Amount:</span>
                        <strong><?php echo formatCurrency($bill['total_amount']); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Paid Amount:</span>
                        <strong><?php echo formatCurrency($bill['paid_amount']); ?></strong>
                    </div>
                    <hr style="border-color: rgba(255,255,255,0.3);">
                    <div class="d-flex justify-content-between">
                        <span class="h5">Balance:</span>
                        <strong class="h5"><?php echo formatCurrency($bill['total_amount'] - $bill['paid_amount']); ?></strong>
                    </div>
                    <?php if ($bill['payment_method']): ?>
                    <div class="mt-3">
                        <small>Payment Method: <?php echo ucfirst($bill['payment_method']); ?></small><br>
                        <?php if ($bill['transaction_id']): ?>
                        <small>Transaction ID: <?php echo $bill['transaction_id']; ?></small>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="mt-4 p-3 bg-light rounded">
            <h6 class="text-primary">Amount in Words:</h6>
            <p class="mb-0 fst-italic"><?php echo numberToWords($bill['total_amount']); ?> Rupees Only</p>
        </div>

        <div class="signature-area">
            <div class="row">
                <div class="col-md-4">
                    <div class="text-center">
                        <p class="mb-4">Guest Signature</p>
                        <div class="signature-line mx-auto" style="width: 200px; border-bottom: 1px solid #1e293b; height: 40px;"></div>
                        <p class="mt-2 text-muted small">_____________________</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="hotel-stamp mb-2">
                            <i class="fas fa-hotel fa-2x text-primary"></i>
                            <p class="mb-0 small text-primary"><?php echo $bill['hotel_name']; ?></p>
                            <p class="mb-0 small text-muted">Official Seal</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <p class="mb-4">Authorized Signature</p>
                        <div class="signature-line mx-auto" style="width: 200px; border-bottom: 1px solid #1e293b; height: 40px;"></div>
                        <p class="mt-2 text-muted small">_____________________</p>
                        <p class="mb-0 small text-muted">For <?php echo $bill['hotel_name']; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-4 text-muted">
            <small>Thank you for choosing <?php echo $bill['hotel_name']; ?>! We hope to see you again.</small><br>
            <small>This is a computer generated invoice.</small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>