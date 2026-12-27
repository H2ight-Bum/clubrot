<?php
// Shared setup: database, session, security helpers and page layout.
session_start();
const GENRES = ['Games', 'Shows', 'Anime', 'Music', 'Books', 'Sports'];
$db = new PDO('mysql:host=localhost;dbname=fandom_den;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

// Every query goes through prepared statements (prevents SQL injection).
function q(string $sql, array $args = []): PDOStatement {
    global $db;
    $st = $db->prepare($sql);
    $st->execute($args);
    return $st;
}
function e($text): string { return htmlspecialchars((string)$text); }
function go(string $url): never { header("Location: $url"); exit; }
function input(string $key): string { return trim((string)($_POST[$key] ?? '')); }
function me(): ?array {
    return q('SELECT * FROM users WHERE id = ? AND is_banned = 0', [$_SESSION['uid'] ?? 0])->fetch() ?: null;
}
function require_login(): array { return me() ?? go('auth.php'); }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">'; }
function check_csrf(): void {
    if (!hash_equals($_SESSION['csrf'], input('csrf'))) exit('Form expired. Go back and try again.');
}
// A one-button form for actions such as join, kick or delete.
function button(string $action, string $label, int $target = 0): string {
    return '<form method="post" class="inline">' . csrf()
        . "<input type='hidden' name='action' value='$action'><input type='hidden' name='target' value='$target'>"
        . "<button>$label</button></form>";
}
// Membership status of a user in a club: member, pending, banned or ''.
function status(int $club, int $user): string {
    return (string)q('SELECT status FROM memberships WHERE club_id = ? AND user_id = ?', [$club, $user])->fetchColumn();
}
function can_view(array $club, array $user): bool {
    $s = status($club['id'], $user['id']);
    return $user['is_admin'] || $s === 'member' || (!$club['is_private'] && $s !== 'banned');
}
// Validates and stores an uploaded screenshot, returns its file name or null.
function save_image(): ?string {
    $f = $_FILES['image'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $ok = $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 2_000_000;
    $type = $ok ? (getimagesize($f['tmp_name'])['mime'] ?? '') : '';
    if (!isset($types[$type])) exit('Use a JPG, PNG, GIF or WEBP image under 2 MB. Go back and try again.');
    $name = bin2hex(random_bytes(12)) . '.' . $types[$type];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . "/uploads/$name")) exit('Could not save the image.');
    return $name;
}
function picture(?string $file, string $name, string $class): string {
    if ($file) return "<img class='$class' src='uploads/" . e($file) . "' alt=''>";
    return "<span class='$class'>" . e(strtoupper(substr($name, 0, 1))) . '</span>';
}
const CLUBS_SQL = "SELECT c.*,
    (SELECT COUNT(*) FROM memberships m WHERE m.club_id = c.id AND m.status = 'member') AS members,
    (SELECT COUNT(*) FROM threads t WHERE t.club_id = c.id) AS threads FROM clubs c";
function club_link(array $c): string {
    return "<a class='item' href='club.php?id={$c['id']}'>" . picture($c['picture'], $c['name'], 'pic')
        . '<span><b>' . e($c['name']) . '</b><small>' . e($c['genre']) . ", {$c['members']} members, {$c['threads']} threads"
        . ($c['is_private'] ? ', private' : '') . '</small></span></a>';
}
function options(array $choices, string $selected): void {
    foreach ($choices as $value => $label)
        echo "<option value='$value'" . ((string)$value === $selected ? ' selected' : '') . ">$label</option>";
}
// Brain rot level: based on how many posts someone wrote in this club.
function badge(int $posts): string {
    $level = $posts >= 20 ? 'Fully rotted' : ($posts >= 5 ? 'Rotting' : 'Fresh brain');
    return "<span class='badge'>$level</span>";
}
function page_start(string $title): void {
    $user = me();
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . '</title><link rel="stylesheet" href="style.css?v=' . filemtime(__DIR__ . '/style.css') . '"><script src="theme.js?v=' . filemtime(__DIR__ . '/theme.js') . '" defer></script><script src="app.js?v=' . filemtime(__DIR__ . '/app.js') . '" defer></script></head><body>';
    if (!$user) return; ?>
    <header>
      <a href="index.php" class="logo"><img src="logo.svg" alt="">Clubrot</a>
      <form action="clubs.php" class="search">
        <input name="search" placeholder="Search clubs" value="<?= e($_GET['search'] ?? '') ?>">
        <select name="genre" aria-label="Genre"><?php options(['' => 'All genres'] + array_combine(GENRES, GENRES), $_GET['genre'] ?? ''); ?></select>
        <select name="min" aria-label="Members"><?php options([0 => 'Any size', 5 => '5+ members', 20 => '20+ members', 50 => '50+ members'], $_GET['min'] ?? '0'); ?></select>
        <select name="sort" aria-label="Sort by"><?php options(['members' => 'Most members', 'threads' => 'Most threads', 'newest' => 'Newest'], $_GET['sort'] ?? 'members'); ?></select>
        <button>Search</button>
      </form>
      <div class="me">
        <a href="profile.php"><?= e($user['username']) ?> <?= picture($user['avatar'], $user['username'], 'avatar') ?></a>
        <button type="button" class="theme ghost">Light / Dark</button>
        <form method="post" action="auth.php"><?= csrf() ?><button name="action" value="logout">Log out</button></form>
      </div>
    </header><main>
<?php }
function page_end(): void { echo '</main></body></html>'; }
