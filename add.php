<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php"); exit();
}
require_once 'db.php';

$success = '';
$error   = '';

// Load categories
$cats = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$categories = [];
while ($c = $cats->fetch_assoc()) $categories[] = $c;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_name    = trim($_POST['product_name'] ?? '');
    $category_id     = intval($_POST['category_id'] ?? 0) ?: null;
    $purchase_date   = trim($_POST['purchase_date'] ?? '');
    $warranty_months = (int)($_POST['warranty_months'] ?? 0);
    $notes           = trim($_POST['notes'] ?? '');

    if (empty($product_name) || empty($purchase_date) || $warranty_months <= 0) {
        $error = 'Please fill in all required fields correctly.';
    } else {
        $expiry_date = date('Y-m-d', strtotime("$purchase_date +$warranty_months months"));

        // File upload
        $bill_file = '';
        if (!empty($_FILES['bill_file']['name'])) {
            $uploads_dir = 'uploads/';
            if (!is_dir($uploads_dir)) mkdir($uploads_dir, 0755, true);

            $allowed = ['jpg','jpeg','png','gif','pdf'];
            $ext = strtolower(pathinfo($_FILES['bill_file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = 'Only JPG, PNG, GIF, and PDF files are allowed.';
            } elseif ($_FILES['bill_file']['size'] > 5 * 1024 * 1024) {
                $error = 'File size must not exceed 5MB.';
            } else {
                $filename = uniqid('bill_') . '.' . $ext;
                if (move_uploaded_file($_FILES['bill_file']['tmp_name'], $uploads_dir . $filename)) {
                    $bill_file = $filename;
                } else {
                    $error = 'Failed to upload file. Check folder permissions.';
                }
            }
        }

        if (empty($error)) {
            $stmt = $conn->prepare("INSERT INTO products (product_name, category_id, purchase_date, warranty_months, expiry_date, bill_file, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("siissss", $product_name, $category_id, $purchase_date, $warranty_months, $expiry_date, $bill_file, $notes);
            if ($stmt->execute()) {
                $new_id  = $conn->insert_id;
                $success = "Product <strong>" . htmlspecialchars($product_name) . "</strong> added successfully!";
                // clear POST values
                $_POST = [];
            } else {
                $error = 'Database error: ' . $conn->error;
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product — WarrantyVault</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div class="page-header-text">
                <div class="page-breadcrumb">Home <span>/</span> Add Product</div>
                <h2>Add Product</h2>
                <p class="page-subtitle">Register a new product warranty record</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <span>✓</span>
                <?= $success ?> &nbsp;<a href="view.php">View all products →</a>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error">
                <span>⚠</span>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="card form-card">

            <form method="POST" action="" enctype="multipart/form-data">

                <!-- Product Details -->
                <div class="form-section">
                    <div class="form-section-title">Product Details</div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="product_name">Product Name <span class="required">*</span></label>
                            <input type="text" id="product_name" name="product_name"
                                   placeholder="e.g. Samsung 55″ QLED TV"
                                   value="<?= htmlspecialchars($_POST['product_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="category_id">Category</label>
                            <select id="category_id" name="category_id">
                                <option value="">— Select category —</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"
                                        <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['icon'] . ' ' . $cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Warranty Details -->
                <div class="form-section">
                    <div class="form-section-title">Warranty Period</div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="purchase_date">Purchase Date <span class="required">*</span></label>
                            <input type="date" id="purchase_date" name="purchase_date"
                                   value="<?= htmlspecialchars($_POST['purchase_date'] ?? '') ?>"
                                   max="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="warranty_months">Warranty Period (months) <span class="required">*</span></label>
                            <input type="number" id="warranty_months" name="warranty_months"
                                   placeholder="e.g. 24"
                                   value="<?= htmlspecialchars($_POST['warranty_months'] ?? '') ?>"
                                   min="1" max="600" required>
                        </div>
                    </div>

                    <!-- Expiry Preview -->
                    <div class="expiry-preview" id="expiryPreview" style="display:none;">
                        <span class="expiry-preview-icon">📅</span>
                        <div>
                            <div style="font-size:0.75rem;color:var(--text3);margin-bottom:2px;">ESTIMATED EXPIRY DATE</div>
                            <strong id="expiryDateDisplay">—</strong>
                        </div>
                        <div style="margin-left:auto;text-align:right;">
                            <div style="font-size:0.75rem;color:var(--text3);margin-bottom:2px;">DAYS REMAINING</div>
                            <strong id="daysRemaining" style="color:var(--teal2);font-family:var(--mono);">—</strong>
                        </div>
                    </div>
                </div>

                <!-- Additional Info -->
                <div class="form-section">
                    <div class="form-section-title">Additional Info</div>
                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="notes">Notes / Remarks</label>
                            <textarea id="notes" name="notes" placeholder="e.g. Extended warranty purchased, Model number XYZ..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group full">
                            <label>Upload Bill / Receipt</label>
                            <div class="file-upload-wrap">
                                <input type="file" id="bill_file" name="bill_file" accept=".jpg,.jpeg,.png,.gif,.pdf">
                                <span class="file-upload-icon">📎</span>
                                <div class="file-upload-label">
                                    <strong>Click to upload</strong> or drag & drop your bill
                                </div>
                                <div class="file-upload-sub">JPG, PNG, GIF or PDF — max 5MB</div>
                            </div>
                            <div id="fileNameDisplay" style="font-size:0.78rem;color:var(--teal2);margin-top:6px;display:none;"></div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="dashboard.php" class="btn btn-ghost">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Product →</button>
                </div>

            </form>
        </div>
    </main>

    <script>
    function calcExpiry() {
        const pd = document.getElementById('purchase_date').value;
        const months = parseInt(document.getElementById('warranty_months').value);
        const preview = document.getElementById('expiryPreview');

        if (pd && months > 0) {
            const d = new Date(pd);
            d.setMonth(d.getMonth() + months);
            const daysLeft = Math.round((d - new Date()) / 86400000);
            document.getElementById('expiryDateDisplay').textContent =
                d.toLocaleDateString('en-IN', {day:'2-digit', month:'long', year:'numeric'});
            const dr = document.getElementById('daysRemaining');
            dr.textContent = daysLeft > 0 ? daysLeft + ' days' : 'Expired';
            dr.style.color = daysLeft <= 0 ? 'var(--red)' : daysLeft <= 30 ? 'var(--amber)' : 'var(--teal2)';
            preview.style.display = 'flex';
        } else {
            preview.style.display = 'none';
        }
    }

    document.getElementById('purchase_date').addEventListener('change', calcExpiry);
    document.getElementById('warranty_months').addEventListener('input', calcExpiry);

    document.getElementById('bill_file').addEventListener('change', function() {
        const d = document.getElementById('fileNameDisplay');
        if (this.files.length > 0) {
            d.style.display = 'block';
            d.textContent = '📎 ' + this.files[0].name + ' (' + (this.files[0].size / 1024).toFixed(1) + ' KB)';
        } else {
            d.style.display = 'none';
        }
    });
    </script>
</body>
</html>