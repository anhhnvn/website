<?php
session_start();
require_once 'connect.php';

// Check role
$is_admin = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin';
$user_id = $_SESSION['user_id'] ?? null;

// Handle order deletion (admin only)
if ($is_admin && isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();

    $stmt2 = $conn->prepare("DELETE FROM orders WHERE id = ?");
    $stmt2->bind_param("i", $delete_id);
    $stmt2->execute();
    $stmt2->close();

    header("Location: order_manage.php");
    exit;
}

// Handle status update (admin only)
if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id_up = (int)$_POST['order_id'];
    $new_status = $_POST['status'];

    $s = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $s->bind_param("si", $new_status, $order_id_up);
    $s->execute();
    $s->close();

    // If refunded, restore stock
    if ($new_status === 'Refunded') {
        $restore = $conn->prepare("
            UPDATE products p
            JOIN order_items oi ON p.id = oi.product_id
            SET p.stock = p.stock + oi.quantity
            WHERE oi.order_id = ?
        ");
        $restore->bind_param("i", $order_id_up);
        $restore->execute();
        $restore->close();
    }

    header("Location: order_manage.php");
    exit;
}

// Get orders depending on role
if ($is_admin) {
    $sql = "SELECT id, customer_name, email, phone, total AS total_amount, status, created_at
            FROM orders
            ORDER BY created_at DESC";
} else {
    $sql = "SELECT id, customer_name, email, phone, total AS total_amount, status, created_at
            FROM orders
            WHERE user_id = ?
            ORDER BY created_at DESC";
}
$stmt = $conn->prepare($sql);

if (!$is_admin) {
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$orders_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .product-thumb { width:60px; height:60px; object-fit:cover; border-radius:6px; }
        .order-card { margin-bottom:18px; }
        .order-header { display:flex; justify-content:space-between; align-items:center; gap:12px; }
    </style>
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="mb-4">Order Management</h1>

    <?php if ($orders_result && mysqli_num_rows($orders_result) > 0): ?>
        <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
            <?php
                $oid = (int)$order['id'];
                $cust = htmlspecialchars($order['customer_name'] ?? '—');
                $email = htmlspecialchars($order['email'] ?? '—');
                $phone = htmlspecialchars($order['phone'] ?? '—');
                $total = $order['total_amount'] !== null ? number_format($order['total_amount'], 0, ',', '.') . " ₫" : '—';
                $status = htmlspecialchars($order['status'] ?? '—');
                $created = $order['created_at'] ?? '';
            ?>
            <div class="card order-card">
                <div class="card-body">
                    <div class="order-header">
                        <div>
                            <h5 class="card-title mb-1">
                                Order #<?= $oid ?> — <?= $cust ?>
                                <a href="order_detail.php?order_id=<?= $oid ?>" class="btn btn-sm btn-outline-primary ms-2">View</a>
                            </h5>
                            <div class="text-muted small">
                                Email: <?= $email ?> &nbsp;|&nbsp; Phone: <?= $phone ?> &nbsp;|&nbsp; <?= $created ?>
                            </div>
                        </div>

                        <div class="text-end">
                            <div class="mb-2"><strong><?= $total ?></strong></div>

                            <?php if ($is_admin): ?>
                                <form method="post" class="d-flex gap-2 align-items-center justify-content-end">
                                    <input type="hidden" name="order_id" value="<?= $oid ?>">
                                    <select name="status" class="form-select form-select-sm" style="width:160px;">
                                        <?php
                                            $available = ['Pending','Processing','Shipped','Completed','Refunded','Cancelled','Paid'];
                                            foreach ($available as $st):
                                                $sel = ($order['status'] === $st) ? 'selected' : '';
                                        ?>
                                            <option value="<?= $st ?>" <?= $sel ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-sm btn-success">Update</button>
                                    <a href="order_manage.php?delete=<?= $oid ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Delete order #<?= $oid ?>?');">Delete</a>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="alert alert-info">No orders found.</div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
