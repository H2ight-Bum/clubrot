<?php
// One club: join or leave, threads, and admin tools.
require 'config.php';
require 'feed.php';
$user = require_login();
$id = (int)($_GET['id'] ?? 0);
$club = q('SELECT * FROM clubs WHERE id = ?', [$id])->fetch() ?: go('index.php');
$mine = status($id, $user['id']);
$owner = $club['owner_id'] == $user['id'];
$manager = $owner || $user['is_admin'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = input('action');
    $target = (int)input('target');
    if ($action === 'join' && !$mine) {
        q('INSERT INTO memberships VALUES (?, ?, ?)', [$id, $user['id'], $club['is_private'] ? 'pending' : 'member']);
    } elseif ($action === 'leave' && !$owner && $mine !== 'banned') {
        q('DELETE FROM memberships WHERE club_id = ? AND user_id = ?', [$id, $user['id']]);
    } elseif ($action === 'approve' && $manager) {
        q("UPDATE memberships SET status = 'member' WHERE club_id = ? AND user_id = ? AND status = 'pending'", [$id, $target]);
    } elseif ($action === 'kick' && $manager && $target != $club['owner_id']) {
        q("UPDATE memberships SET status = 'banned' WHERE club_id = ? AND user_id = ?", [$id, $target]);
    } elseif ($action === 'hide' && $user['is_admin']) {
        q('UPDATE clubs SET hidden = NOT hidden WHERE id = ?', [$id]);
    } elseif ($action === 'restore' && $manager) {
        q("UPDATE memberships SET status = 'member' WHERE club_id = ? AND user_id = ? AND status = 'banned'", [$id, $target]);
    } elseif ($action === 'update' && $manager && input('name') && input('description') && in_array(input('genre'), GENRES)) {
        q('UPDATE clubs SET name = ?, genre = ?, description = ?, is_private = ?, picture = COALESCE(?, picture) WHERE id = ?', [input('name'), input('genre'), input('description'), isset($_POST['private']) ? 1 : 0, save_image(), $id]);
    } elseif ($action === 'delete' && $manager) {
        q('DELETE FROM clubs WHERE id = ?', [$id]);
        go('index.php');
    } elseif ($action === 'thread' && ($mine === 'member' || $user['is_admin']) && input('title') && input('body')) {
        $image = save_image();
        q('INSERT INTO threads (club_id, user_id, title) VALUES (?, ?, ?)', [$id, $user['id'], input('title')]);
        $thread = $db->lastInsertId();
        q('INSERT INTO posts (thread_id, user_id, body, image) VALUES (?, ?, ?, ?)', [$thread, $user['id'], input('body'), $image]);
        $choices = array_slice(array_filter(array_map('trim', explode("\n", input('poll'))), 'strlen'), 0, 6);
        if (count($choices) >= 2) {
            foreach ($choices as $choice) q('INSERT INTO poll_options (thread_id, label) VALUES (?, ?)', [$thread, mb_substr($choice, 0, 80)]);
        }
        go("club.php?id=$id");
    }
    go("club.php?id=$id");
}
page_start($club['name']);
echo picture($club['picture'], $club['name'], 'cover') . '<h1>' . e($club['name']) . '</h1><p>' . e($club['description']) . '</p>';
if (!$mine) echo button('join', $club['is_private'] ? 'Ask to join' : 'Join club');
if ($mine === 'pending') echo '<p>Your request is waiting for approval.</p>';
if ($mine === 'banned') echo '<p>You were removed from this club.</p>';
if ($mine && $mine !== 'banned' && !$owner) echo button('leave', $mine === 'pending' ? 'Cancel request' : 'Leave club');

if ($mine === 'member' || $user['is_admin']) echo '<button type="button" onclick="document.getElementById(\'new\').showModal()">+ New thread</button>'
        . '<dialog id="new"><form method="dialog"><button class="ghost">Close</button></form><h2>Start a thread</h2><form method="post" enctype="multipart/form-data">'
        . csrf() . '<input type="hidden" name="action" value="thread">'
        . '<input name="title" maxlength="120" placeholder="Title" required><textarea name="body" placeholder="Your message" required></textarea>'
        . '<textarea name="poll" placeholder="Optional poll: one choice per line (2 to 6)"></textarea><input type="file" name="image" accept="image/*"><button>Post thread</button></form></dialog>';
if ($manager) {
    $rows = q("SELECT u.id, u.username, m.status FROM memberships m JOIN users u ON u.id = m.user_id
               WHERE m.club_id = ? AND m.status <> 'banned'", [$id])->fetchAll();
    $waiting = count(array_filter($rows, fn($m) => $m['status'] === 'pending')); ?>
  <button type="button" onclick="document.getElementById('settings').showModal()">Club settings<?= $waiting ? " ($waiting waiting)" : '' ?></button>
  <dialog id="settings">
    <form method="dialog"><button class="ghost">Close</button></form>
    <details open><summary>Edit club</summary>
      <form method="post" enctype="multipart/form-data">
        <?= csrf() ?><input type="hidden" name="action" value="update">
        <input name="name" maxlength="60" value="<?= e($club['name']) ?>" required>
        <select name="genre" aria-label="Genre"><?php options(array_combine(GENRES, GENRES), $club['genre']); ?></select>
        <textarea name="description" maxlength="500" required><?= e($club['description']) ?></textarea>
        <label>New picture <input type="file" name="image" accept="image/*"></label>
        <label><input type="checkbox" name="private" <?= $club['is_private'] ? 'checked' : '' ?>> Private</label>
        <button>Save</button>
      </form>
    </details>
    <details><summary>Members and requests</summary>
      <?php foreach ($rows as $m) {
          echo '<p>' . e($m['username']) . ' ';
          if ($m['status'] === 'pending') echo button('approve', 'Approve', $m['id']);
          if ($m['id'] != $club['owner_id']) echo button('kick', 'Remove', $m['id']);
          echo '</p>';
      } ?>
    </details>
    <details><summary>Removed members</summary>
      <?php $removed = q("SELECT u.id, u.username FROM memberships m JOIN users u ON u.id = m.user_id
          WHERE m.club_id = ? AND m.status = 'banned'", [$id])->fetchAll();
      foreach ($removed as $m) echo '<p>' . e($m['username']) . ' ' . button('restore', 'Bring back', $m['id']) . '</p>';
      if (!$removed) echo '<p>Nobody has been removed.</p>'; ?>
    </details>
    <?php if ($user['is_admin']) echo button('hide', $club['hidden'] ? 'Show on homepage' : 'Hide from homepage'); ?>
    <details><summary>Delete club</summary>
      <form method="post" onsubmit="return confirm('Delete this club and all its threads?')">
        <?= csrf() ?><button name="action" value="delete">Delete club</button>
      </form>
    </details>
  </dialog>
<?php }

if (can_view($club, $user)) {
    echo '<h2>Threads</h2>';
    foreach (q('SELECT id FROM threads WHERE club_id = ? ORDER BY id DESC', [$id])->fetchAll(PDO::FETCH_COLUMN) as $t) thread_card($t, $user);
} else {
    echo '<p>Only members can see the threads.</p>';
}
page_end();
