<?php

session_start();
include 'db.php';

$bikes_result = mysqli_query($conn, "SELECT * FROM bikes ORDER BY availability DESC, id ASC LIMIT 6");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BikeRide India - Rent Bikes at Best Prices</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="index.php">🏍️ BikeRide<span>India</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Browse Bikes</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link" href="booking_history.php">My Bookings</a></li>
                    <li class="nav-item ms-2">
                        <a class="btn-primary-custom" href="logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item ms-2">
                        <a class="btn-primary-custom" href="register.php">Register Free</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== HERO SECTION ===== -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="hero-badge">🇮🇳 India's Best Bike Rental</div>
                <h1>Ride Free,<br><span>Explore India</span></h1>
                <p>Rent premium bikes at affordable prices. From Royal Enfields to scooters — we have the perfect ride for every journey across India.</p>
                <div class="d-flex gap-3 flex-wrap">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="dashboard.php" class="btn-primary-custom">Browse Bikes 🏍️</a>
                    <?php else: ?>
                        <a href="register.php" class="btn-primary-custom">Get Started Free</a>
                        <a href="login.php" class="btn-outline-custom" style="color:#fff;border-color:rgba(255,255,255,0.5);">Login</a>
                    <?php endif; ?>
                </div>
                <div class="hero-stats">
                    <div class="hero-stat">
                        <span class="number"><?php
                            $r = mysqli_query($conn, "SELECT COUNT(*) as c FROM bikes WHERE availability='available'");
                            echo mysqli_fetch_assoc($r)['c'];
                        ?>+</span>
                        <span class="label">Bikes Available</span>
                    </div>
                    <div class="hero-stat">
                        <span class="number">₹250</span>
                        <span class="label">Starting/Day</span>
                    </div>
                    <div class="hero-stat">
                        <span class="number"><?php
                            $r = mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings");
                            echo mysqli_fetch_assoc($r)['c'];
                        ?>+</span>
                        <span class="label">Happy Riders</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-5 text-center d-none d-lg-block">
                <div style="font-size:12rem;line-height:1;filter:drop-shadow(0 20px 40px rgba(0,0,0,0.3));">🏍️</div>
            </div>
        </div>
    </div>
</section>

<!-- ===== FEATURED BIKES ===== -->
<section class="section-padding" style="background:white;">
    <div class="container">
        <div class="section-header">
            <h2>Popular Bikes</h2>
            <p>Choose from our wide selection of bikes — city scooters to adventure tourers</p>
            <div class="line"></div>
        </div>
        <div class="row g-4">
            <?php if (mysqli_num_rows($bikes_result) > 0): ?>
                <?php while ($bike = mysqli_fetch_assoc($bikes_result)): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="bike-card">
                        <?php if (!empty($bike['image']) && file_exists('uploads/' . $bike['image'])): ?>
                            <div class="bike-card-img">
                                <img src="uploads/<?php echo htmlspecialchars($bike['image']); ?>" alt="<?php echo htmlspecialchars($bike['name']); ?>">
                            </div>
                        <?php else: ?>
                            <div class="bike-card-img-placeholder">🏍️</div>
                        <?php endif; ?>
                        <div class="bike-card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="bike-name mb-0"><?php echo htmlspecialchars($bike['name']); ?></h5>
                                <?php if ($bike['availability'] === 'available'): ?>
                                    <span class="badge-available">Available</span>
                                <?php else: ?>
                                    <span class="badge-unavailable">Booked</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($bike['description'])): ?>
                                <p class="bike-desc"><?php echo htmlspecialchars($bike['description']); ?></p>
                            <?php endif; ?>
                            <div class="bike-price">₹<?php echo number_format($bike['price_per_day'], 0); ?> <span>/ day</span></div>
                            <?php if ($bike['availability'] === 'available'): ?>
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <a href="book_bike.php?id=<?php echo $bike['id']; ?>" class="btn-primary-custom d-block text-center">Book Now</a>
                                <?php else: ?>
                                    <a href="login.php" class="btn-primary-custom d-block text-center">Login to Book</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <button class="btn-primary-custom d-block w-100" disabled style="opacity:0.5;cursor:not-allowed;">Not Available</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 empty-state">
                    <div class="icon">🏍️</div>
                    <h4>No bikes available yet</h4>
                    <p>Check back soon or contact admin.</p>
                </div>
            <?php endif; ?>
        </div>
        <div class="text-center mt-4">
            <a href="dashboard.php" class="btn-primary-custom">View All Bikes →</a>
        </div>
    </div>
</section>

<!-- ===== HOW IT WORKS ===== -->
<section class="section-padding" style="background:var(--light-bg);">
    <div class="container">
        <div class="section-header">
            <h2>How It Works</h2>
            <p>Rent a bike in 3 simple steps</p>
            <div class="line"></div>
        </div>
        <div class="row g-4 text-center">
            <div class="col-md-4">
                <div style="background:white;border-radius:20px;padding:2rem;box-shadow:var(--shadow);">
                    <div style="font-size:3rem;margin-bottom:1rem;">📝</div>
                    <h4>1. Register & Login</h4>
                    <p style="color:var(--text-muted);">Create your free account in seconds. No lengthy forms.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div style="background:white;border-radius:20px;padding:2rem;box-shadow:var(--shadow);">
                    <div style="font-size:3rem;margin-bottom:1rem;">🏍️</div>
                    <h4>2. Choose Your Bike</h4>
                    <p style="color:var(--text-muted);">Browse our collection and pick the perfect bike for your journey.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div style="background:white;border-radius:20px;padding:2rem;box-shadow:var(--shadow);">
                    <div style="font-size:3rem;margin-bottom:1rem;">🗓️</div>
                    <h4>3. Book & Ride</h4>
                    <p style="color:var(--text-muted);">Select your dates, confirm booking, and hit the road!</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-3">
                <h5>🏍️ BikeRideIndia</h5>
                <p>Your trusted bike rental partner across India. Affordable, reliable, and adventurous rides for every occasion.</p>
            </div>
            <div class="col-md-4 mb-3">
                <h5>Quick Links</h5>
                <p><a href="index.php" style="color:rgba(255,255,255,0.6);text-decoration:none;">Home</a><br>
                   <a href="dashboard.php" style="color:rgba(255,255,255,0.6);text-decoration:none;">Browse Bikes</a><br>
                   <a href="login.php" style="color:rgba(255,255,255,0.6);text-decoration:none;">Login</a><br>
                   <a href="register.php" style="color:rgba(255,255,255,0.6);text-decoration:none;">Register</a></p>
            </div>
            <div class="col-md-4 mb-3">
                <h5>Contact</h5>
                <p>📧 info@bikerideindia.com<br>
                   📞 +91 98765 43210<br>
                   📍 New Delhi, India</p>
            </div>
        </div>
        <div class="footer-bottom">
            © <?php echo date('Y'); ?> BikeRideIndia. Vibhakar Priyanshu Aniket.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="script.js"></script>
</body>
</html>
