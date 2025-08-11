<?php
$host = "localhost";
$username = "root";
$password = ""; // XAMPP mặc định để rỗng
$database = "shop_db";

// Tạo kết nối
$conn = new mysqli($host, $username, $password, $database);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

