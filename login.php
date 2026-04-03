<?php
// ============================================
// login.php - User Login Page
// ============================================
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

include 'db.php';

$error = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $hashed = MD5($password);

        // Fetch user by email and password
        $stmt = mysqli_prepare($conn, "SELECT id, name, email FROM users WHERE email = ? AND password = ?");
        mysqli_stmt_bind_param($stmt, "ss", $email, $hashed);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            // Login successful — set session variables
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role']      = 'user';
            header("Location: dashboard.php");
            exit();
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BikeRide India</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="index.php">🏍️ BikeRide<span>India</span></a>
        <div>
            <a class="nav-link d-inline" style="color:rgba(255,255,255,0.8);" href="register.php">New user? <b>Register Free</b></a>
        </div>
    </div>
</nav>

<!-- LOGIN FORM -->
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="icon">🔑</div>
            <h2>Welcome Back!</h2>
            <p>Login to book your favorite bike</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-custom alert-error-custom auto-hide-alert">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['registered'])): ?>
            <div class="alert-custom alert-success-custom auto-hide-alert">✅ Registration successful! Please login.</div>
        <?php endif; ?>

        <form method="POST" action="login.php" onsubmit="return validateLoginForm()">
            <div class="mb-3">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" class="form-control" id="email" name="email"
                       placeholder="Enter your email"
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       required>
            </div>

            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password"
                       placeholder="Enter your password" required>
            </div>

            <button type="submit" class="btn-primary-custom d-block w-100" style="padding:12px;">
                Login to My Account 🏍️
            </button>
        </form>

        <!-- Demo credentials hint -->
        <div style="background:var(--light-bg);border-radius:10px;padding:12px;margin-top:1rem;font-size:0.82rem;color:var(--text-muted);">
            <b>Demo Login:</b> ravi@example.com / ravi1234
        </div>

        <div class="auth-link">
            Don't have an account? <a href="register.php">Register here</a>
        </div>

        <div class="auth-link" style="margin-top:0.5rem;">
            Are you admin? <a href="admin/admin_login.php">Admin Login →</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="script.js"></script>
</body>
</html>
