<?php

session_start();

require_once 'connect.php';



// Allow only admin access

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {

    header('Location: login.php');

    exit();

}



// Delete message if requested

if (isset($_GET['delete_id'])) {

    $delete_id = (int)$_GET['delete_id'];

    $delete_sql = "DELETE FROM contact_messages WHERE id = ?";

    $stmt = $conn->prepare($delete_sql);

    $stmt->bind_param("i", $delete_id);

    $stmt->execute();

    header("Location: admin_messages.php");

    exit();

}



// Get list of contact messages

$sql = "SELECT * FROM contact_messages ORDER BY submitted_at DESC";

$result = mysqli_query($conn, $sql);

?>



<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Contact Messages Management</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>

        body {

            background-color: #f8f9fa;

        }

        h2 {

            margin-bottom: 20px;

        }

        .table td, .table th {

            vertical-align: middle;

        }

    </style>

</head>

<body class="container py-5">

    <h2>Customer Messages List</h2>



    <?php if (mysqli_num_rows($result) > 0): ?>

        <table class="table table-bordered mt-4">

            <thead class="table-light">

                <tr>

                    <th>Full Name</th>

                    <th>Email</th>

                    <th>Phone</th>

                    <th>Subject</th>

                    <th>Message</th>

                    <th>Submitted At</th>

                    <th>Action</th>

                </tr>

            </thead>

            <tbody>

                <?php while ($row = mysqli_fetch_assoc($result)): ?>

                    <tr>

                        <td><?= htmlspecialchars($row['name']) ?></td>

                        <td><?= htmlspecialchars($row['email']) ?></td>

                        <td><?= htmlspecialchars($row['phone']) ?></td>

                        <td><?= htmlspecialchars($row['subject']) ?></td>

                        <td><?= nl2br(htmlspecialchars($row['message'])) ?></td>

                        <td><?= $row['submitted_at'] ?></td>

                        <td>

                            <a class="btn btn-danger btn-sm" href="?delete_id=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete?')">Delete</a>

                        </td>

                    </tr>

                <?php endwhile; ?>

            </tbody>

        </table>

    <?php else: ?>

        <div class="alert alert-info mt-4">No messages from customers yet.</div>

    <?php endif; ?>



    <a href="admin_dashboard.php" class="btn btn-secondary mt-3">Back to Dashboard</a>

</body>

</html>
