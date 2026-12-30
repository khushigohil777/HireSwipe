<?php
require_once dirname(__DIR__) . '/includes/functions.php';
$pageTitle = 'Forgot password';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    // Always show the same response to avoid revealing whether an account exists.
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        db()->prepare('INSERT INTO password_reset_tokens (user_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 30 MINUTE))')
            ->execute([$user['id'], $hash]);
        // DEVELOPMENT ONLY: show reset URL on screen. Replace with a real email provider before launch.
        $message = 'Development reset link: ' . BASE_URL . '/auth/reset_password.php?token=' . $token;
    } else {
        $message = 'If that email is registered, password-reset instructions will be sent.';
    }
}
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="auth-layout"><section class="hero-panel"><span class="eyebrow">Account recovery</span><h1>A fresh start is just around the corner.</h1><p>Enter the email address linked to your HireSwipe account to start resetting your password.</p></section>
<section class="card"><h2>Forgot password?</h2><p class="subtext">We'll help you get back into your account.</p>
<?php if ($message): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" required autocomplete="email" placeholder="you@example.com"></div><button class="btn btn-block" type="submit">Create reset link</button></form>
<div class="form-bottom"><a href="<?= e(BASE_URL) ?>/auth/login.php">← Back to sign in</a></div>
<p class="hint" style="margin-top:18px">Development only: this page displays the reset URL instead of emailing it. Do not use this behavior on a public website.</p>
</section></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
