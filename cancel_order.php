<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

$order_id = (int)$_POST['order_id'];
$user_id = $_SESSION['user_id'];

// Check if the order belongs to the user and is in a cancellable status
$sql_check = "SELECT * FROM orders WHERE id = $order_id AND user_id = $user_id AND status IN ('Pending', 'Processing')";
$result = mysqli_query($conn, $sql_check);

if (mysqli_num_rows($result) === 1) {
    $sql_update = "UPDATE orders SET status = 'Cancelled' WHERE id = $order_id";
    if (mysqli_query($conn, $sql_update)) {
        $_SESSION['msg'] = "Order #$order_id has been cancelled.";
    } else {
        $_SESSION['msg'] = "Error when cancelling the order.";
    }
} else {
    $_SESSION['msg'] = "Cannot cancel this order.";
}

header('Location: order.php');
exit();
