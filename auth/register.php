<?php
require_once dirname(__DIR__) . '/includes/functions.php';
$pageTitle = 'Create account';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $mobile = trim($_POST['mobile_number'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if ($name === '' || mb_strlen($name) > 120) $errors[] = 'Enter your full name (up to 120 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^\+?[0-9\s\-()]{8,20}$/', $mobile)) $errors[] = 'Enter a valid mobile number with country code if needed.';
    if (strlen($password) < 8) $errors[] = 'Password must contain at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        try {
            $stmt = db()->prepare("INSERT INTO users (full_name,email,mobile_number,password_hash,account_status) VALUES (?,?,?,?, 'active')");
            $stmt->execute([$name, $email, $mobile, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)db()->lastInsertId();
            redirect('onboarding/choose_role.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') $errors[] = 'That email address or mobile number is already registered.';
            else $errors[] = 'Could not create your account. Check your database connection and try again.';
        }
    }
}
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="auth-layout">
  <section class="hero-panel">
    <span class="eyebrow">A better way to connect</span>
    <h1>Your next big thing starts with a swipe.</h1>
    <p>Make hiring feel human. Discover roles or meet candidates that fit your goals.</p>
    <div class="hero-points"><span>Build a profile that stands out</span><span>Connect with the right people</span><span>Keep your job journey in one place</span></div>
  </section>
  <section class="card">
    <h2>Create your account</h2><p class="subtext">Join HireSwipe in less than a minute.</p>
    <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <div class="field"><label for="full_name">Full name</label><input id="full_name" name="full_name" required maxlength="120" autocomplete="name" value="<?= e($_POST['full_name'] ?? '') ?>" placeholder="Your name"></div>
      <div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" required maxlength="254" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com"></div>
      <div class="field"><label for="mobile_number">Mobile number</label><input id="mobile_number" name="mobile_number" required maxlength="20" autocomplete="tel" value="<?= e($_POST['mobile_number'] ?? '') ?>" placeholder="+91 98765 43210"></div>
      <div class="field"><label for="password">Create password</label><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password" placeholder="At least 8 characters"></div>
      <div class="field"><label for="confirm_password">Confirm password</label><input id="confirm_password" type="password" name="confirm_password" minlength="8" required autocomplete="new-password" placeholder="Enter password again"></div>
      <button class="btn btn-block" type="submit">Create account →</button>
    </form>
    <div class="form-bottom">Already registered? <a href="<?= e(BASE_URL) ?>/auth/login.php">Sign in</a></div>
    <p class="hint" style="margin-top:18px">Demo note: this starter activates accounts after signup. Add email/SMS OTP delivery before public deployment.</p>
  </section>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
