<?php
session_start();
include 'connect.php';

// Check if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle order cancellation if POSTed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order_id'])) {
    $cancel_order_id = $_POST['cancel_order_id'];

    // Check if the order belongs to the current user and can be cancelled
    $check_sql = "SELECT * FROM orders WHERE id = ? AND user_id = ? AND status = 'Pending'";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $cancel_order_id, $user_id);
    $check_stmt->execute();
    $result_check = $check_stmt->get_result();

    if ($result_check->num_rows > 0) {
        // Update status to 'Cancelled'
        $update_sql = "UPDATE orders SET status = 'Cancelled' WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $cancel_order_id);
        $update_stmt->execute();
    }
}

// Get list of orders
$sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Your Order History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">
    <h2 class="mb-4">Your Order History</h2>

    <?php while ($order = $orders_result->fetch_assoc()): ?>
        <div class="card mb-4">
            <div class="card-header">
                <strong>Order #<?= $order['id'] ?></strong> - Order Date: <?= $order['created_at'] ?> - Status: <?= $order['status'] ?>
            </div>
            <div class="card-body">
                <ul class="list-group">
                <?php
                    $order_id = $order['id'];
                    $sql_items = "SELECT oi.*, p.name FROM order_items oi
                                  JOIN products p ON oi.product_id = p.id
                                  WHERE oi.order_id = ?";
                    $stmt_items = $conn->prepare($sql_items);
                    $stmt_items->bind_param("i", $order_id);
                    $stmt_items->execute();
                    $items_result = $stmt_items->get_result();

                    while ($item = $items_result->fetch_assoc()):
                ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?= $item['name'] ?> (x<?= $item['quantity'] ?>)
                        <span><?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?> VND</span>
                    </li>
                <?php endwhile; ?>
                </ul>
                <div class="mt-3 d-flex justify-content-between align-items-center">
                    <strong>Total: <?= number_format($order['total'], 0, ',', '.') ?> VND</strong>
                    <?php if ($order['status'] == 'Pending'): ?>
                        <form method="post" onsubmit="return confirm('Are you sure you want to cancel this order?');">
                            <input type="hidden" name="cancel_order_id" value="<?= $order['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Cancel Order</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
</body>
</html>
