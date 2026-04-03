-- ============================================
-- BIKE RENTAL MANAGEMENT SYSTEM - DATABASE
-- ============================================

CREATE DATABASE IF NOT EXISTS bike_rental;
USE bike_rental;

-- ----------------------------------------
-- TABLE: users
-- ----------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------
-- TABLE: bikes
-- ----------------------------------------
CREATE TABLE IF NOT EXISTS bikes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    price_per_day DECIMAL(10,2) NOT NULL,
    availability ENUM('available','unavailable') DEFAULT 'available',
    image VARCHAR(255) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------
-- TABLE: bookings
-- ----------------------------------------
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    bike_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('confirmed','cancelled','completed') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (bike_id) REFERENCES bikes(id) ON DELETE CASCADE
);

-- ----------------------------------------
-- SAMPLE DATA: Admin user (stored in separate table for simplicity)
-- ----------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

-- Default admin: username=admin, password=admin123
INSERT INTO admins (username, password) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- Note: The above is bcrypt hash of 'password'. 
-- We'll use MD5 in the app for simplicity. Insert plain for now, handled in PHP.

DELETE FROM admins;
INSERT INTO admins (username, password) VALUES ('admin', MD5('admin123'));

-- ----------------------------------------
-- SAMPLE DATA: Users
-- ----------------------------------------
INSERT INTO users (name, email, password) VALUES
('Ravi Kumar', 'ravi@example.com', MD5('ravi1234')),
('Priya Sharma', 'priya@example.com', MD5('priya1234')),
('Amit Singh', 'amit@example.com', MD5('amit1234'));

-- ----------------------------------------
-- SAMPLE DATA: Bikes
-- ----------------------------------------
INSERT INTO bikes (name, price_per_day, availability, description) VALUES
('Royal Enfield Bullet 350', 800.00, 'available', 'Classic cruiser bike, perfect for long rides. 350cc engine, very comfortable.'),
('Honda Activa 6G', 300.00, 'available', 'Popular scooter for city commutes. Fuel efficient and easy to ride.'),
('KTM Duke 200', 950.00, 'available', 'Sporty naked bike for thrill seekers. 200cc, lightweight and agile.'),
('Bajaj Pulsar 150', 450.00, 'available', 'Reliable everyday bike. Great mileage and comfortable for city and highway.'),
('Hero Splendor Plus', 250.00, 'available', 'Most popular budget bike in India. Extremely fuel efficient.'),
('Yamaha FZ-S V3', 550.00, 'available', 'Stylish street fighter. 149cc fuel-injected engine, great performance.'),
('Royal Enfield Himalayan', 1200.00, 'unavailable', 'Adventure tourer for mountains and off-road trails. 411cc engine.'),
('TVS Apache RTR 160', 500.00, 'available', 'Racing DNA with everyday usability. 159.7cc engine, sporty looks.');

-- ----------------------------------------
-- SAMPLE DATA: Bookings
-- ----------------------------------------
INSERT INTO bookings (user_id, bike_id, start_date, end_date, total_price, status) VALUES
(1, 1, '2024-12-01', '2024-12-03', 1600.00, 'completed'),
(2, 3, '2024-12-05', '2024-12-07', 1900.00, 'completed'),
(1, 4, '2024-12-10', '2024-12-12', 900.00, 'confirmed'),
(3, 2, '2024-12-15', '2024-12-16', 300.00, 'confirmed');
