<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_login();
$pageTitle = 'Choose your path';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $role = $_POST['role'] ?? '';
    if (!in_array($role, ['seeker', 'employer'], true)) {
        flash('error', 'Please choose one of the available account types.');
    } else {
        db()->prepare('UPDATE users SET role = ?, onboarding_completed = 0 WHERE id = ?')->execute([$role, $user['id']]);
        if ($role === 'seeker') {
            db()->prepare('INSERT IGNORE INTO seeker_profiles (user_id) VALUES (?)')->execute([$user['id']]);
            redirect('onboarding/seeker/step1_about.php');
        }
        redirect('onboarding/employer/step1_company.php');
    }
}
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Step 1 of setup</span><h1>What brings you to HireSwipe?</h1><p>Choose the path that fits what you want to do. You can finish your profile next.</p></div></div>
<form method="post"><?= csrf_field() ?><div class="role-grid">
<label class="role-card"><input type="radio" name="role" value="seeker" required style="accent-color:#6655e8"><div class="role-icon">🧑‍💻</div><h3>I'm looking for work</h3><p>Create your professional profile, explore job cards, apply, and track invitations.</p><span class="badge">Job seeker</span></label>
<label class="role-card"><input type="radio" name="role" value="employer" required style="accent-color:#6655e8"><div class="role-icon">🏢</div><h3>I'm hiring talent</h3><p>Set up your company, publish jobs, discover candidates, and arrange interviews.</p><span class="badge">Employer</span></label>
</div><div style="margin-top:22px"><button class="btn" type="submit">Continue setup →</button></div></form>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
