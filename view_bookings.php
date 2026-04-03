<?php
// ============================================
// admin/view_bookings.php - View All Bookings
// ============================================
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include '../db.php';

$message = '';

// ===== UPDATE BOOKING STATUS =====
if (isset($_GET['status']) && isset($_GET['id'])) {
    $bid    = (int)$_GET['id'];
    $status = in_array($_GET['status'], ['confirmed','cancelled','completed']) ? $_GET['status'] : 'confirmed';
    $stmt   = mysqli_prepare($conn, "UPDATE bookings SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $status, $bid);
    mysqli_stmt_execute($stmt);

    // If cancelled, make bike available again
    if ($status === 'cancelled' || $status === 'completed') {
        // Get bike_id
        $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT bike_id FROM bookings WHERE id = $bid"));
        if ($r) {
            mysqli_query($conn, "UPDATE bikes SET availability = 'available' WHERE id = " . $r['bike_id']);
        }
    }
    $message = "Booking #$bid status updated to " . ucfirst($status) . ".";
}

// ===== DELETE BOOKING =====
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // Get bike_id before deleting
    $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT bike_id FROM bookings WHERE id = $del_id"));
    $stmt = mysqli_prepare($conn, "DELETE FROM bookings WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $del_id);
    if (mysqli_stmt_execute($stmt)) {
        // Make bike available again
        if ($r) mysqli_query($conn, "UPDATE bikes SET availability = 'available' WHERE id = " . $r['bike_id']);
        $message = "Booking #$del_id deleted successfully.";
    }
}

// Fetch all bookings
$bookings = mysqli_query($conn, "
    SELECT b.id, b.start_date, b.end_date, b.total_price, b.status, b.created_at,
           u.name AS user_name, u.email AS user_email,
           bi.name AS bike_name
    FROM bookings b
    JOIN users u  ON b.user_id = u.id
    JOIN bikes bi ON b.bike_id = bi.id
    ORDER BY b.created_at DESC
");
$total = mysqli_num_rows($bookings);

// Revenue summary
$revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as total FROM bookings"))['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Bookings - Admin</title>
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
        <li><a href="manage_users.php"><span class="icon">👥</span> Manage Users</a></li>
        <li><a href="view_bookings.php" class="active"><span class="icon">📋</span> View Bookings</a></li>
        <li><a href="../index.php" target="_blank"><span class="icon">🌐</span> View Website</a></li>
        <li><a href="admin_logout.php" onclick="return confirm('Logout?')"><span class="icon">🚪</span> Logout</a></li>
    </ul>
</div>

<div class="admin-content">
    <div class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()">☰</button>
            <h5>📋 All Bookings</h5>
        </div>
        <div style="text-align:right;">
            <span style="color:var(--text-muted);font-size:0.85rem;"><?php echo $total; ?> bookings &nbsp;|&nbsp; Revenue: </span>
            <span style="color:var(--primary);font-weight:800;">₹<?php echo number_format($revenue ?: 0, 0); ?></span>
        </div>
    </div>

    <div class="admin-body">

        <?php if ($message): ?>
            <div class="alert-custom alert-success-custom auto-hide-alert mb-3">✅ <?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="table-card">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Bike</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Days</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total > 0):
                            while ($b = mysqli_fetch_assoc($bookings)):
                                $start = new DateTime($b['start_date']);
                                $end   = new DateTime($b['end_date']);
                                $days  = $start->diff($end)->days;
                        ?>
                        <tr>
                            <td><b>#<?php echo $b['id']; ?></b></td>
                            <td>
                                <b><?php echo htmlspecialchars($b['user_name']); ?></b>
                                <br><small style="color:var(--text-muted);"><?php echo htmlspecialchars($b['user_email']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($b['bike_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($b['start_date'])); ?></td>
                            <td><?php echo date('d M Y', strtotime($b['end_date'])); ?></td>
                            <td><?php echo $days; ?>d</td>
                            <td style="font-weight:700;color:var(--primary);">₹<?php echo number_format($b['total_price'], 0); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $b['status']; ?>">
                                    <?php echo ucfirst($b['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                    <?php if ($b['status'] !== 'completed'): ?>
                                    <a href="view_bookings.php?id=<?php echo $b['id']; ?>&status=completed"
                                       onclick="return confirm('Mark as Completed?')"
                                       style="background:#E9F7EF;color:#27AE60;border:1px solid #A9DFBF;padding:4px 10px;border-radius:5px;font-size:0.78rem;font-weight:700;text-decoration:none;">✅</a>
                                    <?php endif; ?>
                                    <?php if ($b['status'] !== 'cancelled'): ?>
                                    <a href="view_bookings.php?id=<?php echo $b['id']; ?>&status=cancelled"
                                       onclick="return confirm('Cancel this booking?')"
                                       style="background:#FEF9E7;color:#E67E22;border:1px solid #FAD7A0;padding:4px 10px;border-radius:5px;font-size:0.78rem;font-weight:700;text-decoration:none;">⛔</a>
                                    <?php endif; ?>
                                    <a href="view_bookings.php?delete=<?php echo $b['id']; ?>"
                                       onclick="return confirmDelete('Delete Booking #<?php echo $b['id']; ?>?')"
                                       style="background:#FDEDEC;color:#E74C3C;border:1px solid #F1948A;padding:4px 10px;border-radius:5px;font-size:0.78rem;font-weight:700;text-decoration:none;">🗑️</a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile;
                        else: ?>
                        <tr>
                            <td colspan="9">
                                <div class="empty-state" style="padding:2rem;">
                                    <div class="icon">📋</div>
                                    <h4>No bookings found</h4>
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
