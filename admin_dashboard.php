<?php
session_start();
require_once 'connect.php';

// Kiểm tra xem người dùng đã đăng nhập chưa và có phải admin không
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Đếm số lượng bản ghi trong từng bảng
function countTableRows($conn, $table) {
    $sql = "SELECT COUNT(*) AS count FROM `$table`";
    $result = mysqli_query($conn, $sql);
    if ($result && $row = mysqli_fetch_assoc($result)) {
        return $row['count'];
    }
    return 0;
}

$user_count = countTableRows($conn, 'users');
$product_count = countTableRows($conn, 'products');
$order_count = countTableRows($conn, 'orders');
$message_count = countTableRows($conn, 'contact_messages');
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2 class="mb-4">Welcome, Admin</h2>
    <div class="row g-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Users</h5>
                    <p class="card-text fs-4"><?= $user_count ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Products</h5>
                    <p class="card-text fs-4"><?= $product_count ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Orders</h5>
                    <p class="card-text fs-4"><?= $order_count ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-danger">
                <div class="card-body">
                    <h5 class="card-title">Messages</h5>
                    <p class="card-text fs-4"><?= $message_count ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-5">
        <a href="profile.php" class="btn btn-outline-primary">Manage Users</a>
        <a href="products.php" class="btn btn-outline-success">Manage Products</a>
        <a href="order_manage.php" class="btn btn-outline-warning">Manage Orders</a>

        <a href="logout.php" class="btn btn-outline-danger float-end">Logout</a>
        <a href="admin_messages.php" class="btn btn-outline-danger">View Messages</a>

    </div>
</div>
</body>
</html>

        