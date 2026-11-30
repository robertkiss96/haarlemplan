<?php
/**
 * Haarlem Plan - login manager (admin)
 *
 * This page is protected by the .htaccess in the site root: you can only
 * reach it after entering a valid username/password. Here you can change
 * that username/password; the change takes effect for the whole site.
 */
session_start();

$htpasswdPath = dirname(__DIR__) . '/.htpasswd';

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function makeSalt(): string {
    $alphabet = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    $salt = '';
    for ($i = 0; $i < 8; $i++) {
        $salt .= $alphabet[random_int(0, 63)];
    }
    return $salt;
}

$docRoot    = $_SERVER['DOCUMENT_ROOT'] ?? '(unknown)';
$remoteUser = $_SERVER['REMOTE_USER'] ?? $_SERVER['PHP_AUTH_USER'] ?? '(unknown)';

$htpasswdExists   = file_exists($htpasswdPath);
$htpasswdWritable = $htpasswdExists ? is_writable($htpasswdPath) : is_writable(dirname($htpasswdPath));

$currentUsers = [];
if ($htpasswdExists) {
    $lines = file($htpasswdPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $parts = explode(':', $line, 2);
        if (count($parts) === 2 && $parts[0] !== '') {
            $currentUsers[] = $parts[0];
        }
    }
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$message = null;
$error   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $newUser  = trim($_POST['username'] ?? '');
        $newPass  = $_POST['password'] ?? '';
        $newPass2 = $_POST['password2'] ?? '';

        if (!preg_match('/^[A-Za-z0-9_.-]{3,32}$/', $newUser)) {
            $error = 'Username must be 3-32 characters (letters, numbers, dot, underscore or dash).';
        } elseif (strlen($newPass) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($newPass !== $newPass2) {
            $error = 'The two passwords are not the same.';
        } else {
            $hash = crypt($newPass, '$1$' . makeSalt() . '$');
            if (!is_string($hash) || strpos($hash, '$1$') !== 0) {
                $error = 'This server does not support MD5-crypt (required for .htpasswd). '
                       . 'Tell your host or use the STRATO Directory Protection Manager instead.';
            } else {
                $tmp = $htpasswdPath . '.tmp';
                $ok  = (file_put_contents($tmp, $newUser . ':' . $hash . "\n", LOCK_EX) !== false)
                    && rename($tmp, $htpasswdPath);
                if ($ok) {
                    @chmod($htpasswdPath, 0644);
                    $message = 'Login credentials changed to "' . $newUser . '". '
                             . 'Close your browser completely and reopen the site to use the new login.';
                    $currentUsers = [$newUser];
                } else {
                    $error = 'Could not write the .htpasswd file (no permission). '
                           . 'Check the diagnostics below.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Manage login - Haarlem Plan</title>
  <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../">
        <img src="../assets/logo.svg" alt="Haarlem Plan" width="212" height="48">
      </a>
      <span class="privacy-badge">
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        Admin
      </span>
    </div>
  </header>

  <main class="admin-panel">
    <div class="admin-card">
      <h2>Change login credentials</h2>
      <p class="sub">These credentials unlock the whole website. Only you can change them here.</p>

      <?php if ($message !== null): ?>
        <div class="notice ok"><?= e($message) ?></div>
      <?php endif; ?>
      <?php if ($error !== null): ?>
        <div class="notice err"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="index.php" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <div class="field">
          <label for="username">New username</label>
          <input type="text" id="username" name="username" required
                 value="<?= e($_POST['username'] ?? ($currentUsers[0] ?? '')) ?>">
        </div>
        <div class="field">
          <label for="password">New password (min. 8 characters)</label>
          <input type="password" id="password" name="password" required minlength="8">
        </div>
        <div class="field">
          <label for="password2">Repeat new password</label>
          <input type="password" id="password2" name="password2" required minlength="8">
        </div>
        <button class="btn" type="submit">Save new credentials</button>
      </form>
    </div>

    <div class="admin-card">
      <h2>Diagnostics</h2>
      <p class="sub">Use these values if the login ever stops working.</p>
      <dl class="dl">
        <dt>Current user</dt>
        <dd><?= e($remoteUser) ?></dd>
        <dt>Users in .htpasswd</dt>
        <dd><?= e(implode(', ', $currentUsers) ?: '(none found)') ?></dd>
        <dt>.htpasswd exists</dt>
        <dd><?= $htpasswdExists ? 'yes' : 'no' ?></dd>
        <dt>.htpasswd writable</dt>
        <dd><?= $htpasswdWritable ? 'yes' : 'no' ?></dd>
        <dt>Path used here</dt>
        <dd><?= e($htpasswdPath) ?></dd>
        <dt>DOCUMENT_ROOT</dt>
        <dd><?= e($docRoot) ?></dd>
      </dl>
      <p class="sub" style="margin-top:16px">
        The path in <code>.htaccess</code> (<code>AuthUserFile</code>) must match
        <code><?= e($docRoot) ?>/.htpasswd</code>. After changing credentials,
        close your browser completely, otherwise it keeps sending the old login.
      </p>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container">
      <span>Haarlem Plan &middot; private area</span>
      <a href="../">Back to home</a>
    </div>
  </footer>
</body>
</html>
