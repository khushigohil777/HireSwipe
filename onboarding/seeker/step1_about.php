<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
$user = require_role('seeker');
$pageTitle = 'Your profile';
$errors = [];
$stmt = db()->prepare('SELECT * FROM seeker_profiles WHERE user_id = ?'); $stmt->execute([$user['id']]); $profile = $stmt->fetch() ?: [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $age = (int)($_POST['age'] ?? 0); $location = trim($_POST['location'] ?? ''); $nationality = trim($_POST['nationality'] ?? '');
    $qualification = trim($_POST['qualification'] ?? ''); $experience = trim($_POST['experience_years'] ?? '');
    $expectedMin = trim($_POST['expected_salary_min'] ?? ''); $expectedMax = trim($_POST['expected_salary_max'] ?? '');
    $type = $_POST['employment_type'] ?? 'full_time'; $industries = array_values(array_filter(array_map('trim', explode(',', $_POST['industries'] ?? ''))));
    if ($age < 16 || $age > 100) $errors[] = 'Age must be between 16 and 100.';
    if ($location === '' || $nationality === '' || $qualification === '') $errors[] = 'Location, nationality, and qualification are required.';
    if (!in_array($type, ['full_time','part_time','contract','internship','temporary','freelance'], true)) $errors[] = 'Choose a valid employment type.';
    if (!$errors) {
        db()->prepare('UPDATE users SET full_name = ? WHERE id = ?')->execute([trim($_POST['full_name'] ?? $user['full_name']), $user['id']]);
        db()->prepare('UPDATE seeker_profiles SET age=?,location=?,nationality=?,qualification=?,experience_years=?,expected_salary_min=?,expected_salary_max=?,employment_type=?,industries=?,experience_details=? WHERE user_id=?')
            ->execute([$age,$location,$nationality,$qualification,$experience === '' ? null : $experience,$expectedMin === '' ? null : $expectedMin,$expectedMax === '' ? null : $expectedMax,$type,json_encode($industries),trim($_POST['experience_details'] ?? ''),$user['id']]);
        redirect('onboarding/seeker/step2_work.php');
    }
}
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Job seeker · Step 1 of 3</span><h1>Tell us about yourself</h1><p>Help employers understand your experience and what you want next.</p></div><span class="badge">Profile details</span></div><div class="progress"><span class="active"></span><span></span><span></span></div>
<section class="card"><h2>Your professional profile</h2><p class="subtext">Fields marked required must be completed.</p><?php foreach($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?><div class="form-grid">
<div class="field"><label>Full name *</label><input name="full_name" required maxlength="120" value="<?= e($_POST['full_name'] ?? $user['full_name']) ?>"></div>
<div class="field"><label>Age *</label><input type="number" name="age" min="16" max="100" required value="<?= e($_POST['age'] ?? $profile['age'] ?? '') ?>"></div>
<div class="field"><label>Location *</label><input name="location" required placeholder="City, State" value="<?= e($_POST['location'] ?? $profile['location'] ?? '') ?>"></div>
<div class="field"><label>Nationality *</label><input name="nationality" required value="<?= e($_POST['nationality'] ?? $profile['nationality'] ?? 'Indian') ?>"></div>
<div class="field"><label>Highest qualification *</label><input name="qualification" required placeholder="e.g. MCA, BCA, B.Com" value="<?= e($_POST['qualification'] ?? $profile['qualification'] ?? '') ?>"></div>
<div class="field"><label>Experience (years)</label><input type="number" name="experience_years" min="0" max="99" step=".5" value="<?= e($_POST['experience_years'] ?? $profile['experience_years'] ?? '0') ?>"></div>
<div class="field"><label>Expected salary min (₹ / month)</label><input type="number" name="expected_salary_min" min="0" step="0.01" value="<?= e($_POST['expected_salary_min'] ?? $profile['expected_salary_min'] ?? '') ?>"></div>
<div class="field"><label>Expected salary max (₹ / month)</label><input type="number" name="expected_salary_max" min="0" step="0.01" value="<?= e($_POST['expected_salary_max'] ?? $profile['expected_salary_max'] ?? '') ?>"></div>
<div class="field"><label>Employment type *</label><select name="employment_type" required><?php foreach(['full_time'=>'Full time','part_time'=>'Part time','contract'=>'Contract','internship'=>'Internship','temporary'=>'Temporary','freelance'=>'Freelance'] as $v=>$label): ?><option value="<?= e($v) ?>" <?= ($_POST['employment_type'] ?? $profile['employment_type'] ?? 'full_time')===$v?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Industries (comma separated)</label><input name="industries" placeholder="IT, Finance, Education" value="<?= e($_POST['industries'] ?? (isset($profile['industries']) ? implode(', ', json_decode($profile['industries'], true) ?: []) : '')) ?>"></div>
<div class="field full"><label>Experience summary (optional)</label><textarea name="experience_details" placeholder="Describe your skills, projects, or previous work."><?= e($_POST['experience_details'] ?? $profile['experience_details'] ?? '') ?></textarea></div>
</div><button class="btn" type="submit">Continue to work preferences →</button></form></section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
