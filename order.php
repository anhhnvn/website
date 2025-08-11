<?php
session_start();
include 'connect.php';

// Kiểm tra người dùng đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'customer';

// Lấy danh sách đơn hàng
if ($user_role === 'admin') {
    // Admin: xem tất cả đơn hàng
    $sql = "SELECT o.*, u.name AS customer_name 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            ORDER BY o.created_at DESC";
} else {
    // Customer: xem đơn hàng của chính họ
    $sql = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC";
}

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .fade-out {
            transition: opacity 1s ease-out;
            opacity: 1;
        }
        .fade-out.hide {
            opacity: 0;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-4">
        <h2 class="mb-4">Your Orders</h2>

        <?php if (isset($_SESSION['success'])): ?>
            <div id="successAlert" class="alert alert-success fade-out">
                <?= $_SESSION['success'] ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (mysqli_num_rows($result) > 0): ?>
            <table class="table table-bordered table-hover bg-white">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <?php if ($user_role === 'admin') echo "<th>Customer</th>"; ?>
                        <th>Total (₫)</th>
                        <th>Status</th>
                        <th>Ordered At</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?= $order['id'] ?></td>
                            <?php if ($user_role === 'admin') echo "<td>" . htmlspecialchars($order['customer_name']) . "</td>"; ?>
                            <td><?= number_format($order['total'], 0, ',', '.') ?> ₫</td>
                            <td><?= htmlspecialchars($order['status']) ?></td>
                            <td><?= $order['created_at'] ?></td>
                            <td><a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-primary">View</a></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-info">You have no orders yet.</div>
        <?php endif; ?>

        <a href="index.php" class="btn btn-secondary mt-3">← Back to Shop</a>
    </div>

    <script>
        // Tự động ẩn thông báo thành công sau 4 giây
        const successAlert = document.getElementById('successAlert');
        if (successAlert) {
            setTimeout(() => {
                successAlert.classList.add('hide');
                setTimeout(() => successAlert.remove(), 1000);
            }, 4000);
        }
    </script>
</body>
</html>
