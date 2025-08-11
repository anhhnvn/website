<?php
session_start();
include 'connect.php';
include 'header.php';

if (!isset($_SESSION['user_id'])) {
    echo "<div class='container mt-4 alert alert-warning'>Please <a href='login.php'>log in</a> to view the cart.</div>";
    include 'footer.php';
    exit();
}

$userId = $_SESSION['user_id'];

// Handle quantity update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantities'] as $itemId => $quantity) {
        $quantity = max(1, intval($quantity));
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $quantity, $itemId, $userId);
        $stmt->execute();
    }
    echo "<div class='container mt-4 alert alert-success'>Cart has been updated.</div>";
}

// Handle product removal from cart
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $itemId = intval($_GET['remove']);
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $itemId, $userId);
    $stmt->execute();
    echo "<div class='container mt-4 alert alert-info'>Product has been removed from the cart.</div>";
}

// Query the cart
$stmt = $conn->prepare("
    SELECT ci.id as cart_item_id, p.id as product_id, p.name, p.price, p.image_url, ci.quantity
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = ?
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$cartItems = [];
$total = 0;

while ($row = $result->fetch_assoc()) {
    $cartItems[] = $row;
    $total += $row['price'] * $row['quantity'];
}
?>

<div class="container mt-5">
    <h2 class="mb-4">Your Cart</h2>

    <?php if (count($cartItems) === 0): ?>
        <div class="alert alert-warning">Your cart is empty. <a href="products.php">Shop now</a>!</div>
    <?php else: ?>
        <form method="post">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                        <tr>
                            <td>
                                <img src="<?= !empty($item['image_url']) ? htmlspecialchars($item['image_url']) : 'uploads/default.jpg' ?>" width="60" class="me-2">
                                <?= htmlspecialchars($item['name']) ?>
                            </td>
                            <td><?= number_format($item['price'], 0, ',', '.') ?>₫</td>
                            <td>
                                <input type="number" name="quantities[<?= $item['cart_item_id'] ?>]" value="<?= $item['quantity'] ?>" min="1" class="form-control" style="width: 80px;">
                            </td>
                            <td><?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?>₫</td>
                            <td>
                                <a href="cart.php?remove=<?= $item['cart_item_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove this item from the cart?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                        <td colspan="2"><strong><?= number_format($total, 0, ',', '.') ?>₫</strong></td>
                    </tr>
                </tbody>
            </table>

            <div class="d-flex justify-content-between">
                <a href="products.php" class="btn btn-secondary">← Continue shopping</a>
                <div>
                    <button type="submit" name="update_cart" class="btn btn-primary me-2">Update cart</button>
                    <a href="checkout.php" class="btn btn-success">Proceed to checkout</a>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>