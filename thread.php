<?php
// Handles hearts, comments, votes, edits and deletes. Also shows one thread.
require 'config.php';
require 'feed.php';
$user = require_login();
$id = (int)($_GET['id'] ?? 0);
$thread = q('SELECT * FROM threads WHERE id = ?', [$id])->fetch() ?: go('index.php');
$club = q('SELECT * FROM clubs WHERE id = ?', [$thread['club_id']])->fetch();
if (!can_view($club, $user)) go("club.php?id={$club['id']}");
$member = can_view($club, $user); // anyone who can see a thread may react and comment
$manager = $user['is_admin'] || $club['owner_id'] == $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = input('action');
    $target = (int)input('target');
    if ($action === 'reply' && $member && (input('body') !== '' || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
        q('INSERT INTO posts (thread_id, user_id, body, image) VALUES (?, ?, ?, ?)', [$id, $user['id'], input('body'), save_image()]);
    } elseif ($action === 'edit' && $member && input('body')) {
        q('UPDATE posts SET body = ? WHERE id = ? AND thread_id = ? AND user_id = ?', [input('body'), $target, $id, $user['id']]);
    } elseif ($action === 'like' && $member && q('SELECT 1 FROM posts WHERE id = ? AND thread_id = ?', [$target, $id])->fetch()) {
        $removed = q('DELETE FROM likes WHERE post_id = ? AND user_id = ?', [$target, $user['id']])->rowCount();
        if (!$removed) q('INSERT INTO likes VALUES (?, ?)', [$target, $user['id']]);
    } elseif ($action === 'vote' && $member && q('SELECT 1 FROM poll_options WHERE id = ? AND thread_id = ?', [$target, $id])->fetch()) {
        q('REPLACE INTO votes VALUES (?, ?, ?)', [$id, $user['id'], $target]);
    } elseif ($action === 'delete') {
        q('DELETE FROM posts WHERE id = ? AND thread_id = ? AND (user_id = ? OR ?)', [$target, $id, $user['id'], (int)$manager]);
        q('DELETE FROM threads WHERE id = ? AND NOT EXISTS (SELECT 1 FROM posts WHERE thread_id = ?)', [$id, $id]);
    }
    // Only return to our own pages.
    $back = input('back');
    go(preg_match('/^(index|club|thread)\.php(\?id=\d+)?$/', $back) ? $back : "thread.php?id=$id");
}
page_start($thread['title']);
thread_card($id, $user, true);
page_end();
