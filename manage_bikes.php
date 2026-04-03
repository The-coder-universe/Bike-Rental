<?php
// ============================================
// admin/manage_bikes.php - Manage Bikes (CRUD)
// ============================================
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include '../db.php';

$message = '';
$error   = '';
$action  = isset($_GET['action']) ? $_GET['action'] : 'list';
$edit_bike = null;

// ===== DELETE BIKE =====
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // Delete associated bookings first (or use CASCADE)
    mysqli_query($conn, "DELETE FROM bookings WHERE bike_id = $del_id");
    $stmt = mysqli_prepare($conn, "DELETE FROM bikes WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $del_id);
    if (mysqli_stmt_execute($stmt)) {
        $message = 'Bike deleted successfully!';
    } else {
        $error = 'Failed to delete bike.';
    }
    $action = 'list';
}

// ===== FETCH BIKE FOR EDIT =====
if ($action === 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM bikes WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_bike = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$edit_bike) $action = 'list';
}

// ===== ADD / UPDATE BIKE =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bike_name   = trim($_POST['bike_name']);
    $price       = (float)$_POST['price_per_day'];
    $avail       = $_POST['availability'];
    $description = trim($_POST['description']);
    $post_id     = isset($_POST['bike_id']) ? (int)$_POST['bike_id'] : 0;

    if (empty($bike_name) || $price <= 0) {
        $error  = 'Bike name and a valid price are required.';
        $action = $post_id ? 'edit' : 'add';
    } else {
        // Handle image upload
        $image_name = '';
        if (!empty($_FILES['bike_image']['name'])) {
            $allowed  = ['jpg','jpeg','png','gif','webp'];
            $ext      = strtolower(pathinfo($_FILES['bike_image']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $error  = 'Only JPG, PNG, GIF, WEBP images are allowed.';
                $action = $post_id ? 'edit' : 'add';
            } elseif ($_FILES['bike_image']['size'] > 2 * 1024 * 1024) {
                $error  = 'Image size must be less than 2MB.';
                $action = $post_id ? 'edit' : 'add';
            } else {
                $image_name = 'bike_' . time() . '.' . $ext;
                $upload_dir = '../uploads/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                move_uploaded_file($_FILES['bike_image']['tmp_name'], $upload_dir . $image_name);
            }
        }

        if (empty($error)) {
            if ($post_id > 0) {
                // UPDATE existing bike
                if (!empty($image_name)) {
                    $stmt = mysqli_prepare($conn,
                        "UPDATE bikes SET name=?, price_per_day=?, availability=?, description=?, image=? WHERE id=?"
                    );
                    mysqli_stmt_bind_param($stmt, "sdsssi", $bike_name, $price, $avail, $description, $image_name, $post_id);
                } else {
                    $stmt = mysqli_prepare($conn,
                        "UPDATE bikes SET name=?, price_per_day=?, availability=?, description=? WHERE id=?"
                    );
                    mysqli_stmt_bind_param($stmt, "sdssi", $bike_name, $price, $avail, $description, $post_id);
                }
                if (mysqli_stmt_execute($stmt)) {
                    $message = '✅ Bike updated successfully!';
                } else {
                    $error = 'Failed to update bike.';
                }
            } else {
                // INSERT new bike
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO bikes (name, price_per_day, availability, description, image) VALUES (?,?,?,?,?)"
                );
                mysqli_stmt_bind_param($stmt, "sdsss", $bike_name, $price, $avail, $description, $image_name);
                if (mysqli_stmt_execute($stmt)) {
                    $message = '✅ Bike added successfully!';
                } else {
                    $error = 'Failed to add bike.';
                }
            }
            $action = 'list';
        }
    }
}

