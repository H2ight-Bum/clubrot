<?php
// A thread shown as a social post: poll, hearts and comments, all in place.
const HEART = '<svg viewBox="0 0 24 24"><path d="M12 21C5 15 2 12 2 8a5 5 0 0 1 10-2 5 5 0 0 1 10 2c0 4-3 7-10 13z"/></svg>';
const BUBBLE = '<svg viewBox="0 0 24 24"><path d="M3 4h18v13H9l-5 4v-4H3z"/></svg>';

// Hidden fields that send the user back to the page they were on.
function fields(string $action, int $target = 0): string {
    $back = basename($_SERVER['PHP_SELF']) . (isset($_GET['id']) ? '?id=' . (int)$_GET['id'] : '');
    return csrf() . "<input type='hidden' name='action' value='$action'><input type='hidden' name='target' value='$target'>"
        . "<input type='hidden' name='back' value='$back'>";
}
function act(int $thread, string $action, string $label, int $target, string $class = ''): string {
    return "<form method='post' action='thread.php?id=$thread' class='inline' data-stay>" . fields($action, $target)
        . "<button class='$class'>$label</button></form>";
}
function thread_card(int $id, array $user, bool $open = false): void {
    $thread = q('SELECT * FROM threads WHERE id = ?', [$id])->fetch();
    $club = $thread ? q('SELECT * FROM clubs WHERE id = ?', [$thread['club_id']])->fetch() : null;
    if (!$club || !can_view($club, $user)) return;
    $member = can_view($club, $user); // anyone who can see a thread may react and comment
    $manager = $user['is_admin'] || $club['owner_id'] == $user['id'];
    $posts = q('SELECT p.*, u.username, u.avatar,
        (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS likes,
        (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id AND l.user_id = ?) AS liked,
        (SELECT COUNT(*) FROM posts x JOIN threads t ON t.id = x.thread_id WHERE x.user_id = p.user_id AND t.club_id = ?) AS written
        FROM posts p JOIN users u ON u.id = p.user_id WHERE p.thread_id = ? ORDER BY p.id',
        [$user['id'], $club['id'], $id])->fetchAll();
    if (!$posts) return;

    $show = function (array $p) use ($id, $user, $member, $manager) {
        echo '<div class="post">' . "<a href='profile.php?id={$p['user_id']}'>" . picture($p['avatar'], $p['username'], 'avatar') . "</a><div><a href='profile.php?id={$p['user_id']}'><b>" . e($p['username']) . '</b></a> '
            . badge($p['written']) . '<p>' . nl2br(e($p['body'])) . '</p>';
        if ($p['image']) echo "<img class='photo' src='uploads/" . e($p['image']) . "' alt='Shared picture'>";
        $heart = HEART . " {$p['likes']}";
        echo $member ? act($id, 'like', $heart, $p['id'], 'icon' . ($p['liked'] ? ' on' : '')) : "<span class='icon'>$heart</span>";
        if ($member && $p['user_id'] == $user['id'])
            echo "<details id='edit{$p['id']}'><summary>Edit</summary><form method='post' action='thread.php?id=$id' data-stay>"
                . fields('edit', $p['id']) . "<textarea name='body' required>" . e($p['body']) . '</textarea><button>Save</button></form></details>';
        if ($manager || $p['user_id'] == $user['id']) echo act($id, 'delete', 'Delete', $p['id'], 'icon');
        echo '</div></div>';
    };

    echo "<article class='card' id='thread$id'><small><a href='club.php?id={$club['id']}'>" . e($club['name'])
        . '</a></small><h3>' . e($thread['title']) . '</h3>';
    $show($posts[0]);
    $options = q('SELECT o.id, o.label, (SELECT COUNT(*) FROM votes v WHERE v.option_id = o.id) AS votes
        FROM poll_options o WHERE thread_id = ? ORDER BY o.id', [$id])->fetchAll();
    $total = max(1, array_sum(array_column($options, 'votes')));
    foreach ($options as $o)
        echo '<div class="choice"><span>' . e($o['label']) . " ({$o['votes']})</span><meter max='$total' value='{$o['votes']}'></meter>"
            . ($member ? act($id, 'vote', 'Vote', $o['id']) : '') . '</div>';
    echo "<details id='comments$id'" . ($open ? ' open' : '') . "><summary class='icon'>" . BUBBLE . ' ' . (count($posts) - 1) . '</summary>';
    foreach (array_slice($posts, 1) as $p) $show($p);
    if ($member) echo "<form method='post' action='thread.php?id=$id' enctype='multipart/form-data' data-stay>" . fields('reply')
        . '<textarea name="body" placeholder="Post your reply, or just add a picture"></textarea><input type="file" name="image" accept="image/*"><button>Reply</button></form>';
    echo '</details></article>';
}
