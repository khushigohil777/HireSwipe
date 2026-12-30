<?php
require_once dirname(__DIR__) . '/includes/functions.php';
$pageTitle = 'Reset password';
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$success = false;
$tokenHash = hash('sha256', $token);
$stmt = db()->prepare('SELECT id,user_id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
$stmt->execute([$tokenHash]);
$reset = $stmt->fetch();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!$reset) $error = 'This reset link is invalid or expired. Request a new one.';
    elseif (strlen($password) < 8) $error = 'Password must contain at least 8 characters.';
    elseif ($password !== $confirm) $error = 'Passwords do not match.';
    else {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);
        $pdo->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?')->execute([$reset['id']]);
        $pdo->commit();
        $success = true;
    }
}
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="auth-layout"><section class="hero-panel"><span class="eyebrow">Secure your account</span><h1>Choose a new password.</h1><p>Use at least eight characters and avoid reusing a password from another site.</p></section><section class="card">
<h2>Reset password</h2><p class="subtext">Your reset link is valid for a limited time.</p>
<?php if ($success): ?><div class="alert success">Your password has been updated. <a href="<?= e(BASE_URL) ?>/auth/login.php">Sign in</a></div>
<?php else: ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if ($reset): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>"><div class="field"><label for="password">New password</label><input id="password" type="password" name="password" minlength="8" required></div><div class="field"><label for="confirm_password">Confirm new password</label><input id="confirm_password" type="password" name="confirm_password" minlength="8" required></div><button class="btn btn-block" type="submit">Save new password</button></form><?php else: ?><p class="muted">This reset link is invalid or expired. <a href="<?= e(BASE_URL) ?>/auth/forgot_password.php">Request another link</a>.</p><?php endif; ?>
<?php endif; ?></section></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
