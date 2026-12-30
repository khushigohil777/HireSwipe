<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$pageTitle = 'Sign in';
if (!empty($_SESSION['user_id'])) { $existing = current_user(); if ($existing) route_after_login($existing); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? OR mobile_number = ? LIMIT 1');
    $stmt->execute([strtolower($identity), $identity]);
    $user = $stmt->fetch();
    if ($user && $user['account_status'] === 'active' && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
        route_after_login($user);
    } else {
        $error = 'We could not sign you in with those details.';
    }
}
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="auth-layout">
  <section class="hero-panel"><span class="eyebrow">Welcome back</span><h1>Good things happen when the right people connect.</h1><p>Sign in to pick up where you left off—whether you are finding work or building a team.</p><div class="hero-points"><span>One account, your career journey</span><span>Manage applications and invitations</span><span>Stay on top of interviews</span></div></section>
  <section class="card"><h2>Sign in to HireSwipe</h2><p class="subtext">Use your email or registered mobile number.</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field"><label for="identity">Email or mobile number</label><input id="identity" name="identity" required autocomplete="username" value="<?= e($_POST['identity'] ?? '') ?>" placeholder="you@example.com or mobile"></div>
      <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Your password"></div>
      <div style="text-align:right;margin:-5px 0 18px"><a href="<?= e(BASE_URL) ?>/auth/forgot_password.php" class="small">Forgot password?</a></div>
      <button class="btn btn-block" type="submit">Sign in →</button>
    </form>
    <div class="form-bottom">New to HireSwipe? <a href="<?= e(BASE_URL) ?>/auth/register.php">Create an account</a></div>
    <p class="hint" style="margin-top:18px">Password login is enabled in this starter. SMS OTP login needs an SMS provider and is not sent by this demo.</p>
  </section>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
