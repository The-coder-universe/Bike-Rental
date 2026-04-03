<?php
// ============================================
// admin/admin_dashboard.php - Admin Dashboard
// ============================================
session_start();

// Admin authentication check
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include '../db.php';

// Fetch statistics for dashboard cards
$total_bikes    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bikes"))['c'];
$avail_bikes    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bikes WHERE availability='available'"))['c'];
$total_users    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users"))['c'];
$total_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings"))['c'];
$total_revenue  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as s FROM bookings"))['s'];
$total_revenue  = $total_revenue ? $total_revenue : 0;

// Recent 5 bookings
$recent_bookings = mysqli_query($conn, "
    SELECT bk.id, u.name AS user_name, bi.name AS bike_name,
           bk.start_date, bk.end_date, bk.total_price, bk.status
    FROM bookings bk
    JOIN users u  ON bk.user_id = u.id
    JOIN bikes bi ON bk.bike_id = bi.id
    ORDER BY bk.created_at DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BikeRide India</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- ADMIN SIDEBAR -->
<div class="admin-sidebar" id="adminSidebar">
    <div class="admin-sidebar-brand">
        <h4>🏍️ BikeRide Admin</h4>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></p>
    </div>
    <ul class="admin-nav">
        <li><a href="admin_dashboard.php" class="active"><span class="icon">📊</span> Dashboard</a></li>
        <li><a href="manage_bikes.php"><span class="icon">🏍️</span> Manage Bikes</a></li>
        <li><a href="manage_users.php"><span class="icon">👥</span> Manage Users</a></li>
        <li><a href="view_bookings.php"><span class="icon">📋</span> View Bookings</a></li>
        <li><a href="../index.php" target="_blank"><span class="icon">🌐</span> View Website</a></li>
        <li><a href="admin_logout.php" onclick="return confirm('Logout?')"><span class="icon">🚪</span> Logout</a></li>
    </ul>
</div>

<!-- ADMIN CONTENT -->
<div class="admin-content">
    <!-- TOP BAR -->
    <div class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="admin-mobile-toggle" id="sidebarToggle" onclick="toggleAdminSidebar()">☰</button>
            <h5>Dashboard Overview</h5>
        </div>
        <div style="font-size:0.85rem;color:var(--text-muted);">
            🗓️ <?php echo date('d M Y, l'); ?>
        </div>
    </div>

    <div class="admin-body">

        <!-- STAT CARDS -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <a href="manage_bikes.php" class="stat-card stat-orange">
                    <div class="stat-icon">🏍️</div>
                    <div class="stat-number"><?php echo $total_bikes; ?></div>
                    <div class="stat-label">Total Bikes</div>
                    <small style="color:var(--text-muted);font-size:0.78rem;"><?php echo $avail_bikes; ?> available</small>
                </a>
            </div>
            <div class="col-sm-6 col-lg-3">
                <a href="manage_users.php" class="stat-card stat-blue">
                    <div class="stat-icon">👥</div>
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Registered Users</div>
                </a>
            </div>
            <div class="col-sm-6 col-lg-3">
                <a href="view_bookings.php" class="stat-card stat-green">
                    <div class="stat-icon">📋</div>
                    <div class="stat-number"><?php echo $total_bookings; ?></div>
                    <div class="stat-label">Total Bookings</div>
                </a>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="stat-card stat-gold">
                    <div class="stat-icon">💰</div>
                    <div class="stat-number">₹<?php echo number_format($total_revenue, 0); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="row g-3 mb-4">
            <div class="col-12">
                <div style="background:white;border-radius:var(--radius-lg);padding:1.5rem;box-shadow:var(--shadow);">
                    <h5 style="margin-bottom:1rem;color:var(--secondary);">⚡ Quick Actions</h5>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="manage_bikes.php?action=add" class="btn-primary-custom">+ Add New Bike</a>
                        <a href="manage_bikes.php" class="btn-outline-custom">Manage Bikes</a>
                        <a href="view_bookings.php" class="btn-outline-custom">View All Bookings</a>
                        <a href="manage_users.php" class="btn-outline-custom">Manage Users</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- RECENT BOOKINGS -->
        <div class="row">
            <div class="col-12">
                <div style="background:white;border-radius:var(--radius-lg);box-shadow:var(--shadow);overflow:hidden;">
                    <div style="padding:1.2rem 1.5rem;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                        <h5 style="margin:0;color:var(--secondary);">🕐 Recent Bookings</h5>
                        <a href="view_bookings.php" style="color:var(--primary);font-weight:700;font-size:0.88rem;text-decoration:none;">View All →</a>
                    </div>
                    <?php if (mysqli_num_rows($recent_bookings) > 0): ?>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead style="background:var(--secondary);">
                                <tr>
                                    <th style="color:white;padding:12px 16px;font-size:0.82rem;font-weight:700;">ID</th>
                                    <th style="color:white;padding:12px 16px;font-size:0.82rem;font-weight:700;">User</th>
                                    <th style="color:white;padding:12px 16px;font-size:0.82rem;font-weight:700;">Bike</th>
                                    <th style="color:white;padding:12px 16px;font-size:0.82rem;font-weight:700;">Dates</th>
                                    <th style="color:white;padding:12px 16px;font-size:0.82rem;font-weight:700;">Total</th>
                                    <th style="color:white;padding:12px 16px;font-size:0.82rem;font-weight:700;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($b = mysqli_fetch_assoc($recent_bookings)): ?>
                                <tr style="border-bottom:1px solid var(--border);">
                                    <td style="padding:12px 16px;font-weight:700;">#<?php echo $b['id']; ?></td>
                                    <td style="padding:12px 16px;"><?php echo htmlspecialchars($b['user_name']); ?></td>
                                    <td style="padding:12px 16px;"><?php echo htmlspecialchars($b['bike_name']); ?></td>
                                    <td style="padding:12px 16px;font-size:0.85rem;">
                                        <?php echo date('d M', strtotime($b['start_date'])); ?> –
                                        <?php echo date('d M Y', strtotime($b['end_date'])); ?>
                                    </td>
                                    <td style="padding:12px 16px;font-weight:700;color:var(--primary);">₹<?php echo number_format($b['total_price'], 0); ?></td>
                                    <td style="padding:12px 16px;">
                                        <span class="status-badge status-<?php echo $b['status']; ?>">
                                            <?php echo ucfirst($b['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                        <div class="empty-state" style="padding:2rem;">
                            <p>No bookings yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div><!-- /admin-body -->
</div><!-- /admin-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="script.js"></script>
</body>
</html>
