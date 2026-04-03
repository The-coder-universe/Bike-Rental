<?php
// ============================================
// dashboard.php - User Dashboard / Browse Bikes
// ============================================
session_start();
include 'db.php';

// User doesn't need to be logged in to browse, but booking requires login

// Search & Filter Logic
$search      = isset($_GET['search']) ? trim($_GET['search']) : '';
$price_range = isset($_GET['price']) ? $_GET['price'] : 'all';

// Build SQL query based on filters
$where = "WHERE 1=1";

if (!empty($search)) {
    $safe_search = mysqli_real_escape_string($conn, $search);
    $where .= " AND (name LIKE '%$safe_search%' OR description LIKE '%$safe_search%')";
}

if ($price_range === 'low')  $where .= " AND price_per_day <= 400";
if ($price_range === 'mid')  $where .= " AND price_per_day > 400 AND price_per_day <= 800";
if ($price_range === 'high') $where .= " AND price_per_day > 800";

$bikes_result = mysqli_query($conn, "SELECT * FROM bikes $where ORDER BY availability DESC, price_per_day ASC");
$total_bikes  = mysqli_num_rows($bikes_result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Bikes - BikeRide India</title>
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
                <li class="nav-item"><a class="nav-link active" href="dashboard.php">Browse Bikes</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link" href="booking_history.php">My Bookings</a></li>
                    <li class="nav-item ms-2">
                        <span class="nav-link" style="color:var(--accent);">👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    </li>
                    <li class="nav-item ms-1">
                        <a class="btn-primary-custom" href="logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item ms-2">
                        <a class="btn-primary-custom" href="register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="container">
        <h1>🏍️ Browse Bikes</h1>
        <p><?php echo $total_bikes; ?> bike<?php echo $total_bikes != 1 ? 's' : ''; ?> available for rent</p>
    </div>
</div>

<!-- SEARCH & FILTER BAR -->
<div class="container mt-3">
    <div class="search-bar">
        <form method="GET" action="dashboard.php">
            <div class="row align-items-center g-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <input type="text" class="form-control search-input" id="searchInput"
                               name="search" placeholder="Search bikes (e.g. Royal Enfield, Activa...)"
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button class="search-btn" type="submit">🔍 Search</button>
                    </div>
                </div>
                <div class="col-md-4">
                    <select class="filter-select form-select" name="price" id="priceFilter" onchange="this.form.submit()">
                        <option value="all"  <?php echo $price_range==='all'  ? 'selected':''; ?>>All Price Ranges</option>
                        <option value="low"  <?php echo $price_range==='low'  ? 'selected':''; ?>>Budget (Up to ₹400/day)</option>
                        <option value="mid"  <?php echo $price_range==='mid'  ? 'selected':''; ?>>Mid Range (₹400–₹800/day)</option>
                        <option value="high" <?php echo $price_range==='high' ? 'selected':''; ?>>Premium (Above ₹800/day)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <?php if (!empty($search) || $price_range !== 'all'): ?>
                        <a href="dashboard.php" class="btn-outline-custom d-block text-center" style="padding:8px;">Clear Filters</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- BIKE LISTING -->
<div class="container pb-5">
    <div class="row g-4" id="bikeGrid">
        <?php if ($total_bikes > 0): ?>
            <?php while ($bike = mysqli_fetch_assoc($bikes_result)): ?>
            <div class="col-lg-4 col-md-6 bike-card-wrapper"
                 data-name="<?php echo htmlspecialchars(strtolower($bike['name'])); ?>"
                 data-price="<?php echo $bike['price_per_day']; ?>">
                <div class="bike-card">
                    <?php if (!empty($bike['image']) && file_exists('uploads/' . $bike['image'])): ?>
                        <div class="bike-card-img">
                            <img src="uploads/<?php echo htmlspecialchars($bike['image']); ?>"
                                 alt="<?php echo htmlspecialchars($bike['name']); ?>">
                        </div>
                    <?php else: ?>
                        <div class="bike-card-img-placeholder">🏍️</div>
                    <?php endif; ?>

                    <div class="bike-card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="bike-name mb-0"><?php echo htmlspecialchars($bike['name']); ?></h5>
                            <?php if ($bike['availability'] === 'available'): ?>
                                <span class="badge-available">✓ Available</span>
                            <?php else: ?>
                                <span class="badge-unavailable">✗ Booked</span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($bike['description'])): ?>
                            <p class="bike-desc"><?php echo htmlspecialchars($bike['description']); ?></p>
                        <?php endif; ?>

                        <div class="bike-price">
                            ₹<?php echo number_format($bike['price_per_day'], 0); ?>
                            <span>/ day</span>
                        </div>

                        <?php if ($bike['availability'] === 'available'): ?>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <a href="book_bike.php?id=<?php echo $bike['id']; ?>"
                                   class="btn-primary-custom d-block text-center">
                                    📅 Book Now
                                </a>
                            <?php else: ?>
                                <a href="login.php" class="btn-primary-custom d-block text-center">
                                    🔑 Login to Book
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <button class="btn-primary-custom d-block w-100"
                                    disabled style="opacity:0.5;cursor:not-allowed;border-radius:50px;">
                                Currently Unavailable
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="empty-state">
                    <div class="icon">🔍</div>
                    <h4>No bikes found</h4>
                    <p>Try a different search term or clear the filters.</p>
                    <a href="dashboard.php" class="btn-primary-custom mt-2">View All Bikes</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- No Results (JS-side) -->
    <div id="noResults" class="empty-state" style="display:none;">
        <div class="icon">🔍</div>
        <h4>No bikes match your search</h4>
        <p>Try a different keyword or adjust the filters.</p>
    </div>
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
