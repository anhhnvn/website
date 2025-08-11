<?php
include 'connect.php';
include 'header.php';

// Filter by category if set
$categoryFilter = '';
if (isset($_GET['category']) && !empty($_GET['category'])) {
    $category = mysqli_real_escape_string($conn, $_GET['category']);
    $categoryFilter = "WHERE category = '$category'";
}

// Query product list
$sql = "SELECT * FROM products $categoryFilter ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);
?>

<div class="container mt-5">
    <h2 class="mb-4">Sports Products List</h2>

    <!-- Category filter -->
    <form method="GET" class="mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-auto">
                <select name="category" class="form-select">
                    <option value="">-- All Categories --</option>
                    <option value="Sports Shirts" <?= (isset($_GET['category']) && $_GET['category'] == 'Sports Shirts') ? 'selected' : '' ?>>Sports Shirts</option>
                    <option value="Sports Pants" <?= (isset($_GET['category']) && $_GET['category'] == 'Sports Pants') ? 'selected' : '' ?>>Sports Pants</option>
                    <option value="Sports Shoes" <?= (isset($_GET['category']) && $_GET['category'] == 'Sports Shoes') ? 'selected' : '' ?>>Sports Shoes</option>
                    <option value="Accessories" <?= (isset($_GET['category']) && $_GET['category'] == 'Accessories') ? 'selected' : '' ?>>Accessories</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
        </div>
    </form>

    <div class="row">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <div class="col-md-3 mb-4">
                    <div class="card h-100">
                        <img src="<?= htmlspecialchars($row['image_url']) ?>" class="card-img-top" alt="<?= htmlspecialchars($row['name']) ?>" style="height: 200px; object-fit: cover;">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($row['name']) ?></h5>
                            <p class="card-text text-truncate"><?= htmlspecialchars($row['description']) ?></p>
                            <p class="card-text"><strong><?= number_format($row['price'], 0, ',', '.') ?> VND</strong></p>
                            <a href="product_detail.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary mt-auto">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-warning text-center">No matching products found.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
