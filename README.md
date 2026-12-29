# Clubrot

A community web app where fans create public or private clubs, open threads and share screenshots.

## Technologies
HTML, CSS, JavaScript (delete confirmation), PHP 8, MySQL (PDO).

## Setup and run (XAMPP)
1. Install XAMPP and start Apache and MySQL.
2. Copy this folder into `htdocs`.
3. Open http://localhost/phpmyadmin and import `schema.sql`.
4. Check the database user and password in `config.php` (default: `root`, empty).
5. Open http://localhost/fandom-den and create an account.
6. To make yourself site admin, run in phpMyAdmin:
   `UPDATE users SET is_admin = 1 WHERE username = 'your_name';`

## Structure
- `config.php`: database, session, helpers, layout
- `auth.php`: register, log in, log out
- `index.php`: top clubs, search, create club
- `club.php`: membership, threads, admin tools
- `thread.php`: posts and screenshots
- `schema.sql`, `style.css`, `uploads/`
- `feed.php`: posts, hearts, comments and polls
- `app.js`, `theme.js`: in-page actions, effects and themes
FOR LIVE TESTING <3
## Live demo
https://clubrot.freehosting.dev

Create an account to explore the site. No installation needed.

