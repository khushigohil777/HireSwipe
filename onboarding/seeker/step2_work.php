<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
$user = require_role('seeker');
$pageTitle = 'Work preferences';
$errors = [];
$stmt = db()->prepare('SELECT * FROM seeker_profiles WHERE user_id = ?');
$stmt->execute([$user['id']]);
$profile = $stmt->fetch() ?: [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $experience = trim((string)($_POST['experience_years'] ?? ''));
    $min = trim((string)($_POST['expected_salary_min'] ?? ''));
    $max = trim((string)($_POST['expected_salary_max'] ?? ''));
    $type = (string)($_POST['employment_type'] ?? 'full_time');
    $industries = array_values(array_filter(array_map('trim', explode(',', (string)($_POST['industries'] ?? '')))));
    $details = trim((string)($_POST['experience_details'] ?? ''));
    $allowed = ['full_time','part_time','contract','internship','temporary','freelance'];
    if ($experience !== '' && (!is_numeric($experience) || (float)$experience < 0 || (float)$experience > 99)) $errors[] = 'Enter valid years of experience (0–99).';
    if (($min !== '' && (!is_numeric($min) || (float)$min < 0)) || ($max !== '' && (!is_numeric($max) || (float)$max < 0))) $errors[] = 'Salary must be zero or a positive number.';
    if ($min !== '' && $max !== '' && (float)$max < (float)$min) $errors[] = 'Maximum salary must be at least the minimum salary.';
    if (!in_array($type, $allowed, true)) $errors[] = 'Choose a valid employment type.';
    if (!$errors) {
        db()->prepare('UPDATE seeker_profiles SET experience_years=?, expected_salary_min=?, expected_salary_max=?, employment_type=?, industries=?, experience_details=? WHERE user_id=?')
            ->execute([$experience === '' ? null : $experience, $min === '' ? null : $min, $max === '' ? null : $max, $type, json_encode($industries, JSON_UNESCAPED_UNICODE), $details, $user['id']]);
        redirect('onboarding/seeker/step3_uploads.php');
    }
}
$industryValue = $_POST['industries'] ?? (isset($profile['industries']) ? implode(', ', json_decode((string)$profile['industries'], true) ?: []) : '');
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Job seeker · Step 2 of 3</span><h1>Your work preferences</h1><p>Tell us what kind of opportunity you are looking for.</p></div><span class="badge">Career details</span></div>
<div class="progress"><span class="active"></span><span class="active"></span><span></span></div>
<section class="card"><h2>Experience and salary</h2><p class="subtext">You can change these details later from your profile.</p>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?><div class="form-grid">
<div class="field"><label for="experience_years">Experience (years)</label><input id="experience_years" type="number" name="experience_years" min="0" max="99" step="0.5" value="<?= e($_POST['experience_years'] ?? $profile['experience_years'] ?? '0') ?>"></div>
<div class="field"><label for="employment_type">Preferred employment type *</label><select id="employment_type" name="employment_type" required><?php foreach (['full_time'=>'Full time','part_time'=>'Part time','contract'=>'Contract','internship'=>'Internship','temporary'=>'Temporary','freelance'=>'Freelance'] as $value=>$label): ?><option value="<?= e($value) ?>" <?= ($_POST['employment_type'] ?? $profile['employment_type'] ?? 'full_time') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="field"><label for="expected_salary_min">Minimum expected salary (₹/month)</label><input id="expected_salary_min" type="number" name="expected_salary_min" min="0" step="0.01" value="<?= e($_POST['expected_salary_min'] ?? $profile['expected_salary_min'] ?? '') ?>"></div>
<div class="field"><label for="expected_salary_max">Maximum expected salary (₹/month)</label><input id="expected_salary_max" type="number" name="expected_salary_max" min="0" step="0.01" value="<?= e($_POST['expected_salary_max'] ?? $profile['expected_salary_max'] ?? '') ?>"></div>
<div class="field full"><label for="industries">Industries (comma separated)</label><input id="industries" name="industries" placeholder="IT, Finance, Education" value="<?= e($industryValue) ?>"></div>
<div class="field full"><label for="experience_details">Skills, projects, and experience summary</label><textarea id="experience_details" name="experience_details" rows="5" placeholder="Mention your skills, projects, internships, or previous work."><?= e($_POST['experience_details'] ?? $profile['experience_details'] ?? '') ?></textarea></div>
</div><div class="form-actions"><a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/onboarding/seeker/step1_about.php">← Back</a><button class="btn" type="submit">Continue to uploads →</button></div></form></section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
