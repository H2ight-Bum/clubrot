<?php
require 'config.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (input('name') && input('description') && in_array(input('genre'), GENRES)) {
        q('INSERT INTO clubs (owner_id, name, genre, description, is_private, picture) VALUES (?, ?, ?, ?, ?, ?)',
          [$user['id'], input('name'), input('genre'), input('description'), isset($_POST['private']) ? 1 : 0, save_image()]);
        $id = $db->lastInsertId();
        q("INSERT INTO memberships VALUES (?, ?, 'member')", [$id, $user['id']]);
        go("club.php?id=$id");
    }
    go('create.php');
}
page_start('Create a club'); ?>
<h1>Create your club</h1>
<form method="post" enctype="multipart/form-data" class="card">
  <?= csrf() ?>
  <input name="name" maxlength="60" placeholder="Club name" required>
  <select name="genre"><?php options(array_combine(GENRES, GENRES), ''); ?></select>
  <textarea name="description" maxlength="500" placeholder="What is this club about?" required></textarea>
  <label>Club picture <input type="file" name="image" accept="image/*"></label>
  <label><input type="checkbox" name="private"> Private (you approve who joins)</label>
  <button>Create club</button>
</form>
<?php page_end();
