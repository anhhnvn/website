<?php
session_start();
require_once 'connect.php';

// Block if not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Delete user
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($id !== $_SESSION['user_id']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: users.php");
    exit;
}

// Get user for editing
$edit_mode = false;
$user = [];
if (isset($_GET['edit'])) {
    $edit_mode = true;
    $id = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM users WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
    } else {
        $edit_mode = false;
    }
}

// Update user info
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $role = $_POST['role'];

    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=?, role=? WHERE id=?");
    $stmt->bind_param("sssssi", $name, $email, $phone, $address, $role, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: users.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2 class="mb-4">User Management</h2>

    <!-- Edit User Form -->
    <?php if ($edit_mode): ?>
        <form method="POST" class="card p-4 mb-4">
            <input type="hidden" name="id" value="<?= $user['id'] ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label>Full Name</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>">
                </div>
                <div class="col-md-6">
                    <label>Address</label>
                    <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($user['address']) ?>">
                </div>
                <div class="col-md-6">
                    <label>Role</label>
                    <select name="role" class="form-control">
                        <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="customer" <?= $user['role'] == 'customer' ? 'selected' : '' ?>>Customer</option>
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" name="update" class="btn btn-warning">Update</button>
                <a href="users.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    <?php endif; ?>

    <!-- Search by ID Form -->
    <form method="GET" class="mb-4">
        <div class="input-group">
            <input type="number" name="search" class="form-control" placeholder="Enter User ID" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
            <button class="btn btn-outline-primary" type="submit">Search</button>
            <a href="users.php" class="btn btn-outline-secondary">Reload</a>
        </div>
    </form>

    <!-- User List -->
    <table class="table table-bordered table-striped bg-white">
        <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Address</th>
            <th>Role</th>
            <th>Created At</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php
        if (isset($_GET['search']) && trim($_GET['search']) !== '') {
            $id_search = intval($_GET['search']);
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? ORDER BY created_at DESC");
            $stmt->bind_param("i", $id_search);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
        }

        if ($result->num_rows === 0) {
            echo "<tr><td colspan='8' class='text-center text-danger'>No users found.</td></tr>";
        }

        while ($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>{$row['id']}</td>
                    <td>" . htmlspecialchars($row['name']) . "</td>
                    <td>" . htmlspecialchars($row['email']) . "</td>
                    <td>" . htmlspecialchars($row['phone']) . "</td>
                    <td>" . htmlspecialchars($row['address']) . "</td>
                    <td>" . ($row['role'] === 'admin' ? '<span class=\"text-danger\">Admin</span>' : 'Customer') . "</td>
                    <td>{$row['created_at']}</td>
                    <td>
                        <a href='users.php?edit={$row['id']}' class='btn btn-sm btn-warning'>Edit</a>
                        <a href='users.php?delete={$row['id']}' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure you want to delete?')\">Delete</a>
                    </td>
                </tr>";
        }
        ?>
        </tbody>
    </table>
</div>
</body>
</html>
