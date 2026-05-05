<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php"); exit();
}
require_once 'db.php';

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $res = $conn->query("SELECT bill_file FROM products WHERE id = $del_id");
    if ($res && $row = $res->fetch_assoc()) {
        if (!empty($row['bill_file']) && file_exists('uploads/' . $row['bill_file'])) {
            unlink('uploads/' . $row['bill_file']);
        }
    }
    $conn->query("DELETE FROM products WHERE id = $del_id");
    header("Location: view.php?deleted=1");
    exit();
}

// Filters
$filter   = $_GET['filter'] ?? 'all';
$search   = trim($_GET['search'] ?? '');
$cat_f    = intval($_GET['cat'] ?? 0);

$where = [];
if ($filter === 'active')  $where[] = "p.expiry_date >= CURDATE()";
if ($filter === 'expired') $where[] = "p.expiry_date < CURDATE()";
if ($filter === 'soon')    $where[] = "p.expiry_date >= CURDATE() AND p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
if (!empty($search))       $where[] = "p.product_name LIKE '%" . $conn->real_escape_string($search) . "%'";
if ($cat_f > 0)            $where[] = "p.category_id = $cat_f";

$sql = "SELECT p.*, c.name as cat_name, c.icon as cat_icon
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id";
if (!empty($where)) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY p.expiry_date ASC";

$result = $conn->query($sql);

