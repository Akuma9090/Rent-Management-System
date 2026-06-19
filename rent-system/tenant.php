<?php
require_once 'config.php';
requireLogin();

$room_id = intval($_GET['room'] ?? 0);
if ($room_id < 1 || $room_id > 4) {
    header('Location: dashboard.php');
    exit;
}

$db = getDB();

// Get tenant info
$stmt = $db->prepare("SELECT * FROM tenants WHERE id = ?");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$tenant = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tenant) {
    header('Location: dashboard.php');
    exit;
}

// Get all bills for this room
$bills = [];
$billResult = $db->prepare("SELECT * FROM bills WHERE tenant_id = ? ORDER BY id DESC");
$billResult->bind_param("i", $room_id);
$billResult->execute();
$billsResult = $billResult->get_result();
while ($row = $billsResult->fetch_assoc()) {
    $bills[] = $row;
}
$billResult->close();

// Get months already billed
$billedMonths = array_column($bills, 'month');

$db->close();

$nepaliMonths = getNepaliMonths();
$availableMonths = array_diff($nepaliMonths, $billedMonths);

$successMsg = $_GET['success'] ?? '';
$errorMsg = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tenant['room_name']) ?> — Rent Management</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            color: #1a1a2e;
        }

        .navbar {
            background: #1a56db;
            color: #fff;
            padding: 0 24px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        .navbar-brand { font-size: 18px; font-weight: 700; }
        .navbar-right { display: flex; align-items: center; gap: 14px; font-size: 14px; }

        .btn-back {
            background: rgba(255,255,255,0.18);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 6px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-back:hover { background: rgba(255,255,255,0.28); }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 28px;
        }

        .room-badge {
            background: #1a56db;
            color: #fff;
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 800;
        }

        .page-header h1 { font-size: 22px; font-weight: 700; }
        .page-header p { font-size: 14px; color: #6b7280; margin-top: 2px; }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        /* Form card */
        .card {
            background: #fff;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            margin-bottom: 28px;
        }

        .card-title {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f3f4f6;
            color: #1a1a2e;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }

        .label-hint {
            font-size: 11px;
            color: #9ca3af;
            font-weight: 400;
            margin-left: 4px;
        }

        select, input[type="number"] {
            padding: 10px 12px;
            border: 1.5px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            color: #111827;
            background: #f9fafb;
            outline: none;
            transition: border-color 0.2s;
        }

        select:focus, input[type="number"]:focus {
            border-color: #1a56db;
            background: #fff;
        }

        .readonly-field {
            padding: 10px 12px;
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            color: #6b7280;
            background: #f3f4f6;
        }

        .calculated-section {
            background: #eff6ff;
            border: 1.5px solid #bfdbfe;
            border-radius: 10px;
            padding: 16px 20px;
            margin-top: 20px;
        }

        .calc-row {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            padding: 4px 0;
            color: #374151;
        }

        .calc-total {
            display: flex;
            justify-content: space-between;
            font-size: 17px;
            font-weight: 700;
            padding-top: 10px;
            margin-top: 8px;
            border-top: 1.5px solid #bfdbfe;
            color: #1a56db;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .btn-save {
            background: #1a56db;
            color: #fff;
            border: none;
            padding: 11px 28px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-save:hover { background: #1648c0; }

        .btn-reset {
            background: #f3f4f6;
            color: #374151;
            border: 1.5px solid #d1d5db;
            padding: 11px 20px;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-reset:hover { background: #e5e7eb; }

        /* Bills table */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th {
            background: #f8fafc;
            padding: 10px 14px;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
        }

        td {
            padding: 12px 14px;
            border-bottom: 1px solid #f3f4f6;
            color: #1a1a2e;
        }

        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f8fafc; }

        .status-paid {
            background: #d1fae5;
            color: #065f46;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-unpaid {
            background: #fee2e2;
            color: #991b1b;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-toggle-paid {
            background: none;
            border: 1px solid #d1d5db;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            color: #374151;
            transition: all 0.2s;
        }

        .btn-toggle-paid:hover {
            background: #1a56db;
            color: #fff;
            border-color: #1a56db;
        }

        .empty-state {
            text-align: center;
            padding: 30px;
            color: #9ca3af;
            font-size: 14px;
        }

        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            th, td { padding: 8px 10px; font-size: 12px; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="navbar-brand">🏠 Rent Management System</div>
    <div class="navbar-right">
        <a href="dashboard.php" class="btn-back">← Dashboard</a>
    </div>
</nav>

<div class="container">

    <div class="page-header">
        <div class="room-badge"><?= $tenant['room_number'] ?></div>
        <div>
            <h1><?= htmlspecialchars($tenant['room_name']) ?> — <?= htmlspecialchars($tenant['tenant_name'] ?? 'No tenant') ?></h1>
            <p>Fixed Rent: Rs. <?= number_format($tenant['rent'], 0) ?> | Electricity Rate: Rs. 15/unit</p>
        </div>
    </div>

    <?php if ($successMsg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
    <div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <!-- Bill Entry Form -->
    <div class="card">
        <div class="card-title">Enter Monthly Bill</div>

        <?php if (empty($availableMonths)): ?>
        <p style="color:#6b7280;font-size:14px;">All months for 2083 have been billed. No new bills can be added.</p>
        <?php else: ?>
        <form method="POST" action="save_bill.php" id="billForm">
            <input type="hidden" name="tenant_id" value="<?= $tenant['id'] ?>">
            <input type="hidden" name="rent" value="<?= $tenant['rent'] ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label>Month</label>
                    <select name="month" id="month" required>
                        <option value="">— Select Month —</option>
                        <?php foreach ($availableMonths as $m): ?>
                        <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Base Rent <span class="label-hint">(fixed)</span></label>
                    <div class="readonly-field">Rs. <?= number_format($tenant['rent'], 0) ?></div>
                </div>

                <div class="form-group">
                    <label>Internet Charge (Rs.)</label>
                    <input type="number" name="internet" id="internet" min="0" step="1" placeholder="0" value="0" required>
                </div>

                <div class="form-group">
                    <label>Drinking Water Charge (Rs.)</label>
                    <input type="number" name="water" id="water" min="0" step="1" placeholder="0" value="0" required>
                </div>

                <div class="form-group">
                    <label>Electricity Units Used</label>
                    <input type="number" name="elec_units" id="elec_units" min="0" step="0.01" placeholder="0" value="0" required>
                </div>

                <div class="form-group">
                    <label>Electricity Bill <span class="label-hint">(units × 15)</span></label>
                    <div class="readonly-field" id="elec_bill_display">Rs. 0</div>
                    <input type="hidden" name="elec_bill" id="elec_bill" value="0">
                </div>

                <div class="form-group">
                    <label>Payment Status</label>
                    <select name="payment_status">
                        <option value="Unpaid">Unpaid</option>
                        <option value="Paid">Paid</option>
                    </select>
                </div>
            </div>

            <div class="calculated-section">
                <div class="calc-row"><span>Base Rent:</span><span id="show_rent">Rs. <?= number_format($tenant['rent'], 0) ?></span></div>
                <div class="calc-row"><span>Internet:</span><span id="show_internet">Rs. 0</span></div>
                <div class="calc-row"><span>Water:</span><span id="show_water">Rs. 0</span></div>
                <div class="calc-row"><span>Electricity:</span><span id="show_elec">Rs. 0</span></div>
                <div class="calc-total"><span>TOTAL</span><span id="show_total">Rs. <?= number_format($tenant['rent'], 0) ?></span></div>
                <input type="hidden" name="total" id="total_input" value="<?= $tenant['rent'] ?>">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-save">Save Bill</button>
                <button type="reset" class="btn-reset" onclick="recalculate()">Reset</button>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <!-- Bills History -->
    <div class="card">
        <div class="card-title">Bill History</div>

        <?php if (empty($bills)): ?>
        <div class="empty-state">No bills recorded yet for this room.</div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Month</th>
                    <th>Rent</th>
                    <th>Internet</th>
                    <th>Water</th>
                    <th>Elec. Units</th>
                    <th>Elec. Bill</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bills as $bill): ?>
                <tr>
                    <td><?= htmlspecialchars($bill['month']) ?></td>
                    <td>Rs. <?= number_format($tenant['rent'], 0) ?></td>
                    <td>Rs. <?= number_format($bill['internet_charge'], 0) ?></td>
                    <td>Rs. <?= number_format($bill['water_charge'], 0) ?></td>
                    <td><?= $bill['electricity_units'] ?></td>
                    <td>Rs. <?= number_format($bill['electricity_bill'], 0) ?></td>
                    <td><strong>Rs. <?= number_format($bill['total'], 0) ?></strong></td>
                    <td>
                        <span class="status-<?= strtolower($bill['payment_status']) ?>">
                            <?= $bill['payment_status'] ?>
                        </span>
                    </td>
                    <td>
                        <form method="POST" action="save_bill.php" style="display:inline;">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="bill_id" value="<?= $bill['id'] ?>">
                            <input type="hidden" name="tenant_id" value="<?= $tenant['id'] ?>">
                            <input type="hidden" name="current_status" value="<?= $bill['payment_status'] ?>">
                            <button type="submit" class="btn-toggle-paid">
                                <?= $bill['payment_status'] === 'Paid' ? 'Mark Unpaid' : 'Mark Paid' ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<script>
const RENT = <?= $tenant['rent'] ?>;

function recalculate() {
    const internet = parseFloat(document.getElementById('internet').value) || 0;
    const water = parseFloat(document.getElementById('water').value) || 0;
    const units = parseFloat(document.getElementById('elec_units').value) || 0;
    const elecBill = units * 15;
    const total = RENT + internet + water + elecBill;

    document.getElementById('elec_bill').value = elecBill.toFixed(2);
    document.getElementById('elec_bill_display').textContent = 'Rs. ' + elecBill.toFixed(0);
    document.getElementById('total_input').value = total.toFixed(2);

    document.getElementById('show_rent').textContent = 'Rs. ' + RENT.toFixed(0);
    document.getElementById('show_internet').textContent = 'Rs. ' + internet.toFixed(0);
    document.getElementById('show_water').textContent = 'Rs. ' + water.toFixed(0);
    document.getElementById('show_elec').textContent = 'Rs. ' + elecBill.toFixed(0);
    document.getElementById('show_total').textContent = 'Rs. ' + total.toFixed(0);
}

// Auto-calculate on input change
['internet', 'water', 'elec_units'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', recalculate);
});

// Initial calculation
recalculate();
</script>
</body>
</html>
