<?php
require_once 'config.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$selectedMonth = $_GET['month'] ?? date('Y-m');
$selectedStaff = intval($_GET['staff_id'] ?? 0);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_staff'])) {
        $employee_id = generateEmployeeId();
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);
        $designation = sanitize($_POST['designation']);
        $department = sanitize($_POST['department']);
        $join_date = $_POST['join_date'];
        $salary = floatval($_POST['salary']);
        $bank_account = sanitize($_POST['bank_account']);
        $bank_name = sanitize($_POST['bank_name']);
        $ifsc_code = sanitize($_POST['ifsc_code']);
        $emergency_contact = sanitize($_POST['emergency_contact']);

        $db->query("INSERT INTO staff (employee_id, full_name, email, phone, address, designation, department, join_date, salary, bank_account, bank_name, ifsc_code, emergency_contact) 
                   VALUES (:emp_id, :name, :email, :phone, :address, :designation, :department, :join_date, :salary, :bank_account, :bank_name, :ifsc, :emergency)");
        $db->bind(':emp_id', $employee_id);
        $db->bind(':name', $full_name);
        $db->bind(':email', $email);
        $db->bind(':phone', $phone);
        $db->bind(':address', $address);
        $db->bind(':designation', $designation);
        $db->bind(':department', $department);
        $db->bind(':join_date', $join_date);
        $db->bind(':salary', $salary);
        $db->bind(':bank_account', $bank_account);
        $db->bind(':bank_name', $bank_name);
        $db->bind(':ifsc', $ifsc_code);
        $db->bind(':emergency', $emergency_contact);

        if ($db->execute()) {
            flashMessage('success', 'Staff member added successfully! Employee ID: ' . $employee_id);
            redirect('staff.php');
        }
    }

    if (isset($_POST['mark_attendance'])) {
        $staff_id = intval($_POST['staff_id']);
        $date = $_POST['attendance_date'];
        $status = sanitize($_POST['attendance_status']);
        $check_in = $_POST['check_in'] ?: null;
        $check_out = $_POST['check_out'] ?: null;
        $overtime = floatval($_POST['overtime_hours'] ?? 0);
        $notes = sanitize($_POST['notes'] ?? '');

        $db->query("INSERT INTO staff_attendance (staff_id, date, status, check_in, check_out, overtime_hours, notes) 
                   VALUES (:staff_id, :date, :status, :check_in, :check_out, :overtime, :notes)
                   ON DUPLICATE KEY UPDATE status = :status2, check_in = :check_in2, check_out = :check_out2, overtime_hours = :overtime2, notes = :notes2");
        $db->bind(':staff_id', $staff_id);
        $db->bind(':date', $date);
        $db->bind(':status', $status);
        $db->bind(':check_in', $check_in);
        $db->bind(':check_out', $check_out);
        $db->bind(':overtime', $overtime);
        $db->bind(':notes', $notes);
        $db->bind(':status2', $status);
        $db->bind(':check_in2', $check_in);
        $db->bind(':check_out2', $check_out);
        $db->bind(':overtime2', $overtime);
        $db->bind(':notes2', $notes);
        $db->execute();

        flashMessage('success', 'Attendance marked for ' . sanitize($_POST['staff_name']) . ' on ' . date('d M Y', strtotime($date)) . ' at ' . date('h:i A'));
        redirect('staff.php?action=attendance&date=' . $date);
    }

    if (isset($_POST['update_staff_status'])) {
        $staff_id = intval($_POST['staff_id']);
        $status = sanitize($_POST['staff_status']);

        $db->query("UPDATE staff SET status = :status WHERE id = :id");
        $db->bind(':status', $status);
        $db->bind(':id', $staff_id);
        $db->execute();

        flashMessage('success', 'Staff status updated on ' . date('d M Y') . ' at ' . date('h:i A'));
        redirect('staff.php');
    }
}

// Get all staff with salary calculations
$db->query("SELECT s.*, 
            (SELECT COUNT(*) FROM staff_attendance WHERE staff_id = s.id AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE()) AND status = 'present') as present_days,
            (SELECT COUNT(*) FROM staff_attendance WHERE staff_id = s.id AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())) as total_days
            FROM staff s ORDER BY s.full_name ASC");
$staffList = $db->resultSet();