// For category filter dropdown
$all_cats = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products — WarrantyVault</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div class="page-header-text">
                <div class="page-breadcrumb">Home <span>/</span> Products</div>
                <h2>All Products</h2>
                <p class="page-subtitle">Manage and track your product warranties</p>
            </div>
            <a href="add.php" class="btn btn-primary">＋ &nbsp;Add Product</a>
        </div>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success"><span>✓</span> Product deleted successfully.</div>
        <?php endif; ?>

        <!-- Filters Bar -->
        <div class="filters-bar">
            <form method="GET" action="" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                <div class="search-wrap">
                    <span class="search-icon">🔍</span>
                    <input type="text" name="search" placeholder="Search products…" value="<?= htmlspecialchars($search) ?>">
                </div>
                <select name="cat" style="width:auto;height:36px;padding:0 32px 0 12px;font-size:0.83rem;">
                    <option value="0">All Categories</option>
                    <?php while ($c = $all_cats->fetch_assoc()): ?>
                        <option value="<?= $c['id'] ?>" <?= $cat_f == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['icon'] . ' ' . $c['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Apply</button>
                <?php if ($search || $cat_f > 0): ?>
                    <a href="view.php?filter=<?= $filter ?>" class="btn btn-ghost btn-sm">✕ Clear</a>
                <?php endif; ?>
            </form>

            <div class="filter-tabs" style="margin-left:auto;">
                <a href="view.php?filter=all<?= ($search ? '&search='.urlencode($search) : '') . ($cat_f ? '&cat='.$cat_f : '') ?>"
                   class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">All</a>
                <a href="view.php?filter=active<?= ($search ? '&search='.urlencode($search) : '') . ($cat_f ? '&cat='.$cat_f : '') ?>"
                   class="filter-tab <?= $filter === 'active' ? 'active' : '' ?>">Active</a>
                <a href="view.php?filter=soon<?= ($search ? '&search='.urlencode($search) : '') . ($cat_f ? '&cat='.$cat_f : '') ?>"
                   class="filter-tab filter-tab-soon <?= $filter === 'soon' ? 'active' : '' ?>">Expiring Soon</a>
                <a href="view.php?filter=expired<?= ($search ? '&search='.urlencode($search) : '') . ($cat_f ? '&cat='.$cat_f : '') ?>"
                   class="filter-tab filter-tab-expired <?= $filter === 'expired' ? 'active' : '' ?>">Expired</a>
            </div>
        </div>

        <!-- Table -->
        <div class="card">
            <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Purchase Date</th>
                            <th>Warranty Progress</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Bill</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; while ($row = $result->fetch_assoc()):
                        $today     = time();
                        $start     = strtotime($row['purchase_date']);
                        $end       = strtotime($row['expiry_date']);
                        $total_dur = max($end - $start, 1);
                        $elapsed   = min($today - $start, $total_dur);
                        $pct       = max(0, min(100, round(($elapsed / $total_dur) * 100)));
                        $is_expired = $end < $today;
                        $days_left  = (int)(($end - $today) / 86400);
                        $is_soon    = !$is_expired && $days_left <= 30;
                        $bar_class  = $is_expired ? 'wp-fill-red' : ($is_soon ? 'wp-fill-amber' : 'wp-fill-green');
                    ?>
                    <tr class="<?= $is_expired ? 'row-expired' : ($is_soon ? 'row-soon' : '') ?>">
                        <td class="text-muted text-mono" style="font-size:0.78rem;"><?= $i++ ?></td>
                        <td>
                            <div class="product-cell">
                                <span class="product-name"><?= htmlspecialchars($row['product_name']) ?></span>
                                <?php if (!empty($row['notes'])): ?>
                                    <span class="product-cat" title="<?= htmlspecialchars($row['notes']) ?>">📝 Has notes</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php if (!empty($row['cat_name'])): ?>
                                <span class="cat-tag"><?= htmlspecialchars($row['cat_icon']) ?> <?= htmlspecialchars($row['cat_name']) ?></span>
                            <?php else: ?>
                                <span class="text-muted" style="font-size:0.8rem;">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="date-cell"><?= date('d M Y', $start) ?></td>
                        <td class="warranty-progress">
                            <div class="wp-label"><?= $row['warranty_months'] ?>mo &nbsp;·&nbsp;
                                <?php if ($is_expired): ?>
                                    <span style="color:var(--red)">Expired <?= abs($days_left) ?>d ago</span>
                                <?php else: ?>
                                    <?= $days_left ?>d left
                                <?php endif; ?>
                            </div>
                            <div class="wp-bar-track">
                                <div class="wp-bar-fill <?= $bar_class ?>" style="width:<?= $pct ?>%"></div>
                            </div>
                        </td>
                        <td class="date-cell"><?= date('d M Y', $end) ?></td>
                        <td>
                            <?php if ($is_expired): ?>
                                <span class="badge badge-expired">Expired</span>
                            <?php elseif ($is_soon): ?>
                                <span class="badge badge-soon">Expiring Soon</span>
                            <?php else: ?>
                                <span class="badge badge-active">Active</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($row['bill_file']) && file_exists('uploads/' . $row['bill_file'])): ?>
                                <a href="uploads/<?= htmlspecialchars($row['bill_file']) ?>" target="_blank"
                                   class="btn btn-ghost btn-xs" title="View bill">📄</a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-group">
                                <!-- Print Card -->
                                <button class="btn btn-success btn-xs"
                                        onclick="openWarrantyCard(<?= htmlspecialchars(json_encode([
                                            'id'       => $row['id'],
                                            'name'     => $row['product_name'],
                                            'cat'      => ($row['cat_icon'] ?? '📦') . ' ' . ($row['cat_name'] ?? 'General'),
                                            'purchase' => date('d M Y', $start),
                                            'expiry'   => date('d M Y', $end),
                                            'months'   => $row['warranty_months'],
                                            'status'   => $is_expired ? 'Expired' : ($is_soon ? 'Expiring Soon' : 'Active'),
                                            'days'     => $is_expired ? ('-' . abs($days_left)) : $days_left,
                                        ])) ?>)"
                                        title="Print warranty card">
                                    🖨 Card
                                </button>
                                <!-- Edit -->
                                <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-ghost btn-xs" title="Edit">✏</a>
                                <!-- Delete -->
                                <a href="view.php?delete=<?= $row['id'] ?>"
                                   class="btn btn-danger btn-xs"
                                   onclick="return confirm('Delete \'<?= addslashes(htmlspecialchars($row['product_name'])) ?>\'? This cannot be undone.')"
                                   title="Delete">✕</a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon-wrap">🔍</div>
                    <h4>No products found</h4>
                    <?php if ($filter !== 'all' || $search || $cat_f): ?>
                        <p>Try adjusting your filters or search term.</p>
                        <a href="view.php" class="btn btn-secondary">Clear Filters</a>
                    <?php else: ?>
                        <p>You haven't added any products yet.</p>
                        <a href="add.php" class="btn btn-primary">Add Your First Product</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Warranty Card Modal -->
    <div class="modal-overlay" id="wcModal" style="display:none;" onclick="if(event.target===this)closeModal()">
        <div class="modal">
            <div class="modal-header">
                <h3>🖨 Warranty Card</h3>
                <button class="modal-close" onclick="closeModal()">✕</button>
            </div>
            <div class="modal-body">
                <div class="wc-card" id="wcCardContent">
                    <!-- Filled by JS -->
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" onclick="closeModal()">Close</button>
                <button class="btn btn-primary" onclick="printCard()">🖨 &nbsp;Print Card</button>
            </div>
        </div>
    </div>

    <!-- Print-only warranty card -->
    <div class="warranty-card-print" id="printArea" style="display:none;"></div>

    <script>
    function openWarrantyCard(data) {
        const statusColor = data.status === 'Active' ? 'var(--green)' :
                            data.status === 'Expiring Soon' ? 'var(--amber)' : 'var(--red)';
        const daysLabel = data.days < 0
            ? `Expired ${Math.abs(data.days)} days ago`
            : data.status === 'Active' || data.status === 'Expiring Soon'
            ? `${data.days} days remaining`
            : '';

        const html = `
            <div class="wc-header">
                <div class="wc-brand">
                    <div class="wc-logo">⚙</div>
                    <span class="wc-brand-name">WarrantyVault</span>
                </div>
                <span class="wc-card-type">Warranty Certificate</span>
            </div>
            <div class="wc-product">
                <div class="wc-product-name">${escHtml(data.name)}</div>
                <div class="wc-category">${escHtml(data.cat)}</div>
            </div>
            <div class="wc-divider"></div>
            <div class="wc-dates">
                <div class="wc-date-item">
                    <div class="wc-date-label">Purchase Date</div>
                    <div class="wc-date-value">${data.purchase}</div>
                </div>
                <div class="wc-date-item">
                    <div class="wc-date-label">Warranty Period</div>
                    <div class="wc-date-value">${data.months} months</div>
                </div>
                <div class="wc-date-item">
                    <div class="wc-date-label">Expiry Date</div>
                    <div class="wc-date-value">${data.expiry}</div>
                </div>
            </div>
            <div class="wc-status-bar">
                <div class="wc-status-left">
                    <strong style="color:${statusColor}">${data.status}</strong>
                    ${daysLabel}
                </div>
                <div class="wc-qr">ID<br>#${data.id}</div>
            </div>
        `;

        document.getElementById('wcCardContent').innerHTML = html;
        document.getElementById('wcModal').style.display = 'flex';
        window._printData = {html, data};
    }

    function closeModal() {
        document.getElementById('wcModal').style.display = 'none';
    }

    function printCard() {
        const pa = document.getElementById('printArea');
        pa.innerHTML = `<div style="
            font-family:'DM Sans',sans-serif;
            width:600px;
            margin:40px auto;
            background:#0a1f1f;
            border:2px solid #2dd4bf;
            border-radius:20px;
            padding:36px;
            color:#e2f0f0;
        ">${window._printData.html}</div>`;
        pa.style.display = 'flex';
        window.print();
        setTimeout(() => { pa.style.display = 'none'; }, 1000);
    }

    function escHtml(str) {
        const d = document.createElement('div');
        d.appendChild(document.createTextNode(str));
        return d.innerHTML;
    }
    </script>
</body>
</html>