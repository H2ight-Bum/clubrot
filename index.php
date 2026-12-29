<?php
require 'config.php';
require 'feed.php';
$user = require_login();
$top = q(CLUBS_SQL . ' WHERE c.hidden = 0 ORDER BY members DESC LIMIT 3');
$random = q(CLUBS_SQL . ' WHERE c.hidden = 0 ORDER BY RAND() LIMIT 4');
$mine = q(CLUBS_SQL . " JOIN memberships mm ON mm.club_id = c.id WHERE mm.user_id = ? AND mm.status = 'member' LIMIT 8", [$user['id']]);
// Most hearted threads of the week (thread_card hides what you may not see).
$popular = q('SELECT p.thread_id FROM posts p JOIN likes l ON l.post_id = p.id JOIN threads t ON t.id = p.thread_id
    JOIN clubs c ON c.id = t.club_id WHERE c.hidden = 0 AND c.is_private = 0 AND p.created_at >= NOW() - INTERVAL 7 DAY
    GROUP BY p.thread_id ORDER BY COUNT(*) DESC LIMIT 3')->fetchAll(PDO::FETCH_COLUMN);
$feed = q("SELECT p.thread_id FROM posts p JOIN threads t ON t.id = p.thread_id
    JOIN memberships m ON m.club_id = t.club_id AND m.user_id = ? AND m.status = 'member'
    JOIN clubs c ON c.id = t.club_id AND c.hidden = 0
    GROUP BY p.thread_id ORDER BY MAX(p.id) DESC LIMIT 15", [$user['id']])->fetchAll(PDO::FETCH_COLUMN);
$feed = array_diff($feed, $popular);
page_start('Home'); ?>
<section class="hero">
  <h1>Hey <?= e($user['username']) ?>, what are we obsessing over today?</h1>
  <?php foreach (GENRES as $g) echo "<a class='chip' href='clubs.php?genre=$g'>$g</a>"; ?>
</section>
<div class="home">
  <aside>
    <section class="card"><h2>Top clubs</h2>
      <?php foreach ($top as $c) echo club_link($c); ?>
      <a href="clubs.php?sort=members">See more...</a></section>
    <section class="card"><h2>Discover</h2>
      <?php foreach ($random as $c) echo club_link($c); ?></section>
  </aside>
  <section>
    <?php if ($popular) echo '<h2>Popular this week</h2>';
    foreach ($popular as $id) thread_card($id, $user); ?>
    <h2>New in your clubs</h2>
    <?php foreach ($feed as $id) thread_card($id, $user);
    if (!$feed && !$popular) echo '<p class="card">Nothing here yet. Join a club to fill your feed.</p>'; ?>
  </section>
  <aside>
    <section class="card cta"><h2>Didn’t find your club?</h2><a class="button" href="create.php">Make your own</a></section>
    <section class="card"><h2>Your clubs</h2>
      <?php foreach ($mine as $c) echo club_link($c); ?></section>
  </aside>
</div>
<?php page_end();