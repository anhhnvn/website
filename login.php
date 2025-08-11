<?php
session_start();
include 'connect.php';

// Nếu đã đăng nhập thì chuyển hướng luôn
if (isset($_SESSION["user_id"])) {
    if ($_SESSION["role"] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: homepage.php");
    }
    exit;
}

$login_error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $login_error = "Email không hợp lệ!";
    } else {
        $sql = "SELECT * FROM users WHERE email = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);

        if ($stmt->execute()) {
            $result = $stmt->get_result();
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();

                // Kiểm tra mật khẩu đã mã hóa
                if (password_verify($password, $user["password"])) {
                    $_SESSION["user_id"] = $user["id"];
                    $_SESSION["user_name"] = $user["name"];
                    $_SESSION["role"] = $user["role"];

                    // Chuyển hướng sau đăng nhập
                    if ($user["role"] === 'admin') {
                        header("Location: admin_dashboard.php");
                    } else {
                        header("Location: homepage.php");
                    }
                    exit;
                } else {
                    $login_error = "Sai mật khẩu!";
                }
            } else {
                $login_error = "Email không tồn tại!";
            }
        } else {
            $login_error = "Lỗi truy vấn!";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập - Hệ thống bán hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <h2 class="text-center mb-4">Đăng nhập tài khoản</h2>
        <div class="row justify-content-center">
            <div class="col-md-6 bg-white p-4 rounded shadow">
                <?php if ($login_error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($login_error) ?></div>
                <?php endif; ?>
                <form method="post" action="login.php" id="loginForm" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email:</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                        <div class="invalid-feedback">Vui lòng nhập email hợp lệ.</div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Mật khẩu:</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="invalid-feedback">Vui lòng nhập mật khẩu.</div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Đăng nhập</button>
                    </div>
                    <p class="mt-3 text-center">
                        Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a>
                    </p>
                </form>
            </div>
        </div>
    </div>

<script>
document.getElementById('loginForm').addEventListener('submit', function(event) {
    let valid = true;
    const email = document.getElementById('email');
    const password = document.getElementById('password');

    // Email validation
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(email.value.trim())) {
        email.classList.add('is-invalid');
        valid = false;
    } else {
        email.classList.remove('is-invalid');
    }

    // Password validation
    if (password.value.trim() === '') {
        password.classList.add('is-invalid');
        valid = false;
    } else {
        password.classList.remove('is-invalid');
    }

    if (!valid) {
        event.preventDefault();
    }
});
</script>

</body>
</html>
