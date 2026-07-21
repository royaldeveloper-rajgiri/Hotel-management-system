<?php
require_once 'config.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$selectedStaffId = intval($_GET['staff_id'] ?? 0);
$selectedMonth = $_GET['month'] ?? date('Y-m');
$message = '';

// ==================== MAINTENANCE MODE CHECK ====================
$isAdmin = (isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'superadmin']));

$maintenanceMode = false;
$settingsTableExists = false;
try {
    $db->query("SHOW TABLES LIKE 'settings'");
    $settingsTableExists = ($db->rowCount() > 0);
    if ($settingsTableExists) {
        $db->query("SELECT setting_value FROM settings WHERE setting_key = 'maintenance_mode' LIMIT 1");
        $maintenanceSetting = $db->single();
        $maintenanceMode = ($maintenanceSetting && $maintenanceSetting['setting_value'] === '1');
    }
} catch (Exception $e) {
    $maintenanceMode = false;
    $settingsTableExists = false;
}

if ($maintenanceMode && !$isAdmin) {
    redirect('maintenance.php');
    exit;
}

if ($isAdmin && isset($_POST['toggle_maintenance']) && $settingsTableExists) {
    $newStatus = $maintenanceMode ? '0' : '1';
    $db->query("UPDATE settings SET setting_value = :status WHERE setting_key = 'maintenance_mode'");
    $db->bind(':status', $newStatus);
    $db->execute();
    $statusText = $newStatus === '1' ? 'enabled' : 'disabled';
    flashMessage('success', 'Maintenance mode ' . $statusText . ' successfully!');
    redirect('salary.php');
}

// ==================== HANDLE SALARY PROCESSING ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['process_salary'])) {
        $staff_id = intval($_POST['staff_id']);
        $month = intval($_POST['month']);
        $year = intval($_POST['year']);
        $basic_salary = floatval($_POST['basic_salary']);
        $hra = floatval($_POST['hra'] ?? 0);
        $da = floatval($_POST['da'] ?? 0);
        $ta = floatval($_POST['ta'] ?? 0);
        $overtime = floatval($_POST['overtime_amount'] ?? 0);
        $bonus = floatval($_POST['bonus'] ?? 0);
        $deductions = floatval($_POST['deductions'] ?? 0);
        $advance = floatval($_POST['advance_deduction'] ?? 0);
        $pf = floatval($_POST['pf_amount'] ?? 0);
        $esi = floatval($_POST['esi_amount'] ?? 0);
        $tds = floatval($_POST['tds_amount'] ?? 0);

        $gross_salary = $basic_salary + $hra + $da + $ta + $overtime + $bonus;
        $net_salary = $gross_salary - $deductions - $advance - $pf - $esi - $tds;

        $db->query("INSERT INTO salary_payments (staff_id, month, year, basic_salary, hra, da, ta, 
                   overtime_amount, bonus, deductions, advance_deduction, pf_amount, esi_amount, tds_amount, 
                   gross_salary, net_salary) 
                   VALUES (:staff_id, :month, :year, :basic, :hra, :da, :ta, :overtime, :bonus, 
                   :deductions, :advance, :pf, :esi, :tds, :gross, :net)");
        $db->bind(':staff_id', $staff_id);
        $db->bind(':month', $month);
        $db->bind(':year', $year);
        $db->bind(':basic', $basic_salary);
        $db->bind(':hra', $hra);
        $db->bind(':da', $da);
        $db->bind(':ta', $ta);
        $db->bind(':overtime', $overtime);
        $db->bind(':bonus', $bonus);
        $db->bind(':deductions', $deductions);
        $db->bind(':advance', $advance);
        $db->bind(':pf', $pf);
        $db->bind(':esi', $esi);
        $db->bind(':tds', $tds);
        $db->bind(':gross', $gross_salary);
        $db->bind(':net', $net_salary);
        $db->execute();

        // Get staff name for message
        $db->query("SELECT full_name FROM staff WHERE id = :id");
        $db->bind(':id', $staff_id);
        $sName = $db->single();

        flashMessage('success', 'Salary processed for ' . ($sName['full_name'] ?? 'Staff') . ' on ' . date('d M Y') . ' at ' . date('h:i A'));
        redirect('salary.php');
    }

    if (isset($_POST['mark_paid'])) {
        $salary_id = intval($_POST['salary_id']);
        $payment_method = sanitize($_POST['payment_method']);
        $transaction_id = sanitize($_POST['transaction_id'] ?? '');

        $db->query("UPDATE salary_payments SET status = 'paid', payment_date = CURDATE(), 
                   payment_method = :method, transaction_id = :trans_id WHERE id = :id");
        $db->bind(':method', $payment_method);
        $db->bind(':trans_id', $transaction_id);
        $db->bind(':id', $salary_id);
        $db->execute();

        flashMessage('success', 'Salary marked as paid on ' . date('d M Y') . ' at ' . date('h:i A'));
        redirect('salary.php');
    }
}

