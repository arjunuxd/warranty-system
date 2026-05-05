<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php"); exit();
}
require_once 'db.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: view.php"); exit(); }

$product = $conn->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = $id")->fetch_assoc();
if (!$product) { header("Location: view.php"); exit(); }

$cats = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$categories = [];
while ($c = $cats->fetch_assoc()) $categories[] = $c;

$success = '';
$error   = '';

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
        $bill_file   = $product['bill_file'];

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
                // Delete old file
                if (!empty($bill_file) && file_exists('uploads/' . $bill_file)) unlink('uploads/' . $bill_file);
                $filename = uniqid('bill_') . '.' . $ext;
                if (move_uploaded_file($_FILES['bill_file']['tmp_name'], $uploads_dir . $filename)) {
                    $bill_file = $filename;
                } else {
                    $error = 'Failed to upload file.';
                }
            }
        }

        if (empty($error)) {
            $stmt = $conn->prepare("UPDATE products SET product_name=?, category_id=?, purchase_date=?, warranty_months=?, expiry_date=?, bill_file=?, notes=? WHERE id=?");
            $stmt->bind_param("sisssssi", $product_name, $category_id, $purchase_date, $warranty_months, $expiry_date, $bill_file, $notes, $id);
            if ($stmt->execute()) {
                $success = 'Product updated successfully!';
                $product = $conn->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = $id")->fetch_assoc();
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
    <title>Edit Product — WarrantyVault</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <main class="main-content edit-page">
        <div class="page-header">
            <div class="page-header-text">
                <div class="page-breadcrumb">Home <span>/</span> <a href="view.php" style="color:var(--text2);text-decoration:none;">Products</a> <span>/</span> Edit</div>
                <h2>Edit Product</h2>
                <p class="page-subtitle">Update warranty details for <strong style="color:var(--teal)"><?= htmlspecialchars($product['product_name']) ?></strong></p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><span>✓</span> <?= $success ?> <a href="view.php">← Back to products</a></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><span>⚠</span> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card form-card">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-section">
                    <div class="form-section-title">Product Details</div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Product Name <span class="required">*</span></label>
                            <input type="text" name="product_name" value="<?= htmlspecialchars($product['product_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category_id">
                                <option value="">— Select category —</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $product['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['icon'] . ' ' . $cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title">Warranty Period</div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Purchase Date <span class="required">*</span></label>
                            <input type="date" id="purchase_date" name="purchase_date" value="<?= $product['purchase_date'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Warranty Period (months) <span class="required">*</span></label>
                            <input type="number" id="warranty_months" name="warranty_months" value="<?= $product['warranty_months'] ?>" min="1" max="600" required>
                        </div>
                    </div>
                    <div class="expiry-preview" id="expiryPreview" style="display:none;">
                        <span class="expiry-preview-icon">📅</span>
                        <div>
                            <div style="font-size:0.75rem;color:var(--text3);margin-bottom:2px;">ESTIMATED EXPIRY DATE</div>
                            <strong id="expiryDateDisplay">—</strong>
                        </div>
                        <div style="margin-left:auto;">
                            <div style="font-size:0.75rem;color:var(--text3);margin-bottom:2px;">DAYS REMAINING</div>
                            <strong id="daysRemaining" style="font-family:var(--mono);">—</strong>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title">Additional Info</div>
                    <div class="form-grid">
                        <div class="form-group full">
                            <label>Notes</label>
                            <textarea name="notes"><?= htmlspecialchars($product['notes'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group full">
                            <label>Replace Bill (leave blank to keep existing)</label>
                            <?php if (!empty($product['bill_file']) && file_exists('uploads/' . $product['bill_file'])): ?>
                                <div style="margin-bottom:10px;display:flex;align-items:center;gap:10px;">
                                    <a href="uploads/<?= htmlspecialchars($product['bill_file']) ?>" target="_blank" class="btn btn-ghost btn-sm">📄 Current Bill</a>
                                    <span style="font-size:0.75rem;color:var(--text3);">Upload below to replace</span>
                                </div>
                            <?php endif; ?>
                            <div class="file-upload-wrap">
                                <input type="file" name="bill_file" accept=".jpg,.jpeg,.png,.gif,.pdf">
                                <span class="file-upload-icon">📎</span>
                                <div class="file-upload-label"><strong>Click to upload</strong> replacement bill</div>
                                <div class="file-upload-sub">JPG, PNG, GIF or PDF — max 5MB</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="view.php" class="btn btn-ghost">← Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes →</button>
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
            document.getElementById('expiryDateDisplay').textContent = d.toLocaleDateString('en-IN', {day:'2-digit',month:'long',year:'numeric'});
            const dr = document.getElementById('daysRemaining');
            dr.textContent = daysLeft > 0 ? daysLeft + ' days' : 'Expired';
            dr.style.color = daysLeft <= 0 ? 'var(--red)' : daysLeft <= 30 ? 'var(--amber)' : 'var(--teal2)';
            preview.style.display = 'flex';
        } else { preview.style.display = 'none'; }
    }
    document.getElementById('purchase_date').addEventListener('change', calcExpiry);
    document.getElementById('warranty_months').addEventListener('input', calcExpiry);
    calcExpiry();
    </script>
</body>
</html>