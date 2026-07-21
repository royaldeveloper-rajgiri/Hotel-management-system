<?php
require_once 'config.php';
requireLogin();

$action = $_GET['action'] ?? 'list';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = sanitize($_POST['category_name']);
        $description = sanitize($_POST['category_description']);

        $db->query("INSERT INTO food_categories (name, description) VALUES (:name, :desc)");
        $db->bind(':name', $name);
        $db->bind(':desc', $description);
        $db->execute();
        flashMessage('success', 'Category added successfully!');
        redirect('food-management.php');
    }

    if (isset($_POST['add_food'])) {
        $category_id = intval($_POST['category_id']);
        $name = sanitize($_POST['food_name']);
        $description = sanitize($_POST['food_description']);
        $price = floatval($_POST['food_price']);
        $cost_price = floatval($_POST['cost_price']);
        $is_veg = isset($_POST['is_veg']) ? 1 : 0;
        $image_path = '';

        // Handle image upload
        $image_path = '';
        if (isset($_FILES['food_image']) && $_FILES['food_image']['error'] == UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/food/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileTmp = $_FILES['food_image']['tmp_name'];
            $fileName = basename($_FILES['food_image']['name']);
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            // Validate file type
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($fileTmp);
            $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

            if (in_array($fileExt, $allowedTypes) && in_array($mimeType, $allowedMimes)) {
                // Generate safe filename
                $safeName = uniqid('food_', true) . '.' . $fileExt;
                $destination = $uploadDir . $safeName;

                if (move_uploaded_file($fileTmp, $destination)) {
                    $image_path = 'uploads/food/' . $safeName;
                }
            }
        }

        $db->query("INSERT INTO food_items (category_id, name, description, price, cost_price, is_veg, image) 
                   VALUES (:cat_id, :name, :desc, :price, :cost, :veg, :image)");
        $db->bind(':cat_id', $category_id);
        $db->bind(':name', $name);
        $db->bind(':desc', $description);
        $db->bind(':price', $price);
        $db->bind(':cost', $cost_price);
        $db->bind(':veg', $is_veg);
        $db->bind(':image', $image_path);
        $db->execute();
        flashMessage('success', 'Food item added successfully!');
        redirect('food-management.php');
    }

    if (isset($_POST['place_order'])) {
        $booking_id = intval($_POST['booking_id'] ?? 0);
        $guest_id = intval($_POST['guest_id'] ?? 0);
        $room_id = intval($_POST['room_id'] ?? 0);
        $order_type = sanitize($_POST['order_type']);

        $total = 0;
        $items = [];

        if (isset($_POST['food_items'])) {
            foreach ($_POST['food_items'] as $item) {
                if ($item['quantity'] > 0) {
                    $food_id = intval($item['food_id']);
                    $db->query("SELECT price FROM food_items WHERE id = :id");
                    $db->bind(':id', $food_id);
                    $food = $db->single();

                    $qty = intval($item['quantity']);
                    $price = $food['price'];
                    $itemTotal = $qty * $price;
                    $total += $itemTotal;

                    $items[] = [
                        'food_id' => $food_id,
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'total_price' => $itemTotal,
                        'instructions' => sanitize($item['instructions'] ?? '')
                    ];
                }
            }
        }

        if ($total > 0) {
            $gstAmount = ($total * GST_RATE) / 100;
            $finalAmount = $total + $gstAmount;

            try {
                $db->beginTransaction();

                $db->query("INSERT INTO food_orders (booking_id, guest_id, room_id, order_type, total_amount, gst_amount, final_amount) 
                           VALUES (:booking_id, :guest_id, :room_id, :order_type, :total, :gst, :final)");
                $db->bind(':booking_id', $booking_id ?: null);
                $db->bind(':guest_id', $guest_id ?: null);
                $db->bind(':room_id', $room_id ?: null);
                $db->bind(':order_type', $order_type);
                $db->bind(':total', $total);
                $db->bind(':gst', $gstAmount);
                $db->bind(':final', $finalAmount);
                $db->execute();
                $order_id = $db->lastInsertId();

                foreach ($items as $item) {
                    $db->query("INSERT INTO food_order_items (order_id, food_item_id, quantity, unit_price, total_price, special_instructions) 
                               VALUES (:order_id, :food_id, :qty, :price, :total, :instructions)");
                    $db->bind(':order_id', $order_id);
                    $db->bind(':food_id', $item['food_id']);
                    $db->bind(':qty', $item['quantity']);
                    $db->bind(':price', $item['unit_price']);
                    $db->bind(':total', $item['total_price']);
                    $db->bind(':instructions', $item['instructions']);
                    $db->execute();
                }

                $db->commit();
                flashMessage('success', 'Food order placed successfully! Order #' . $order_id);
                redirect('food-management.php?action=orders');
            } catch (Exception $e) {
                $db->rollback();
                flashMessage('error', 'Error: ' . $e->getMessage());
            }
        } else {
            flashMessage('error', 'Please select at least one food item.');
        }
    }

    if (isset($_POST['update_order_status'])) {
        $order_id = intval($_POST['order_id']);
        $status = sanitize($_POST['order_status']);

        $db->query("UPDATE food_orders SET order_status = :status WHERE id = :id");
        $db->bind(':status', $status);
        $db->bind(':id', $order_id);
        $db->execute();
        flashMessage('success', 'Order status updated!');
        redirect('food-management.php?action=orders');
    }

    if (isset($_POST['update_payment_status'])) {
        $order_id = intval($_POST['order_id']);
        $payment_status = sanitize($_POST['payment_status']);

        $db->query("UPDATE food_orders SET payment_status = :status WHERE id = :id");
        $db->bind(':status', $payment_status);
        $db->bind(':id', $order_id);
        $db->execute();
        flashMessage('success', 'Payment status updated!');
        redirect('food-management.php?action=orders');
    }

    if (isset($_POST['delete_food'])) {
        $food_id = intval($_POST['food_id']);

        // Get image path to delete file
        $db->query("SELECT image FROM food_items WHERE id = :id");
        $db->bind(':id', $food_id);
        $foodImg = $db->single();

        if ($foodImg && !empty($foodImg['image'])) {
            $imgPath = __DIR__ . '/' . $foodImg['image'];
            if (file_exists($imgPath)) {
                unlink($imgPath);
            }
        }

        $db->query("DELETE FROM food_items WHERE id = :id");
        $db->bind(':id', $food_id);
        $db->execute();
        flashMessage('success', 'Food item deleted successfully!');
        redirect('food-management.php');
    }
}

// Get data
$db->query("SELECT * FROM food_categories ORDER BY name");
$categories = $db->resultSet();

$db->query("SELECT fi.*, fc.name as category_name FROM food_items fi 
           JOIN food_categories fc ON fi.category_id = fc.id 
           ORDER BY fc.name, fi.name");
$foodItems = $db->resultSet();

$db->query("SELECT fo.*, g.full_name as guest_name, r.room_number,
            (SELECT SUM(quantity) FROM food_order_items WHERE order_id = fo.id) as total_items
            FROM food_orders fo
            LEFT JOIN guests g ON fo.guest_id = g.id
            LEFT JOIN rooms r ON fo.room_id = r.id
            ORDER BY fo.created_at DESC");
$orders = $db->resultSet();

// Get active bookings for order dropdown
$db->query("SELECT b.id, g.full_name as guest_name, r.room_number, r.id as room_id, g.id as guest_id
            FROM bookings b
            JOIN guests g ON b.guest_id = g.id
            JOIN rooms r ON b.room_id = r.id
            WHERE b.booking_status IN ('confirmed', 'checked_in')
            ORDER BY g.full_name");
$activeBookings = $db->resultSet();

$flash = flashMessage('success');
$error = flashMessage('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Management - <?php echo APP_NAME; ?></title>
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
        .food-card { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); transition: all 0.3s; }
        .food-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(15, 23, 42, 0.1); }
        .food-image { height: 150px; background: linear-gradient(135deg, #f59e0b 0%, #f43f5e 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 40px; border-radius: 15px 15px 0 0; overflow: hidden; position: relative; }
        .food-image img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s; }
        .food-image:hover img { transform: scale(1.05); }
        .veg-badge { position: absolute; top: 10px; left: 10px; width: 20px; height: 20px; border-radius: 3px; border: 2px solid; }
        .veg-badge.veg { background: green; border-color: green; }
        .veg-badge.non-veg { background: red; border-color: red; }
        .order-card { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 5px 20px rgba(15, 23, 42, 0.05); margin-bottom: 15px; }
        .status-placed { background: #e0f2fe; color: #0c4a6e; }
        .status-preparing { background: #fef3c7; color: #78350f; }
        .status-ready { background: #d1fae5; color: #064e3b; }
        .status-delivered { background: #e2e8f0; color: #334155; }
        .status-cancelled { background: #ffe4e6; color: #881337; }
        .payment-pending { background: #fef3c7; color: #78350f; }
        .payment-paid { background: #d1fae5; color: #064e3b; }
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
            <a href="food-management.php" class="nav-link active"><i class="fas fa-utensils"></i> Food & Restaurant</a>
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
                <h4 class="mb-0"><i class="fas fa-utensils me-2 text-primary"></i>Food & Restaurant Management</h4>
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

        <?php if ($error): ?>
        <div class="alert alert-<?php echo $error['class']; ?> alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error['message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Navigation Tabs -->
        <ul class="nav nav-pills mb-4">
            <li class="nav-item">
                <a class="nav-link <?php echo $action == 'list' ? 'active' : ''; ?>" href="?action=list">
                    <i class="fas fa-list me-1"></i>Menu Items
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $action == 'orders' ? 'active' : ''; ?>" href="?action=orders">
                    <i class="fas fa-shopping-cart me-1"></i>Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $action == 'place_order' ? 'active' : ''; ?>" href="?action=place_order">
                    <i class="fas fa-plus me-1"></i>New Order
                </a>
            </li>
        </ul>

        <?php if ($action == 'list'): ?>
        <!-- Categories -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">Food Categories</h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                <i class="fas fa-plus me-1"></i>Add Category
            </button>
        </div>

        <div class="row g-3 mb-4">
            <?php foreach ($categories as $cat): 
                $db->query("SELECT COUNT(*) as count FROM food_items WHERE category_id = :id");
                $db->bind(':id', $cat['id']);
                $itemCount = $db->single()['count'];
            ?>
            <div class="col-md-3 col-6">
                <div class="card border-0 rounded-4 shadow-sm">
                    <div class="card-body text-center">
                        <i class="fas fa-utensils fa-2x text-primary mb-2"></i>
                        <h6 class="mb-1"><?php echo $cat['name']; ?></h6>
                        <small class="text-muted"><?php echo $itemCount; ?> items</small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Food Items -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">Menu Items</h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFoodModal">
                <i class="fas fa-plus me-1"></i>Add Food Item
            </button>
        </div>

        <div class="row g-4">
            <?php foreach ($foodItems as $item): ?>
            <div class="col-lg-3 col-md-4 col-6">
                <div class="food-card">
                    <div class="food-image position-relative" style="overflow: hidden;">
                        <?php if (!empty($item['image']) && file_exists(__DIR__ . '/' . $item['image'])): ?>
                            <img src="<?php echo $item['image']; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <i class="fas fa-utensils fa-3x"></i>
                        <?php endif; ?>
                        <span class="veg-badge <?php echo $item['is_veg'] ? 'veg' : 'non-veg'; ?>"></span>
                        <form method="POST" class="position-absolute top-0 end-0 m-2" onsubmit="return confirm('Delete this item?');">
                            <input type="hidden" name="food_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" name="delete_food" class="btn btn-sm btn-danger rounded-circle" style="width: 30px; height: 30px; padding: 0;">
                                <i class="fas fa-trash-alt" style="font-size: 12px;"></i>
                            </button>
                        </form>
                    </div>
                    <div class="p-3">
                        <span class="badge bg-light text-dark mb-2"><?php echo $item['category_name']; ?></span>
                        <h6 class="mb-1"><?php echo $item['name']; ?></h6>
                        <p class="text-muted small mb-2"><?php echo substr($item['description'], 0, 50); ?>...</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="text-primary mb-0"><?php echo formatCurrency($item['price']); ?></h5>
                            <span class="badge <?php echo $item['status'] == 'available' ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ucfirst($item['status']); ?>
                            </span>
                        </div>
                        <small class="text-muted">Cost: <?php echo formatCurrency($item['cost_price']); ?></small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php elseif ($action == 'orders'): ?>
        <h5 class="mb-4">All Orders</h5>
        <?php foreach ($orders as $order): 
            $db->query("SELECT foi.*, fi.name as food_name FROM food_order_items foi 
                       JOIN food_items fi ON foi.food_item_id = fi.id WHERE foi.order_id = :id");
            $db->bind(':id', $order['id']);
            $orderItems = $db->resultSet();
        ?>
        <div class="order-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h6 class="mb-1">Order #<?php echo $order['id']; ?></h6>
                    <small class="text-muted">
                        <?php echo $order['guest_name'] ? $order['guest_name'] : 'Walk-in Customer'; ?> | 
                        Room <?php echo $order['room_number'] ?: 'N/A'; ?> | 
                        <?php echo ucfirst(str_replace('_', ' ', $order['order_type'])); ?>
                    </small>
                </div>
                <div class="text-end">
                    <span class="badge status-<?php echo $order['order_status']; ?> mb-1">
                        <?php echo ucfirst($order['order_status']); ?>
                    </span>
                    <span class="badge payment-<?php echo $order['payment_status']; ?> mb-1 ms-1">
                        <?php echo ucfirst($order['payment_status']); ?>
                    </span>
                    <p class="mb-0"><strong><?php echo formatCurrency($order['final_amount']); ?></strong></p>
                </div>
            </div>
            <div class="mb-3">
                <?php foreach ($orderItems as $oi): ?>
                <span class="badge bg-light text-dark me-1 mb-1">
                    <?php echo $oi['food_name']; ?> x<?php echo $oi['quantity']; ?>
                </span>
                <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <small class="text-muted"><?php echo formatDate($order['created_at'], 'd M Y H:i'); ?></small>
                <div class="d-flex gap-2">
                    <form method="POST" class="d-flex gap-2">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <select name="order_status" class="form-select form-select-sm" style="width: auto;">
                            <option value="placed" <?php echo $order['order_status'] == 'placed' ? 'selected' : ''; ?>>Placed</option>
                            <option value="preparing" <?php echo $order['order_status'] == 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                            <option value="ready" <?php echo $order['order_status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                            <option value="delivered" <?php echo $order['order_status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="cancelled" <?php echo $order['order_status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        <button type="submit" name="update_order_status" class="btn btn-sm btn-primary">Update</button>
                    </form>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <select name="payment_status" class="form-select form-select-sm d-inline-block" style="width: auto;" onchange="this.form.submit()">
                            <option value="pending" <?php echo $order['payment_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="paid" <?php echo $order['payment_status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                        </select>
                        <input type="hidden" name="update_payment_status">
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php elseif ($action == 'place_order'): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Place New Order</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="orderForm">
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label">Order Type</label>
                            <select name="order_type" class="form-select" required>
                                <option value="room_service">Room Service</option>
                                <option value="dine_in">Dine In</option>
                                <option value="takeaway">Takeaway</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Select Booking (Optional)</label>
                            <select name="booking_id" class="form-select" id="bookingSelect">
                                <option value="">Select Booking</option>
                                <?php foreach ($activeBookings as $ab): ?>
                                <option value="<?php echo $ab['id']; ?>" data-room="<?php echo $ab['room_number']; ?>" data-room-id="<?php echo $ab['room_id']; ?>" data-guest-id="<?php echo $ab['guest_id']; ?>">
                                    <?php echo $ab['guest_name']; ?> - Room <?php echo $ab['room_number']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Room Number</label>
                            <input type="text" name="room_id" class="form-control" id="roomDisplay" readonly>
                        </div>
                    </div>
                    <input type="hidden" name="guest_id" id="guestIdInput" value="">
                    <input type="hidden" name="room_id" id="roomIdInput" value="">

                    <h6 class="text-primary mb-3"><i class="fas fa-list me-2"></i>Select Items</h6>

                    <?php foreach ($categories as $cat): 
                        $db->query("SELECT * FROM food_items WHERE category_id = :id AND status = 'available' ORDER BY name");
                        $db->bind(':id', $cat['id']);
                        $catItems = $db->resultSet();
                        if (empty($catItems)) continue;
                    ?>
                    <div class="mb-4">
                        <h6 class="badge bg-primary mb-3"><?php echo $cat['name']; ?></h6>
                        <div class="row g-3">
                            <?php foreach ($catItems as $idx => $item): ?>
                            <div class="col-md-4">
                                <div class="card border-0 shadow-sm">
                                    <div class="position-relative" style="height: 120px; overflow: hidden;">
                                        <?php if (!empty($item['image']) && file_exists(__DIR__ . '/' . $item['image'])): ?>
                                            <img src="<?php echo $item['image']; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="w-100 h-100 d-flex align-items-center justify-content-center bg-light">
                                                <i class="fas fa-utensils fa-2x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <span class="veg-badge <?php echo $item['is_veg'] ? 'veg' : 'non-veg'; ?>" style="position: absolute; top: 5px; left: 5px;"></span>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1"><?php echo $item['name']; ?></h6>
                                                <small class="text-muted"><?php echo formatCurrency($item['price']); ?></small>
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <div class="input-group">
                                                <input type="number" name="food_items[<?php echo $item['id']; ?>][food_id]" value="<?php echo $item['id']; ?>" hidden>
                                                <input type="number" name="food_items[<?php echo $item['id']; ?>][quantity]" class="form-control" value="0" min="0" onchange="calculateOrderTotal()">
                                                <input type="text" name="food_items[<?php echo $item['id']; ?>][instructions]" class="form-control" placeholder="Instructions">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 offset-md-6">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal:</span>
                                        <strong id="orderSubtotal">₹0.00</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>GST (<?php echo GST_RATE; ?>%):</span>
                                        <span id="orderGST">₹0.00</span>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between">
                                        <span class="h5">Total:</span>
                                        <strong class="h5 text-primary" id="orderTotal">₹0.00</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-end mt-3">
                        <button type="submit" name="place_order" class="btn btn-primary btn-lg">
                            <i class="fas fa-shopping-cart me-2"></i>Place Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Category Name</label>
                            <input type="text" name="category_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="category_description" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Food Modal -->
    <div class="modal fade" id="addFoodModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add Food Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select" required>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" name="food_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="food_description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label">Selling Price</label>
                                <input type="number" name="food_price" class="form-control" step="0.01" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Cost Price</label>
                                <input type="number" name="cost_price" class="form-control" step="0.01" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Food Image</label>
                            <input type="file" name="food_image" class="form-control" accept="image/*">
                            <small class="text-muted">Allowed: JPG, PNG, GIF, WEBP (Max 5MB)</small>
                        </div>
                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" name="is_veg" id="isVeg" checked>
                            <label class="form-check-label" for="isVeg">Vegetarian</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_food" class="btn btn-primary">Add Food Item</button>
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

        document.getElementById('bookingSelect')?.addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            document.getElementById('roomDisplay').value = option.dataset.room || '';
            document.getElementById('roomIdInput').value = option.dataset.roomId || '';
            document.getElementById('guestIdInput').value = option.dataset.guestId || '';
        });

        function calculateOrderTotal() {
            let subtotal = 0;
            document.querySelectorAll('input[name^="food_items["][name$="[quantity]"]').forEach(input => {
                const qty = parseInt(input.value) || 0;
                const card = input.closest('.card-body');
                const priceText = card.querySelector('small').textContent;
                const price = parseFloat(priceText.replace('₹', '').replace(',', ''));
                subtotal += qty * price;
            });

            const gst = subtotal * <?php echo GST_RATE; ?> / 100;
            const total = subtotal + gst;

            document.getElementById('orderSubtotal').textContent = '₹' + subtotal.toFixed(2);
            document.getElementById('orderGST').textContent = '₹' + gst.toFixed(2);
            document.getElementById('orderTotal').textContent = '₹' + total.toFixed(2);
        }
    </script>
</body>
</html>