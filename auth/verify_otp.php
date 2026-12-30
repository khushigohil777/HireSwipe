<?php
require_once dirname(__DIR__) . '/includes/functions.php';
$pageTitle = 'Verify OTP';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="auth-layout"><section class="hero-panel"><span class="eyebrow">One-time verification</span><h1>Keep your account secure.</h1><p>OTP verification is planned for HireSwipe. To send real SMS codes, connect an SMS gateway and create an expiring verification record in <code>otp_verifications</code>.</p></section>
<section class="card"><h2>OTP verification</h2><p class="subtext">SMS OTP delivery is not configured in this starter.</p><div class="alert error">No OTP has been sent. Please use password sign-in until an SMS provider is configured.</div><a class="btn btn-block" href="<?= e(BASE_URL) ?>/auth/login.php">Back to sign in</a></section></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
