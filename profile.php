<?php
require 'config.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (input('action') === 'ban' && $user['is_admin']) {
        // Flips between banned and allowed. Admins cannot be banned.
        q('UPDATE users SET is_banned = NOT is_banned WHERE id = ? AND is_admin = 0', [(int)input('target')]);
        go('profile.php?id=' . (int)input('target'));
    } elseif (input('action') === '') {
        q('UPDATE users SET bio = ?, avatar = COALESCE(?, avatar) WHERE id = ?', [mb_substr(input('bio'), 0, 200), save_image(), $user['id']]);
    }
    go('profile.php');
}
// Whose profile is this? No id means your own.
$person = isset($_GET['id']) ? q('SELECT * FROM users WHERE id = ?', [(int)$_GET['id']])->fetch() : $user;
if (!$person) go('index.php');
$own = $person['id'] == $user['id'];
// Others only see what is in public clubs (and not clubs that removed the viewer).
$visible = $own ? '' : " AND c.is_private = 0 AND NOT EXISTS (SELECT 1 FROM memberships b
    WHERE b.club_id = c.id AND b.status = 'banned' AND b.user_id = " . (int)$user['id'] . ')';
function total(string $table, int $id): int {
    $where = $table === 'memberships' ? "user_id = ? AND status = 'member'" : 'user_id = ?';
    return (int)q("SELECT COUNT(*) FROM $table WHERE $where", [$id])->fetchColumn();
}
$clubs = q(CLUBS_SQL . " JOIN memberships mm ON mm.club_id = c.id WHERE mm.user_id = ? AND mm.status = 'member'" . $visible, [$person['id']]);
$posts = q('SELECT p.body, p.image, p.created_at, t.id AS thread_id, t.title, c.name FROM posts p
    JOIN threads t ON t.id = p.thread_id JOIN clubs c ON c.id = t.club_id
    WHERE p.user_id = ?' . $visible . ' ORDER BY p.id DESC LIMIT 50', [$person['id']])->fetchAll();
page_start($person['username']); ?>
<section class="card profile">
  <div class="banner"></div>
  <?= picture($person['avatar'], $person['username'], 'cover') ?>
  <h1><?= e($person['username']) ?></h1>
  <?php if ($own) echo '<small>' . e($person['email']) . '</small>'; ?>
  <p><?= e($person['bio'] ?: 'No bio yet.') ?></p>
  <?php if ($own) { ?>
  <div class="stats">
    <?php foreach (['memberships' => 'Clubs', 'threads' => 'Threads', 'posts' => 'Posts'] as $table => $label)
        echo '<span><b>' . total($table, $person['id']) . "</b>$label</span>"; ?>
  </div>
  <button type="button" onclick="document.getElementById('edit').showModal()">Edit profile</button>
  <?php } ?>
</section>
<?php if (!$own && $user['is_admin'] && !$person['is_admin']) echo button('ban', $person['is_banned'] ? 'Unban user' : 'Ban user', $person['id']); ?>
<?php if ($own) { ?>
<dialog id="edit">
  <form method="dialog"><button class="ghost">Close</button></form>
  <form method="post" enctype="multipart/form-data">
    <?= csrf() ?>
    <textarea name="bio" maxlength="200" placeholder="Tell clubs about yourself"><?= e($user['bio']) ?></textarea>
    <label>Profile picture <input type="file" name="image" accept="image/*"></label>
    <button>Save</button>
  </form>
</dialog>
<?php } ?>
<h2><?= $own ? 'Your clubs' : 'Public clubs' ?></h2>
<?php foreach ($clubs as $c) echo club_link($c);
echo '<h2>' . ($own ? 'Your posts' : 'Public posts') . '</h2>';
foreach ($posts as $p) {
    echo "<a class='card' href='thread.php?id={$p['thread_id']}'><small>" . e($p['name']) . ', ' . e($p['created_at'])
        . '</small><h3>' . e($p['title']) . '</h3><p>' . nl2br(e($p['body'])) . '</p>';
    if ($p['image']) echo "<img class='photo' src='uploads/" . e($p['image']) . "' alt='Shared picture'>";
    echo '</a>';
}
if (!$posts) echo '<p>No posts yet.</p>';
page_end();
