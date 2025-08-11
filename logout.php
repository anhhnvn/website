<?php
session_start();
session_unset(); // Xóa tất cả các biến phiên
session_destroy(); // Hủy phiên

// Quay về trang đăng nhập
header("Location: login.php");
exit();
?>
