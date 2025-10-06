<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = htmlspecialchars(trim($_POST['title']));
    $url = filter_var(trim($_POST['url']), FILTER_SANITIZE_URL);

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        die("Invalid URL format.");
    }

    $data = $title . " | " . $url . "\n";
    file_put_contents("bookmarks.txt", $data, FILE_APPEND);

    echo "<h2>Bookmark Saved</h2>";
    echo "<p><a href='index.html'>Add Another</a></p>";
    echo "<p><a href='view.php'>View All</a></p>";
} else {
    echo "Invalid Request";
}
?>
