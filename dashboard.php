<?php
// Protected dashboard with role-based visibility + session timeout demo
session_start();

function redirect_login() {
  header('Location: login.html'); // redirect to the HTML login page
  exit;
}

if (!isset($_SESSION['user'])) redirect_login();

if (isset($_SESSION['user']['login_at']) && time() - $_SESSION['user']['login_at'] > 1800) {
  $_SESSION = []; session_destroy(); redirect_login();
}

$user = $_SESSION['user'];
$role = $user['role'] ?? 'student'; // default role
$isAdmin = ($role === 'admin');

// Try to fetch latest 5 events from DB else fallback to JSON file
$events = [];
@include_once __DIR__ . '/config.php';
if (isset($conn) && $conn instanceof mysqli) {
  $conn->query("CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200),
    event_date DATE,
    status ENUM('open','closed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  )");
  $res = $conn->query("SELECT title, event_date, status FROM events ORDER BY event_date DESC LIMIT 5");
  if ($res) {
    while ($row = $res->fetch_assoc()) { $events[] = $row; }
    $res->close();
  }
}
if (!$events) {
  $mock = __DIR__ . '/mock/events.json';
  $fallback = __DIR__ . '/data.json';
  if (file_exists($mock)) {
    $j = json_decode(file_get_contents($mock), true);
    if (is_array($j)) {
      foreach ($j as $e) { $events[] = ['title' => $e['title'] ?? 'Event', 'event_date' => $e['date'] ?? '', 'status' => 'open']; }
    }
  } elseif (file_exists($fallback)) {
    $j = json_decode(file_get_contents($fallback), true);
    if (isset($j['events']) && is_array($j['events'])) {
      foreach ($j['events'] as $e) { $events[] = ['title' => $e['title'] ?? 'Event', 'event_date' => $e['date'] ?? '', 'status' => 'open']; }
    }
  }
}

echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1'>
<link rel='stylesheet' href='assets/portal.css'><title>Dashboard</title></head><body>";

echo "<header class='site-header'><div class='container flex between center'>
<h1>Book Management Dashboard</h1>
<nav><ul class='nav'><li><a href='index.html'>Home</a></li><li><a href='php/logout.php'>Logout</a></li></ul></nav>
</div></header>";

echo "<main class='container'>";
echo "<section class='card'><h2>Welcome, ".htmlspecialchars($user['name'] ?: $user['email'])."</h2><p>Role: ".htmlspecialchars($role)."</p></section>";

echo "<section><h2>Latest Events</h2><ul>";
if ($events) {
  foreach ($events as $e) {
    $title = htmlspecialchars($e['title']);
    $date  = htmlspecialchars($e['event_date'] ?? '');
    $status= htmlspecialchars($e['status'] ?? 'open');
    echo "<li class='card' style='margin:.5rem 0'><strong>$title</strong> — $date <span class='form-help'>(status: $status)</span></li>";
  }
} else {
  echo "<li class='card'>No events available.</li>";
}
echo "</ul></section>";

if ($isAdmin) {
  echo "<section class='card'><h2>Admin Tools</h2>
  <p style='display:flex;gap:.5rem;flex-wrap:wrap'>
    <a class='btn' href='events_crud.php'>Manage Events (CRUD)</a>
    <a class='btn secondary' href='students_crud.php'>Manage Students (CRUD)</a>
    <a class='btn' href='admin_users.php'>Manage Users (Admin)</a>
  </p>
  </section>";
}

echo "</main><footer class='site-footer'><div class='container'><p>&copy; 2025 Portal</p></div></footer></body></html>";
