<?php
session_start();
include 'connect.php';

// Block if not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Create uploads folder if not exists
if (!is_dir('uploads')) {
    mkdir('uploads', 0755, true);
}

// ======= HANDLE ADD PRODUCT =======
if (isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $image_url = '';

    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === 0) {
        $image_name = time() . '_' . basename($_FILES['image']['name']);
        $target_path = 'uploads/' . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
            $image_url = $target_path;
        }
    }

    $stmt = $conn->prepare("INSERT INTO products (name, description, category, price, stock, image_url) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssdis", $name, $description, $category, $price, $stock, $image_url);
    $stmt->execute();
    $stmt->close();

    header("Location: products.php");
    exit;
}

// ======= HANDLE DELETE PRODUCT =======
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $res = $conn->query("SELECT image_url FROM products WHERE id = $id");
    if ($res && $row = $res->fetch_assoc()) {
        if (!empty($row['image_url']) && file_exists($row['image_url'])) {
            unlink($row['image_url']);
        }
    }
    $conn->query("DELETE FROM products WHERE id = $id");
    header("Location: products.php");
    exit;
}

// ======= HANDLE UPDATE PRODUCT =======
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    $res = $conn->query("SELECT image_url FROM products WHERE id = $id");
    $row = $res->fetch_assoc();
    $image_url = $row['image_url'];

    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === 0) {
        if (!empty($image_url) && file_exists($image_url)) {
            unlink($image_url);
        }
        $image_name = time() . '_' . basename($_FILES['image']['name']);
        $target_path = 'uploads/' . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
            $image_url = $target_path;
        }
    }

    $stmt = $conn->prepare("UPDATE products SET name=?, description=?, category=?, price=?, stock=?, image_url=? WHERE id=?");
    $stmt->bind_param("sssdisi", $name, $description, $category, $price, $stock, $image_url, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: products.php");
    exit;
}

// ======= GET PRODUCT DATA FOR EDIT MODE =======
$edit_mode = false;
$product = [];
if (isset($_GET['edit'])) {
    $edit_mode = true;
    $id = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM products WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $product = $result->fetch_assoc();
    } else {
        $edit_mode = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Product Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script>
        function previewImage(input) {
            const preview = document.getElementById('preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => preview.src = e.target.result;
                reader.readAsDataURL(input.files[0]);
            }
        }
        function confirmDelete(url) {
            if (confirm("Are you sure you want to delete this product?")) {
                window.location.href = url;
            }
        }
    </script>
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2 class="mb-4"><?= $edit_mode ? "Edit Product" : "Add Product" ?></h2>

    <!-- Add/Edit Form -->
    <form method="POST" enctype="multipart/form-data" class="card p-4 mb-4">
        <input type="hidden" name="id" value="<?= $edit_mode ? $product['id'] : '' ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label>Product Name</label>
                <input type="text" name="name" class="form-control" required value="<?= $edit_mode ? htmlspecialchars($product['name']) : '' ?>">
            </div>
            <div class="col-md-6">
                <label>Category</label>
                <input type="text" name="category" class="form-control" value="<?= $edit_mode ? htmlspecialchars($product['category']) : '' ?>">
            </div>
            <div class="col-md-12">
                <label>Description</label>
                <textarea name="description" class="form-control"><?= $edit_mode ? htmlspecialchars($product['description']) : '' ?></textarea>
            </div>
            <div class="col-md-4">
                <label>Price</label>
                <input type="number" name="price" step="500" class="form-control" required value="<?= $edit_mode ? $product['price'] : '' ?>">
            </div>
            <div class="col-md-4">
                <label>Stock Quantity</label>
                <input type="number" name="stock" class="form-control" value="<?= $edit_mode ? $product['stock'] : 0 ?>">
            </div>
            <div class="col-md-4">
                <label>Product Image</label>
                <input type="file" name="image" accept=".jpg,.jpeg,.png" class="form-control" onchange="previewImage(this)" <?= $edit_mode ? '' : 'required' ?>>
            </div>
            <?php if ($edit_mode && !empty($product['image_url']) && file_exists($product['image_url'])): ?>
                <div class="col-md-4">
                    <label>Current Image</label><br>
                    <img src="<?= $product['image_url'] ?>" alt="" width="100" class="border">
                </div>
            <?php endif; ?>
            <div class="col-md-4">
                <label>Preview New Image</label><br>
                <img id="preview" src="" alt="" width="100" class="border">
            </div>
        </div>
        <div class="mt-3">
            <?php if ($edit_mode): ?>
                <button type="submit" name="update" class="btn btn-warning">Update</button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
            <?php else: ?>
                <button type="submit" name="add" class="btn btn-primary">Add Product</button>
            <?php endif; ?>
        </div>
    </form>

    <!-- Search -->
    <form method="GET" class="mb-4">
        <div class="input-group">
            <input type="number" name="search_id" class="form-control" placeholder="Enter product ID" value="<?= isset($_GET['search_id']) ? intval($_GET['search_id']) : '' ?>">
            <button class="btn btn-outline-primary" type="submit">Search</button>
            <a href="products.php" class="btn btn-outline-secondary">Reload</a>
        </div>
    </form>

    <!-- Product List -->
    <table class="table table-bordered table-striped bg-white">
        <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Image</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php
        if (isset($_GET['search_id']) && is_numeric($_GET['search_id'])) {
            $id = intval($_GET['search_id']);
            $result = $conn->query("SELECT * FROM products WHERE id = $id");
        } else {
            $result = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
        }

        if ($result->num_rows === 0) {
            echo "<tr><td colspan='7' class='text-center text-danger'>No products found.</td></tr>";
        }

        while ($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>{$row['id']}</td>
                    <td>" . htmlspecialchars($row['name']) . "</td>
                    <td>" . htmlspecialchars($row['category']) . "</td>
                    <td>" . number_format($row['price'], 0, ',', '.') . "đ</td>
                    <td>{$row['stock']}</td>
                    <td>";
            if (!empty($row['image_url']) && file_exists($row['image_url'])) {
                echo '<img src="' . $row['image_url'] . '" width="60">';
            } else {
                echo 'No Image';
            }
            echo "</td>
                  <td>
                    <a href='products.php?edit={$row['id']}' class='btn btn-sm btn-warning'>Edit</a>
                    <button type='button' class='btn btn-sm btn-danger' onclick=\"confirmDelete('products.php?delete={$row['id']}')\">Delete</button>
                  </td>
                </tr>";
        }
        ?>
        </tbody>
    </table>
</div>
</body>
</html>
