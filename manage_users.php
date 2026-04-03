<?php
// ============================================
// admin/manage_users.php - Manage Users
// ============================================
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include '../db.php';

$message = '';
$error   = '';

// ===== DELETE USER =====
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // Delete user's bookings first, then user
    mysqli_query($conn, "DELETE FROM bookings WHERE user_id = $del_id");
    $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $del_id);
    if (mysqli_stmt_execute($stmt)) {
        $message = 'User deleted successfully along with their bookings.';
    } else {
        $error = 'Failed to delete user.';
    }
}

// Fetch all users with booking count
$users = mysqli_query($conn, "
    SELECT u.id, u.name, u.email, u.created_at,
           COUNT(b.id) AS booking_count
    FROM users u
    LEFT JOIN bookings b ON u.id = b.user_id
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$total_users = mysqli_num_rows($users);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- SIDEBAR -->
<div class="admin-sidebar" id="adminSidebar">
    <div class="admin-sidebar-brand">
        <h4>🏍️ BikeRide Admin</h4>
        <p><?php echo htmlspecialchars($_SESSION['admin_name']); ?></p>
    </div>
    <ul class="admin-nav">
        <li><a href="admin_dashboard.php"><span class="icon">📊</span> Dashboard</a></li>
        <li><a href="manage_bikes.php"><span class="icon">🏍️</span> Manage Bikes</a></li>
        <li><a href="manage_users.php" class="active"><span class="icon">👥</span> Manage Users</a></li>
        <li><a href="view_bookings.php"><span class="icon">📋</span> View Bookings</a></li>
        <li><a href="../index.php" target="_blank"><span class="icon">🌐</span> View Website</a></li>
        <li><a href="admin_logout.php" onclick="return confirm('Logout?')"><span class="icon">🚪</span> Logout</a></li>
    </ul>
</div>

<div class="admin-content">
    <div class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()">☰</button>
            <h5>👥 Manage Users</h5>
        </div>
        <span style="color:var(--text-muted);font-size:0.88rem;">Total: <?php echo $total_users; ?> users</span>
    </div>

    <div class="admin-body">

        <?php if ($message): ?>
            <div class="alert-custom alert-success-custom auto-hide-alert mb-3">✅ <?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-custom alert-error-custom auto-hide-alert mb-3">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="table-card">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Bookings</th>
                            <th>Registered On</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_users > 0):
                            while ($user = mysqli_fetch_assoc($users)): ?>
                        <tr>
                            <td><b>#<?php echo $user['id']; ?></b></td>
                            <td>
                                <span style="width:36px;height:36px;background:linear-gradient(135deg,#FFE4D6,#FFD0B5);border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:800;color:var(--primary);margin-right:8px;font-size:0.85rem;">
                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                </span>
                                <?php echo htmlspecialchars($user['name']); ?>
                            </td>
                            <td style="color:var(--text-muted);"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <span style="background:rgba(52,152,219,0.1);color:#2471A3;border:1px solid rgba(52,152,219,0.3);padding:3px 12px;border-radius:50px;font-size:0.82rem;font-weight:700;">
                                    <?php echo $user['booking_count']; ?> booking<?php echo $user['booking_count'] != 1 ? 's' : ''; ?>
                                </span>
                            </td>
                            <td style="color:var(--text-muted);font-size:0.85rem;">
                                <?php echo date('d M Y', strtotime($user['created_at'])); ?>
                            </td>
                            <td>
                                <a href="manage_users.php?delete=<?php echo $user['id']; ?>"
                                   onclick="return confirmDelete('Delete user \'<?php echo htmlspecialchars($user['name']); ?>\'? All their bookings will also be deleted.')"
                                   style="background:#FDEDEC;color:#E74C3C;border:1px solid #F1948A;padding:5px 14px;border-radius:6px;font-size:0.82rem;font-weight:700;text-decoration:none;">
                                    🗑️ Delete
                                </a>
                            </td>
                        </tr>
                        <?php endwhile;
                        else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state" style="padding:2rem;">
                                    <div class="icon">👥</div>
                                    <h4>No users registered yet</h4>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="script.js"></script>
</body>
</html>