// Get each staff's attendance for selected date
$staffAttendanceByDate = [];
foreach ($staffList as $staff) {
    $db->query("SELECT sa.*, s.full_name, s.employee_id, s.salary, s.designation,
                       TIME_FORMAT(sa.check_in, '%h:%i %p') as check_in_time,
                       TIME_FORMAT(sa.check_out, '%h:%i %p') as check_out_time
                FROM staff_attendance sa 
                JOIN staff s ON sa.staff_id = s.id 
                WHERE sa.staff_id = :staff_id AND sa.date = :sel_date");
    $db->bind(':staff_id', $staff['id']);
    $db->bind(':sel_date', $selectedDate);
    $staffAttendanceByDate[$staff['id']] = $db->single();
}

// Get monthly attendance for each staff
$staffMonthlyAttendance = [];
foreach ($staffList as $staff) {
    $db->query("SELECT sa.*, 
                       TIME_FORMAT(sa.check_in, '%h:%i %p') as check_in_time,
                       TIME_FORMAT(sa.check_out, '%h:%i %p') as check_out_time
                FROM staff_attendance sa 
                WHERE sa.staff_id = :staff_id AND sa.date LIKE :month 
                ORDER BY sa.date DESC");
    $db->bind(':staff_id', $staff['id']);
    $db->bind(':month', $selectedMonth . '%');
    $staffMonthlyAttendance[$staff['id']] = $db->resultSet();
}

// Get department stats
$db->query("SELECT department, COUNT(*) as count, AVG(salary) as avg_salary FROM staff WHERE status = 'active' GROUP BY department");
$deptStats = $db->resultSet();

$flash = flashMessage('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management - <?php echo APP_NAME; ?></title>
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
        .staff-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); text-align: center; transition: all 0.3s; }
        .staff-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(15, 23, 42, 0.1); }
        .staff-avatar { width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #0d7377, #0a5c5f); color: white; display: flex; align-items: center; justify-content: center; font-size: 30px; margin: 0 auto 15px; }
        .table-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); }
        .section-divider { border-top: 3px solid #0d7377; margin: 30px 0; position: relative; }
        .section-divider::after { content: attr(data-label); position: absolute; top: -12px; left: 20px; background: #f0f7f7; padding: 0 15px; color: #0d7377; font-weight: bold; font-size: 0.9rem; }
        .date-badge { background: linear-gradient(135deg, #0d7377, #0a5c5f); color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.85rem; }
        .time-badge { background: #10b981; color: white; padding: 3px 10px; border-radius: 15px; font-size: 0.75rem; }
        .attendance-row:hover { background-color: #f1f5f9; }
        .salary-breakdown-mini { background: linear-gradient(135deg, #f1f5f9, #e9ecef); border-radius: 10px; padding: 8px; }
        .salary-breakdown-mini .col { border-right: 1px solid #e2e8f0; }
        .salary-breakdown-mini .col:last-child { border-right: none; }
        .staff-attendance-card { background: white; border-radius: 15px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); overflow: hidden; margin-bottom: 20px; }
        .staff-attendance-header { background: linear-gradient(135deg, #0d7377, #0a5c5f); color: white; padding: 15px 20px; }
        .staff-attendance-body { padding: 20px; }
        .attendance-present { border-left: 4px solid #10b981; }
        .attendance-absent { border-left: 4px solid #f43f5e; }
        .attendance-half { border-left: 4px solid #ffc107; }
        .attendance-leave { border-left: 4px solid #64748b; }
        .individual-sheet { background: white; border-radius: 15px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); margin-bottom: 25px; }
        .individual-sheet-header { background: linear-gradient(135deg, #0f172a, #1e293b); color: white; padding: 20px; border-radius: 15px 15px 0 0; }
        .individual-sheet-body { padding: 20px; }
        .badge-present { background: #d1fae5; color: #064e3b; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; }
        .badge-absent { background: #ffe4e6; color: #881337; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; }
        .badge-half { background: #fef3c7; color: #78350f; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; }
        .badge-leave { background: #e2e8f0; color: #334155; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; }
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
            <a href="staff.php" class="nav-link active"><i class="fas fa-user-tie"></i> Staff Management</a>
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
                <h4 class="mb-0"><i class="fas fa-user-tie me-2 text-primary"></i>Staff Management</h4>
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

        <!-- Navigation Tabs -->
        <ul class="nav nav-pills mb-4">
            <li class="nav-item">
                <a class="nav-link <?php echo $action == 'list' ? 'active' : ''; ?>" href="?action=list">
                    <i class="fas fa-users me-1"></i>All Staff
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $action == 'attendance' ? 'active' : ''; ?>" href="?action=attendance">
                    <i class="fas fa-clipboard-check me-1"></i>Attendance Sheet
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $action == 'attendance_log' ? 'active' : ''; ?>" href="?action=attendance_log">
                    <i class="fas fa-history me-1"></i>Individual Sheets
                </a>
            </li>
        </ul>

        <?php if ($action == 'list'): ?>
        <!-- ==================== SECTION 1: DEPARTMENT STATS ==================== -->
        <div class="section-divider" data-label="DEPARTMENT STATISTICS — <?php echo date('d M Y, h:i A'); ?>"></div>
        <div class="row g-4 mb-4">
            <?php foreach ($deptStats as $dept): 
                $d_perDay = $dept['avg_salary'] / 30;
                $d_perHour = $d_perDay / 8;
            ?>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <h3 class="text-primary"><?php echo $dept['count']; ?></h3>
                    <p class="text-muted mb-1"><?php echo ucfirst(str_replace('_', ' ', $dept['department'])); ?></p>
                    <small class="text-success">Avg: <?php echo formatCurrency($dept['avg_salary']); ?>/mo</small><br>
                    <small class="text-info"><?php echo formatCurrency($d_perDay); ?>/day | <?php echo formatCurrency($d_perHour); ?>/hr</small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- ==================== SECTION 2: ALL STAFF MEMBERS ==================== -->
        <div class="section-divider" data-label="ALL STAFF MEMBERS — <?php echo date('d M Y, h:i A'); ?>"></div>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0"><i class="fas fa-users me-2"></i>Staff Directory</h5>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                <i class="fas fa-plus me-2"></i>Add Staff
            </button>
        </div>

        <div class="row g-4">
            <?php foreach ($staffList as $staff): 
                $s_perDay = $staff['salary'] / 30;
                $s_perHour = $s_perDay / 8;
                $s_perMinute = $s_perHour / 60;
                $s_perWeek = $s_perDay * 7;
                $s_perMonth = $staff['salary'];
                $attendancePercent = $staff['total_days'] > 0 ? ($staff['present_days'] / $staff['total_days']) * 100 : 0;
            ?>
            <div class="col-lg-4 col-md-6">
                <div class="staff-card">
                    <div class="staff-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <h5 class="mb-1"><?php echo $staff['full_name']; ?></h5>
                    <p class="text-muted mb-1"><?php echo $staff['designation']; ?></p>
                    <span class="badge bg-light text-dark mb-2"><?php echo $staff['employee_id']; ?></span>
                    <div class="mb-2">
                        <small class="text-muted"><i class="fas fa-building me-1"></i> <?php echo ucfirst(str_replace('_', ' ', $staff['department'])); ?></small>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted"><i class="fas fa-phone me-1"></i> <?php echo $staff['phone']; ?></small>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted"><i class="fas fa-calendar me-1"></i> Joined: <?php echo formatDate($staff['join_date']); ?></small>
                    </div>

                    <!-- Auto Salary Breakdown -->
                    <div class="salary-breakdown-mini mb-3">
                        <small class="text-muted d-block mb-2"><i class="fas fa-calculator me-1"></i>Auto Salary Breakdown</small>
                        <div class="row text-center g-1">
                            <div class="col">
                                <small class="text-muted d-block" style="font-size:0.65rem;">Per Min</small>
                                <strong class="text-secondary" style="font-size:0.8rem;"><?php echo formatCurrency($s_perMinute); ?></strong>
                            </div>
                            <div class="col">
                                <small class="text-muted d-block" style="font-size:0.65rem;">Per Hour</small>
                                <strong class="text-primary" style="font-size:0.8rem;"><?php echo formatCurrency($s_perHour); ?></strong>
                            </div>
                            <div class="col">
                                <small class="text-muted d-block" style="font-size:0.65rem;">Per Day</small>
                                <strong class="text-success" style="font-size:0.8rem;"><?php echo formatCurrency($s_perDay); ?></strong>
                            </div>
                            <div class="col">
                                <small class="text-muted d-block" style="font-size:0.65rem;">Per Week</small>
                                <strong class="text-warning" style="font-size:0.8rem;"><?php echo formatCurrency($s_perWeek); ?></strong>
                            </div>
                            <div class="col">
                                <small class="text-muted d-block" style="font-size:0.65rem;">Per Month</small>
                                <strong class="text-danger" style="font-size:0.8rem;"><?php echo formatCurrency($s_perMonth); ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge <?php echo $staff['status'] == 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                            <?php echo ucfirst($staff['status']); ?>
                        </span>
                        <small class="text-muted"><i class="fas fa-clock me-1"></i>Updated: <?php echo date('d M Y, h:i A', strtotime($staff['updated_at'] ?? $staff['created_at'])); ?></small>
                    </div>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-success" style="width: <?php echo $attendancePercent; ?>%"></div>
                    </div>
                    <small class="text-muted"><?php echo $staff['present_days']; ?>/<?php echo $staff['total_days']; ?> days present this month</small>
                    <div class="mt-3 d-flex gap-2 justify-content-center">
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>">
                            <select name="staff_status" class="form-select form-select-sm d-inline-block" style="width: auto;" onchange="this.form.submit()">
                                <option value="active" <?php echo $staff['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="on_leave" <?php echo $staff['status'] == 'on_leave' ? 'selected' : ''; ?>>On Leave</option>
                                <option value="inactive" <?php echo $staff['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                            <input type="hidden" name="update_staff_status">
                        </form>
                        <a href="salary.php?action=records&staff_id=<?php echo $staff['id']; ?>" class="btn btn-sm btn-outline-success">
                            <i class="fas fa-money-bill-wave me-1"></i>Salary
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php elseif ($action == 'attendance'): ?>
        <!-- ==================== SECTION: ATTENDANCE SHEET — DIVIDED BY EVERY STAFF ==================== -->
        <div class="section-divider" data-label="ATTENDANCE SHEET — <?php echo date('d M Y, h:i A'); ?>"></div>

        <!-- Date Filter -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Daily Attendance Sheet — <span class="text-primary"><?php echo date('d F Y', strtotime($selectedDate)); ?></span></h5>
            <form method="GET" class="d-flex gap-2">
                <input type="hidden" name="action" value="attendance">
                <input type="date" name="date" class="form-control" value="<?php echo $selectedDate; ?>">
                <button type="submit" class="btn btn-outline-primary"><i class="fas fa-search"></i></button>
            </form>
        </div>

        <!-- Individual Attendance Cards for Each Staff -->
        <div class="row g-4">
            <?php 
            $grandTotal = 0;
            foreach ($staffList as $staff): 
                $s_perDay = $staff['salary'] / 30;
                $s_perHour = $s_perDay / 8;
                $s_perMinute = $s_perHour / 60;
                $s_perWeek = $s_perDay * 7;
                $s_perMonth = $staff['salary'];

                $att = $staffAttendanceByDate[$staff['id']] ?? null;
                $statusClass = '';
                $statusBadge = '';
                $dailyPay = 0;
                $workPay = 0;
                $otPay = 0;
                $hoursWorked = 0;

                if ($att) {
                    switch($att['status']) {
                        case 'present': 
                            $statusClass = 'attendance-present'; 
                            $statusBadge = '<span class="badge-present"><i class="fas fa-check me-1"></i>Present</span>';
                            $workPay = $s_perDay;
                            break;
                        case 'absent': 
                            $statusClass = 'attendance-absent'; 
                            $statusBadge = '<span class="badge-absent"><i class="fas fa-times me-1"></i>Absent</span>';
                            break;
                        case 'half_day': 
                            $statusClass = 'attendance-half'; 
                            $statusBadge = '<span class="badge-half"><i class="fas fa-adjust me-1"></i>Half Day</span>';
                            $workPay = $s_perDay * 0.5;
                            break;
                        case 'leave': 
                            $statusClass = 'attendance-leave'; 
                            $statusBadge = '<span class="badge-leave"><i class="fas fa-umbrella-beach me-1"></i>Leave</span>';
                            break;
                        default:
                            $statusClass = 'attendance-leave';
                            $statusBadge = '<span class="badge-leave">' . ucfirst($att['status']) . '</span>';
                    }

                    if (!empty($att['check_in']) && !empty($att['check_out'])) {
                        $checkIn = new DateTime($att['check_in']);
                        $checkOut = new DateTime($att['check_out']);
                        $diff = $checkIn->diff($checkOut);
                        $hoursWorked = $diff->h + ($diff->i / 60);
                    }

                    $otPay = ($att['overtime_hours'] ?? 0) * $s_perHour;
                    $dailyPay = $workPay + $otPay;
                    $grandTotal += $dailyPay;
                } else {
                    $statusClass = '';
                    $statusBadge = '<span class="badge bg-secondary"><i class="fas fa-question me-1"></i>Not Marked</span>';
                }
            ?>
            <div class="col-lg-6 col-xl-4">
                <div class="individual-sheet <?php echo $statusClass; ?>">
                    <div class="individual-sheet-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0"><i class="fas fa-user me-2"></i><?php echo $staff['full_name']; ?></h5>
                            <small class="opacity-75"><?php echo $staff['employee_id']; ?> | <?php echo $staff['designation']; ?></small>
                        </div>
                        <div class="text-end">
                            <?php echo $statusBadge; ?>
                        </div>
                    </div>
                    <div class="individual-sheet-body">
                        <!-- Attendance Details -->
                        <?php if ($att): ?>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <small class="text-muted d-block">Check In</small>
                                <strong class="text-success"><i class="fas fa-sign-in-alt me-1"></i><?php echo $att['check_in_time'] ?: '—'; ?></strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Check Out</small>
                                <strong class="text-danger"><i class="fas fa-sign-out-alt me-1"></i><?php echo $att['check_out_time'] ?: '—'; ?></strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Hours Worked</small>
                                <strong class="text-primary"><?php echo $hoursWorked > 0 ? number_format($hoursWorked, 2) . ' hrs' : '—'; ?></strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Overtime</small>
                                <strong class="text-warning"><?php echo ($att['overtime_hours'] ?? 0) > 0 ? ($att['overtime_hours'] ?? 0) . ' hrs' : '—'; ?></strong>
                            </div>
                        </div>
                        <?php if ($att['notes']): ?>
                        <div class="alert alert-light p-2 mb-3">
                            <small class="text-muted"><i class="fas fa-sticky-note me-1"></i><?php echo $att['notes']; ?></small>
                        </div>
                        <?php endif; ?>
                        <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-clipboard-list text-muted" style="font-size: 2rem;"></i>
                            <p class="text-muted mt-2 mb-0">No attendance marked for <?php echo date('d M Y', strtotime($selectedDate)); ?></p>
                        </div>
                        <?php endif; ?>

                        <!-- Salary Breakdown -->
                        <div class="salary-breakdown-mini mb-3">
                            <small class="text-muted d-block mb-2"><i class="fas fa-calculator me-1"></i>Auto Salary Rates</small>
                            <div class="row text-center g-1">
                                <div class="col"><small class="text-muted" style="font-size:0.65rem;">Min</small><br><strong style="font-size:0.75rem;"><?php echo formatCurrency($s_perMinute); ?></strong></div>
                                <div class="col"><small class="text-muted" style="font-size:0.65rem;">Hour</small><br><strong style="font-size:0.75rem;"><?php echo formatCurrency($s_perHour); ?></strong></div>
                                <div class="col"><small class="text-muted" style="font-size:0.65rem;">Day</small><br><strong style="font-size:0.75rem;"><?php echo formatCurrency($s_perDay); ?></strong></div>
                                <div class="col"><small class="text-muted" style="font-size:0.65rem;">Week</small><br><strong style="font-size:0.75rem;"><?php echo formatCurrency($s_perWeek); ?></strong></div>
                                <div class="col"><small class="text-muted" style="font-size:0.65rem;">Month</small><br><strong style="font-size:0.75rem;"><?php echo formatCurrency($s_perMonth); ?></strong></div>
                            </div>
                        </div>

                        <!-- Daily Pay -->
                        <?php if ($att): ?>
                        <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded">
                            <span><i class="fas fa-money-bill-wave me-1 text-success"></i>Daily Pay:</span>
                            <div class="text-end">
                                <strong class="text-success h5 mb-0"><?php echo formatCurrency($dailyPay); ?></strong><br>
                                <small class="text-muted">Work: <?php echo formatCurrency($workPay); ?> + OT: <?php echo formatCurrency($otPay); ?></small>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Mark Attendance Button -->
                        <div class="mt-3 d-flex gap-2">
                            <button class="btn btn-sm btn-primary flex-fill" data-bs-toggle="modal" data-bs-target="#markAttendanceModal<?php echo $staff['id']; ?>">
                                <i class="fas fa-<?php echo $att ? 'edit' : 'plus'; ?> me-1"></i><?php echo $att ? 'Edit Attendance' : 'Mark Attendance'; ?>
                            </button>
                            <a href="salary.php?action=records&staff_id=<?php echo $staff['id']; ?>" class="btn btn-sm btn-outline-success">
                                <i class="fas fa-money-bill-wave"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mark/Edit Attendance Modal for Each Staff -->
            <div class="modal fade" id="markAttendanceModal<?php echo $staff['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title"><i class="fas fa-<?php echo $att ? 'edit' : 'plus'; ?> me-2"></i><?php echo $att ? 'Edit' : 'Mark'; ?> Attendance — <?php echo $staff['full_name']; ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>">
                                <input type="hidden" name="staff_name" value="<?php echo $staff['full_name']; ?>">

                                <div class="mb-3">
                                    <label class="form-label">Date</label>
                                    <input type="date" name="attendance_date" class="form-control" value="<?php echo $selectedDate; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="attendance_status" class="form-select" required>
                                        <option value="present" <?php echo ($att && $att['status'] == 'present') ? 'selected' : ''; ?>>Present (Full Day)</option>
                                        <option value="half_day" <?php echo ($att && $att['status'] == 'half_day') ? 'selected' : ''; ?>>Half Day (50%)</option>
                                        <option value="absent" <?php echo ($att && $att['status'] == 'absent') ? 'selected' : ''; ?>>Absent (0%)</option>
                                        <option value="leave" <?php echo ($att && $att['status'] == 'leave') ? 'selected' : ''; ?>>Leave</option>
                                        <option value="holiday" <?php echo ($att && $att['status'] == 'holiday') ? 'selected' : ''; ?>>Holiday</option>
                                    </select>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Check In</label>
                                        <input type="time" name="check_in" class="form-control" value="<?php echo $att ? date('H:i', strtotime($att['check_in'])) : '09:00'; ?>">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Check Out</label>
                                        <input type="time" name="check_out" class="form-control" value="<?php echo $att ? date('H:i', strtotime($att['check_out'])) : '17:00'; ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Overtime Hours</label>
                                    <input type="number" name="overtime_hours" class="form-control" step="0.5" value="<?php echo $att ? ($att['overtime_hours'] ?? 0) : 0; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" class="form-control" rows="2"><?php echo $att ? ($att['notes'] ?? '') : ''; ?></textarea>
                                </div>

                                <!-- Auto Salary Preview for this Staff -->
                                <div class="alert alert-info">
                                    <h6 class="mb-2"><i class="fas fa-calculator me-2"></i><?php echo $staff['full_name']; ?> — Salary Rates</h6>
                                    <div class="row text-center">
                                        <div class="col"><small>Per Min</small><br><strong><?php echo formatCurrency($s_perMinute); ?></strong></div>
                                        <div class="col"><small>Per Hour</small><br><strong><?php echo formatCurrency($s_perHour); ?></strong></div>
                                        <div class="col"><small>Per Day</small><br><strong><?php echo formatCurrency($s_perDay); ?></strong></div>
                                        <div class="col"><small>Per Week</small><br><strong><?php echo formatCurrency($s_perWeek); ?></strong></div>
                                        <div class="col"><small>Per Month</small><br><strong><?php echo formatCurrency($s_perMonth); ?></strong></div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="mark_attendance" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Attendance</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Grand Total -->
        <?php if ($grandTotal > 0): ?>
        <div class="alert alert-success d-flex justify-content-between align-items-center mt-4">
            <span><i class="fas fa-calculator me-2"></i><strong>Grand Total Daily Payout for <?php echo date('d F Y', strtotime($selectedDate)); ?>:</strong></span>
            <strong class="h4 mb-0"><?php echo formatCurrency($grandTotal); ?></strong>
        </div>
        <?php endif; ?>

        <?php elseif ($action == 'attendance_log'): ?>
        <!-- ==================== SECTION: INDIVIDUAL ATTENDANCE SHEETS ==================== -->
        <div class="section-divider" data-label="INDIVIDUAL ATTENDANCE SHEETS — <?php echo date('d M Y, h:i A'); ?>"></div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Monthly Individual Sheets</h5>
            <form method="GET" class="d-flex gap-2">
                <input type="hidden" name="action" value="attendance_log">
                <input type="month" name="month" class="form-control" value="<?php echo $selectedMonth; ?>">
                <button type="submit" class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i>Filter</button>
            </form>
        </div>

        <?php foreach ($staffList as $staff): 
            $records = $staffMonthlyAttendance[$staff['id']] ?? [];
            $staffMonthTotal = 0;
            $presentCount = 0;
            $absentCount = 0;
            $halfCount = 0;
            $leaveCount = 0;
            $totalOt = 0;

            $st_perDay = $staff['salary'] / 30;
            $st_perHour = $st_perDay / 8;
            $st_perMinute = $st_perHour / 60;
            $st_perWeek = $st_perDay * 7;
            $st_perMonth = $staff['salary'];
        ?>
        <div class="individual-sheet mb-4">
            <div class="individual-sheet-header">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0"><i class="fas fa-user me-2"></i><?php echo $staff['full_name']; ?></h5>
                        <small class="opacity-75"><?php echo $staff['employee_id']; ?> | <?php echo $staff['designation']; ?> | <?php echo ucfirst(str_replace('_', ' ', $staff['department'])); ?></small>
                    </div>
                    <div class="col-md-6 text-md-end mt-2 mt-md-0">
                        <span class="badge bg-light text-dark me-2">Present: <?php echo $presentCount; ?></span>
                        <span class="badge bg-light text-dark me-2">Absent: <?php echo $absentCount; ?></span>
                        <span class="badge bg-light text-dark me-2">Half: <?php echo $halfCount; ?></span>
                        <span class="badge bg-light text-dark">Leave: <?php echo $leaveCount; ?></span>
                    </div>
                </div>
            </div>
            <div class="individual-sheet-body">
                <!-- Salary Breakdown Header -->
                <div class="salary-breakdown-mini mb-3">
                    <small class="text-muted d-block mb-2"><i class="fas fa-calculator me-1"></i>Auto Salary Breakdown for <?php echo $staff['full_name']; ?></small>
                    <div class="row text-center g-1">
                        <div class="col"><small class="text-muted" style="font-size:0.7rem;">Per Minute</small><br><strong class="text-secondary" style="font-size:0.85rem;"><?php echo formatCurrency($st_perMinute); ?></strong></div>
                        <div class="col"><small class="text-muted" style="font-size:0.7rem;">Per Hour</small><br><strong class="text-info" style="font-size:0.85rem;"><?php echo formatCurrency($st_perHour); ?></strong></div>
                        <div class="col"><small class="text-muted" style="font-size:0.7rem;">Per Day</small><br><strong class="text-primary" style="font-size:0.85rem;"><?php echo formatCurrency($st_perDay); ?></strong></div>
                        <div class="col"><small class="text-muted" style="font-size:0.7rem;">Per Week</small><br><strong class="text-warning" style="font-size:0.85rem;"><?php echo formatCurrency($st_perWeek); ?></strong></div>
                        <div class="col"><small class="text-muted" style="font-size:0.7rem;">Per Month</small><br><strong class="text-success" style="font-size:0.85rem;"><?php echo formatCurrency($st_perMonth); ?></strong></div>
                    </div>
                </div>

                <?php if (!empty($records)): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Marked At</th>
                                <th>Status</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Hours</th>
                                <th>OT</th>
                                <th>Daily Pay</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $rec): 
                                $rec_perDay = $staff['salary'] / 30;
                                $rec_perHour = $rec_perDay / 8;

                                $recWorkPay = 0;
                                if ($rec['status'] == 'present') {
                                    $recWorkPay = $rec_perDay;
                                    $presentCount++;
                                } elseif ($rec['status'] == 'half_day') {
                                    $recWorkPay = $rec_perDay * 0.5;
                                    $halfCount++;
                                } elseif ($rec['status'] == 'absent') {
                                    $absentCount++;
                                } elseif ($rec['status'] == 'leave') {
                                    $leaveCount++;
                                }

                                $recOtPay = ($rec['overtime_hours'] ?? 0) * $rec_perHour;
                                $totalOt += ($rec['overtime_hours'] ?? 0);
                                $recDaily = $recWorkPay + $recOtPay;
                                $staffMonthTotal += $recDaily;

                                $recHours = 0;
                                if (!empty($rec['check_in']) && !empty($rec['check_out'])) {
                                    $rIn = new DateTime($rec['check_in']);
                                    $rOut = new DateTime($rec['check_out']);
                                    $rDiff = $rIn->diff($rOut);
                                    $recHours = $rDiff->h + ($rDiff->i / 60);
                                }
                            ?>
                            <tr class="<?php echo 'attendance-' . ($rec['status'] == 'half_day' ? 'half' : $rec['status']); ?>">
                                <td><strong><?php echo date('d M Y', strtotime($rec['date'])); ?></strong></td>
                                <td><small class="text-muted"><?php echo date('h:i A', strtotime($rec['created_at'])); ?></small></td>
                                <td>
                                    <?php if ($rec['status'] == 'present'): ?>
                                    <span class="badge-present">Present</span>
                                    <?php elseif ($rec['status'] == 'absent'): ?>
                                    <span class="badge-absent">Absent</span>
                                    <?php elseif ($rec['status'] == 'half_day'): ?>
                                    <span class="badge-half">Half Day</span>
                                    <?php else: ?>
                                    <span class="badge-leave"><?php echo ucfirst($rec['status']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $rec['check_in_time'] ?: '—'; ?></td>
                                <td><?php echo $rec['check_out_time'] ?: '—'; ?></td>
                                <td><?php echo $recHours > 0 ? number_format($recHours, 1) . 'h' : '—'; ?></td>
                                <td><?php echo ($rec['overtime_hours'] ?? 0) > 0 ? ($rec['overtime_hours'] ?? 0) . 'h' : '—'; ?></td>
                                <td>
                                    <strong class="text-success"><?php echo formatCurrency($recDaily); ?></strong><br>
                                    <small class="text-muted">W: <?php echo formatCurrency($recWorkPay); ?> + OT: <?php echo formatCurrency($recOtPay); ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="6" class="text-end"><strong>Monthly Total:</strong></td>
                                <td><strong class="text-warning"><?php echo $totalOt; ?>h OT</strong></td>
                                <td><strong class="text-danger"><?php echo formatCurrency($staffMonthTotal); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-inbox text-muted" style="font-size: 2rem;"></i>
                    <p class="text-muted mt-2">No attendance records for <?php echo date('F Y', strtotime($selectedMonth . '-01')); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Add Staff Modal -->
    <div class="modal fade" id="addStaffModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New Staff</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone *</label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Emergency Contact</label>
                                <input type="tel" name="emergency_contact" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Designation *</label>
                                <input type="text" name="designation" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Department *</label>
                                <select name="department" class="form-select" required>
                                    <option value="front_office">Front Office</option>
                                    <option value="housekeeping">Housekeeping</option>
                                    <option value="kitchen">Kitchen</option>
                                    <option value="maintenance">Maintenance</option>
                                    <option value="management">Management</option>
                                    <option value="security">Security</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Join Date *</label>
                                <input type="date" name="join_date" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Monthly Salary (₹) *</label>
                                <input type="number" name="salary" class="form-control" step="0.01" required id="addStaffSalary" oninput="updateAddStaffBreakdown()">
                                <div class="mt-2 p-2 bg-light rounded" id="addStaffBreakdown" style="display: none;">
                                    <small class="text-muted d-block mb-1"><i class="fas fa-calculator me-1"></i>Auto Calculated Rates:</small>
                                    <div class="row text-center g-1">
                                        <div class="col"><small class="text-muted">Per Min</small><br><strong class="text-secondary" id="addPerMin">₹0.00</strong></div>
                                        <div class="col"><small class="text-muted">Per Hour</small><br><strong class="text-info" id="addPerHour">₹0.00</strong></div>
                                        <div class="col"><small class="text-muted">Per Day</small><br><strong class="text-primary" id="addPerDay">₹0.00</strong></div>
                                        <div class="col"><small class="text-muted">Per Week</small><br><strong class="text-warning" id="addPerWeek">₹0.00</strong></div>
                                        <div class="col"><small class="text-muted">Per Month</small><br><strong class="text-success" id="addPerMonth">₹0.00</strong></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Bank Account</label>
                                <input type="text" name="bank_account" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Bank Name</label>
                                <input type="text" name="bank_name" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">IFSC Code</label>
                                <input type="text" name="ifsc_code" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_staff" class="btn btn-primary"><i class="fas fa-save me-2"></i>Add Staff</button>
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

        function updateAddStaffBreakdown() {
            const salary = parseFloat(document.getElementById('addStaffSalary').value) || 0;
            const breakdownDiv = document.getElementById('addStaffBreakdown');
            if (salary > 0) {
                const perDay = salary / 30;
                const perHour = perDay / 8;
                const perMinute = perHour / 60;
                const perWeek = perDay * 7;
                const perMonth = salary;
                document.getElementById('addPerMin').textContent = '₹' + perMinute.toFixed(2);
                document.getElementById('addPerHour').textContent = '₹' + perHour.toFixed(2);
                document.getElementById('addPerDay').textContent = '₹' + perDay.toFixed(2);
                document.getElementById('addPerWeek').textContent = '₹' + perWeek.toFixed(2);
                document.getElementById('addPerMonth').textContent = '₹' + perMonth.toFixed(2);
                breakdownDiv.style.display = 'block';
            } else {
                breakdownDiv.style.display = 'none';
            }
        }
    </script>

    <script>
    // Enhanced Salary Calculator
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

    function updateAddStaffBreakdown() {
        const salary = parseFloat(document.getElementById('addStaffSalary').value) || 0;
        const breakdownDiv = document.getElementById('addStaffBreakdown');

        if (salary > 0) {
            const calc = calculateSalaryBreakdown(salary);
            document.getElementById('addPerMin').textContent = '₹' + calc.perMinute;
            document.getElementById('addPerHour').textContent = '₹' + calc.perHour;
            document.getElementById('addPerDay').textContent = '₹' + calc.perDay;
            document.getElementById('addPerWeek').textContent = '₹' + calc.perWeek;
            document.getElementById('addPerMonth').textContent = '₹' + calc.perMonth;
            breakdownDiv.style.display = 'block';
        } else {
            breakdownDiv.style.display = 'none';
        }
    }

    // Auto-calculate for all staff cards on page load
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.staff-card').forEach(function(card) {
            const salaryEl = card.querySelector('[data-salary]');
            if (salaryEl) {
                const salary = parseFloat(salaryEl.dataset.salary);
                const calc = calculateSalaryBreakdown(salary);
                if (calc) {
                    const breakdownEl = card.querySelector('.salary-breakdown-mini');
                    if (breakdownEl) {
                        breakdownEl.querySelectorAll('.col').forEach(function(col, idx) {
                            const labels = ['Per Min', 'Per Hour', 'Per Day', 'Per Week', 'Per Month'];
                            const values = [calc.perMinute, calc.perHour, calc.perDay, calc.perWeek, calc.perMonth];
                            if (idx < values.length) {
                                col.querySelector('strong').textContent = '₹' + values[idx];
                            }
                        });
                    }
                }
            }
        });
    });
    </script>

</body>
</html>