<?php
// Admin-only Users Management (list/update role/status, delete)
session_start();
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? 'student') !== 'admin') {
  http_response_code(403);
  echo "<!doctype html><meta charset='utf-8'><body><p>Access denied. <a href='index.html'>Home</a></p></body>";
  exit;
}

require_once __DIR__ . '/config.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
  echo "<p>Please configure database in config.php</p>";
  exit;
}

// Ensure users table exists
$conn->query("CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  email VARCHAR(255) UNIQUE,
  role ENUM('student','admin') DEFAULT 'student',
  password_hash VARCHAR(255),
  status ENUM('active','inactive') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'update' && !empty($_POST['id'])) {
  $id = (int)$_POST['id'];
  $role = in_array($_POST['role'] ?? 'student', ['student','admin'], true) ? $_POST['role'] : 'student';
  $status = in_array($_POST['status'] ?? 'active', ['active','inactive'], true) ? $_POST['status'] : 'active';
  $stmt = $conn->prepare("UPDATE users SET role=?, status=? WHERE id=?");
  $stmt->bind_param('ssi', $role, $status, $id);
  $stmt->execute();
  $stmt->close();
}
if ($action === 'delete' && !empty($_GET['id'])) {
  $id = (int)$_GET['id'];
  $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
}

$res = $conn->query("SELECT id, name, email, role, status, created_at FROM users ORDER BY id DESC");
$rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
if ($res) $res->close();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="stylesheet" href="assets/portal.css" />
  <title>Admin • Users</title>
  <style>
    table { width:100%; border-collapse: collapse; }
    th, td { padding:.6rem; border:1px solid #e5e7eb; text-align:left }
  </style>
</head>
<body>
<main class="container">
  <h1>Users (Admin)</h1>
  <table>
    <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $u): ?>
        <tr>
          <td><?= (int)$u['id'] ?></td>
          <td><?= htmlspecialchars($u['name'] ?? '') ?></td>
          <td><?= htmlspecialchars($u['email'] ?? '') ?></td>
          <td>
            <form method="POST" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
              <input type="hidden" name="action" value="update" />
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>" />
              <select name="role">
                <option value="student" <?= ($u['role']==='student'?'selected':'') ?>>student</option>
                <option value="admin" <?= ($u['role']==='admin'?'selected':'') ?>>admin</option>
              </select>
              <select name="status">
                <option value="active" <?= ($u['status']==='active'?'selected':'') ?>>active</option>
                <option value="inactive" <?= ($u['status']==='inactive'?'selected':'') ?>>inactive</option>
              </select>
              <button class="btn" type="submit">Save</button>
              <a class="btn secondary" href="admin_users.php?action=delete&id=<?= (int)$u['id'] ?>" onclick="return confirm('Delete this user?')">Delete</a>
            </form>
          </td>
          <td><?= htmlspecialchars($u['status']) ?></td>
          <td><?= htmlspecialchars($u['created_at']) ?></td>
          <td></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p style="margin-top:1rem"><a class="btn" href="dashboard.php">Back to Dashboard</a></p>
</main>
</body>
</html>

