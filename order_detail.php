<?php
session_start();
require_once 'connect.php';

// require login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$user_id = (int)($_SESSION['user_id'] ?? 0);

// Accept multiple parameter names: order_id, id, o, order (GET or POST)
$order_id = null;
$keys = ['order_id', 'id', 'o', 'order'];
foreach ($keys as $k) {
    if (isset($_GET[$k]) && is_numeric($_GET[$k])) { $order_id = (int)$_GET[$k]; break; }
    if (isset($_POST[$k]) && is_numeric($_POST[$k])) { $order_id = (int)$_POST[$k]; break; }
}

// additionally try to parse HTTP_REFERER query (best-effort)
if (!$order_id && !empty($_SERVER['HTTP_REFERER'])) {
    $ref = $_SERVER['HTTP_REFERER'];
    $q = parse_url($ref, PHP_URL_QUERY);
    if ($q) {
        parse_str($q, $params);
        foreach ($keys as $k) {
            if (!empty($params[$k]) && is_numeric($params[$k])) { $order_id = (int)$params[$k]; break; }
        }
    }
}

// If still no order id -> friendly message
if (!$order_id) {
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <title>No Order ID</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
    <div class="container py-5">
        <div class="alert alert-danger">
            <strong>No order ID provided.</strong><br>
            Please open this page from the Orders list (click "View") or provide a valid order_id parameter.
        </div>
        <a href="order_manage.php" class="btn btn-secondary">Back to Orders</a>
    </div>
    </body>
    </html>
    <?php
    exit;
}

// Prepare fetching order (admin sees all; normal user only own orders)
if ($is_admin) {
    $sql = "SELECT o.*, u.name AS user_name, u.email AS user_email, u.phone AS user_phone
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            WHERE o.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
} else {
    $sql = "SELECT o.*, u.name AS user_name, u.email AS user_email, u.phone AS user_phone
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            WHERE o.id = ? AND o.user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $order_id, $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    // not found or not permitted
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Order Not Found</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
    <div class="container py-5">
        <div class="alert alert-danger">
            <strong>Order not found or you don't have permission to view it.</strong>
        </div>
        <a href="order_manage.php" class="btn btn-secondary">Back to Orders</a>
    </div>
    </body>
    </html>
    <?php
    exit;
}

$order = $result->fetch_assoc();
$stmt->close();

// Fetch items
$sql_items = "SELECT oi.*, p.name AS product_name, p.image_url
              FROM order_items oi
              LEFT JOIN products p ON oi.product_id = p.id
              WHERE oi.order_id = ?";
$stmt_items = $conn->prepare($sql_items);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$result_items = $stmt_items->get_result();

// Calculate total (if DB has different column names tolerate both 'total' and 'total_price')
$total_from_db = null;
if (isset($order['total']) && $order['total'] !== null) $total_from_db = (float)$order['total'];
elseif (isset($order['total_price']) && $order['total_price'] !== null) $total_from_db = (float)$order['total_price'];

$items = [];
$total_calc = 0.0;
if ($result_items) {
    while ($r = $result_items->fetch_assoc()) {
        $r['subtotal'] = (float)$r['price'] * (int)$r['quantity'];
        $items[] = $r;
        $total_calc += $r['subtotal'];
    }
}
$total_display = $total_from_db !== null ? $total_from_db : $total_calc;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Order #<?= htmlspecialchars($order_id) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .product-thumb { width:72px; height:72px; object-fit:cover; border-radius:6px; }
    body { background:#f8f9fa; }
  </style>
</head>
<body>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Order #<?= htmlspecialchars($order_id) ?></h2>
        <a href="order_manage.php" class="btn btn-secondary">Back to Orders</a>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">Customer Information</div>
                <div class="card-body">
                    <p><strong>Name:</strong> <?= htmlspecialchars($order['customer_name'] ?? $order['user_name'] ?? 'N/A') ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($order['email'] ?? $order['user_email'] ?? 'N/A') ?></p>
                    <p><strong>Phone:</strong> <?= htmlspecialchars($order['phone'] ?? $order['user_phone'] ?? 'N/A') ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-info text-dark">Order Information</div>
                <div class="card-body">
                    <p><strong>Order Date:</strong> <?= htmlspecialchars($order['created_at'] ?? '') ?></p>
                    <p><strong>Status:</strong>
                        <span class="badge <?= (strtolower($order['status'] ?? '') === 'cancelled' ? 'bg-danger' : 'bg-success') ?>">
                            <?= htmlspecialchars($order['status'] ?? 'N/A') ?>
                        </span>
                    </p>
                    <p><strong>Total:</strong> <span class="text-danger"><?= number_format($total_display,0,',','.') ?> đ</span></p>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-secondary text-white">Products</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead class="table-dark text-center">
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Image</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr><td colspan="6" class="text-center py-3">No products in this order.</td></tr>
                        <?php else: ?>
                            <?php $i=1; foreach ($items as $it): ?>
                                <tr class="text-center">
                                    <td><?= $i ?></td>
                                    <td class="text-start"><?= htmlspecialchars($it['product_name'] ?? 'Unknown') ?></td>
                                    <td>
                                        <?php
                                            $img = $it['image_url'] ?? 'uploads/default.jpg';
                                            if (!file_exists($img)) $img = 'uploads/default.jpg';
                                        ?>
                                        <img src="<?= htmlspecialchars($img) ?>" class="product-thumb" alt="">
                                    </td>
                                    <td><?= number_format($it['price'],0,',','.') ?> đ</td>
                                    <td><?= (int)$it['quantity'] ?></td>
                                    <td><?= number_format($it['subtotal'],0,',','.') ?> đ</td>
                                </tr>
                            <?php $i++; endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer text-end">
            <strong>Grand Total: <?= number_format($total_display,0,',','.') ?> đ</strong>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // smooth scroll top on load
    window.onload = () => window.scrollTo({ top: 0, behavior: 'smooth' });
</script>
</body>
</html>
