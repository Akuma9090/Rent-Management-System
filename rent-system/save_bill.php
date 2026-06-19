<?php
require_once 'config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$db = getDB();

// Handle payment status toggle
if (isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $bill_id = intval($_POST['bill_id'] ?? 0);
    $tenant_id = intval($_POST['tenant_id'] ?? 0);
    $current = $_POST['current_status'] ?? 'Unpaid';
    $new_status = ($current === 'Paid') ? 'Unpaid' : 'Paid';

    $stmt = $db->prepare("UPDATE bills SET payment_status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $bill_id);
    $stmt->execute();
    $stmt->close();
    $db->close();

    header("Location: tenant.php?room=$tenant_id&success=Payment+status+updated+to+$new_status");
    exit;
}

// Handle new bill entry
$tenant_id     = intval($_POST['tenant_id'] ?? 0);
$month         = trim($_POST['month'] ?? '');
$internet      = floatval($_POST['internet'] ?? 0);
$water         = floatval($_POST['water'] ?? 0);
$elec_units    = floatval($_POST['elec_units'] ?? 0);
$elec_bill     = floatval($_POST['elec_bill'] ?? 0);
$total         = floatval($_POST['total'] ?? 0);
$pay_status    = $_POST['payment_status'] ?? 'Unpaid';
$rent          = floatval($_POST['rent'] ?? 0);

// Validate
if ($tenant_id < 1 || $tenant_id > 4 || empty($month)) {
    header("Location: tenant.php?room=$tenant_id&error=Invalid+input.+Please+fill+all+fields.");
    exit;
}

// Validate payment status
if (!in_array($pay_status, ['Paid', 'Unpaid'])) {
    $pay_status = 'Unpaid';
}

// Recalculate server-side to be safe
$elec_bill_calc = $elec_units * 15;

// Get actual rent from DB
$stmt = $db->prepare("SELECT rent FROM tenants WHERE id = ?");
$stmt->bind_param("i", $tenant_id);
$stmt->execute();
$tenantRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tenantRow) {
    header("Location: dashboard.php");
    exit;
}

$actual_rent = floatval($tenantRow['rent']);
$total_calc = $actual_rent + $internet + $water + $elec_bill_calc;

// Check month not already billed for this room
$stmt = $db->prepare("SELECT id FROM bills WHERE tenant_id = ? AND month = ?");
$stmt->bind_param("is", $tenant_id, $month);
$stmt->execute();
$exists = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($exists) {
    header("Location: tenant.php?room=$tenant_id&error=Bill+for+this+month+already+exists.");
    exit;
}

// Validate Nepali month
$validMonths = getNepaliMonths();
if (!in_array($month, $validMonths)) {
    header("Location: tenant.php?room=$tenant_id&error=Invalid+month+selected.");
    exit;
}

// Insert bill
$stmt = $db->prepare("INSERT INTO bills (tenant_id, month, internet_charge, water_charge, electricity_units, electricity_bill, total, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isddddds", $tenant_id, $month, $internet, $water, $elec_units, $elec_bill_calc, $total_calc, $pay_status);

if ($stmt->execute()) {
    $stmt->close();
    $db->close();
    $msg = urlencode("Bill saved! Total: Rs. " . number_format($total_calc, 0) . " for $month.");
    header("Location: tenant.php?room=$tenant_id&success=$msg");
    exit;
} else {
    $err = $stmt->error;
    $stmt->close();
    $db->close();
    header("Location: tenant.php?room=$tenant_id&error=Database+error.+Please+try+again.");
    exit;
}
?>
