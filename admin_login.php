<?php
// ============================================
// admin/admin_login.php - Admin Login Page
// ============================================
session_start();

// Redirect if admin already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

// One level up for db.php
include '../db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Please enter username and password.';
    } else {
        $hashed = MD5($password);

        $stmt = mysqli_prepare($conn, "SELECT id, username FROM admins WHERE username = ? AND password = ?");
        mysqli_stmt_bind_param($stmt, "ss", $username, $hashed);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($admin = mysqli_fetch_assoc($result)) {
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            $_SESSION['role']       = 'admin';
            header("Location: admin_dashboard.php");
            exit();
        } else {
            $error = 'Invalid admin credentials. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - BikeRide India</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="../index.php">🏍️ BikeRide<span>India</span></a>
        <a class="nav-link" style="color:rgba(255,255,255,0.8);" href="../login.php">← User Login</a>
    </div>
</nav>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="icon">🛡️</div>
            <h2>Admin Panel</h2>
            <p>Login to manage BikeRide India</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-custom alert-error-custom auto-hide-alert">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="admin_login.php">
            <div class="mb-3">
                <label class="form-label" for="username">Admin Username</label>
                <input type="text" class="form-control" id="username" name="username"
                       placeholder="Enter admin username"
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                       required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password"
                       placeholder="Enter admin password" required>
            </div>
            <button type="submit" class="btn-primary-custom d-block w-100" style="padding:12px;">
                Login to Admin Panel 🛡️
            </button>
        </form>

        <div style="background:var(--light-bg);border-radius:10px;padding:12px;margin-top:1rem;font-size:0.82rem;color:var(--text-muted);">
            <b>Default Admin:</b> username: admin / password: admin123
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="script.js"></script>
</body>
</html>
