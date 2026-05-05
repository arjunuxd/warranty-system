<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php"); exit();
}
require_once 'db.php';

// Stats
$total    = $conn->query("SELECT COUNT(*) c FROM products")->fetch_assoc()['c'];
$active   = $conn->query("SELECT COUNT(*) c FROM products WHERE expiry_date >= CURDATE()")->fetch_assoc()['c'];
$expired  = $conn->query("SELECT COUNT(*) c FROM products WHERE expiry_date < CURDATE()")->fetch_assoc()['c'];
$soon     = $conn->query("SELECT COUNT(*) c FROM products WHERE expiry_date >= CURDATE() AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetch_assoc()['c'];

// Expiring soon list (next 60 days)
$expiring = $conn->query("
    SELECT p.*, c.name as cat_name, c.icon as cat_icon
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.expiry_date >= CURDATE() AND p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)
    ORDER BY p.expiry_date ASC LIMIT 6
");

// Recent products
$recent = $conn->query("
    SELECT p.*, c.name as cat_name, c.icon as cat_icon
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.created_at DESC LIMIT 6
");

// Category breakdown
$cat_counts = $conn->query("
    SELECT c.name, c.icon, COUNT(p.id) as cnt
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id ORDER BY cnt DESC LIMIT 6
");
$cat_data = [];
$max_cnt = 1;
while ($row = $cat_counts->fetch_assoc()) {
    if ($row['cnt'] > 0) $cat_data[] = $row;
    if ($row['cnt'] > $max_cnt) $max_cnt = $row['cnt'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — WarrantyVault</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div class="page-header-text">
                <div class="page-breadcrumb">Home <span>/</span> Dashboard</div>
                <h2>Dashboard</h2>
                <p class="page-subtitle">
                    <?= date('l, d F Y') ?> &nbsp;·&nbsp;
                    Welcome back, <strong style="color:var(--teal)"><?= htmlspecialchars($_SESSION['username']) ?></strong>
                </p>
            </div>
            <a href="add.php" class="btn btn-primary">＋ &nbsp;Add Product</a>
        </div>

        <!-- Stat Cards -->
        <div class="stats-grid">
            <a href="view.php?filter=all" class="stat-card stat-total" style="text-decoration:none;">
                <div class="stat-top">
                    <span class="stat-label">Total Products</span>
                    <div class="stat-icon-wrap">📦</div>
                </div>
                <div class="stat-number"><?= $total ?></div>
                <div class="stat-sub">All registered products</div>
            </a>
            <a href="view.php?filter=active" class="stat-card stat-active" style="text-decoration:none;">
                <div class="stat-top">
                    <span class="stat-label">Active</span>
                    <div class="stat-icon-wrap">✅</div>
                </div>
                <div class="stat-number"><?= $active ?></div>
                <div class="stat-sub">Warranties in effect</div>
            </a>
            <a href="view.php?filter=expired" class="stat-card stat-expired" style="text-decoration:none;">
                <div class="stat-top">
                    <span class="stat-label">Expired</span>
                    <div class="stat-icon-wrap">❌</div>
                </div>
                <div class="stat-number"><?= $expired ?></div>
                <div class="stat-sub">Past warranty period</div>
            </a>
            <a href="view.php?filter=soon" class="stat-card stat-soon" style="text-decoration:none;">
                <div class="stat-top">
                    <span class="stat-label">Expiring Soon</span>
                    <div class="stat-icon-wrap">⚠️</div>
                </div>
                <div class="stat-number"><?= $soon ?></div>
                <div class="stat-sub">Within 30 days</div>
            </a>
        </div>

        <!-- Two column grid -->
        <div class="dash-grid">

            <!-- Recent Products -->
            <div class="card">
                <div class="card-header">
                    <div class="card-header-left">
                        <div class="card-icon">🕒</div>
                        <h3>Recently Added</h3>
                    </div>
                    <a href="view.php" class="btn btn-ghost btn-sm">View All</a>
                </div>

                <?php if ($recent->num_rows > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Expiry</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = $recent->fetch_assoc()):
                            $is_expired = strtotime($row['expiry_date']) < time();
                            $days_left  = (int)((strtotime($row['expiry_date']) - time()) / 86400);
                            $is_soon    = !$is_expired && $days_left <= 30;
                        ?>
                        <tr class="<?= $is_expired ? 'row-expired' : ($is_soon ? 'row-soon' : '') ?>">
                            <td>
                                <div class="product-cell">
                                    <span class="product-name"><?= htmlspecialchars($row['product_name']) ?></span>
                                    <span class="product-cat">
                                        <?= htmlspecialchars($row['cat_icon'] ?? '📦') ?>
                                        <?= htmlspecialchars($row['cat_name'] ?? 'Uncategorised') ?>
                                    </span>
                                </div>
                            </td>
                            <td class="date-cell"><?= date('d M Y', strtotime($row['expiry_date'])) ?></td>
                            <td>
                                <?php if ($is_expired): ?>
                                    <span class="badge badge-expired">Expired</span>
                                <?php elseif ($is_soon): ?>
                                    <span class="badge badge-soon">Expiring Soon</span>
                                <?php else: ?>
                                    <span class="badge badge-active">Active</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon-wrap">📦</div>
                        <h4>No products yet</h4>
                        <p>Start by adding your first product warranty.</p>
                        <a href="add.php" class="btn btn-primary">Add Product</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right column -->
            <div style="display:flex;flex-direction:column;gap:20px;">

                <!-- Expiring Soon -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-header-left">
                            <div class="card-icon">⚡</div>
                            <h3>Expiring in 60 Days</h3>
                        </div>
                        <a href="view.php?filter=soon" class="btn btn-ghost btn-sm">See All</a>
                    </div>
                    <?php if ($expiring->num_rows > 0): ?>
                    <div class="expiring-list">
                        <?php while ($row = $expiring->fetch_assoc()):
                            $days_left = (int)((strtotime($row['expiry_date']) - time()) / 86400);
                            $is_urgent = $days_left <= 7;
                        ?>
                        <div class="expiring-item">
                            <div class="expiring-dot <?= $is_urgent ? 'dot-red' : 'dot-amber' ?>"></div>
                            <div class="expiring-info">
                                <div class="expiring-name"><?= htmlspecialchars($row['product_name']) ?></div>
                                <div class="expiring-meta"><?= date('d M Y', strtotime($row['expiry_date'])) ?></div>
                            </div>
                            <div class="expiring-days <?= $is_urgent ? 'days-red' : 'days-amber' ?>">
                                <?= $days_left ?>d
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                        <div class="empty-state" style="padding:32px 24px;">
                            <div style="font-size:1.4rem;margin-bottom:8px;">🎉</div>
                            <p style="font-size:0.82rem;">No warranties expiring in the next 60 days!</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Category Breakdown -->
                <?php if (!empty($cat_data)): ?>
                <div class="card">
                    <div class="card-header">
                        <div class="card-header-left">
                            <div class="card-icon">📊</div>
                            <h3>By Category</h3>
                        </div>
                    </div>
                    <div class="cat-bar-list">
                        <?php foreach ($cat_data as $c): ?>
                        <div class="cat-bar-item">
                            <div class="cat-bar-label" title="<?= htmlspecialchars($c['name']) ?>">
                                <?= htmlspecialchars($c['icon']) ?> <?= htmlspecialchars($c['name']) ?>
                            </div>
                            <div class="cat-bar-track">
                                <div class="cat-bar-fill" style="width:<?= round(($c['cnt'] / $max_cnt) * 100) ?>%"></div>
                            </div>
                            <div class="cat-bar-count"><?= $c['cnt'] ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </main>
</body>
</html>