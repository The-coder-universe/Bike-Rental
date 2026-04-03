<?php
// ============================================
// register.php - User Registration Page
// ============================================
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

include 'db.php';

$error   = '';
$success = '';

// Process registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    // Server-side validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'All fields are required.';

    } elseif (strlen($name) < 2) {
        $error = 'Name must be at least 2 characters.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';

    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';

    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';

    } else {
        // Check if email already exists
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $error = 'This email is already registered. Please login.';
        } else {
            // Hash password with MD5 (simple for learning; use password_hash() in production)
            $hashed = MD5($password);

            // Insert new user
            $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hashed);

            if (mysqli_stmt_execute($stmt)) {
                $success = 'Account created successfully! You can now login.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - BikeRide India</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="index.php">🏍️ BikeRide<span>India</span></a>
        <div>
            <a class="nav-link d-inline" style="color:rgba(255,255,255,0.8);" href="login.php">Already have an account? <b>Login</b></a>
        </div>
    </div>
</nav>

<!-- REGISTER FORM -->
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="icon">🏍️</div>
            <h2>Create Account</h2>
            <p>Join BikeRide India and start your adventure</p>
        </div>

        <!-- Show error/success messages -->
        <?php if ($error): ?>
            <div class="alert-custom alert-error-custom auto-hide-alert">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert-custom alert-success-custom auto-hide-alert">
                ✅ <?php echo htmlspecialchars($success); ?>
                <br><small><a href="login.php">Click here to Login →</a></small>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" onsubmit="return validateRegisterForm()">
            <!-- Full Name -->
            <div class="mb-3">
                <label class="form-label" for="name">Full Name</label>
                <input type="text" class="form-control" id="name" name="name"
                       placeholder="e.g. Ravi Kumar"
                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                       required>
            </div>

            <!-- Email -->
            <div class="mb-3">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" class="form-control" id="email" name="email"
                       placeholder="e.g. ravi@gmail.com"
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       required>
            </div>

            <!-- Password -->
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password"
                       placeholder="Minimum 6 characters" required>
                <small style="color:var(--text-muted);font-size:0.8rem;">At least 6 characters</small>
            </div>

            <!-- Confirm Password -->
            <div class="mb-4">
                <label class="form-label" for="confirm_password">Confirm Password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                       placeholder="Re-enter your password" required>
            </div>

            <button type="submit" class="btn-primary-custom d-block w-100" style="padding:12px;">
                Create My Account 🚀
            </button>
        </form>

        <div class="auth-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="script.js"></script>
</body>
</html>
