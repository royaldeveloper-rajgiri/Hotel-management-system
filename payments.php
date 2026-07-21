<?php
require_once 'config.php';
requireLogin();

$action = $_GET['action'] ?? 'dashboard';
$message = '';
$error = '';

function generateApiKey() {
    $prefix = 'RHPAY_' . strtoupper(substr(md5(uniqid()), 0, 6));
    $key = bin2hex(random_bytes(32));
    return $prefix . '_' . $key;
}

function generateApiSecret() {
    return bin2hex(random_bytes(48));
}

function hashApiKey($apiKey) {
    return hash('sha256', $apiKey . 'ROYAL_HOTEL_SECRET_SALT_2026');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['create_qr_order'])) {
        $amount = floatval($_POST['amount']);
        $customer_name = sanitize($_POST['customer_name']);
        $customer_email = sanitize($_POST['customer_email'] ?? '');
        $customer_phone = sanitize($_POST['customer_phone'] ?? '');
        $description = sanitize($_POST['description'] ?? 'QR Payment');
        $upi_id = sanitize($_POST['upi_id'] ?? 'royalhotel@upi');
        $notes = sanitize($_POST['notes'] ?? '');
        $orderId = 'RHPAY_QR_' . date('Ymd') . '_' . strtoupper(substr(uniqid(), -8));
        $transactionToken = bin2hex(random_bytes(24));
        try {
            $db->beginTransaction();
            $db->query("INSERT INTO payment_orders (order_id, transaction_token, bill_id, amount, currency, status, customer_name, customer_email, customer_phone, payment_method, description, created_by) VALUES (:order_id, :token, NULL, :amount, 'INR', 'created', :name, :email, :phone, 'upi', :desc, :created_by)");
            $db->bind(':order_id', $orderId);
            $db->bind(':token', $transactionToken);
            $db->bind(':amount', $amount);
            $db->bind(':name', $customer_name);
            $db->bind(':email', $customer_email);
            $db->bind(':phone', $customer_phone);
            $db->bind(':desc', $description);
            $db->bind(':created_by', $_SESSION['user_id']);
            $db->execute();
            $db->commit();
            flashMessage('success', 'QR Payment order created! ID: ' . $orderId);
            redirect('payments.php?action=qr&order=' . $orderId);
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error: ' . $e->getMessage();
        }
    }
    if (isset($_POST['verify_qr_payment'])) {
        $order_id = sanitize($_POST['order_id']);
        $utr_number = sanitize($_POST['utr_number']);
        $payment_method = sanitize($_POST['payment_method'] ?? 'upi');
        $notes = sanitize($_POST['notes'] ?? '');
        try {
            $db->beginTransaction();
            $db->query("SELECT * FROM payment_orders WHERE order_id = :order_id AND status = 'created'");
            $db->bind(':order_id', $order_id);
            $order = $db->single();
            if (!$order) throw new Exception('Order not found or already processed.');
            if (!isset($_POST['transaction_token']) || $_POST['transaction_token'] !== $order['transaction_token']) throw new Exception('Invalid transaction token. Security violation.');
            $paymentId = 'RHPAY_QR_TXN_' . date('YmdHis') . '_' . strtoupper(substr(uniqid(), -6));
            $db->query("UPDATE payment_orders SET status = 'paid', payment_id = :payment_id, paid_at = NOW(), payment_method = :method, transaction_id = :trans_id WHERE order_id = :order_id");
            $db->bind(':payment_id', $paymentId);
            $db->bind(':method', $payment_method);
            $db->bind(':trans_id', $utr_number);
            $db->bind(':order_id', $order_id);
            $db->execute();
            $db->query("INSERT INTO payment_logs (reference_id, reference_type, gateway, amount, currency, status, transaction_id, gateway_response, created_by) VALUES (:ref_id, 'qr_payment', :gateway, :amount, 'INR', 'success', :trans_id, :response, :created_by)");
            $db->bind(':ref_id', $order['id']);
            $db->bind(':gateway', $payment_method);
            $db->bind(':amount', $order['amount']);
            $db->bind(':trans_id', $paymentId);
            $db->bind(':response', json_encode(['order_id' => $order_id, 'token' => $order['transaction_token'], 'utr_number' => $utr_number, 'processed_by' => $_SESSION['user_id'], 'notes' => $notes]));
            $db->bind(':created_by', $_SESSION['user_id']);
            $db->execute();
            $db->commit();
            flashMessage('success', 'QR Payment verified! ID: ' . $paymentId);
            redirect('payments.php?action=qr&verified=' . $paymentId);
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error: ' . $e->getMessage();
        }
    }

    if (isset($_POST['generate_api_key']) && isAdmin()) {
        $keyName = sanitize($_POST['key_name']);
        $keyOwner = sanitize($_POST['key_owner']);
        $permissions = sanitize($_POST['permissions'] ?? 'read');
        $expiryDays = intval($_POST['expiry_days'] ?? 365);
        $apiKey = generateApiKey();
        $apiSecret = generateApiSecret();
        $hashedKey = hashApiKey($apiKey);
        $db->query("INSERT INTO api_keys (key_name, api_key_hash, api_secret_hash, owner, permissions, expiry_date, created_by, status) VALUES (:name, :key_hash, :secret_hash, :owner, :perms, DATE_ADD(CURDATE(), INTERVAL :days DAY), :created_by, 'active')");
        $db->bind(':name', $keyName);
        $db->bind(':key_hash', $hashedKey);
        $db->bind(':secret_hash', password_hash($apiSecret, PASSWORD_DEFAULT));
        $db->bind(':owner', $keyOwner);
        $db->bind(':perms', $permissions);
        $db->bind(':days', $expiryDays);
        $db->bind(':created_by', $_SESSION['user_id']);
        $db->execute();
        $keyId = $db->lastInsertId();
        $_SESSION['new_api_key'] = ['id' => $keyId, 'key' => $apiKey, 'secret' => $apiSecret, 'name' => $keyName];
        flashMessage('success', 'API Key generated! Save it now - shown only once.');
        redirect('payments.php?action=api_keys');
    }
    if (isset($_POST['revoke_api_key']) && isAdmin()) {
        $keyId = intval($_POST['key_id']);
        $db->query("UPDATE api_keys SET status = 'revoked', revoked_at = NOW(), revoked_by = :by WHERE id = :id");
        $db->bind(':by', $_SESSION['user_id']);
        $db->bind(':id', $keyId);
        $db->execute();
        flashMessage('success', 'API Key revoked.');
        redirect('payments.php?action=api_keys');
    }
    if (isset($_POST['create_order'])) {
        $bill_id = intval($_POST['bill_id']);
        $amount = floatval($_POST['amount']);
        $customer_name = sanitize($_POST['customer_name']);
        $customer_email = sanitize($_POST['customer_email']);
        $customer_phone = sanitize($_POST['customer_phone']);
        $payment_method = sanitize($_POST['payment_method']);
        $description = sanitize($_POST['description']);
        $orderId = 'RHPAY_' . date('Ymd') . '_' . strtoupper(substr(uniqid(), -8));
        $transactionToken = bin2hex(random_bytes(24));
        try {
            $db->beginTransaction();
            $db->query("INSERT INTO payment_orders (order_id, transaction_token, bill_id, amount, currency, status, customer_name, customer_email, customer_phone, payment_method, description, created_by) VALUES (:order_id, :token, :bill_id, :amount, 'INR', 'created', :name, :email, :phone, :method, :desc, :created_by)");
            $db->bind(':order_id', $orderId);
            $db->bind(':token', $transactionToken);
            $db->bind(':bill_id', $bill_id);
            $db->bind(':amount', $amount);
            $db->bind(':name', $customer_name);
            $db->bind(':email', $customer_email);
            $db->bind(':phone', $customer_phone);
            $db->bind(':method', $payment_method);
            $db->bind(':desc', $description);
            $db->bind(':created_by', $_SESSION['user_id']);
            $db->execute();
            $db->commit();
            flashMessage('success', 'Payment order created! ID: ' . $orderId);
            redirect('payments.php?action=checkout&order_id=' . $orderId);
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error: ' . $e->getMessage();
        }
    }
    if (isset($_POST['process_payment'])) {
        $order_id = sanitize($_POST['order_id']);
        $payment_method = sanitize($_POST['payment_method']);
        $transaction_id = sanitize($_POST['transaction_id'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        try {
            $db->beginTransaction();
            $db->query("SELECT * FROM payment_orders WHERE order_id = :order_id AND status = 'created'");
            $db->bind(':order_id', $order_id);
            $order = $db->single();
            if (!$order) throw new Exception('Order not found or already processed.');
            if (!isset($_POST['transaction_token']) || $_POST['transaction_token'] !== $order['transaction_token']) throw new Exception('Invalid transaction token. Security violation.');
            $paymentId = 'RHPAY_TXN_' . date('YmdHis') . '_' . strtoupper(substr(uniqid(), -6));
            $db->query("UPDATE payment_orders SET status = 'paid', payment_id = :payment_id, paid_at = NOW(), payment_method = :method, transaction_id = :trans_id WHERE order_id = :order_id");
            $db->bind(':payment_id', $paymentId);
            $db->bind(':method', $payment_method);
            $db->bind(':trans_id', $transaction_id);
            $db->bind(':order_id', $order_id);
            $db->execute();
            if ($order['bill_id']) {
                $db->query("UPDATE bills SET paid_amount = paid_amount + :amount, status = CASE WHEN paid_amount + :amount2 >= total_amount THEN 'paid' ELSE 'partial' END WHERE id = :bill_id");
                $db->bind(':amount', $order['amount']);
                $db->bind(':amount2', $order['amount']);
                $db->bind(':bill_id', $order['bill_id']);
                $db->execute();
            }
            $db->query("INSERT INTO payment_logs (reference_id, reference_type, gateway, amount, currency, status, transaction_id, gateway_response, created_by) VALUES (:ref_id, 'bill', :gateway, :amount, 'INR', 'success', :trans_id, :response, :created_by)");
            $db->bind(':ref_id', $order['bill_id'] ?? 0);
            $db->bind(':gateway', $payment_method);
            $db->bind(':amount', $order['amount']);
            $db->bind(':trans_id', $paymentId);
            $db->bind(':response', json_encode(['order_id' => $order_id, 'token' => $order['transaction_token'], 'processed_by' => $_SESSION['user_id'], 'notes' => $notes]));
            $db->bind(':created_by', $_SESSION['user_id']);
            $db->execute();
            $db->commit();
            flashMessage('success', 'Payment processed! ID: ' . $paymentId);
            redirect('payments.php?action=success&payment_id=' . $paymentId);
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error: ' . $e->getMessage();
        }
    }
    if (isset($_POST['manual_payment'])) {
        $bill_id = intval($_POST['bill_id']);
        $amount = floatval($_POST['amount']);
        $payment_method = sanitize($_POST['payment_method']);
        $transaction_id = sanitize($_POST['transaction_id'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        try {
            $db->beginTransaction();
            $paymentId = 'RHPAY_MANUAL_' . date('YmdHis') . '_' . strtoupper(substr(uniqid(), -6));
            $db->query("UPDATE bills SET paid_amount = paid_amount + :amount, payment_method = :method, transaction_id = :trans_id, status = CASE WHEN paid_amount + :amount2 >= total_amount THEN 'paid' ELSE 'partial' END WHERE id = :id");
            $db->bind(':amount', $amount);
            $db->bind(':method', $payment_method);
            $db->bind(':trans_id', $transaction_id);
            $db->bind(':amount2', $amount);
            $db->bind(':id', $bill_id);
            $db->execute();
            $db->query("INSERT INTO payment_logs (reference_id, reference_type, gateway, amount, currency, status, transaction_id, gateway_response, created_by) VALUES (:ref_id, 'bill', :method, :amount, 'INR', 'success', :trans_id, :response, :created_by)");
            $db->bind(':ref_id', $bill_id);
            $db->bind(':method', $payment_method);
            $db->bind(':amount', $amount);
            $db->bind(':trans_id', $paymentId);
            $db->bind(':response', json_encode(['type' => 'manual', 'notes' => $notes, 'processed_by' => $_SESSION['user_id']]));
            $db->bind(':created_by', $_SESSION['user_id']);
            $db->execute();
            $db->commit();
            flashMessage('success', 'Manual payment: ' . formatCurrency($amount) . ' via ' . ucfirst($payment_method));
            redirect('payments.php');
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error: ' . $e->getMessage();
        }
    }
    if (isset($_POST['refund_payment'])) {
        $payment_id = sanitize($_POST['payment_id']);
        $refund_amount = floatval($_POST['refund_amount']);
        $reason = sanitize($_POST['refund_reason']);
        try {
            $db->beginTransaction();
            $db->query("SELECT * FROM payment_logs WHERE transaction_id = :payment_id AND status = 'success'");
            $db->bind(':payment_id', $payment_id);
            $originalPayment = $db->single();
            if (!$originalPayment) throw new Exception('Original payment not found.');
            if ($refund_amount > $originalPayment['amount']) throw new Exception('Refund exceeds original payment.');
            $refundId = 'RHPAY_REF_' . date('YmdHis') . '_' . strtoupper(substr(uniqid(), -6));
            $db->query("UPDATE payment_logs SET status = 'refunded' WHERE transaction_id = :payment_id");
            $db->bind(':payment_id', $payment_id);
            $db->execute();
            $db->query("INSERT INTO payment_logs (reference_id, reference_type, gateway, amount, currency, status, transaction_id, gateway_response, created_by) VALUES (:ref_id, 'bill', :gateway, :amount, 'INR', 'refunded', :trans_id, :response, :created_by)");
            $db->bind(':ref_id', $originalPayment['reference_id']);
            $db->bind(':gateway', $originalPayment['gateway']);
            $db->bind(':amount', $refund_amount);
            $db->bind(':trans_id', $refundId);
            $db->bind(':response', json_encode(['type' => 'refund', 'original_payment' => $payment_id, 'reason' => $reason, 'refunded_by' => $_SESSION['user_id']]));
            $db->bind(':created_by', $_SESSION['user_id']);
            $db->execute();
            $db->commit();
            flashMessage('success', 'Refund processed! ID: ' . $refundId);
            redirect('payments.php');
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

$db->query("SELECT COUNT(*) as total_transactions, SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as successful, SUM(CASE WHEN status = 'created' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed, SUM(CASE WHEN status = 'refunded' THEN 1 ELSE 0 END) as refunded, COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) as total_revenue, COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() AND status = 'paid' THEN amount ELSE 0 END), 0) as today_revenue FROM payment_orders");
$paymentStats = $db->single();

$db->query("SELECT po.*, b.bill_number, g.full_name as guest_name, r.room_number FROM payment_orders po LEFT JOIN bills b ON po.bill_id = b.id LEFT JOIN bookings bk ON b.booking_id = bk.id LEFT JOIN guests g ON bk.guest_id = g.id LEFT JOIN rooms r ON bk.room_id = r.id ORDER BY po.created_at DESC LIMIT 20");
$recentTransactions = $db->resultSet();

$db->query("SELECT b.*, g.full_name as guest_name, g.phone as guest_phone, r.room_number FROM bills b JOIN bookings bk ON b.booking_id = bk.id JOIN guests g ON bk.guest_id = g.id JOIN rooms r ON bk.room_id = r.id WHERE b.status IN ('unpaid', 'partial') ORDER BY b.created_at DESC LIMIT 10");
$pendingBills = $db->resultSet();

$checkoutOrder = null;
if ($action == 'checkout' && isset($_GET['order_id'])) {
    $db->query("SELECT po.*, b.bill_number, b.total_amount, g.full_name as guest_name, r.room_number FROM payment_orders po LEFT JOIN bills b ON po.bill_id = b.id LEFT JOIN bookings bk ON b.booking_id = bk.id LEFT JOIN guests g ON bk.guest_id = g.id LEFT JOIN rooms r ON bk.room_id = r.id WHERE po.order_id = :order_id");
    $db->bind(':order_id', sanitize($_GET['order_id']));
    $checkoutOrder = $db->single();
}

$successPayment = null;
if ($action == 'success' && isset($_GET['payment_id'])) {
    $db->query("SELECT pl.*, po.bill_id, po.customer_name, po.customer_email FROM payment_logs pl LEFT JOIN payment_orders po ON pl.transaction_id = po.payment_id WHERE pl.transaction_id = :payment_id");
    $db->bind(':payment_id', sanitize($_GET['payment_id']));
    $successPayment = $db->single();
}

$apiKeys = [];
if (isAdmin()) {
    $db->query("SELECT ak.*, u.full_name as created_by_name FROM api_keys ak LEFT JOIN users u ON ak.created_by = u.id ORDER BY ak.created_at DESC");
    $apiKeys = $db->resultSet();
}

// Fetch UPI settings from database
$upiId = 'royalhotel@upi';
$upiPayeeName = 'Royal Hotel';
$hotelLogo = '';
try {
    $db->query("SELECT setting_key, setting_value FROM payment_settings WHERE setting_key IN ('upi_id', 'upi_payee_name')");
    $settings = $db->resultSet();
    foreach ($settings as $setting) {
        if ($setting['setting_key'] == 'upi_id') $upiId = $setting['setting_value'];
        if ($setting['setting_key'] == 'upi_payee_name') $upiPayeeName = $setting['setting_value'];
    }
} catch (Exception $e) {
    // Settings table may not exist yet, use defaults
}

// Fetch hotel logo for branding
try {
    $db->query("SELECT logo FROM hotels WHERE id = 1 LIMIT 1");
    $hotelData = $db->single();
    if ($hotelData && !empty($hotelData['logo'])) {
        $hotelLogo = $hotelData['logo'];
    }
} catch (Exception $e) {
    // Hotels table may not exist
}

$flash = flashMessage('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #0d7377;
            --primary-dark: #0a5c5f;
            --primary-light: #14ffec;
            --accent: #14ffec;
            --bg-body: #f0f7f7;
            --bg-card: #ffffff;
            --bg-light: #f1f5f9;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --success: #10b981;
            --danger: #f43f5e;
            --warning: #f59e0b;
            --info: #0ea5e9;
        }
        body { background: var(--bg-body); font-family: 'Segoe UI', sans-serif; color: var(--text-dark); }
        .sidebar { width: 260px; height: 100vh; position: fixed; left: 0; top: 0; background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%); color: white; overflow-y: auto; z-index: 1000; }
        .sidebar-brand { padding: 25px 20px; border-bottom: 1px solid rgba(255,255,255,0.08); text-align: center; }
        .sidebar-brand i { font-size: 40px; color: var(--primary-light); }
        .nav-link { color: rgba(255,255,255,0.65); padding: 14px 25px; border-left: 4px solid transparent; transition: all 0.3s; text-decoration: none; display: flex; align-items: center; }
        .nav-link:hover, .nav-link.active { color: #fff; background: rgba(13, 115, 119, 0.15); border-left-color: var(--primary-light); }
        .nav-link i { width: 25px; margin-right: 10px; color: var(--primary-light); opacity: 0.8; }
        .nav-link:hover i, .nav-link.active i { opacity: 1; }
        .main-content { margin-left: 260px; padding: 20px; }
        .topbar { background: var(--bg-card); padding: 15px 25px; border-radius: 16px; box-shadow: 0 4px 24px rgba(15, 23, 42, 0.06); margin-bottom: 25px; border: 1px solid var(--border); }
        .stat-card { background: var(--bg-card); border-radius: 16px; padding: 25px; box-shadow: 0 4px 24px rgba(15, 23, 42, 0.06); text-align: center; border: 1px solid var(--border); transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 40px rgba(13, 115, 119, 0.12); }
        .stat-icon { width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 24px; margin: 0 auto 15px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; }
        .table-card { background: var(--bg-card); border-radius: 16px; padding: 25px; box-shadow: 0 4px 24px rgba(15, 23, 42, 0.06); border: 1px solid var(--border); }
        .table thead th { background: var(--bg-light); color: var(--text-dark); font-weight: 600; border-bottom: 2px solid var(--primary); }
        .table-hover tbody tr:hover { background: rgba(13, 115, 119, 0.04); }
        .payment-card { background: var(--bg-card); border-radius: 16px; padding: 30px; box-shadow: 0 4px 24px rgba(15, 23, 42, 0.06); border: 1px solid var(--border); transition: all 0.3s; }
        .payment-card:hover { transform: translateY(-4px); box-shadow: 0 12px 40px rgba(13, 115, 119, 0.12); }
        .payment-icon { width: 70px; height: 70px; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 30px; margin: 0 auto 20px; }
        .payment-icon.upi { background: linear-gradient(135deg, #0ea5e9, #14ffec); }
        .payment-icon.card { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); }
        .payment-icon.netbank { background: linear-gradient(135deg, var(--success), #059669); }
        .payment-icon.wallet { background: linear-gradient(135deg, var(--warning), #d97706); }
        .payment-icon.cash { background: linear-gradient(135deg, #64748b, #475569); }
        .payment-icon.qr { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
        .btn-primary { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); border: none; }
        .btn-primary:hover { background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%); box-shadow: 0 6px 20px rgba(13, 115, 119, 0.35); }
        .btn-success { background: linear-gradient(135deg, var(--success) 0%, #059669 100%); border: none; }
        .btn-danger { background: linear-gradient(135deg, var(--danger) 0%, #e11d48 100%); border: none; }
        .btn-warning { background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%); border: none; color: #fff; }
        .btn-info { background: linear-gradient(135deg, var(--info) 0%, #0284c7 100%); border: none; }
        .btn-dark { background: linear-gradient(135deg, #334155, #0f172a); border: none; }
        .badge-paid { background: var(--success); color: #fff; }
        .badge-pending { background: var(--warning); color: #fff; }
        .badge-failed { background: var(--danger); color: #fff; }
        .badge-refunded { background: var(--info); color: #fff; }
        .badge-created { background: var(--text-muted); color: #fff; }
        .badge-active { background: var(--success); color: #fff; }
        .badge-revoked { background: var(--danger); color: #fff; }
        .badge-expired { background: var(--warning); color: #fff; }
        .checkout-container { max-width: 600px; margin: 0 auto; }
        .checkout-card { background: var(--bg-card); border-radius: 20px; padding: 40px; box-shadow: 0 10px 50px rgba(13, 115, 119, 0.15); border: 1px solid var(--border); }
        .checkout-header { text-align: center; margin-bottom: 30px; }
        .checkout-amount { font-size: 48px; font-weight: 700; color: var(--primary); }
        .checkout-amount small { font-size: 20px; color: var(--text-muted); }
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 0.25rem rgba(13, 115, 119, 0.15); }
        .form-select:focus { border-color: var(--primary); box-shadow: 0 0 0 0.25rem rgba(13, 115, 119, 0.15); }
        .modal-header.bg-primary { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; }
        .modal-header.bg-success { background: linear-gradient(135deg, var(--success) 0%, #059669 100%) !important; }
        .modal-header.bg-danger { background: linear-gradient(135deg, var(--danger) 0%, #e11d48 100%) !important; }
        .modal-header.bg-dark { background: linear-gradient(135deg, #334155, #0f172a) !important; }
        .transaction-row { transition: all 0.2s; }
        .transaction-row:hover { background: rgba(13, 115, 119, 0.04); }
        .success-checkmark { width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, var(--success), #059669); display: flex; align-items: center; justify-content: center; color: white; font-size: 40px; margin: 0 auto 20px; }
        .failed-checkmark { width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, var(--danger), #e11d48); display: flex; align-items: center; justify-content: center; color: white; font-size: 40px; margin: 0 auto 20px; }
        .nav-pills .nav-link.active { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important; box-shadow: 0 4px 12px rgba(13, 115, 119, 0.3); }
        .nav-pills .nav-link { color: var(--text-muted); border-radius: 10px; }
        .nav-pills .nav-link:hover { color: var(--primary); background: rgba(13, 115, 119, 0.08); }
        .alert { border-radius: 12px; border: none; }
        .alert-success { background: linear-gradient(135deg, #d1fae5 0%, #dcfce7 100%); color: #064e3b; }
        .alert-danger { background: linear-gradient(135deg, #ffe4e6 0%, #fecdd3 100%); color: #881337; }
        .alert-info { background: linear-gradient(135deg, #e0f2fe 0%, #dbeafe 100%); color: #0c4a6e; }
        .alert-warning { background: linear-gradient(135deg, #fef3c7 0%, #fef9c3 100%); color: #78350f; }
        .progress { height: 8px; border-radius: 10px; background: var(--bg-light); }
        .progress-bar { background: linear-gradient(90deg, var(--primary), var(--primary-light)); border-radius: 10px; }
        .payment-method-card { border: 2px solid var(--border); border-radius: 12px; padding: 15px; cursor: pointer; transition: all 0.2s; text-align: center; }
        .payment-method-card:hover, .payment-method-card.selected { border-color: var(--primary); background: rgba(13, 115, 119, 0.04); }
        .payment-method-card i { font-size: 28px; margin-bottom: 8px; display: block; }
        .api-key-box { background: linear-gradient(135deg, #0f172a, #1e293b); color: #fff; border-radius: 12px; padding: 20px; font-family: monospace; position: relative; }
        .api-key-box .key-value { word-break: break-all; font-size: 14px; }
        .api-key-box .copy-btn { position: absolute; top: 10px; right: 10px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; padding: 4px 12px; border-radius: 6px; cursor: pointer; }
        .api-key-box .copy-btn:hover { background: rgba(255,255,255,0.2); }
        .security-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .security-badge.secure { background: #d1fae5; color: #064e3b; }
        .security-badge.warning { background: #fef3c7; color: #78350f; }
        .security-badge.danger { background: #ffe4e6; color: #881337; }
        .platform-banner { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: white; padding: 20px 30px; border-radius: 16px; margin-bottom: 25px; }
        .platform-banner h5 { margin-bottom: 5px; }
        .platform-banner p { margin-bottom: 0; opacity: 0.9; }
        .feature-card { background: var(--bg-card); border-radius: 16px; padding: 25px; border: 1px solid var(--border); transition: all 0.3s; }
        .feature-card:hover { transform: translateY(-4px); box-shadow: 0 12px 40px rgba(13, 115, 119, 0.12); }
        .feature-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 15px; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg-light); }
        ::-webkit-scrollbar-thumb { background: var(--primary); border-radius: 4px; }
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
            <a href="payments.php" class="nav-link active"><i class="fas fa-credit-card"></i> Payment Gateway</a>
            <a href="notifications.php" class="nav-link"><i class="fas fa-bell"></i> Notifications</a>
            <a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> Settings</a>
            <a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <div class="topbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <button class="btn btn-sm btn-outline-secondary d-md-none me-3" id="sidebarToggle"><i class="fas fa-bars"></i></button>
                <h4 class="mb-0"><i class="fas fa-credit-card me-2 text-primary"></i>Payment Gateway</h4>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="security-badge secure"><i class="fas fa-shield-alt"></i> Platform Secured</span>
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
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <ul class="nav nav-pills mb-4">
            <li class="nav-item"><a class="nav-link <?php echo $action == 'dashboard' ? 'active' : ''; ?>" href="payments.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
            <li class="nav-item"><a class="nav-link <?php echo $action == 'transactions' ? 'active' : ''; ?>" href="?action=transactions"><i class="fas fa-list me-1"></i>Transactions</a></li>
            <li class="nav-item"><a class="nav-link <?php echo $action == 'create' ? 'active' : ''; ?>" href="?action=create"><i class="fas fa-plus me-1"></i>New Payment</a></li>
            <li class="nav-item"><a class="nav-link <?php echo $action == 'manual' ? 'active' : ''; ?>" href="?action=manual"><i class="fas fa-cash-register me-1"></i>Manual Entry</a></li>
            <li class="nav-item"><a class="nav-link <?php echo $action == 'qr' ? 'active' : ''; ?>" href="?action=qr"><i class="fas fa-qrcode me-1"></i>QR Pay</a></li>

            <?php if (isAdmin()): ?>
            <li class="nav-item"><a class="nav-link <?php echo $action == 'api_keys' ? 'active' : ''; ?>" href="?action=api_keys"><i class="fas fa-key me-1"></i>API Keys</a></li>
            <?php endif; ?>
        </ul>

        <?php if ($action == 'dashboard'): ?>
        <div class="platform-banner">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5><i class="fas fa-server me-2"></i>Royal Hotel Payment Platform</h5>
                    <p>Your own payment system. No third-party dependency. Full control.</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <span class="badge bg-light text-dark me-2"><i class="fas fa-lock me-1"></i>End-to-End Encrypted</span>
                    <span class="badge bg-light text-dark"><i class="fas fa-user-shield me-1"></i>Owner Controlled</span>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-exchange-alt"></i></div>
                    <h3 class="mb-1 text-primary"><?php echo $paymentStats['total_transactions']; ?></h3>
                    <p class="text-muted mb-0">Total Transactions</p>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--success), #059669);"><i class="fas fa-check-circle"></i></div>
                    <h3 class="mb-1 text-success"><?php echo $paymentStats['successful']; ?></h3>
                    <p class="text-muted mb-0">Successful</p>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--warning), #d97706);"><i class="fas fa-clock"></i></div>
                    <h3 class="mb-1 text-warning"><?php echo $paymentStats['pending']; ?></h3>
                    <p class="text-muted mb-0">Pending</p>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--danger), #e11d48);"><i class="fas fa-times-circle"></i></div>
                    <h3 class="mb-1 text-danger"><?php echo $paymentStats['failed']; ?></h3>
                    <p class="text-muted mb-0">Failed</p>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--info), #0284c7);"><i class="fas fa-undo"></i></div>
                    <h3 class="mb-1 text-info"><?php echo $paymentStats['refunded']; ?></h3>
                    <p class="text-muted mb-0">Refunded</p>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);"><i class="fas fa-rupee-sign"></i></div>
                    <h3 class="mb-1" style="color: #8b5cf6;"><?php echo formatCurrency($paymentStats['today_revenue']); ?></h3>
                    <p class="text-muted mb-0">Today's Revenue</p>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="table-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0"><i class="fas fa-history me-2 text-primary"></i>Recent Transactions</h5>
                        <a href="payments.php?action=transactions" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>Order ID</th><th>Guest</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentTransactions as $tx): ?>
                                <tr class="transaction-row">
                                    <td><code class="text-primary"><?php echo substr($tx['order_id'], -12); ?></code></td>
                                    <td><strong><?php echo $tx['guest_name'] ?? 'Walk-in'; ?></strong><br><small class="text-muted">Room <?php echo $tx['room_number'] ?? 'N/A'; ?></small></td>
                                    <td><strong><?php echo formatCurrency($tx['amount']); ?></strong></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo ucfirst($tx['payment_method']); ?></span></td>
                                    <td>
                                        <?php if ($tx['status'] == 'paid'): ?><span class="badge badge-paid"><i class="fas fa-check me-1"></i>Paid</span>
                                        <?php elseif ($tx['status'] == 'created'): ?><span class="badge badge-created">Created</span>
                                        <?php elseif ($tx['status'] == 'failed'): ?><span class="badge badge-failed">Failed</span>
                                        <?php elseif ($tx['status'] == 'refunded'): ?><span class="badge badge-refunded">Refunded</span>
                                        <?php else: ?><span class="badge badge-pending"><?php echo ucfirst($tx['status']); ?></span><?php endif; ?>
                                    </td>
                                    <td><small class="text-muted"><?php echo formatDate($tx['created_at'], 'd M Y H:i'); ?></small></td>
                                    <td><?php if ($tx['status'] == 'paid' && $tx['payment_id']): ?><button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#refundModal<?php echo $tx['id']; ?>"><i class="fas fa-undo"></i></button><?php endif; ?></td>
                                </tr>
                                <div class="modal fade" id="refundModal<?php echo $tx['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog"><div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title"><i class="fas fa-undo me-2"></i>Process Refund</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="payment_id" value="<?php echo $tx['payment_id']; ?>">
                                                <div class="mb-3"><label class="form-label">Refund Amount</label><input type="number" name="refund_amount" class="form-control" value="<?php echo $tx['amount']; ?>" max="<?php echo $tx['amount']; ?>" step="0.01" required></div>
                                                <div class="mb-3"><label class="form-label">Reason</label><textarea name="refund_reason" class="form-control" rows="2" required></textarea></div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" name="refund_payment" class="btn btn-danger"><i class="fas fa-undo me-2"></i>Process Refund</button>
                                            </div>
                                        </form>
                                    </div></div>
                                </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="table-card">
                    <h5 class="mb-4"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Pending Bills</h5>
                    <?php foreach ($pendingBills as $bill): ?>
                    <div class="d-flex justify-content-between align-items-center p-3 mb-2 bg-light rounded">
                        <div><strong><?php echo $bill['guest_name']; ?></strong><br><small class="text-muted">Room <?php echo $bill['room_number']; ?> | Bill #<?php echo $bill['bill_number']; ?></small></div>
                        <div class="text-end"><strong class="text-danger"><?php echo formatCurrency($bill['total_amount'] - $bill['paid_amount']); ?></strong><br><a href="payments.php?action=create&bill_id=<?php echo $bill['id']; ?>" class="btn btn-sm btn-primary">Pay Now</a></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($pendingBills)): ?><div class="text-center py-4"><i class="fas fa-check-circle text-success fa-3x mb-2"></i><p class="text-muted">All bills are paid!</p></div><?php endif; ?>
                </div>
            </div>
        </div>

        <h5 class="mb-4"><i class="fas fa-wallet me-2 text-primary"></i>Platform Payment Methods</h5>
        <div class="row g-4 mb-4">
            <div class="col-md-4 col-lg-2"><div class="payment-card text-center"><div class="payment-icon upi"><i class="fas fa-mobile-alt"></i></div><h6>UPI</h6><p class="text-muted small mb-2">Google Pay, PhonePe</p><span class="badge badge-active">Active</span></div></div>
            <div class="col-md-4 col-lg-2"><div class="payment-card text-center"><div class="payment-icon card"><i class="fas fa-credit-card"></i></div><h6>Cards</h6><p class="text-muted small mb-2">Visa, Mastercard</p><span class="badge badge-active">Active</span></div></div>
            <div class="col-md-4 col-lg-2"><div class="payment-card text-center"><div class="payment-icon netbank"><i class="fas fa-university"></i></div><h6>Net Banking</h6><p class="text-muted small mb-2">All major banks</p><span class="badge badge-active">Active</span></div></div>
            <div class="col-md-4 col-lg-2"><div class="payment-card text-center"><div class="payment-icon wallet"><i class="fas fa-wallet"></i></div><h6>Wallets</h6><p class="text-muted small mb-2">Paytm, Mobikwik</p><span class="badge badge-active">Active</span></div></div>
            <div class="col-md-4 col-lg-2"><div class="payment-card text-center"><div class="payment-icon cash"><i class="fas fa-money-bill-wave"></i></div><h6>Cash</h6><p class="text-muted small mb-2">Manual entry</p><span class="badge badge-active">Active</span></div></div>
            <div class="col-md-4 col-lg-2"><div class="payment-card text-center"><div class="payment-icon qr"><i class="fas fa-qrcode"></i></div><h6>QR Code</h6><p class="text-muted small mb-2">Scan & Pay</p><span class="badge badge-active">Active</span></div></div>
        </div>

        <?php elseif ($action == 'create'): ?>
        <?php $createBillId = intval($_GET['bill_id'] ?? 0); $createBill = null;
        if ($createBillId > 0) {
            $db->query("SELECT b.*, g.full_name, g.email, g.phone, r.room_number FROM bills b JOIN bookings bk ON b.booking_id = bk.id JOIN guests g ON bk.guest_id = g.id JOIN rooms r ON bk.room_id = r.id WHERE b.id = :id");
            $db->bind(':id', $createBillId); $createBill = $db->single();
        } ?>
        <div class="checkout-container">
            <div class="checkout-card">
                <div class="checkout-header">
                    <h4><i class="fas fa-credit-card me-2 text-primary"></i>Create Payment Order</h4>
                    <p class="text-muted">Your platform. Your control. Your payments.</p>
                </div>
                <?php if ($createBill): ?>
                <div class="alert alert-info mb-4">
                    <div class="d-flex justify-content-between">
                        <div><strong>Bill:</strong> <?php echo $createBill['bill_number']; ?><br><strong>Guest:</strong> <?php echo $createBill['full_name']; ?><br><strong>Room:</strong> <?php echo $createBill['room_number']; ?></div>
                        <div class="text-end"><strong>Total:</strong> <?php echo formatCurrency($createBill['total_amount']); ?><br><strong>Paid:</strong> <?php echo formatCurrency($createBill['paid_amount']); ?><br><strong class="text-danger">Due:</strong> <?php echo formatCurrency($createBill['total_amount'] - $createBill['paid_amount']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
                <form method="POST" id="paymentForm">
                    <input type="hidden" name="bill_id" value="<?php echo $createBillId; ?>">
                    <div class="mb-3"><label class="form-label">Amount (Rs)</label><input type="number" name="amount" class="form-control form-control-lg" value="<?php echo $createBill ? ($createBill['total_amount'] - $createBill['paid_amount']) : ''; ?>" step="0.01" required></div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="form-label">Customer Name</label><input type="text" name="customer_name" class="form-control" value="<?php echo $createBill ? $createBill['full_name'] : ''; ?>" required></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="customer_email" class="form-control" value="<?php echo $createBill ? $createBill['email'] : ''; ?>"></div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="form-label">Phone</label><input type="tel" name="customer_phone" class="form-control" value="<?php echo $createBill ? $createBill['phone'] : ''; ?>"></div>
                        <div class="col-md-6"><label class="form-label">Payment Method</label><select name="payment_method" class="form-select" required><option value="upi">UPI</option><option value="card">Credit/Debit Card</option><option value="netbanking">Net Banking</option><option value="wallet">Wallet</option><option value="cash">Cash</option><option value="cheque">Cheque</option></select></div>
                    </div>
                    <div class="mb-4"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"><?php echo $createBill ? 'Payment for Bill ' . $createBill['bill_number'] : 'Hotel Payment'; ?></textarea></div>
                    <div class="d-grid gap-2">
                        <button type="submit" name="create_order" class="btn btn-primary btn-lg"><i class="fas fa-lock me-2"></i>Create Payment Order</button>
                        <a href="payments.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        <?php elseif ($action == 'checkout' && $checkoutOrder): ?>
        <div class="checkout-container">
            <div class="checkout-card">
                <div class="checkout-header"><h4><i class="fas fa-shield-alt me-2 text-primary"></i>Secure Checkout</h4><p class="text-muted">Complete payment on your platform</p></div>
                <div class="text-center mb-4"><div class="checkout-amount"><?php echo formatCurrency($checkoutOrder['amount']); ?></div><p class="text-muted"><?php echo $checkoutOrder['description']; ?></p></div>
                <div class="alert alert-info mb-4"><div class="d-flex align-items-center"><i class="fas fa-info-circle me-2 fa-lg"></i><div><strong>Order ID:</strong> <?php echo $checkoutOrder['order_id']; ?><br><strong>Guest:</strong> <?php echo $checkoutOrder['guest_name'] ?? $checkoutOrder['customer_name']; ?><br><strong>Room:</strong> <?php echo $checkoutOrder['room_number'] ?? 'N/A'; ?></div></div></div>
                <form method="POST" id="checkoutForm">
                    <input type="hidden" name="order_id" value="<?php echo $checkoutOrder['order_id']; ?>">
                    <input type="hidden" name="transaction_token" value="<?php echo $checkoutOrder['transaction_token']; ?>">
                    <div class="mb-3"><label class="form-label">Confirm Payment Method</label><select name="payment_method" class="form-select" required><option value="upi" <?php echo $checkoutOrder['payment_method'] == 'upi' ? 'selected' : ''; ?>>UPI</option><option value="card" <?php echo $checkoutOrder['payment_method'] == 'card' ? 'selected' : ''; ?>>Credit/Debit Card</option><option value="netbanking" <?php echo $checkoutOrder['payment_method'] == 'netbanking' ? 'selected' : ''; ?>>Net Banking</option><option value="wallet" <?php echo $checkoutOrder['payment_method'] == 'wallet' ? 'selected' : ''; ?>>Wallet</option><option value="cash" <?php echo $checkoutOrder['payment_method'] == 'cash' ? 'selected' : ''; ?>>Cash</option></select></div>
                    <div class="mb-3"><label class="form-label">Transaction Reference ID</label><input type="text" name="transaction_id" class="form-control" placeholder="UPI Ref / Card Auth / Bank Ref"></div>
                    <div class="mb-4"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2" placeholder="Payment confirmation details..."></textarea></div>
                    <div class="alert alert-warning mb-4"><i class="fas fa-exclamation-triangle me-2"></i><strong>Security:</strong> This transaction is protected by internal token verification. Any tampering will be detected.</div>
                    <div class="d-grid gap-2"><button type="submit" name="process_payment" class="btn btn-primary btn-lg"><i class="fas fa-check-circle me-2"></i>Confirm Payment</button><a href="payments.php" class="btn btn-outline-secondary">Cancel</a></div>
                </form>
            </div>
        </div>

        <?php elseif ($action == 'success' && $successPayment): ?>
        <div class="checkout-container">
            <div class="checkout-card text-center">
                <div class="success-checkmark"><i class="fas fa-check"></i></div>
                <h3 class="text-success mb-2">Payment Successful!</h3>
                <p class="text-muted mb-4">Transaction completed on your platform.</p>
                <div class="alert alert-success text-start mb-4">
                    <div class="row"><div class="col-6"><strong>Transaction ID:</strong></div><div class="col-6 text-end"><code><?php echo $successPayment['transaction_id']; ?></code></div></div>
                    <div class="row"><div class="col-6"><strong>Amount:</strong></div><div class="col-6 text-end"><?php echo formatCurrency($successPayment['amount']); ?></div></div>
                    <div class="row"><div class="col-6"><strong>Customer:</strong></div><div class="col-6 text-end"><?php echo $successPayment['customer_name'] ?? 'N/A'; ?></div></div>
                    <div class="row"><div class="col-6"><strong>Status:</strong></div><div class="col-6 text-end"><span class="badge badge-paid"><?php echo ucfirst($successPayment['status']); ?></span></div></div>
                    <div class="row"><div class="col-6"><strong>Date:</strong></div><div class="col-6 text-end"><?php echo formatDate($successPayment['created_at'], 'd M Y H:i'); ?></div></div>
                </div>
                <div class="d-grid gap-2"><a href="billing.php" class="btn btn-primary"><i class="fas fa-file-invoice me-2"></i>View Bills</a><a href="payments.php" class="btn btn-outline-secondary">Back to Payments</a></div>
            </div>
        </div>

        <?php elseif ($action == 'transactions'): ?>
        <div class="table-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0"><i class="fas fa-list me-2 text-primary"></i>All Transactions</h5>
                <div class="d-flex gap-2">
                    <select class="form-select form-select-sm" style="width: auto;"><option>All Status</option><option>Paid</option><option>Pending</option><option>Failed</option><option>Refunded</option></select>
                    <input type="date" class="form-control form-control-sm" style="width: auto;">
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Order ID</th><th>Guest</th><th>Room</th><th>Amount</th><th>Method</th><th>Status</th><th>Payment ID</th><th>Date</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php $db->query("SELECT po.*, b.bill_number, g.full_name as guest_name, r.room_number FROM payment_orders po LEFT JOIN bills b ON po.bill_id = b.id LEFT JOIN bookings bk ON b.booking_id = bk.id LEFT JOIN guests g ON bk.guest_id = g.id LEFT JOIN rooms r ON bk.room_id = r.id ORDER BY po.created_at DESC"); $allTransactions = $db->resultSet();
                        foreach ($allTransactions as $tx): ?>
                        <tr class="transaction-row">
                            <td><code class="text-primary"><?php echo substr($tx['order_id'], -12); ?></code></td>
                            <td><strong><?php echo $tx['guest_name'] ?? 'Walk-in'; ?></strong></td>
                            <td><span class="badge bg-light text-dark border"><?php echo $tx['room_number'] ?? 'N/A'; ?></span></td>
                            <td><strong><?php echo formatCurrency($tx['amount']); ?></strong></td>
                            <td><?php echo ucfirst($tx['payment_method']); ?></td>
                            <td><?php if ($tx['status'] == 'paid'): ?><span class="badge badge-paid"><i class="fas fa-check me-1"></i>Paid</span><?php elseif ($tx['status'] == 'created'): ?><span class="badge badge-created">Created</span><?php elseif ($tx['status'] == 'failed'): ?><span class="badge badge-failed">Failed</span><?php elseif ($tx['status'] == 'refunded'): ?><span class="badge badge-refunded">Refunded</span><?php else: ?><span class="badge badge-pending"><?php echo ucfirst($tx['status']); ?></span><?php endif; ?></td>
                            <td><small class="text-muted font-monospace"><?php echo $tx['payment_id'] ? substr($tx['payment_id'], -12) : '—'; ?></small></td>
                            <td><small class="text-muted"><?php echo formatDate($tx['created_at'], 'd M Y H:i'); ?></small></td>
                            <td><?php if ($tx['status'] == 'paid' && $tx['payment_id']): ?><button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#refundModal<?php echo $tx['id']; ?>"><i class="fas fa-undo"></i></button><?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php elseif ($action == 'manual'): ?>
        <div class="checkout-container">
            <div class="checkout-card">
                <div class="checkout-header"><h4><i class="fas fa-cash-register me-2 text-primary"></i>Manual Payment Entry</h4><p class="text-muted">Record offline payments directly on your platform</p></div>
                <form method="POST">
                    <div class="mb-3"><label class="form-label">Select Bill</label><select name="bill_id" class="form-select" required><option value="">Choose a bill...</option><?php foreach ($pendingBills as $bill): ?><option value="<?php echo $bill['id']; ?>"><?php echo $bill['bill_number']; ?> - <?php echo $bill['guest_name']; ?> (Due: <?php echo formatCurrency($bill['total_amount'] - $bill['paid_amount']); ?>)</option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label">Amount (Rs)</label><input type="number" name="amount" class="form-control" step="0.01" required></div>
                    <div class="mb-3"><label class="form-label">Payment Method</label><select name="payment_method" class="form-select" required><option value="cash">Cash</option><option value="card">Credit/Debit Card</option><option value="upi">UPI</option><option value="netbanking">Net Banking</option><option value="cheque">Cheque</option><option value="bank_transfer">Bank Transfer</option></select></div>
                    <div class="mb-3"><label class="form-label">Transaction ID / Reference</label><input type="text" name="transaction_id" class="form-control" placeholder="Optional"></div>
                    <div class="mb-4"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2" placeholder="Any additional notes..."></textarea></div>
                    <div class="d-grid gap-2"><button type="submit" name="manual_payment" class="btn btn-primary btn-lg"><i class="fas fa-save me-2"></i>Record Payment</button><a href="payments.php" class="btn btn-outline-secondary">Cancel</a></div>
                </form>
            </div>
        </div>

                <?php elseif ($action == 'qr'): 
        $qrOrder = null;
        if (isset($_GET['order'])) {
            $db->query("SELECT * FROM payment_orders WHERE order_id = :order_id");
            $db->bind(':order_id', sanitize($_GET['order']));
            $qrOrder = $db->single();
        }
        $verifiedPayment = null;
        if (isset($_GET['verified'])) {
            $db->query("SELECT pl.*, po.order_id, po.customer_name, po.customer_email, po.customer_phone, po.description FROM payment_logs pl LEFT JOIN payment_orders po ON pl.reference_id = po.id WHERE pl.transaction_id = :payment_id");
            $db->bind(':payment_id', sanitize($_GET['verified']));
            $verifiedPayment = $db->single();
        }
        $db->query("SELECT * FROM payment_orders WHERE payment_method = 'upi' AND order_id LIKE 'RHPAY_QR_%' ORDER BY created_at DESC LIMIT 20");
        $qrTransactions = $db->resultSet();
        ?>
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="table-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0"><i class="fas fa-qrcode me-2 text-primary"></i>Generate Payment QR</h5>
                        <span class="security-badge secure"><i class="fas fa-shield-alt"></i> End-to-End Encrypted</span>
                    </div>
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-info-circle me-2"></i>Generate a dynamic QR code for walk-in guests. Scan with any UPI app (Google Pay, PhonePe, Paytm) to pay instantly.
                    </div>
                    <?php if ($qrOrder): ?>
                    <div class="alert alert-success mb-4">
                        <i class="fas fa-check-circle me-2"></i><strong>Order Created!</strong> QR code is ready. Share with customer or print.
                    </div>
                    <?php endif; ?>
                    <form method="POST" id="qrForm">
                        <input type="hidden" name="create_qr_order" value="1">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Amount (Rs)</label>
                                <input type="number" name="amount" class="form-control form-control-lg" step="0.01" placeholder="0.00" required id="qrAmount" value="<?php echo $qrOrder ? $qrOrder['amount'] : ''; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Purpose / Description</label>
                                <input type="text" name="description" class="form-control" placeholder="Room charges, Food bill, etc." required id="qrDesc" value="<?php echo $qrOrder ? $qrOrder['description'] : ''; ?>">
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Customer Name</label>
                                <input type="text" name="customer_name" class="form-control" placeholder="Guest name" required value="<?php echo $qrOrder ? $qrOrder['customer_name'] : ''; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="customer_phone" class="form-control" placeholder="Mobile number" value="<?php echo $qrOrder ? $qrOrder['customer_phone'] : ''; ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="customer_email" class="form-control" placeholder="customer@email.com" value="<?php echo $qrOrder ? $qrOrder['customer_email'] : ''; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">UPI ID (Your Hotel UPI)</label>
                            <input type="text" name="upi_id" class="form-control" placeholder="hotel@upi" value="<?php echo $upiId; ?>" readonly style="background-color: var(--bg-light); cursor: not-allowed;">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Additional details..."></textarea>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-qrcode me-2"></i><?php echo $qrOrder ? 'Regenerate QR Code' : 'Create Payment Order & Generate QR'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <?php if ($qrOrder): ?>
                <div class="payment-card text-center">
                    <div class="checkout-header mb-3">
                        <h5><i class="fas fa-qrcode me-2 text-primary"></i>Payment QR Code</h5>
                        <p class="text-muted mb-0">Scan to pay <?php echo formatCurrency($qrOrder['amount']); ?></p>
                    </div>
                    <div class="mb-3">
                        <div id="qrcode" style="display: flex; justify-content: center; padding: 20px;" data-amount="<?php echo $qrOrder['amount']; ?>" data-desc="<?php echo addslashes($qrOrder['description']); ?>" data-upi="<?php echo $upiId; ?>" data-order="<?php echo $qrOrder['order_id']; ?>"></div>
                    </div>
                    <h4 class="text-primary mb-1"><?php echo formatCurrency($qrOrder['amount']); ?></h4>
                    <p class="text-muted mb-2"><?php echo $qrOrder['description']; ?></p>
                    <div class="alert alert-info mb-3">
                        <div class="text-start small">
                            <strong>Order ID:</strong> <code><?php echo $qrOrder['order_id']; ?></code><br>
                            <strong>Customer:</strong> <?php echo $qrOrder['customer_name']; ?><br>
                            <strong>Phone:</strong> <?php echo $qrOrder['customer_phone'] ?: 'N/A'; ?><br>
                            <strong>Email:</strong> <?php echo $qrOrder['customer_email'] ?: 'N/A'; ?><br>
                            <strong>Status:</strong> <span class="badge badge-pending">Pending</span>
                        </div>
                    </div>
                    <div class="d-grid gap-2 mb-3">
                        <button class="btn btn-outline-primary" onclick="printQR()"><i class="fas fa-print me-2"></i>Print QR</button>
                        <button class="btn btn-outline-secondary" onclick="downloadQR()"><i class="fas fa-download me-2"></i>Download</button>
                    </div>
                    <hr>
                    <h6 class="mb-3"><i class="fas fa-check-circle me-2 text-success"></i>Verify Payment</h6>
                    <form method="POST">
                        <input type="hidden" name="verify_qr_payment" value="1">
                        <input type="hidden" name="order_id" value="<?php echo $qrOrder['order_id']; ?>">
                        <input type="hidden" name="transaction_token" value="<?php echo $qrOrder['transaction_token']; ?>">
                        <div class="mb-3">
                            <label class="form-label">UTR / Transaction Reference Number</label>
                            <input type="text" name="utr_number" class="form-control" placeholder="Enter UTR number from UPI app" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" class="form-select">
                                <option value="upi">UPI</option>
                                <option value="gpay">Google Pay</option>
                                <option value="phonepe">PhonePe</option>
                                <option value="paytm">Paytm</option>
                                <option value="other_upi">Other UPI App</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Payment confirmation notes..."></textarea>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg"><i class="fas fa-check-circle me-2"></i>Verify & Record Payment</button>
                        </div>
                    </form>
                    <div class="mt-3 p-3 bg-light rounded text-start">
                        <small class="text-muted d-block mb-1"><strong>Instructions:</strong></small>
                        <small class="text-muted">1. Guest scans QR and pays via UPI app</small><br>
                        <small class="text-muted">2. Guest shares UTR number with you</small><br>
                        <small class="text-muted">3. Enter UTR above and verify</small><br>
                        <small class="text-muted">4. Payment is recorded automatically</small>
                    </div>
                </div>
                <?php elseif ($verifiedPayment): ?>
                <div class="checkout-card text-center">
                    <div class="success-checkmark"><i class="fas fa-check"></i></div>
                    <h3 class="text-success mb-2">Payment Verified!</h3>
                    <p class="text-muted mb-4">QR payment has been successfully recorded.</p>
                    <div class="alert alert-success text-start mb-4">
                        <div class="row"><div class="col-6"><strong>Transaction ID:</strong></div><div class="col-6 text-end"><code><?php echo $verifiedPayment['transaction_id']; ?></code></div></div>
                        <div class="row"><div class="col-6"><strong>Amount:</strong></div><div class="col-6 text-end"><?php echo formatCurrency($verifiedPayment['amount']); ?></div></div>
                        <div class="row"><div class="col-6"><strong>Customer:</strong></div><div class="col-6 text-end"><?php echo $verifiedPayment['customer_name'] ?? 'N/A'; ?></div></div>
                        <div class="row"><div class="col-6"><strong>Phone:</strong></div><div class="col-6 text-end"><?php echo $verifiedPayment['customer_phone'] ?? 'N/A'; ?></div></div>
                        <div class="row"><div class="col-6"><strong>UTR Number:</strong></div><div class="col-6 text-end"><code><?php echo $verifiedPayment['transaction_id']; ?></code></div></div>
                        <div class="row"><div class="col-6"><strong>Status:</strong></div><div class="col-6 text-end"><span class="badge badge-paid"><?php echo ucfirst($verifiedPayment['status']); ?></span></div></div>
                        <div class="row"><div class="col-6"><strong>Date:</strong></div><div class="col-6 text-end"><?php echo formatDate($verifiedPayment['created_at'], 'd M Y H:i'); ?></div></div>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="payments.php?action=qr" class="btn btn-primary"><i class="fas fa-qrcode me-2"></i>Create New QR</a>
                        <a href="payments.php?action=transactions" class="btn btn-outline-secondary">View All Transactions</a>
                    </div>
                </div>
                <?php else: ?>
                <div class="payment-card text-center">
                    <div id="qrDisplayArea">
                        <div class="payment-icon qr mb-4" style="width: 100px; height: 100px; border-radius: 24px; margin: 0 auto 20px;">
                            <i class="fas fa-qrcode" style="font-size: 48px;"></i>
                        </div>
                        <h5>QR Code Preview</h5>
                        <p class="text-muted">Fill in the form and create an order to generate a QR code</p>
                        <div class="mt-4 p-4 bg-light rounded" style="border: 2px dashed var(--border);">
                            <i class="fas fa-mobile-alt fa-3x text-muted mb-2"></i>
                            <p class="text-muted small mb-0">Scan with any UPI app</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="feature-card mt-4">
                    <div class="feature-icon" style="background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white;">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h6>Instant Payments</h6>
                    <p class="text-muted small mb-0">Guests pay directly via UPI. No card machines needed.</p>
                </div>

                <div class="feature-card mt-3">
                    <div class="feature-icon" style="background: linear-gradient(135deg, var(--success), #059669); color: white;">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <h6>Auto-Receipt</h6>
                    <p class="text-muted small mb-0">Payment confirmation with UTR number recorded automatically.</p>
                </div>

                <div class="feature-card mt-3">
                    <div class="feature-icon" style="background: linear-gradient(135deg, var(--warning), #d97706); color: white;">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <h6>Track Analytics</h6>
                    <p class="text-muted small mb-0">Monitor QR payment trends and UTR verification history.</p>
                </div>
            </div>
        </div>

        <div class="table-card mt-4">
            <h5 class="mb-4"><i class="fas fa-history me-2 text-primary"></i>Recent QR Payments</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr><th>Order ID</th><th>Amount</th><th>Customer</th><th>Phone</th><th>Status</th><th>UTR</th><th>Date</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($qrTransactions as $qr): ?>
                        <tr class="transaction-row">
                            <td><code class="text-primary"><?php echo substr($qr['order_id'], -12); ?></code></td>
                            <td><strong><?php echo formatCurrency($qr['amount']); ?></strong></td>
                            <td><?php echo $qr['customer_name'] ?? 'Walk-in'; ?></td>
                            <td><small class="text-muted"><?php echo $qr['customer_phone'] ?: '—'; ?></small></td>
                            <td>
                                <?php if ($qr['status'] == 'paid'): ?><span class="badge badge-paid"><i class="fas fa-check me-1"></i>Paid</span>
                                <?php elseif ($qr['status'] == 'created'): ?><span class="badge badge-pending">Pending</span>
                                <?php else: ?><span class="badge badge-failed"><?php echo ucfirst($qr['status']); ?></span><?php endif; ?>
                            </td>
                            <td><small class="text-muted font-monospace"><?php echo $qr['transaction_id'] ?: '—'; ?></small></td>
                            <td><small class="text-muted"><?php echo formatDate($qr['created_at'], 'd M H:i'); ?></small></td>
                            <td>
                                <?php if ($qr['status'] == 'created'): ?>
                                <a href="payments.php?action=qr&order=<?php echo $qr['order_id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-qrcode"></i></a>
                                <?php else: ?>
                                <span class="badge badge-paid">Done</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($qrTransactions)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-inbox me-2"></i>No QR payments yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php elseif ($action == 'api_keys' && isAdmin()): ?>
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="platform-banner">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5><i class="fas fa-key me-2"></i>API Key Management</h5>
                            <p>Generate and manage API keys for external access to your payment platform. You are the primary authority.</p>
                        </div>
                        <div class="col-md-4 text-md-end mt-3 mt-md-0">
                            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#generateKeyModal"><i class="fas fa-plus me-1"></i>Generate New Key</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isset($_SESSION['new_api_key'])): ?>
        <div class="alert alert-warning mb-4">
            <h6><i class="fas fa-exclamation-triangle me-2"></i>Save Your API Key Now!</h6>
            <p class="mb-2">This is the only time you will see the full key. Store it securely.</p>
            <div class="api-key-box mb-2"><small class="d-block mb-1 opacity-75">API Key:</small><div class="key-value"><?php echo $_SESSION['new_api_key']['key']; ?></div><button class="copy-btn" onclick="copyToClipboard('<?php echo $_SESSION['new_api_key']['key']; ?>')"><i class="fas fa-copy"></i> Copy</button></div>
            <div class="api-key-box"><small class="d-block mb-1 opacity-75">API Secret:</small><div class="key-value"><?php echo $_SESSION['new_api_key']['secret']; ?></div><button class="copy-btn" onclick="copyToClipboard('<?php echo $_SESSION['new_api_key']['secret']; ?>')"><i class="fas fa-copy"></i> Copy</button></div>
            <div class="mt-3"><a href="payments.php?action=api_keys&clear_key=1" class="btn btn-sm btn-light">I have saved the key</a></div>
        </div>
        <?php if (isset($_GET['clear_key'])) { unset($_SESSION['new_api_key']); } endif; ?>

        <div class="table-card">
            <h5 class="mb-4"><i class="fas fa-key me-2 text-primary"></i>All API Keys</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Name</th><th>Owner</th><th>Permissions</th><th>Status</th><th>Created</th><th>Expiry</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($apiKeys as $key): ?>
                        <tr>
                            <td><strong><?php echo $key['key_name']; ?></strong></td>
                            <td><?php echo $key['owner']; ?></td>
                            <td><span class="badge bg-light text-dark border"><?php echo ucfirst($key['permissions']); ?></span></td>
                            <td><?php if ($key['status'] == 'active'): ?><span class="badge badge-active"><i class="fas fa-check me-1"></i>Active</span><?php elseif ($key['status'] == 'revoked'): ?><span class="badge badge-revoked">Revoked</span><?php else: ?><span class="badge badge-expired">Expired</span><?php endif; ?></td>
                            <td><small class="text-muted"><?php echo formatDate($key['created_at'], 'd M Y'); ?> by <?php echo $key['created_by_name']; ?></small></td>
                            <td><small class="text-muted"><?php echo formatDate($key['expiry_date'], 'd M Y'); ?></small></td>
                            <td><?php if ($key['status'] == 'active'): ?><form method="POST" class="d-inline" onsubmit="return confirm('Revoke this API key?');"><input type="hidden" name="key_id" value="<?php echo $key['id']; ?>"><button type="submit" name="revoke_api_key" class="btn btn-sm btn-outline-danger"><i class="fas fa-ban"></i> Revoke</button></form><?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($apiKeys)): ?><tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-key me-2"></i>No API keys generated yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="modal fade" id="generateKeyModal" tabindex="-1">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-key me-2"></i>Generate New API Key</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Key Name</label><input type="text" name="key_name" class="form-control" placeholder="e.g., Mobile App, POS Terminal" required></div>
                    <div class="mb-3"><label class="form-label">Owner / Organization</label><input type="text" name="key_owner" class="form-control" placeholder="Who will use this key?" required></div>
                    <div class="mb-3"><label class="form-label">Permissions</label><select name="permissions" class="form-select"><option value="read">Read Only</option><option value="write">Read & Write</option><option value="admin">Full Access</option></select></div>
                    <div class="mb-3"><label class="form-label">Expiry (Days)</label><input type="number" name="expiry_days" class="form-control" value="365" min="1" max="3650"></div>
                    <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>The API key will be shown only once after generation. Save it securely.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="generate_api_key" class="btn btn-dark"><i class="fas fa-key me-2"></i>Generate Key</button>
                </div>
            </form>
        </div></div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() { alert('Copied to clipboard!'); });
        }
    
        // QR Code Functions
        let currentQR = null;
        let currentOrderId = '';

        function generateQR() {
            const amount = document.getElementById('qrAmount').value;
            const desc = document.getElementById('qrDesc').value;
            const upiId = document.querySelector('input[name="upi_id"]')?.value || document.getElementById('qrcode')?.dataset?.upi || 'royalhotel@upi';

            if (!amount || amount <= 0) {
                alert('Please enter a valid amount');
                return;
            }

            const upiString = 'upi://pay?pa=' + encodeURIComponent(upiId) + '&pn=Royal+Hotel&am=' + amount + '&tn=' + encodeURIComponent(desc) + '&cu=INR';

            currentOrderId = 'RHPAY_QR_' + new Date().toISOString().slice(0,10).replace(/-/g,'') + '_' + Math.random().toString(36).substr(2, 8).toUpperCase();

            document.getElementById('qrDisplayArea').style.display = 'none';
            document.getElementById('qrGeneratedArea').style.display = 'block';

            document.getElementById('qrAmountDisplay').textContent = 'Rs ' + parseFloat(amount).toFixed(2);
            document.getElementById('qrDescDisplay').textContent = desc || 'Hotel Payment';

            const qrContainer = document.getElementById('qrcode');
            qrContainer.innerHTML = '';

            currentQR = new QRCode(qrContainer, {
                text: upiString,
                width: 220,
                height: 220,
                colorDark: '#0d7377',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });

            const orderDiv = document.createElement('div');
            orderDiv.className = 'mt-2 text-muted small font-monospace';
            orderDiv.textContent = currentOrderId;
            qrContainer.appendChild(orderDiv);
        }

        function printQR() {
            const printWindow = window.open('', '_blank');
            const qrImage = document.querySelector('#qrcode img');
            <?php 
            $printLogoHtml = '';
            if (!empty($hotelLogo)) {
                $checkPaths = [__DIR__ . '/' . $hotelLogo, dirname(__DIR__) . '/' . $hotelLogo, $_SERVER['DOCUMENT_ROOT'] . '/' . $hotelLogo];
                $logoExists = false;
                foreach ($checkPaths as $cp) { if (file_exists($cp)) { $logoExists = true; break; } }
                if ($logoExists) {
                    $printLogoHtml = '<img src="' . $hotelLogo . '" style="max-width:150px; max-height:100px; margin-bottom:15px; border-radius:8px;">';
                }
            }
            ?>
            if (qrImage) {
                printWindow.document.write(
                    '<html><head><title>QR Payment - <?php echo addslashes($upiPayeeName); ?></title></head>' +
                    '<body style="text-align:center; padding:40px; font-family: Arial;">' +
                    '<?php echo $printLogoHtml; ?>' +
                    '<h2 style="color:#0d7377;"><?php echo addslashes($upiPayeeName); ?></h2>' +
                    '<h3>Scan to Pay</h3>' +
                    '<img src="' + qrImage.src + '" style="width:300px; height:300px; margin:20px;">' +
                    '<h2 style="color:#0d7377;">' + document.getElementById('qrAmountDisplay').textContent + '</h2>' +
                    '<p>' + document.getElementById('qrDescDisplay').textContent + '</p>' +
                    '<p style="font-size:12px; color:#666;">' + currentOrderId + '</p>' +
                    '<p style="font-size:11px; color:#999; margin-top:40px;">Powered by <?php echo addslashes($upiPayeeName); ?> Payment Platform</p>' +
                    '</body></html>'
                );
                printWindow.document.close();
                printWindow.print();
            }
        }

        function downloadQR() {
            const qrImage = document.querySelector('#qrcode img');
            if (qrImage) {
                const link = document.createElement('a');
                link.download = 'royal-hotel-qr-' + currentOrderId + '.png';
                link.href = qrImage.src;
                link.click();
            }
        }

        // Auto-generate QR if order data is present on page load
        document.addEventListener('DOMContentLoaded', function() {
            const qrContainer = document.getElementById('qrcode');
            if (qrContainer && qrContainer.dataset.amount) {
                const amount = qrContainer.dataset.amount;
                const desc = qrContainer.dataset.desc || 'Hotel Payment';
                const upiId = qrContainer.dataset.upi || 'royalhotel@upi';
                const orderId = qrContainer.dataset.order || '';
                const upiString = 'upi://pay?pa=' + encodeURIComponent(upiId) + '&pn=Royal+Hotel&am=' + amount + '&tn=' + encodeURIComponent(desc) + '&cu=INR';

                currentOrderId = orderId;
                qrContainer.innerHTML = '';

                new QRCode(qrContainer, {
                    text: upiString,
                    width: 220,
                    height: 220,
                    colorDark: '#0d7377',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.H
                });

                const orderDiv = document.createElement('div');
                orderDiv.className = 'mt-2 text-muted small font-monospace';
                orderDiv.textContent = orderId;
                qrContainer.appendChild(orderDiv);
            }
        });
</script>
</body>
</html>