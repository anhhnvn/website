<?php
session_start();

// Kiểm tra xem người dùng đã đăng nhập chưa
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    // Nếu không phải admin, chuyển hướng về trang đăng nhập hoặc trang chính
    header("Location: ../login.php");
    exit();
}
?>
