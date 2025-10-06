<?php
require_once __DIR__ . '/config.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
  die("DB not configured.");
}
$conn->query("CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  email VARCHAR(255) UNIQUE,
  phone VARCHAR(15),
  course VARCHAR(100),
  role ENUM('student','admin') DEFAULT 'student',
  dob DATE,
  password_hash VARCHAR(255),
  status ENUM('active','inactive') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$conn->query("CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200),
  event_date DATE,
  status ENUM('open','closed') DEFAULT 'open',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$conn->query("CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(255) UNIQUE,
  branch VARCHAR(120),
  sem TINYINT UNSIGNED,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "Tables ensured.";

// Try to add status column if missing (idempotent for labs)
@$conn->query("ALTER TABLE users ADD COLUMN status ENUM('active','inactive') DEFAULT 'active'");

// Seed a default admin if none exists (lab/demo convenience)
$check = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='admin'");
$numAdmins = ($check && ($row = $check->fetch_assoc())) ? (int)$row['c'] : 0;
if ($check) { $check->close(); }
if ($numAdmins === 0) {
  $email = 'admin@example.com';
  $name = 'Default Admin';
  $hash = password_hash('Admin@123', PASSWORD_DEFAULT);
  $stmt = $conn->prepare("INSERT IGNORE INTO users (name,email,password_hash,role,status) VALUES (?,?,?,?, 'active')");
  $role = 'admin';
  $stmt->bind_param('ssss', $name, $email, $hash, $role);
  $stmt->execute();
  $stmt->close();
  echo " Admin user seeded: admin@example.com / Admin@123";
}