// ==================== GET ALL STAFF WITH AUTO SALARY CALCULATIONS ====================
$db->query("SELECT s.*, 
            (SELECT COUNT(*) FROM staff_attendance WHERE staff_id = s.id AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE()) AND status = 'present') as present_days,
            (SELECT SUM(overtime_hours) FROM staff_attendance WHERE staff_id = s.id AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())) as total_ot_hours
            FROM staff s WHERE s.status = 'active' ORDER BY s.full_name");
$staffList = $db->resultSet();

// Auto-calculate salary breakdown for each staff
foreach ($staffList as &$staff) {
    $staff['per_day'] = $staff['salary'] / 30;
    $staff['per_hour'] = $staff['per_day'] / 8;
    $staff['per_minute'] = $staff['per_hour'] / 60;
    $staff['per_week'] = $staff['per_day'] * 7;
    $staff['per_month'] = $staff['salary'];
    $staff['ot_rate'] = $staff['per_hour'];
    $staff['ot_amount'] = ($staff['total_ot_hours'] ?? 0) * $staff['ot_rate'];
    $staff['net_payable'] = $staff['salary'] + $staff['ot_amount'];
}
unset($staff);

// Get salary records with staff details
$db->query("SELECT sp.*, s.full_name, s.employee_id, s.designation, s.salary as base_salary, s.department,
            (SELECT SUM(overtime_hours) FROM staff_attendance WHERE staff_id = s.id AND MONTH(date) = sp.month AND YEAR(date) = sp.year) as month_ot_hours
            FROM salary_payments sp
            JOIN staff s ON sp.staff_id = s.id
            ORDER BY sp.year DESC, sp.month DESC, sp.created_at DESC");
$salaryRecords = $db->resultSet();

// Auto-calculate for salary records
foreach ($salaryRecords as &$rec) {
    $rec['rec_per_day'] = $rec['base_salary'] / 30;
    $rec['rec_per_hour'] = $rec['rec_per_day'] / 8;
    $rec['rec_per_minute'] = $rec['rec_per_hour'] / 60;
    $rec['rec_per_week'] = $rec['rec_per_day'] * 7;
    $rec['rec_per_month'] = $rec['base_salary'];
    $rec['total_deductions'] = $rec['deductions'] + $rec['advance_deduction'] + $rec['pf_amount'] + $rec['esi_amount'] + $rec['tds_amount'];
}
unset($rec);

// Get pending salaries for current month
$db->query("SELECT s.* FROM staff s
            WHERE s.status = 'active'
            AND s.id NOT IN (SELECT staff_id FROM salary_payments WHERE month = MONTH(CURDATE()) AND year = YEAR(CURDATE()))
            ORDER BY s.full_name");
$pendingSalaries = $db->resultSet();

// Auto-calculate for pending
foreach ($pendingSalaries as &$p) {
    $p['p_per_day'] = $p['salary'] / 30;
    $p['p_per_hour'] = $p['p_per_day'] / 8;
    $p['p_per_minute'] = $p['p_per_hour'] / 60;
    $p['p_per_week'] = $p['p_per_day'] * 7;
    $p['p_per_month'] = $p['salary'];

    $db->query("SELECT SUM(overtime_hours) as total_ot FROM staff_attendance WHERE staff_id = :id AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())");
    $db->bind(':id', $p['id']);
    $otData = $db->single();
    $p['ot_hours'] = $otData['total_ot'] ?? 0;
    $p['ot_amount'] = $p['ot_hours'] * $p['p_per_hour'];
    $p['net_payable'] = $p['salary'] + $p['ot_amount'];
}
unset($p);

// Get individual staff salary history if selected
$staffSalaryHistory = [];
if ($selectedStaffId > 0) {
    $db->query("SELECT sp.*, s.full_name, s.employee_id, s.designation, s.salary as base_salary
                FROM salary_payments sp
                JOIN staff s ON sp.staff_id = s.id
                WHERE sp.staff_id = :staff_id
                ORDER BY sp.year DESC, sp.month DESC");
    $db->bind(':staff_id', $selectedStaffId);
    $staffSalaryHistory = $db->resultSet();
}

$flash = flashMessage('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary & Payroll - <?php echo APP_NAME; ?></title>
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
        .table-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); }
        .salary-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); }
        .salary-breakdown-card { background: linear-gradient(135deg, #0d7377 0%, #0a5c5f 100%); color: white; border-radius: 15px; padding: 20px; margin-bottom: 15px; }
        .salary-breakdown-item { background: rgba(255,255,255,0.15); border-radius: 10px; padding: 12px; text-align: center; backdrop-filter: blur(5px); }
        .salary-breakdown-item h6 { font-size: 0.8rem; margin-bottom: 5px; opacity: 0.9; }
        .salary-breakdown-item h4 { font-size: 1.1rem; margin-bottom: 0; font-weight: 700; }
        .maintenance-banner { background: linear-gradient(135deg, #f43f5e 0%, #f43f5e 100%); color: white; padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; }
        .maintenance-btn { background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: white; padding: 6px 16px; border-radius: 20px; cursor: pointer; transition: all 0.3s; }
        .maintenance-btn:hover { background: rgba(255,255,255,0.3); color: white; }
        .maintenance-active { background: linear-gradient(135deg, #f43f5e 0%, #f43f5e 100%) !important; }
        .maintenance-inactive { background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important; }
        .section-divider { border-top: 3px solid #0d7377; margin: 30px 0; position: relative; }
        .section-divider::after { content: attr(data-label); position: absolute; top: -12px; left: 20px; background: #f0f7f7; padding: 0 15px; color: #0d7377; font-weight: bold; font-size: 0.9rem; }
        .date-badge { background: linear-gradient(135deg, #0d7377, #0a5c5f); color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.85rem; }
        .time-badge { background: #10b981; color: white; padding: 3px 10px; border-radius: 15px; font-size: 0.75rem; }
        .staff-salary-link { text-decoration: none; color: inherit; }
        .staff-salary-link:hover { text-decoration: none; }
        .individual-salary-card { background: white; border-radius: 15px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); overflow: hidden; margin-bottom: 20px; }
        .individual-salary-header { background: linear-gradient(135deg, #0f172a, #1e293b); color: white; padding: 20px; }
        .individual-salary-body { padding: 20px; }
        .salary-stat { background: #f1f5f9; border-radius: 10px; padding: 10px; text-align: center; }
        .salary-stat h6 { font-size: 0.75rem; color: #64748b; margin-bottom: 3px; }
        .salary-stat h5 { font-size: 1rem; margin-bottom: 0; }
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
            <a href="salary.php" class="nav-link active"><i class="fas fa-money-bill-wave"></i> Salary & Payroll</a>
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
                <h4 class="mb-0"><i class="fas fa-money-bill-wave me-2 text-primary"></i>Salary & Payroll</h4>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="date-badge"><i class="fas fa-calendar me-1"></i><?php echo date('l, d F Y'); ?></span>
                <span class="time-badge"><i class="fas fa-clock me-1"></i><?php echo date('h:i A'); ?></span>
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

        <!-- ==================== MAINTENANCE MODE BANNER (Admin Only) ==================== -->
        <?php if ($isAdmin): ?>
        <?php if (!$settingsTableExists): ?>
        <div class="alert alert-warning d-flex align-items-center mb-4">
            <i class="fas fa-exclamation-triangle me-3" style="font-size: 1.5rem;"></i>
            <div>
                <strong>Settings Table Not Found!</strong>
                <p class="mb-0">Maintenance mode feature requires a 'settings' table. Run this SQL to create it:</p>
                <code class="d-block mt-2 p-2 bg-dark text-light rounded" style="font-size: 0.85rem;">
                    CREATE TABLE IF NOT EXISTS settings (id INT AUTO_INCREMENT PRIMARY KEY, setting_key VARCHAR(100) UNIQUE, setting_value TEXT);<br>
                    INSERT INTO settings (setting_key, setting_value) VALUES ('maintenance_mode', '0');
                </code>
            </div>
        </div>
        <?php else: ?>
        <div class="maintenance-banner <?php echo $maintenanceMode ? 'maintenance-active' : 'maintenance-inactive'; ?>">
            <div class="d-flex align-items-center">
                <i class="fas fa-tools me-3" style="font-size: 1.5rem;"></i>
                <div>
                    <strong>System Maintenance Mode</strong>
                    <p class="mb-0" style="font-size: 0.9rem; opacity: 0.9;">
                        <?php echo $maintenanceMode ? 'Maintenance mode is currently ACTIVE. Non-admin users are blocked.' : 'Maintenance mode is currently INACTIVE. All users have access.'; ?>
                    </p>
                </div>
            </div>
            <form method="POST" class="mb-0">
                <button type="submit" name="toggle_maintenance" class="maintenance-btn">
                    <i class="fas <?php echo $maintenanceMode ? 'fa-play' : 'fa-pause'; ?> me-2"></i>
                    <?php echo $maintenanceMode ? 'Disable Maintenance' : 'Enable Maintenance'; ?>
                </button>
            </form>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- Navigation Tabs -->
        <ul class="nav nav-pills mb-4">
            <li class="nav-item">
                <a class="nav-link <?php echo $action == 'list' ? 'active' : ''; ?>" href="?action=list">
                    <i class="fas fa-money-bill-wave me-1"></i>Pending Salaries
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $action == 'records' ? 'active' : ''; ?>" href="?action=records">
                    <i class="fas fa-history me-1"></i>Salary Records
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $action == 'staff_view' ? 'active' : ''; ?>" href="?action=staff_view">
                    <i class="fas fa-users me-1"></i>Staff Salary View
                </a>
            </li>
        </ul>

        <?php if ($action == 'list'): ?>
        <!-- ==================== PENDING SALARIES — DIVIDED BY EVERY STAFF ==================== -->
        <div class="section-divider" data-label="PENDING SALARIES — <?php echo date('F Y'); ?> — <?php echo date('d M Y, h:i A'); ?>"></div>
        <div class="row g-4 mb-4">
            <?php foreach ($pendingSalaries as $staff): ?>
            <div class="col-lg-4 col-md-6">
                <div class="salary-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h6 class="mb-1"><?php echo $staff['full_name']; ?></h6>
                            <p class="text-muted mb-0"><?php echo $staff['designation']; ?></p>
                            <small class="text-muted"><?php echo $staff['employee_id']; ?></small>
                        </div>
                        <a href="staff.php?action=attendance_log&staff_id=<?php echo $staff['id']; ?>" class="btn btn-sm btn-outline-info" title="View Attendance">
                            <i class="fas fa-clipboard-check"></i>
                        </a>
                    </div>

                    <!-- Auto Salary Breakdown Card -->
                    <div class="salary-breakdown-card">
                        <h6 class="mb-3"><i class="fas fa-calculator me-2"></i>Auto Salary Breakdown</h6>
                        <div class="row g-2">
                            <div class="col-4">
                                <div class="salary-breakdown-item">
                                    <h6>Per Minute</h6>
                                    <h4><?php echo formatCurrency($staff['p_per_minute']); ?></h4>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="salary-breakdown-item">
                                    <h6>Per Hour</h6>
                                    <h4><?php echo formatCurrency($staff['p_per_hour']); ?></h4>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="salary-breakdown-item">
                                    <h6>Per Day</h6>
                                    <h4><?php echo formatCurrency($staff['p_per_day']); ?></h4>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="salary-breakdown-item">
                                    <h6>Per Week (7 days)</h6>
                                    <h4><?php echo formatCurrency($staff['p_per_week']); ?></h4>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="salary-breakdown-item">
                                    <h6>Per Month (30 days)</h6>
                                    <h4><?php echo formatCurrency($staff['p_per_month']); ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Basic Salary:</span>
                        <strong><?php echo formatCurrency($staff['salary']); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Overtime (<?php echo $staff['ot_hours']; ?> hrs):</span>
                        <strong><?php echo formatCurrency($staff['ot_amount']); ?></strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="h6">Net Payable:</span>
                        <strong class="h6 text-primary"><?php echo formatCurrency($staff['net_payable']); ?></strong>
                    </div>
                    <div class="bg-light rounded p-2 mb-3">
                        <div class="row text-center">
                            <div class="col-6 border-end">
                                <small class="text-muted d-block">Per Day</small>
                                <strong class="text-info"><?php echo formatCurrency($staff['p_per_day']); ?></strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Per Hour</small>
                                <strong class="text-info"><?php echo formatCurrency($staff['p_per_hour']); ?></strong>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#processSalaryModal<?php echo $staff['id']; ?>">
                        <i class="fas fa-calculator me-2"></i>Process Salary
                    </button>
                </div>
            </div>

            <!-- Process Salary Modal -->
            <div class="modal fade" id="processSalaryModal<?php echo $staff['id']; ?>" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title">Process Salary — <?php echo $staff['full_name']; ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>">
                                <input type="hidden" name="month" value="<?php echo date('n'); ?>">
                                <input type="hidden" name="year" value="<?php echo date('Y'); ?>">

                                <!-- Staff Info & Auto Breakdown -->
                                <div class="alert alert-info mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo $staff['full_name']; ?></strong><br>
                                            <small><?php echo $staff['employee_id']; ?> | <?php echo $staff['designation']; ?></small>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted">Auto Calculated:</small><br>
                                            <strong>Min: <?php echo formatCurrency($staff['p_per_minute']); ?></strong> | 
                                            <strong>Hr: <?php echo formatCurrency($staff['p_per_hour']); ?></strong> | 
                                            <strong>Day: <?php echo formatCurrency($staff['p_per_day']); ?></strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Basic Salary</label>
                                        <input type="number" name="basic_salary" class="form-control" value="<?php echo $staff['salary']; ?>" step="0.01" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">HRA</label>
                                        <input type="number" name="hra" class="form-control" value="0" step="0.01">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">DA</label>
                                        <input type="number" name="da" class="form-control" value="0" step="0.01">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">TA</label>
                                        <input type="number" name="ta" class="form-control" value="0" step="0.01">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Overtime Amount</label>
                                        <input type="number" name="overtime_amount" class="form-control" value="<?php echo $staff['ot_amount']; ?>" step="0.01">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Bonus</label>
                                        <input type="number" name="bonus" class="form-control" value="0" step="0.01">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Deductions</label>
                                        <input type="number" name="deductions" class="form-control" value="0" step="0.01">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Advance Deduction</label>
                                        <input type="number" name="advance_deduction" class="form-control" value="0" step="0.01">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">PF</label>
                                        <input type="number" name="pf_amount" class="form-control" value="0" step="0.01">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">ESI</label>
                                        <input type="number" name="esi_amount" class="form-control" value="0" step="0.01">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">TDS</label>
                                        <input type="number" name="tds_amount" class="form-control" value="0" step="0.01">
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="process_salary" class="btn btn-primary"><i class="fas fa-save me-2"></i>Process Salary</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($pendingSalaries)): ?>
            <div class="col-12">
                <div class="alert alert-success text-center">
                    <i class="fas fa-check-circle me-2" style="font-size: 2rem;"></i>
                    <h5 class="mt-2">All salaries processed for <?php echo date('F Y'); ?>!</h5>
                    <p class="mb-0">All staff salaries have been processed. Check the Salary Records tab.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php elseif ($action == 'records'): ?>
        <!-- ==================== SALARY RECORDS — DIVIDED BY EVERY STAFF ==================== -->
        <div class="section-divider" data-label="SALARY RECORDS — <?php echo date('d M Y, h:i A'); ?>"></div>

        <!-- Filter by Staff -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0"><i class="fas fa-history me-2"></i>All Salary Records</h5>
            <form method="GET" class="d-flex gap-2">
                <input type="hidden" name="action" value="records">
                <select name="staff_id" class="form-select" onchange="this.form.submit()">
                    <option value="0">All Staff</option>
                    <?php foreach ($staffList as $s): ?>
                    <option value="<?php echo $s['id']; ?>" <?php echo $selectedStaffId == $s['id'] ? 'selected' : ''; ?>>
                        <?php echo $s['full_name']; ?> (<?php echo $s['employee_id']; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if ($selectedStaffId > 0 && !empty($staffSalaryHistory)): 
            $selStaff = array_filter($staffList, function($s) use ($selectedStaffId) { return $s['id'] == $selectedStaffId; });
            $selStaff = reset($selStaff);
        ?>
        <!-- Individual Staff Salary History -->
        <div class="individual-salary-card mb-4">
            <div class="individual-salary-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="mb-0"><i class="fas fa-user me-2"></i><?php echo $selStaff['full_name']; ?> — Salary History</h5>
                        <small class="opacity-75"><?php echo $selStaff['employee_id']; ?> | <?php echo $selStaff['designation']; ?> | <?php echo ucfirst(str_replace('_', ' ', $selStaff['department'])); ?></small>
                    </div>
                    <div class="col-md-4 text-md-end mt-2 mt-md-0">
                        <span class="badge bg-light text-dark">Base: <?php echo formatCurrency($selStaff['salary']); ?>/mo</span>
                    </div>
                </div>
            </div>
            <div class="individual-salary-body">
                <!-- Auto Salary Breakdown -->
                <div class="row g-2 mb-3">
                    <div class="col"><div class="salary-stat"><h6>Per Minute</h6><h5 class="text-secondary"><?php echo formatCurrency($selStaff['per_minute']); ?></h5></div></div>
                    <div class="col"><div class="salary-stat"><h6>Per Hour</h6><h5 class="text-info"><?php echo formatCurrency($selStaff['per_hour']); ?></h5></div></div>
                    <div class="col"><div class="salary-stat"><h6>Per Day</h6><h5 class="text-primary"><?php echo formatCurrency($selStaff['per_day']); ?></h5></div></div>
                    <div class="col"><div class="salary-stat"><h6>Per Week</h6><h5 class="text-warning"><?php echo formatCurrency($selStaff['per_week']); ?></h5></div></div>
                    <div class="col"><div class="salary-stat"><h6>Per Month</h6><h5 class="text-success"><?php echo formatCurrency($selStaff['per_month']); ?></h5></div></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Month/Year</th>
                                <th>Gross Salary</th>
                                <th>Deductions</th>
                                <th>Net Salary</th>
                                <th>Per Hour</th>
                                <th>Per Week</th>
                                <th>Per Month</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $staffTotalPaid = 0;
                            foreach ($staffSalaryHistory as $salary): 
                                $staffTotalPaid += ($salary['status'] == 'paid' ? $salary['net_salary'] : 0);
                            ?>
                            <tr>
                                <td><strong><?php echo date('F Y', mktime(0, 0, 0, $salary['month'], 1, $salary['year'])); ?></strong></td>
                                <td><?php echo formatCurrency($salary['gross_salary']); ?></td>
                                <td><?php echo formatCurrency($salary['total_deductions']); ?></td>
                                <td><strong class="text-primary"><?php echo formatCurrency($salary['net_salary']); ?></strong></td>
                                <td><strong class="text-info"><?php echo formatCurrency($salary['rec_per_hour']); ?></strong><br><small class="text-muted">Min: <?php echo formatCurrency($salary['rec_per_minute']); ?></small></td>
                                <td><strong class="text-warning"><?php echo formatCurrency($salary['rec_per_week']); ?></strong></td>
                                <td><strong class="text-success"><?php echo formatCurrency($salary['rec_per_month']); ?></strong></td>
                                <td>
                                    <?php if ($salary['status'] == 'paid'): ?>
                                    <span class="badge bg-success"><i class="fas fa-check me-1"></i>Paid</span><br>
                                    <small class="text-muted"><?php echo date('d M Y', strtotime($salary['payment_date'])); ?></small>
                                    <?php else: ?>
                                    <span class="badge bg-warning">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($salary['status'] == 'pending'): ?>
                                    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#markPaidModal<?php echo $salary['id']; ?>">
                                        <i class="fas fa-check"></i> Mark Paid
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Mark Paid Modal -->
                            <div class="modal fade" id="markPaidModal<?php echo $salary['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-success text-white">
                                            <h5 class="modal-title">Mark Salary as Paid</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="salary_id" value="<?php echo $salary['id']; ?>">
                                                <div class="mb-3">
                                                    <label class="form-label">Payment Method</label>
                                                    <select name="payment_method" class="form-select" required>
                                                        <option value="bank_transfer">Bank Transfer</option>
                                                        <option value="cash">Cash</option>
                                                        <option value="cheque">Cheque</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Transaction ID</label>
                                                    <input type="text" name="transaction_id" class="form-control" placeholder="Optional">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" name="mark_paid" class="btn btn-success">Mark as Paid</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="3" class="text-end"><strong>Total Paid to <?php echo $selStaff['full_name']; ?>:</strong></td>
                                <td colspan="6"><strong class="text-success"><?php echo formatCurrency($staffTotalPaid); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- All Records Table -->
        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Month/Year</th>
                            <th>Gross Salary</th>
                            <th>Deductions</th>
                            <th>Net Salary</th>
                            <th>Per Hour</th>
                            <th>Per Week</th>
                            <th>Per Month</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($salaryRecords as $salary): ?>
                        <tr>
                            <td>
                                <strong><?php echo $salary['full_name']; ?></strong><br>
                                <small class="text-muted"><?php echo $salary['employee_id']; ?> | <?php echo $salary['designation']; ?></small>
                            </td>
                            <td><?php echo date('F Y', mktime(0, 0, 0, $salary['month'], 1, $salary['year'])); ?></td>
                            <td><?php echo formatCurrency($salary['gross_salary']); ?></td>
                            <td><?php echo formatCurrency($salary['total_deductions']); ?></td>
                            <td>
                                <strong class="text-primary"><?php echo formatCurrency($salary['net_salary']); ?></strong>
                                <div class="mt-1">
                                    <span class="badge bg-light text-dark border">
                                        <small>Day: <?php echo formatCurrency($salary['rec_per_day']); ?></small>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <strong class="text-info"><?php echo formatCurrency($salary['rec_per_hour']); ?></strong><br>
                                <small class="text-muted">Min: <?php echo formatCurrency($salary['rec_per_minute']); ?></small>
                            </td>
                            <td>
                                <strong class="text-warning"><?php echo formatCurrency($salary['rec_per_week']); ?></strong><br>
                                <small class="text-muted">7 days</small>
                            </td>
                            <td>
                                <strong class="text-success"><?php echo formatCurrency($salary['rec_per_month']); ?></strong><br>
                                <small class="text-muted">30 days</small>
                            </td>
                            <td>
                                <?php if ($salary['status'] == 'paid'): ?>
                                <span class="badge bg-success"><i class="fas fa-check me-1"></i>Paid</span><br>
                                <small class="text-muted"><?php echo $salary['payment_date'] ? date('d M Y', strtotime($salary['payment_date'])) : ''; ?></small>
                                <?php else: ?>
                                <span class="badge bg-warning">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($salary['status'] == 'pending'): ?>
                                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#markPaidModal<?php echo $salary['id']; ?>">
                                    <i class="fas fa-check"></i> Mark Paid
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <!-- Mark Paid Modal -->
                        <div class="modal fade" id="markPaidModal<?php echo $salary['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header bg-success text-white">
                                        <h5 class="modal-title">Mark Salary as Paid</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="salary_id" value="<?php echo $salary['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Payment Method</label>
                                                <select name="payment_method" class="form-select" required>
                                                    <option value="bank_transfer">Bank Transfer</option>
                                                    <option value="cash">Cash</option>
                                                    <option value="cheque">Cheque</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Transaction ID</label>
                                                <input type="text" name="transaction_id" class="form-control" placeholder="Optional">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="mark_paid" class="btn btn-success">Mark as Paid</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($salaryRecords)): ?>
                        <tr><td colspan="10" class="text-center text-muted py-4"><i class="fas fa-inbox me-2"></i>No salary records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php elseif ($action == 'staff_view'): ?>
        <!-- ==================== STAFF SALARY VIEW — ALL STAFF CARDS ==================== -->
        <div class="section-divider" data-label="STAFF SALARY OVERVIEW — <?php echo date('d M Y, h:i A'); ?>"></div>
        <div class="row g-4">
            <?php foreach ($staffList as $staff): 
                // Get this staff's salary history
                $db->query("SELECT * FROM salary_payments WHERE staff_id = :id ORDER BY year DESC, month DESC LIMIT 3");
                $db->bind(':id', $staff['id']);
                $recentPayments = $db->resultSet();

                $lastPaid = null;
                $pendingMonths = 0;
                foreach ($recentPayments as $rp) {
                    if ($rp['status'] == 'paid') {
                        $lastPaid = $rp;
                        break;
                    }
                }
            ?>
            <div class="col-lg-4 col-md-6">
                <div class="salary-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h6 class="mb-1"><?php echo $staff['full_name']; ?></h6>
                            <p class="text-muted mb-0"><?php echo $staff['designation']; ?></p>
                            <small class="text-muted"><?php echo $staff['employee_id']; ?></small>
                        </div>
                        <a href="staff.php?action=attendance_log&staff_id=<?php echo $staff['id']; ?>" class="btn btn-sm btn-outline-info" title="View Attendance">
                            <i class="fas fa-clipboard-check"></i>
                        </a>
                    </div>

                    <!-- Auto Salary Breakdown -->
                    <div class="salary-breakdown-card">
                        <h6 class="mb-3"><i class="fas fa-calculator me-2"></i>Auto Salary Breakdown</h6>
                        <div class="row g-2">
                            <div class="col-4">
                                <div class="salary-breakdown-item">
                                    <h6>Per Min</h6>
                                    <h4><?php echo formatCurrency($staff['per_minute']); ?></h4>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="salary-breakdown-item">
                                    <h6>Per Hour</h6>
                                    <h4><?php echo formatCurrency($staff['per_hour']); ?></h4>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="salary-breakdown-item">
                                    <h6>Per Day</h6>
                                    <h4><?php echo formatCurrency($staff['per_day']); ?></h4>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="salary-breakdown-item">
                                    <h6>Per Week</h6>
                                    <h4><?php echo formatCurrency($staff['per_week']); ?></h4>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="salary-breakdown-item">
                                    <h6>Per Month</h6>
                                    <h4><?php echo formatCurrency($staff['per_month']); ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Monthly Salary:</span>
                        <strong class="text-primary"><?php echo formatCurrency($staff['salary']); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Present Days (This Month):</span>
                        <strong class="text-success"><?php echo $staff['present_days']; ?> days</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Overtime Hours:</span>
                        <strong class="text-warning"><?php echo $staff['total_ot_hours'] ?? 0; ?> hrs</strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="h6">Net Payable:</span>
                        <strong class="h6 text-danger"><?php echo formatCurrency($staff['net_payable']); ?></strong>
                    </div>

                    <?php if ($lastPaid): ?>
                    <div class="alert alert-light p-2 mb-3">
                        <small class="text-muted"><i class="fas fa-check-circle me-1 text-success"></i>Last Paid: <?php echo date('F Y', mktime(0, 0, 0, $lastPaid['month'], 1, $lastPaid['year'])); ?> — <?php echo formatCurrency($lastPaid['net_salary']); ?></small>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex gap-2">
                        <a href="?action=records&staff_id=<?php echo $staff['id']; ?>" class="btn btn-outline-primary flex-fill">
                            <i class="fas fa-history me-1"></i>History
                        </a>
                        <button class="btn btn-primary flex-fill" data-bs-toggle="modal" data-bs-target="#processSalaryModal<?php echo $staff['id']; ?>">
                            <i class="fas fa-calculator me-1"></i>Process
                        </button>
                    </div>
                </div>
            </div>

            <!-- Process Salary Modal -->
            <div class="modal fade" id="processSalaryModal<?php echo $staff['id']; ?>" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title">Process Salary — <?php echo $staff['full_name']; ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>">
                                <input type="hidden" name="month" value="<?php echo date('n'); ?>">
                                <input type="hidden" name="year" value="<?php echo date('Y'); ?>">

                                <div class="alert alert-info mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo $staff['full_name']; ?></strong><br>
                                            <small><?php echo $staff['employee_id']; ?> | <?php echo $staff['designation']; ?></small>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted">Auto:</small><br>
                                            <strong>Min: <?php echo formatCurrency($staff['per_minute']); ?></strong> | 
                                            <strong>Hr: <?php echo formatCurrency($staff['per_hour']); ?></strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label">Basic Salary</label><input type="number" name="basic_salary" class="form-control" value="<?php echo $staff['salary']; ?>" step="0.01" required></div>
                                    <div class="col-md-4"><label class="form-label">HRA</label><input type="number" name="hra" class="form-control" value="0" step="0.01"></div>
                                    <div class="col-md-4"><label class="form-label">DA</label><input type="number" name="da" class="form-control" value="0" step="0.01"></div>
                                    <div class="col-md-4"><label class="form-label">TA</label><input type="number" name="ta" class="form-control" value="0" step="0.01"></div>
                                    <div class="col-md-4"><label class="form-label">Overtime</label><input type="number" name="overtime_amount" class="form-control" value="<?php echo $staff['ot_amount']; ?>" step="0.01"></div>
                                    <div class="col-md-4"><label class="form-label">Bonus</label><input type="number" name="bonus" class="form-control" value="0" step="0.01"></div>
                                    <div class="col-md-4"><label class="form-label">Deductions</label><input type="number" name="deductions" class="form-control" value="0" step="0.01"></div>
                                    <div class="col-md-4"><label class="form-label">Advance</label><input type="number" name="advance_deduction" class="form-control" value="0" step="0.01"></div>
                                    <div class="col-md-4"><label class="form-label">PF</label><input type="number" name="pf_amount" class="form-control" value="0" step="0.01"></div>
                                    <div class="col-md-4"><label class="form-label">ESI</label><input type="number" name="esi_amount" class="form-control" value="0" step="0.01"></div>
                                    <div class="col-md-4"><label class="form-label">TDS</label><input type="number" name="tds_amount" class="form-control" value="0" step="0.01"></div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="process_salary" class="btn btn-primary"><i class="fas fa-save me-2"></i>Process Salary</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
    </script>

    <script>
    // Enhanced Salary & Payroll Calculator
    function calculateSalaryBreakdown(salary) {
        if (!salary || salary <= 0) return null;
        const perMonth = parseFloat(salary);
        const perDay = perMonth / 30;
        const perHour = perDay / 8;
        const perMinute = perHour / 60;
        const perWeek = perDay * 7;
        const perFortnight = perDay * 15;
        const perQuarter = perMonth * 3;
        const perYear = perMonth * 12;
        return {
            perMinute: perMinute.toFixed(2),
            perHour: perHour.toFixed(2),
            perDay: perDay.toFixed(2),
            perWeek: perWeek.toFixed(2),
            perFortnight: perFortnight.toFixed(2),
            perMonth: perMonth.toFixed(2),
            perQuarter: perQuarter.toFixed(2),
            perYear: perYear.toFixed(2)
        };
    }

    function calculateNetSalary() {
        const basic = parseFloat(document.querySelector('input[name="basic_salary"]')?.value) || 0;
        const hra = parseFloat(document.querySelector('input[name="hra"]')?.value) || 0;
        const da = parseFloat(document.querySelector('input[name="da"]')?.value) || 0;
        const ta = parseFloat(document.querySelector('input[name="ta"]')?.value) || 0;
        const ot = parseFloat(document.querySelector('input[name="overtime_amount"]')?.value) || 0;
        const bonus = parseFloat(document.querySelector('input[name="bonus"]')?.value) || 0;
        const deductions = parseFloat(document.querySelector('input[name="deductions"]')?.value) || 0;
        const advance = parseFloat(document.querySelector('input[name="advance_deduction"]')?.value) || 0;
        const pf = parseFloat(document.querySelector('input[name="pf_amount"]')?.value) || 0;
        const esi = parseFloat(document.querySelector('input[name="esi_amount"]')?.value) || 0;
        const tds = parseFloat(document.querySelector('input[name="tds_amount"]')?.value) || 0;

        const gross = basic + hra + da + ta + ot + bonus;
        const totalDeductions = deductions + advance + pf + esi + tds;
        const net = gross - totalDeductions;

        // Update any live preview elements if they exist
        const grossEl = document.getElementById('liveGross');
        const netEl = document.getElementById('liveNet');
        if (grossEl) grossEl.textContent = '₹' + gross.toFixed(2);
        if (netEl) netEl.textContent = '₹' + net.toFixed(2);

        return { gross: gross, net: net, deductions: totalDeductions };
    }

    // Auto-calculate on input change
    document.addEventListener('input', function(e) {
        if (e.target.name && ['basic_salary','hra','da','ta','overtime_amount','bonus','deductions','advance_deduction','pf_amount','esi_amount','tds_amount'].includes(e.target.name)) {
            calculateNetSalary();
        }
    });

    // Live calculation for all salary modals
    document.querySelectorAll('.modal').forEach(function(modal) {
        modal.addEventListener('shown.bs.modal', function() {
            calculateNetSalary();
        });
    });
    </script>

</body>
</html>