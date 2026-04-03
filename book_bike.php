<?php
// ============================================
// book_bike.php - Bike Booking Page
// ============================================
session_start();

// Must be logged in to book
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$user_id = $_SESSION['user_id'];
$error   = '';
$success = false;
$booking_data = [];

// Get bike ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$bike_id = (int)$_GET['id'];

// Fetch bike details
$stmt = mysqli_prepare($conn, "SELECT * FROM bikes WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $bike_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$bike = mysqli_fetch_assoc($result);

// Bike not found
if (!$bike) {
    header("Location: dashboard.php");
    exit();
}

// Bike not available
if ($bike['availability'] !== 'available') {
    $error = 'Sorry, this bike is currently not available for booking.';
}

// Process booking form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $start_date  = $_POST['start_date'];
    $end_date    = $_POST['end_date'];
    $total_price = (float)$_POST['total_price'];

    // Server-side date validation
    $today = date('Y-m-d');

    if (empty($start_date) || empty($end_date)) {
        $error = 'Please select both start and end dates.';

    } elseif ($start_date < $today) {
        $error = 'Start date cannot be in the past.';

    } elseif ($end_date <= $start_date) {
        $error = 'End date must be after the start date.';

    } elseif ($total_price <= 0) {
        $error = 'Invalid price. Please select dates again.';

    } else {
        // Calculate days and total price again on server side for security
        $start  = new DateTime($start_date);
        $end    = new DateTime($end_date);
        $days   = $start->diff($end)->days;
        $total  = $days * $bike['price_per_day'];

        // Insert booking into database
        $insert = mysqli_prepare($conn,
            "INSERT INTO bookings (user_id, bike_id, start_date, end_date, total_price) VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($insert, "iissd", $user_id, $bike_id, $start_date, $end_date, $total);

        if (mysqli_stmt_execute($insert)) {
            // Mark bike as unavailable
            $update = mysqli_prepare($conn, "UPDATE bikes SET availability = 'unavailable' WHERE id = ?");
            mysqli_stmt_bind_param($update, "i", $bike_id);
            mysqli_stmt_execute($update);

            $success = true;
            $booking_data = [
                'bike'       => $bike['name'],
                'start'      => $start_date,
                'end'        => $end_date,
                'days'       => $days,
                'total'      => $total,
                'booking_id' => mysqli_insert_id($conn)
            ];
        } else {
            $error = 'Booking failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book <?php echo htmlspecialchars($bike['name']); ?> - BikeRide India</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="index.php">🏍️ BikeRide<span>India</span></a>
        <div class="d-flex align-items-center gap-3">
            <span class="nav-link" style="color:var(--accent);">👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a class="btn-primary-custom" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="container">
        <h1>📅 Book a Bike</h1>
        <p><a href="dashboard.php" style="color:rgba(255,255,255,0.6);">Browse Bikes</a> → <?php echo htmlspecialchars($bike['name']); ?></p>
    </div>
</div>

<div class="container booking-wrapper">

    <?php if ($success): ?>
    <!-- ===== SUCCESS / CONFIRMATION ===== -->
    <div class="success-card">
        <span class="success-icon">🎉</span>
        <h2>Booking Confirmed!</h2>
        <p style="color:var(--text-muted);">Your bike has been successfully booked. Enjoy your ride!</p>

        <div class="booking-details-box">
            <div class="detail-row">
                <span class="label">Booking ID</span>
                <span><b>#<?php echo $booking_data['booking_id']; ?></b></span>
            </div>
            <div class="detail-row">
                <span class="label">Bike</span>
                <span><?php echo htmlspecialchars($booking_data['bike']); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Start Date</span>
                <span><?php echo date('d M Y', strtotime($booking_data['start'])); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">End Date</span>
                <span><?php echo date('d M Y', strtotime($booking_data['end'])); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Duration</span>
                <span><?php echo $booking_data['days']; ?> day<?php echo $booking_data['days'] > 1 ? 's' : ''; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Total Amount</span>
                <span>₹<?php echo number_format($booking_data['total'], 2); ?></span>
            </div>
        </div>

        <div class="d-flex gap-3 justify-content-center">
            <a href="booking_history.php" class="btn-primary-custom">My Bookings 📋</a>
            <a href="dashboard.php" class="btn-outline-custom">Browse More</a>
        </div>
    </div>

    <?php else: ?>
    <!-- ===== BOOKING FORM ===== -->
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <?php if ($error): ?>
                <div class="alert-custom alert-error-custom auto-hide-alert mb-3">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Bike Info Card -->
                <div class="col-md-5">
                    <div class="booking-card" style="position:sticky;top:80px;">
                        <?php if (!empty($bike['image']) && file_exists('uploads/' . $bike['image'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($bike['image']); ?>"
                                 alt="<?php echo htmlspecialchars($bike['name']); ?>"
                                 style="width:100%;height:180px;object-fit:cover;border-radius:12px;margin-bottom:1rem;">
                        <?php else: ?>
                            <div style="text-align:center;font-size:5rem;padding:1rem;background:linear-gradient(135deg,#FFE4D6,#FFD0B5);border-radius:12px;margin-bottom:1rem;">🏍️</div>
                        <?php endif; ?>

                        <h4 style="color:var(--secondary);"><?php echo htmlspecialchars($bike['name']); ?></h4>

                        <?php if (!empty($bike['description'])): ?>
                            <p style="color:var(--text-muted);font-size:0.88rem;margin-bottom:1rem;"><?php echo htmlspecialchars($bike['description']); ?></p>
                        <?php endif; ?>

                        <div class="bike-price">₹<?php echo number_format($bike['price_per_day'], 0); ?> <span>/ day</span></div>

                        <div style="background:rgba(46,204,113,0.1);border:1px solid rgba(46,204,113,0.3);border-radius:8px;padding:8px 14px;display:inline-block;margin-top:8px;">
                            <span style="color:#27AE60;font-weight:700;font-size:0.85rem;">✓ Available Now</span>
                        </div>
                    </div>
                </div>

                <!-- Booking Form -->
                <div class="col-md-7">
                    <div class="booking-card">
                        <h3>Select Rental Dates</h3>

                        <form method="POST" action="book_bike.php?id=<?php echo $bike_id; ?>"
                              onsubmit="return validateBookingForm()">

                            <!-- Hidden: price per day for JS calculator -->
                            <input type="hidden" id="price_per_day" value="<?php echo $bike['price_per_day']; ?>">
                            <!-- Hidden: total price set by JS -->
                            <input type="hidden" id="total_price" name="total_price" value="">

                            <div class="mb-3">
                                <label class="form-label" for="start_date">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date"
                                       value="<?php echo isset($_POST['start_date']) ? htmlspecialchars($_POST['start_date']) : ''; ?>"
                                       required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="end_date">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date"
                                       value="<?php echo isset($_POST['end_date']) ? htmlspecialchars($_POST['end_date']) : ''; ?>"
                                       required>
                            </div>

                            <!-- Price Summary (shown when dates are selected) -->
                            <div class="price-summary" id="price_summary" style="display:none;">
                                <div class="price-row">
                                    <span>Duration</span>
                                    <span id="calc_days">—</span>
                                </div>
                                <div class="price-row">
                                    <span>Rate</span>
                                    <span>₹<?php echo number_format($bike['price_per_day'], 0); ?>/day</span>
                                </div>
                                <div class="price-row total">
                                    <span>Total Rent</span>
                                    <span id="calc_total">₹0</span>
                                </div>
                            </div>

                            <p style="font-size:0.83rem;color:var(--text-muted);">
                                ℹ️ The bike will be marked as unavailable after booking.
                            </p>

                            <button type="submit" class="btn-primary-custom d-block w-100" style="padding:13px;"
                                <?php echo ($bike['availability'] !== 'available') ? 'disabled' : ''; ?>>
                                Confirm Booking 🏍️
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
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
