<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = sanitize($_POST['full_name']);
    $phone = sanitize($_POST['phone']);

    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
        $error = 'All fields are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if username or email exists
        $db->query("SELECT id FROM users WHERE username = :username OR email = :email");
        $db->bind(':username', $username);
        $db->bind(':email', $email);
        $db->execute();

        if ($db->rowCount() > 0) {
            $error = 'Username or email already exists.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $db->query("INSERT INTO users (username, email, password, full_name, phone, role) 
                       VALUES (:username, :email, :password, :full_name, :phone, 'manager')");
            $db->bind(':username', $username);
            $db->bind(':email', $email);
            $db->bind(':password', $hashed_password);
            $db->bind(':full_name', $full_name);
            $db->bind(':phone', $phone);

            if ($db->execute()) {
                $success = 'Account created successfully! Please login.';
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo APP_NAME; ?></title>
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


        body {
            background: linear-gradient(135deg, #0d7377 0%, #0a5c5f 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .register-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(15, 23, 42, 0.3);
            padding: 50px;
            max-width: 500px;
            width: 100%;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
        }
        .form-control:focus {
            border-color: #0d7377;
            box-shadow: 0 0 0 3px rgba(13, 115, 119, 0.1);
        }
        .btn-register {
            background: linear-gradient(135deg, #0d7377 0%, #0a5c5f 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
        }
        .input-group-text {
            background: transparent;
            border: 2px solid #e2e8f0;
            border-right: none;
            border-radius: 10px 0 0 10px;
        }
        .input-group .form-control {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="text-center mb-4">
            <i class="fas fa-user-plus fa-3x text-primary mb-3"></i>
            <h3>Create Your Account</h3>
            <p class="text-muted">Join <?php echo APP_NAME; ?></p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <a href="login.php" class="alert-link">Click here to login</a>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label fw-bold">Full Name</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                    <input type="text" name="full_name" class="form-control" placeholder="Enter your full name" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-at text-muted"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Choose a username" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope text-muted"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Phone Number</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-phone text-muted"></i></span>
                    <input type="tel" name="phone" class="form-control" placeholder="Enter mobile number" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Create password (min 6 chars)" required>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-bold">Confirm Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-register btn-primary w-100 text-white mb-3">
                <i class="fas fa-user-plus me-2"></i>Create Account
            </button>
        </form>

        <div class="text-center">
            <p class="text-muted">Already have an account? <a href="login.php" style="color: #0d7377;">Login here</a></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>