// Fetch all bikes for list view
$bikes = mysqli_query($conn, "SELECT * FROM bikes ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bikes - Admin</title>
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
        <li><a href="manage_bikes.php" class="active"><span class="icon">🏍️</span> Manage Bikes</a></li>
        <li><a href="manage_users.php"><span class="icon">👥</span> Manage Users</a></li>
        <li><a href="view_bookings.php"><span class="icon">📋</span> View Bookings</a></li>
        <li><a href="../index.php" target="_blank"><span class="icon">🌐</span> View Website</a></li>
        <li><a href="admin_logout.php" onclick="return confirm('Logout?')"><span class="icon">🚪</span> Logout</a></li>
    </ul>
</div>

<div class="admin-content">
    <div class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()">☰</button>
            <h5>🏍️ Manage Bikes</h5>
        </div>
        <a href="manage_bikes.php?action=add" class="btn-primary-custom" style="padding:8px 20px;">+ Add New Bike</a>
    </div>

    <div class="admin-body">

        <?php if ($message): ?>
            <div class="alert-custom alert-success-custom auto-hide-alert mb-3">✅ <?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-custom alert-error-custom auto-hide-alert mb-3">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($action === 'add' || $action === 'edit'): ?>
        <!-- ===== ADD / EDIT FORM ===== -->
        <div style="background:white;border-radius:var(--radius-lg);padding:2rem;box-shadow:var(--shadow);max-width:700px;">
            <h5 style="color:var(--secondary);margin-bottom:1.5rem;padding-bottom:0.8rem;border-bottom:2px solid var(--border);">
                <?php echo $action === 'edit' ? '✏️ Edit Bike' : '➕ Add New Bike'; ?>
            </h5>

            <form method="POST" action="manage_bikes.php" enctype="multipart/form-data"
                  onsubmit="return validateBikeForm()">

                <?php if ($action === 'edit' && $edit_bike): ?>
                    <input type="hidden" name="bike_id" value="<?php echo $edit_bike['id']; ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Bike Name *</label>
                        <input type="text" class="form-control" id="bike_name" name="bike_name"
                               placeholder="e.g. Royal Enfield Bullet 350"
                               value="<?php echo $edit_bike ? htmlspecialchars($edit_bike['name']) : (isset($_POST['bike_name']) ? htmlspecialchars($_POST['bike_name']) : ''); ?>"
                               required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Price Per Day (₹) *</label>
                        <input type="number" class="form-control" id="price_per_day" name="price_per_day"
                               placeholder="e.g. 800"
                               value="<?php echo $edit_bike ? $edit_bike['price_per_day'] : (isset($_POST['price_per_day']) ? $_POST['price_per_day'] : ''); ?>"
                               min="1" step="0.01" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Availability</label>
                        <select class="form-control" name="availability">
                            <option value="available" <?php echo (!$edit_bike || $edit_bike['availability']==='available') ? 'selected' : ''; ?>>Available</option>
                            <option value="unavailable" <?php echo ($edit_bike && $edit_bike['availability']==='unavailable') ? 'selected' : ''; ?>>Unavailable</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Bike Image (JPG/PNG, Max 2MB)</label>
                        <input type="file" class="form-control" name="bike_image" accept="image/*">
                        <?php if ($edit_bike && !empty($edit_bike['image'])): ?>
                            <small style="color:var(--text-muted);">Current: <?php echo htmlspecialchars($edit_bike['image']); ?> (leave empty to keep)</small>
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"
                                  placeholder="Brief description of the bike..."><?php echo $edit_bike ? htmlspecialchars($edit_bike['description']) : (isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''); ?></textarea>
                    </div>
                    <div class="col-12 d-flex gap-3 mt-2">
                        <button type="submit" class="btn-primary-custom" style="padding:10px 28px;">
                            <?php echo $action === 'edit' ? '💾 Update Bike' : '➕ Add Bike'; ?>
                        </button>
                        <a href="manage_bikes.php" class="btn-outline-custom" style="padding:10px 24px;">Cancel</a>
                    </div>
                </div>
            </form>
        </div>

        <?php else: ?>
        <!-- ===== BIKE LIST TABLE ===== -->
        <div class="table-card">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Bike Name</th>
                            <th>Price/Day</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($bikes) > 0):
                            while ($bike = mysqli_fetch_assoc($bikes)): ?>
                        <tr>
                            <td><b>#<?php echo $bike['id']; ?></b></td>
                            <td>
                                <?php if (!empty($bike['image']) && file_exists('../uploads/'.$bike['image'])): ?>
                                    <img src="../uploads/<?php echo htmlspecialchars($bike['image']); ?>"
                                         style="width:50px;height:40px;object-fit:cover;border-radius:6px;" alt="">
                                <?php else: ?>
                                    <span style="font-size:1.8rem;">🏍️</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <b><?php echo htmlspecialchars($bike['name']); ?></b>
                                <?php if (!empty($bike['description'])): ?>
                                    <br><small style="color:var(--text-muted);"><?php echo substr(htmlspecialchars($bike['description']), 0, 50); ?>...</small>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight:700;color:var(--primary);">₹<?php echo number_format($bike['price_per_day'], 0); ?></td>
                            <td>
                                <?php if ($bike['availability'] === 'available'): ?>
                                    <span class="badge-available">Available</span>
                                <?php else: ?>
                                    <span class="badge-unavailable">Unavailable</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="manage_bikes.php?action=edit&id=<?php echo $bike['id']; ?>"
                                   style="background:#EBF5FB;color:#2471A3;border:1px solid #AED6F1;padding:5px 14px;border-radius:6px;font-size:0.82rem;font-weight:700;text-decoration:none;margin-right:5px;">✏️ Edit</a>
                                <a href="manage_bikes.php?delete=<?php echo $bike['id']; ?>"
                                   onclick="return confirmDelete('Delete <?php echo htmlspecialchars($bike['name']); ?>? All its bookings will also be deleted.')"
                                   style="background:#FDEDEC;color:#E74C3C;border:1px solid #F1948A;padding:5px 14px;border-radius:6px;font-size:0.82rem;font-weight:700;text-decoration:none;">🗑️ Delete</a>
                            </td>
                        </tr>
                        <?php endwhile;
                        else: ?>
                        <tr><td colspan="6"><div class="empty-state" style="padding:2rem;"><p>No bikes added yet. <a href="manage_bikes.php?action=add">Add your first bike →</a></p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="script.js"></script>
</body>
</html>
