<?php
// Sessions + cookies (remember me) + password_verify
session_start();

function show_form($error = '') {
  echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1'>
  <link rel='stylesheet' href='assets/portal.css'><title>Login</title></head><body><main class='container'><h2>Login</h2>";
  if ($error) echo "<div class='alert'>$error</div>";
  $remember_email = htmlspecialchars($_COOKIE['remember_email'] ?? '');
  echo "<form method='POST' action='login.php' class='form-row'>
    <label>Email<input type='email' name='email' required value='{$remember_email}'></label>
    <label>Password<input type='password' name='password' required></label>
    <label style='display:flex;align-items:center;gap:.5rem'><input type='checkbox' name='remember' value='1'> Remember me</label>
    <button class='btn' type='submit'>Login</button>
  </form>
  <p><a class='btn secondary' href='portal-home.html'>Home</a></p>
  </main></body></html>";
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  show_form();
}

$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$pass  = $_POST['password'] ?? '';
if (!$email || !$pass) show_form('Invalid credentials.');

$dir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
$jsonPath = $dir . DIRECTORY_SEPARATOR . 'users.json';
$users = [];
if (file_exists($jsonPath)) {
  $users = json_decode(file_get_contents($jsonPath), true) ?: [];
}
$found = null;
foreach ($users as $u) {
  if (isset($u['email']) && strtolower($u['email']) === strtolower($email)) { $found = $u; break; }
}
if (!$found || !password_verify($pass, $found['password_hash'] ?? '')) {
  show_form('Email or password is incorrect.');
}

// Valid login
$_SESSION['user'] = [
  'name' => $found['name'] ?? '',
  'email' => $found['email'],
  'role' => $found['role'] ?? 'student',
  'login_time' => time()
];

// Remember me
if (!empty($_POST['remember'])) {
  setcookie('remember_email', $found['email'], time() + (86400*30), "/"); // 30 days
}

header('Location: dashboard.php');
exit;
