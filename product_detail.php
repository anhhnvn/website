<?php
session_start(); // At the top of the file
include 'connect.php';
include 'header.php';

// Check id parameter from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<div class='container mt-4 alert alert-danger'>Product does not exist!</div>";
    include 'footer.php';
    exit();
}

$id = intval($_GET['id']);

// Get product information
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<div class='container mt-4 alert alert-warning'>Product not found.</div>";
    include 'footer.php';
    exit();
}

$product = $result->fetch_assoc();

// Handle add to cart if logged in and form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $quantity = isset($_POST['quantity']) ? max(1, intval($_POST['quantity'])) : 1;

    // Check if stock is sufficient
    if ($quantity > $product['stock']) {
        echo "<div class='container mt-4 alert alert-danger'>Insufficient stock. Only {$product['stock']} products left.</div>";
    } else {
        // Check if product already in cart
        $checkStmt = $conn->prepare("SELECT * FROM cart_items WHERE user_id = ? AND product_id = ?");
        $checkStmt->bind_param("ii", $userId, $id);
        $checkStmt->execute();
        $existing = $checkStmt->get_result();

        if ($existing->num_rows > 0) {
            // If yes, update quantity
            $updateStmt = $conn->prepare("UPDATE cart_items SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
            $updateStmt->bind_param("iii", $quantity, $userId, $id);
            $updateStmt->execute();
        } else {
            // If no, insert new
            $insertStmt = $conn->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $insertStmt->bind_param("iii", $userId, $id, $quantity);
            $insertStmt->execute();
        }

        // Decrease product stock in products table
        $reduceStockStmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
        $reduceStockStmt->bind_param("iii", $quantity, $id, $quantity);
        $reduceStockStmt->execute();

        echo "<div class='container mt-4 alert alert-success'>Product added to cart!</div>";

        // Refresh stock to display correctly
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
    }
}
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-md-5">
            <?php if (!empty($product['image_url'])): ?>
                <img src="<?= htmlspecialchars($product['image_url']) ?>" class="img-fluid" alt="Product Image">
            <?php else: ?>
                <img src="uploads/default.jpg" class="img-fluid" alt="No image available">
            <?php endif; ?>
        </div>
        <div class="col-md-7">
            <h2><?= htmlspecialchars($product['name']) ?></h2>
            <p><strong>Category:</strong> <?= htmlspecialchars($product['category']) ?></p>
            <p><strong>Price:</strong> <?= number_format($product['price'], 0, ',', '.') ?>₫</p>
            <p><strong>Stock remaining:</strong> <?= (int)$product['stock'] ?></p>
            <p><strong>Description:</strong></p>
            <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>

            <?php if (isset($_SESSION['user_id'])): ?>
                <form method="post" class="mt-4">
                    <div class="mb-3">
                        <label for="quantity" class="form-label">Quantity:</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" class="form-control" style="width: 100px;">
                    </div>
                    <button type="submit" class="btn btn-success">🛒 Add to Cart</button>
                </form>
            <?php else: ?>
                <p class="mt-4 text-warning">Please <a href="login.php">log in</a> to add to cart.</p>
            <?php endif; ?>

            <a href="products.php" class="btn btn-secondary mt-3">← Back to List</a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
