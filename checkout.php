<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Query cart items from cart_items table
$stmt = $conn->prepare("
    SELECT ci.product_id, ci.quantity, p.name, p.price, p.stock 
    FROM cart_items ci 
    JOIN products p ON ci.product_id = p.id 
    WHERE ci.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
$total = 0;

while ($row = $result->fetch_assoc()) {
    $cart_items[] = $row;
    $total += $row['price'] * $row['quantity'];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .checkout-container {
            max-width: 700px;
            margin: 50px auto;
            padding: 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
<div class="checkout-container">
    <h2 class="text-center mb-4">Order Confirmation</h2>

<?php if (empty($cart_items)): ?>
    <div class="alert alert-warning">Your cart is currently empty.</div>
    <a href="index.php" class="btn btn-secondary">Back to Store</a>
<?php else:

    // Check stock availability
    foreach ($cart_items as $item) {
        if ($item['stock'] < $item['quantity']) {
            echo "<div class='alert alert-danger'>Product '{$item['name']}' does not have enough stock.</div>";
            echo '<a href="cart.php" class="btn btn-warning">Back to Cart</a>';
            exit();
        }
    }

    // Get user information
    $stmt_user = $conn->prepare("SELECT name, email, phone FROM users WHERE id = ?");
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $stmt_user->bind_result($name, $email, $phone);
    $stmt_user->fetch();
    $stmt_user->close();

    // Create order
    $stmt_order = $conn->prepare("INSERT INTO orders (user_id, customer_name, email, phone, total_price, order_date) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt_order->bind_param("isssd", $user_id, $name, $email, $phone, $total);
    $stmt_order->execute();
    $order_id = $stmt_order->insert_id;
    $stmt_order->close();

    // Insert order details
    $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    foreach ($cart_items as $item) {
        $stmt_item->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
        $stmt_item->execute();
    }
    $stmt_item->close();

    // Update stock
    $stmt_stock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
    foreach ($cart_items as $item) {
        $stmt_stock->bind_param("ii", $item['quantity'], $item['product_id']);
        $stmt_stock->execute();
    }
    $stmt_stock->close();

    // Clear cart
    $stmt_del = $conn->prepare("DELETE FROM cart_items WHERE user_id = ?");
    $stmt_del->bind_param("i", $user_id);
    $stmt_del->execute();
    $stmt_del->close();

    // Display order info
    echo "<div class='alert alert-success'>Order placed successfully!</div>";
    echo "<p><strong>Customer:</strong> $name</p>";
    echo "<p><strong>Email:</strong> $email</p>";
    echo "<p><strong>Phone:</strong> $phone</p>";
    echo "<p><strong>Total Amount:</strong> " . number_format($total, 0, ',', '.') . " VND</p>";
    echo '<a href="index.php" class="btn btn-primary mt-3">Continue Shopping</a>';
endif;
?>
</div>
</body>
</html>
