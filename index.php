<?php
include 'connect.php';
session_start();
include 'header.php';

// Query featured products (e.g., get 6 latest products)
$sql = "SELECT * FROM products ORDER BY created_at DESC LIMIT 6";
$result = mysqli_query($conn, $sql);
?>

<div class="container mt-4">
    <h2 class="mb-4">Featured Products</h2>
    <div class="row">
        <?php while($row = mysqli_fetch_assoc($result)): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <?php
                        // Determine original image path
                        $imageFile = 'uploads/' . basename($row['image_url']);

                        // Check if file actually exists on server
                        if (!empty($row['image_url']) && file_exists($imageFile)) {
                            $imagePath = $imageFile;
                        } else {
                            $imagePath = 'uploads/default.jpg'; // fallback if no image
                        }
                    ?>
                    <img src="<?= $imagePath ?>" class="card-img-top" alt="<?= htmlspecialchars($row['name']) ?>" style="height: 250px; object-fit: cover;">

                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?= htmlspecialchars($row['name']) ?></h5>
                        <p class="card-text"><?= mb_strimwidth($row['description'], 0, 100, "...") ?></p>
                        <p class="card-text fw-bold"><?= number_format($row['price'], 0, ',', '.') ?>₫</p>
                        <a href="product_detail.php?id=<?= $row['id'] ?>" class="btn btn-primary mt-auto">View Details</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
