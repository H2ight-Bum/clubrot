<?php
// Search results and the full top clubs list.
require 'config.php';
require_login();
$search = trim((string)($_GET['search'] ?? ''));
$genre = (string)($_GET['genre'] ?? '');
$sorts = ['members' => 'members DESC', 'threads' => 'threads DESC', 'newest' => 'id DESC'];
$order = $sorts[$_GET['sort'] ?? ''] ?? 'members DESC';
$rows = q('SELECT * FROM (' . CLUBS_SQL . ") x WHERE name LIKE ? AND (? = '' OR genre = ?) AND members >= ? ORDER BY $order LIMIT 50",
    ["%$search%", $genre, $genre, (int)($_GET['min'] ?? 0)])->fetchAll();
page_start('Clubs');
echo '<h1>Clubs</h1>';
foreach ($rows as $c) echo club_link($c);
if (!$rows) echo '<p>No club matches. <a href="create.php">Make your own</a>.</p>';
page_end();