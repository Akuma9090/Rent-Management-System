<?php
require_once 'config.php';
requireLogin();

$db = getDB();

// Get all tenants with latest bill info
$tenants = [];
$result = $db->query("SELECT * FROM tenants ORDER BY room_number ASC");
while ($row = $result->fetch_assoc()) {
    $tenants[] = $row;
}

// Get bill counts and payment status
$billStats = [];
$statsResult = $db->query("
    SELECT tenant_id, 
           COUNT(*) as total_bills,
           SUM(CASE WHEN payment_status='Paid' THEN 1 ELSE 0 END) as paid_bills,
           SUM(CASE WHEN payment_status='Unpaid' THEN 1 ELSE 0 END) as unpaid_bills
    FROM bills 
    GROUP BY tenant_id
");
while ($row = $statsResult->fetch_assoc()) {
    $billStats[$row['tenant_id']] = $row;
}

// Latest bill per room
$latestBills = [];
$latestResult = $db->query("
    SELECT b.*, t.room_name FROM bills b
    JOIN tenants t ON b.tenant_id = t.id
    WHERE b.id IN (
        SELECT MAX(id) FROM bills GROUP BY tenant_id
    )
");
while ($row = $latestResult->fetch_assoc()) {
    $latestBills[$row['tenant_id']] = $row;
}

$db->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Rent Management</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            color: #1a1a2e;
        }

        /* Navbar */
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

        .navbar-brand {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: 14px;
        }

        .btn-logout {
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

        .btn-logout:hover { background: rgba(255,255,255,0.28); }

        /* Main content */
        .container {
            max-width: 960px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-title {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 6px;
        }

        .page-sub {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 28px;
        }

        /* Room grid */
        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .room-card {
            background: #fff;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            border: 2px solid transparent;
            transition: border-color 0.2s, box-shadow 0.2s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .room-card:hover {
            border-color: #1a56db;
            box-shadow: 0 4px 20px rgba(26,86,219,0.12);
        }

        .room-icon {
            width: 48px;
            height: 48px;
            background: #eff6ff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
        }

        .room-icon svg {
            width: 26px;
            height: 26px;
            fill: #1a56db;
        }

        .room-name {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .room-rent {
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 16px;
        }

        .room-rent span {
            font-weight: 600;
            color: #1a56db;
        }

        .room-stats {
            display: flex;
            gap: 12px;
        }

        .stat-badge {
            font-size: 12px;
            padding: 3px 10px;
            border-radius: 20px;
            font-weight: 600;
        }

        .badge-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-unpaid {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-none {
            background: #f3f4f6;
            color: #6b7280;
        }

        .latest-bill {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid #f3f4f6;
            font-size: 13px;
            color: #6b7280;
        }

        .latest-bill strong {
            color: #1a1a2e;
        }

        .btn-add-bill {
            display: inline-block;
            margin-top: 14px;
            background: #1a56db;
            color: #fff;
            padding: 8px 18px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-add-bill:hover { background: #1648c0; }

        @media (max-width: 600px) {
            .rooms-grid { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 400px) {
            .rooms-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="navbar-brand">🏠 Rent Management System</div>
    <div class="navbar-right">
        <span>Welcome, <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
        <a href="auth/logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="container">
    <h1 class="page-title">Dashboard</h1>
    <p class="page-sub">Click on a room to manage bills.</p>

    <div class="rooms-grid">
        <?php foreach ($tenants as $tenant): ?>
        <?php
            $stats = $billStats[$tenant['id']] ?? null;
            $latest = $latestBills[$tenant['id']] ?? null;
        ?>
        <div class="room-card">
            <div class="room-icon">
                <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
            </div>
            <div class="room-name"><?= htmlspecialchars($tenant['room_name']) ?></div>
<div style="font-size:13px; color:#6b7280; margin-bottom:4px;"><?= htmlspecialchars($tenant['tenant_name'] ?? 'No tenant') ?></div>
            <div class="room-rent">Fixed Rent: <span>Rs. <?= number_format($tenant['rent'], 0) ?></span></div>

            <div class="room-stats">
                <?php if ($stats): ?>
                    <span class="stat-badge badge-paid"><?= $stats['paid_bills'] ?> Paid</span>
                    <?php if ($stats['unpaid_bills'] > 0): ?>
                    <span class="stat-badge badge-unpaid"><?= $stats['unpaid_bills'] ?> Unpaid</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="stat-badge badge-none">No Bills Yet</span>
                <?php endif; ?>
            </div>

            <?php if ($latest): ?>
            <div class="latest-bill">
                Last bill: <strong><?= htmlspecialchars($latest['month']) ?></strong><br>
                Total: <strong>Rs. <?= number_format($latest['total'], 0) ?></strong>
                &mdash; <strong style="color:<?= $latest['payment_status'] === 'Paid' ? '#065f46' : '#991b1b' ?>">
                    <?= $latest['payment_status'] ?>
                </strong>
            </div>
            <?php endif; ?>

            <a href="tenant.php?room=<?= $tenant['id'] ?>" class="btn-add-bill">+ Add/View Bills</a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>
