<?php
// ============================================
// booking_history.php - User Booking History
// ============================================
session_start();

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';
$user_id = $_SESSION['user_id'];

// Fetch all bookings for this user, joined with bike name
$query = "
    SELECT b.id, b.start_date, b.end_date, b.total_price, b.status, b.created_at,
           bk.name AS bike_name, bk.price_per_day
    FROM bookings b
    JOIN bikes bk ON b.bike_id = bk.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Count bookings
$total_bookings = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - BikeRide India</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="index.php">🏍️ BikeRide<span>India</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Browse Bikes</a></li>
                <li class="nav-item"><a class="nav-link active" href="booking_history.php">My Bookings</a></li>
                <li class="nav-item ms-2">
                    <span class="nav-link" style="color:var(--accent);">👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                </li>
                <li class="nav-item ms-1">
                    <a class="btn-primary-custom" href="logout.php">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="container">
        <h1>📋 My Bookings</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! You have <?php echo $total_bookings; ?> booking<?php echo $total_bookings != 1 ? 's' : ''; ?>.</p>
    </div>
</div>

<div class="container py-4">

    <?php if ($total_bookings > 0): ?>
    <!-- Desktop Table View -->
    <div class="table-card d-none d-md-block">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Bike</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Days</th>
                    <th>Total Rent</th>
                    <th>Status</th>
                    <th>Booked On</th>
                </tr>
            </thead>
            <tbody>
                <?php $sr = 1; while ($booking = mysqli_fetch_assoc($result)): ?>
                    <?php
                    $start = new DateTime($booking['start_date']);
                    $end   = new DateTime($booking['end_date']);
                    $days  = $start->diff($end)->days;
                    ?>
                    <tr>
                        <td><b>#<?php echo $booking['id']; ?></b></td>
                        <td>
                            <span style="font-size:1.2rem;">🏍️</span>
                            <b><?php echo htmlspecialchars($booking['bike_name']); ?></b>
                        </td>
                        <td><?php echo date('d M Y', strtotime($booking['start_date'])); ?></td>
                        <td><?php echo date('d M Y', strtotime($booking['end_date'])); ?></td>
                        <td><?php echo $days; ?> day<?php echo $days > 1 ? 's' : ''; ?></td>
                        <td style="font-weight:700;color:var(--primary);">₹<?php echo number_format($booking['total_price'], 2); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $booking['status']; ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </td>
                        <td style="color:var(--text-muted);font-size:0.85rem;">
                            <?php echo date('d M Y', strtotime($booking['created_at'])); ?>
                        </td>
                    </tr>
                <?php $sr++; endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile Card View -->
    <div class="d-md-none">
        <?php
        // Reset result pointer
        mysqli_data_seek($result, 0);
        while ($booking = mysqli_fetch_assoc($result)):
            $start = new DateTime($booking['start_date']);
            $end   = new DateTime($booking['end_date']);
            $days  = $start->diff($end)->days;
        ?>
        <div class="booking-card mb-3">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div style="font-weight:800;color:var(--secondary);">🏍️ <?php echo htmlspecialchars($booking['bike_name']); ?></div>
                    <div style="font-size:0.8rem;color:var(--text-muted);">Booking #<?php echo $booking['id']; ?></div>
                </div>
                <span class="status-badge status-<?php echo $booking['status']; ?>">
                    <?php echo ucfirst($booking['status']); ?>
                </span>
            </div>
            <div class="booking-details-box" style="margin:0.8rem 0 0;">
                <div class="detail-row">
                    <span class="label">Start Date</span>
                    <span><?php echo date('d M Y', strtotime($booking['start_date'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="label">End Date</span>
                    <span><?php echo date('d M Y', strtotime($booking['end_date'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="label">Duration</span>
                    <span><?php echo $days; ?> day<?php echo $days > 1 ? 's' : ''; ?></span>
                </div>
                <div class="detail-row">
                    <span class="label">Total Rent</span>
                    <span>₹<?php echo number_format($booking['total_price'], 2); ?></span>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <?php else: ?>
    <!-- No bookings yet -->
    <div class="empty-state" style="padding:4rem 1rem;">
        <div class="icon">📋</div>
        <h4>No Bookings Yet</h4>
        <p>You haven't booked any bikes yet. Start your adventure today!</p>
        <a href="dashboard.php" class="btn-primary-custom mt-2">Browse Bikes 🏍️</a>
    </div>
    <?php endif; ?>

</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="container">
        <div class="footer-bottom" style="border:none;padding:0;">
            © <?php echo date('Y'); ?> BikeRideIndia. Made with ❤️ for India.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="script.js"></script>
</body>
</html>
