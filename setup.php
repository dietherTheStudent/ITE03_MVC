<?php
/**
 * TIPid — Database Initialization
 * Run this once to create the database and tables
 * Access via: http://localhost/TIPid/setup.php
 */

// Database credentials
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'tipid';

// Create connection to MySQL server (without selecting database yet)
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS);

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

echo "✓ Connected to MySQL server<br>";

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS `$DB_NAME`";
if ($conn->query($sql) === TRUE) {
    echo "✓ Database '$DB_NAME' created or already exists<br>";
} else {
    die("✗ Error creating database: " . $conn->error);
}

// Select the database
$conn->select_db($DB_NAME);

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    monthly_income DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "✓ Table 'users' created or already exists<br>";
} else {
    die("✗ Error creating users table: " . $conn->error);
}

// Create categories table
$sql = "CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(80) NOT NULL,
    icon VARCHAR(4) NOT NULL DEFAULT '📦',
    budget_limit DECIMAL(10,2) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "✓ Table 'categories' created or already exists<br>";
} else {
    die("✗ Error creating categories table: " . $conn->error);
}

// Create expenses table
$sql = "CREATE TABLE IF NOT EXISTS expenses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    note VARCHAR(200) DEFAULT NULL,
    date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "✓ Table 'expenses' created or already exists<br>";
} else {
    die("✗ Error creating expenses table: " . $conn->error);
}

$conn->close();

echo "<hr>";
echo "<h3>✅ Database setup complete!</h3>";
echo "<p>You can now log in at: <a href='index.php'>http://localhost/TIPid/</a></p>";
echo "<p style='color:red;'><b>IMPORTANT:</b> Delete or restrict access to this file (setup.php) after setup for security!</p>";
?>
