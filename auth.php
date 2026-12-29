<?php
require 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = input('action');
    $email = input('email');
    $name = input('username');
    $pass = input('password');
    if ($action === 'logout') { session_destroy(); go('auth.php'); }
    $user = q('SELECT * FROM users WHERE username = ?', [$name])->fetch();
    if ($action === 'register') {
        if ($user) $error = 'That username is taken.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || q('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) $error = 'Enter a valid email that is not already used.';
        elseif ($pass !== input('confirm')) $error = 'The passwords do not match.';
        elseif (strlen($name) < 3 || strlen($name) > 30 || strlen($pass) < 8) $error = 'Username: 3 to 30 characters. Password: at least 8.';
        else {
            q('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $user = ['id' => $db->lastInsertId()];
        }
    } elseif (!$user || !password_verify($pass, $user['password_hash'])) {
        $error = 'Wrong username or password.';
    } elseif ($user['is_banned']) {
        $error = 'This account has been banned.';
    }
    if (!$error) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $user['id'];
        go('index.php');
    }
}
$signup = input('action') === 'register';
page_start('Clubrot'); ?>
<div class="split">
  <section class="brand">
    <img src="logo.svg" alt="Clubrot logo">
    <div>
      <h1 class="funky">Clubrot</h1>
      <p class="funky">Definitely not a cult</p>
    </div>
  </section>
  <section class="login">
    <button type="button" class="theme ghost">Light / Dark</button>
    <form method="post">
      <h2 id="heading" class="funky">Log in</h2>
      <p class="error"><?= e($error) ?></p>
      <?= csrf() ?>
      <input name="username" placeholder="Username" value="<?= e(input('username')) ?>" required>
      <input name="password" type="password" placeholder="Password" required>
      <fieldset id="extra" disabled hidden>
        <input name="confirm" type="password" placeholder="Confirm password" required>
        <input name="email" type="email" placeholder="Email" value="<?= e(input('email')) ?>" required>
      </fieldset>
      <button name="action" value="login" id="send" class="funky">Log in</button>
      <button type="button" class="ghost funky" id="switch">Create account</button>
    </form>
  </section>
</div>
<script>
let signup = <?= $signup ? 'true' : 'false' ?>;
const el = id => document.getElementById(id);
function show() {
  el('extra').hidden = el('extra').disabled = !signup;
  el('send').value = signup ? 'register' : 'login';
  el('send').textContent = signup ? 'Sign up' : 'Log in';
  el('heading').textContent = signup ? 'Create account' : 'Log in';
  el('switch').textContent = signup ? 'I have an account' : 'Create account';
  if (window.funk) funk();
}
el('switch').onclick = () => { signup = !signup; show(); };
show();
</script>
</body></html>
