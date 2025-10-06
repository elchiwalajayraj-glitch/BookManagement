<?php
// Simple Students CRUD (PHP + MySQLi prepared statements)
require_once __DIR__ . '/config.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
  echo "<p>Please configure database in config.php</p>";
  exit;
}

// Ensure table exists (idempotent)
$conn->query("CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(255) UNIQUE,
  branch VARCHAR(120),
  sem TINYINT UNSIGNED,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'create') {
  $name = trim($_POST['name'] ?? '');
  $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null;
  $branch = trim($_POST['branch'] ?? '');
  $sem = (int)($_POST['sem'] ?? 0);
  if ($name && $sem >= 0) {
    $stmt = $conn->prepare("INSERT INTO students (name, email, branch, sem) VALUES (?,?,?,?)");
    $stmt->bind_param('sssi', $name, $email, $branch, $sem);
    $stmt->execute();
    $stmt->close();
  }
}
if ($action === 'delete' && !empty($_GET['id'])) {
  $id = (int)$_GET['id'];
  $stmt = $conn->prepare("DELETE FROM students WHERE id=?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
}
if ($action === 'update' && !empty($_POST['id'])) {
  $id = (int)$_POST['id'];
  $name = trim($_POST['name'] ?? '');
  $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null;
  $branch = trim($_POST['branch'] ?? '');
  $sem = (int)($_POST['sem'] ?? 0);
  $stmt = $conn->prepare("UPDATE students SET name=?, email=?, branch=?, sem=? WHERE id=?");
  $stmt->bind_param('sssii', $name, $email, $branch, $sem, $id);
  $stmt->execute();
  $stmt->close();
}

// Fetch all
$res = $conn->query("SELECT id,name,email,branch,sem FROM students ORDER BY id DESC");
$rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
if ($res) $res->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="assets/portal.css">
  <title>Students CRUD</title>
  <style>
    table { width:100%; border-collapse: collapse; }
    th, td { padding:.6rem; border:1px solid #e5e7eb; }
  </style>
  </head>
<body>
<main class="container">
  <h1>Students CRUD</h1>
  <form method="POST" class="form-row two" style="margin-bottom:1rem">
    <input type="hidden" name="action" value="create" />
    <label>Name<input name="name" required></label>
    <label>Email<input type="email" name="email"></label>
    <label>Branch<input name="branch"></label>
    <label>Semester<input type="number" min="0" max="12" name="sem" value="1"></label>
    <button class="btn" type="submit">Add Student</button>
  </form>

  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Branch</th><th>Sem</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td>
            <form method="POST" class="form-row two" style="grid-template-columns:2fr 2fr 1fr 1fr auto; gap:.5rem">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <input name="name" value="<?= htmlspecialchars($row['name']) ?>">
              <input type="email" name="email" value="<?= htmlspecialchars($row['email']) ?>">
              <input name="branch" value="<?= htmlspecialchars($row['branch']) ?>">
              <input type="number" name="sem" min="0" max="12" value="<?= (int)$row['sem'] ?>">
              <div style="display:flex;gap:.5rem;align-items:center">
                <button class="btn" type="submit">Save</button>
                <a class="btn secondary" href="students_crud.php?action=delete&id=<?= (int)$row['id'] ?>" onclick="return confirm('Delete this student?')">Delete</a>
              </div>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <p><a class="btn" href="dashboard.php">Back to Dashboard</a></p>
</main>
</body>
</html>

