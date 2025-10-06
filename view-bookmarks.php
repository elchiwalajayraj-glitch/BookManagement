<?php
// Simple bookmark viewer with pagination and search (Prac 5, 9)
$dir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
$jsonPath = $dir . DIRECTORY_SEPARATOR . 'bookmarks.json';
$txtPath  = __DIR__ . DIRECTORY_SEPARATOR . 'bookmarks.txt';

$items = [];
if (file_exists($jsonPath)) {
  $arr = json_decode(file_get_contents($jsonPath), true);
  if (is_array($arr)) { $items = $arr; }
}
if (!$items && file_exists($txtPath)) {
  $lines = file($txtPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  foreach ($lines as $line) {
    // Format: Title | URL
    $parts = explode('|', $line);
    $title = trim($parts[0] ?? '');
    $url   = trim($parts[1] ?? '');
    if ($title && $url) $items[] = ['title'=>$title, 'url'=>$url, 'tags'=>[]];
  }
}

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if ($q !== '') {
  $items = array_values(array_filter($items, function($it) use ($q) {
    $hay = strtolower(($it['title'] ?? '').' '.($it['url'] ?? '').' '.implode(',', $it['tags'] ?? []));
    return strpos($hay, strtolower($q)) !== false;
  }));
}

$page = max(1, (int)($_GET['page'] ?? 1));
$per  = 10;
$total= max(0, count($items));
$pages= max(1, (int)ceil($total/$per));
$start= ($page-1)*$per;
$view = array_slice($items, $start, $per);
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>View Bookmarks</title>
  <link rel="stylesheet" href="assets/portal.css" />
</head>
<body>
<header>
  <div class="container nav">
    <strong>Bookmarks</strong>
    <nav class="nav-links">
      <a href="bookmark-home.html">Home</a>
      <a href="add-bookmark.html">Add</a>
    </nav>
    <button id="theme-toggle" class="btn outline">Theme</button>
  </div>
</header>

<main class="container">
  <h1>All Bookmarks</h1>

  <form method="get" class="form-row" style="margin:.5rem 0 1rem">
    <input class="input" type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search title, url, tags" />
    <button class="btn" type="submit">Search</button>
  </form>

  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Title</th><th>URL</th><th>Tags</th></tr></thead>
      <tbody>
        <?php if ($view): foreach ($view as $it): ?>
          <tr>
            <td><?= htmlspecialchars($it['title'] ?? '') ?></td>
            <td><a href="<?= htmlspecialchars($it['url'] ?? '#') ?>" target="_blank" rel="noopener"><?= htmlspecialchars($it['url'] ?? '') ?></a></td>
            <td><?= htmlspecialchars(is_array($it['tags'] ?? null) ? implode(', ', $it['tags']) : ($it['tags'] ?? '')) ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="3">No bookmarks found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div style="margin-top:.75rem">
    Page <?= $page ?> of <?= $pages ?> 
    <?php if ($page > 1): ?>
      <a class="btn outline" href="?q=<?= urlencode($q) ?>&page=<?= $page-1 ?>">Prev</a>
    <?php endif; ?>
    <?php if ($page < $pages): ?>
      <a class="btn outline" href="?q=<?= urlencode($q) ?>&page=<?= $page+1 ?>">Next</a>
    <?php endif; ?>
  </div>
</main>

<footer class="container footer">© 2025 CHARUSAT</footer>
<script src="assets/portal.js" defer></script>
</body>
</html>
