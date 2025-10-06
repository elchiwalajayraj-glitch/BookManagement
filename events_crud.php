<?php
// Minimal Events CRUD using MySQL (prepared statements)
require_once __DIR__ . '/config.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
  echo "<p>Please configure database in config.php</p>";
  exit;
}

$conn->query("CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  event_date DATE NOT NULL,
  status ENUM('open','closed') DEFAULT 'open',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'create' && !empty($_POST['title']) && !empty($_POST['event_date'])) {
  $stmt = $conn->prepare("INSERT INTO events (title, event_date, status) VALUES (?,?,?)");
  $status = in_array($_POST['status'] ?? 'open', ['open','closed']) ? $_POST['status'] : 'open';
  $stmt->bind_param('sss', $_POST['title'], $_POST['event_date'], $status);
  $stmt->execute();
  $stmt->close();
}
if ($action === 'delete' && !empty($_GET['id'])) {
  $id = (int)$_GET['id'];
  $stmt = $conn->prepare("DELETE FROM events WHERE id=?");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();
}
if ($action === 'update' && !empty($_POST['id'])) {
  $id = (int)$_POST['id'];
  $title = $_POST['title'] ?? '';
  $date = $_POST['event_date'] ?? '';
  $status = in_array($_POST['status'] ?? 'open', ['open','closed']) ? $_POST['status'] : 'open';
  $stmt = $conn->prepare("UPDATE events SET title=?, event_date=?, status=? WHERE id=?");
  $stmt->bind_param('sssi', $title, $date, $status, $id);
  $stmt->execute();
  $stmt->close();
}

// Fetch all
$res = $conn->query("SELECT id,title,event_date,status FROM events ORDER BY event_date DESC");
$rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
if ($res) $res->close();

// Render
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/portal.css">
<title>Events CRUD</title>
</head>
<body>
<main class="container">
  <h1>Events CRUD</h1>
  <form method="POST" class="form-row two" style="margin-bottom:1rem">
    <input type="hidden" name="action" value="create" />
    <label>Title<input name="title" required></label>
    <label>Date<input type="date" name="event_date" required></label>
    <label>Status
      <select name="status"><option value="open">open</option><option value="closed">closed</option></select>
    </label>
    <button class="btn" type="submit">Add Event</button>
  </form>

  <ul class="list">
    <?php foreach ($rows as $row): ?>
      <li class="card" style="margin:.5rem 0">
        <form method="POST" class="form-row two">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
          <label>Title<input name="title" value="<?= htmlspecialchars($row['title']) ?>"></label>
          <label>Date<input type="date" name="event_date" value="<?= htmlspecialchars($row['event_date']) ?>"></label>
          <label>Status
            <select name="status">
              <option value="open"  <?= $row['status']==='open'?'selected':'' ?>>open</option>
              <option value="closed"<?= $row['status']==='closed'?'selected':'' ?>>closed</option>
            </select>
          </label>
          <div style="display:flex;gap:.5rem;align-items:end">
            <button class="btn" type="submit">Save</button>
            <a class="btn secondary" href="events_crud.php?action=delete&id=<?= (int)$row['id'] ?>" onclick="return confirm('Delete this event?')">Delete</a>
          </div>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>

  <p><a class="btn" href="dashboard.php">Back to Dashboard</a></p>
</main>
</body>
</html>
