<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
$user = require_role('employer');
$pageTitle = 'Create your first job';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['position_title'] ?? ''); $type = $_POST['employment_type'] ?? '';
    $salaryMin = trim($_POST['salary_min'] ?? ''); $salaryMax = trim($_POST['salary_max'] ?? '');
    $detail = trim($_POST['job_detail'] ?? '');
    if ($title === '' || $detail === '') $errors[] = 'Position title and job details are required.';
    if (!in_array($type, ['full_time','part_time','contract','internship','temporary','freelance'], true)) $errors[] = 'Choose a valid employment type.';
    if ($salaryMin !== '' && $salaryMax !== '' && (float)$salaryMax < (float)$salaryMin) $errors[] = 'Maximum salary must be at least the minimum salary.';
    $stmt = db()->prepare('SELECT * FROM employer_profiles WHERE user_id=?'); $stmt->execute([$user['id']]); $company = $stmt->fetch();
    if (!$company) $errors[] = 'Please complete company details first.';
    if (!$errors) {
        db()->prepare("INSERT INTO jobs (employer_user_id,position_title,location,industry,employment_type,salary_min,salary_max,salary_currency,salary_period,job_detail,status,published_at) VALUES (?,?,?,?,?,?,?,'INR',?,?,? ,NOW())")
            ->execute([$user['id'],$title,$company['location'],$company['industry'],$type,$salaryMin === '' ? null : $salaryMin,$salaryMax === '' ? null : $salaryMax,$_POST['salary_period'] ?? 'month',$detail,isset($_POST['publish']) ? 'published' : 'draft']);
        db()->prepare('UPDATE users SET onboarding_completed=1 WHERE id=?')->execute([$user['id']]);
        flash('success', 'Your employer setup is complete. Your first job has been saved.');
        redirect('employer/home.php');
    }
}
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Employer · Step 2 of 2</span><h1>What role are you hiring for?</h1><p>Set up your first job now. You can publish it immediately or save it as a draft.</p></div></div><div class="progress"><span class="active"></span><span class="active"></span></div>
<section class="card"><h2>First job details</h2><p class="subtext">Company location and industry are taken from your company profile.</p><?php foreach($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?><div class="form-grid">
<div class="field full"><label>Position title *</label><input name="position_title" required maxlength="180" value="<?= e($_POST['position_title'] ?? '') ?>" placeholder="e.g. Junior PHP Developer"></div>
<div class="field"><label>Employment type *</label><select name="employment_type" required><?php foreach(['full_time'=>'Full time','part_time'=>'Part time','contract'=>'Contract','internship'=>'Internship','temporary'=>'Temporary','freelance'=>'Freelance'] as $v=>$label): ?><option value="<?= e($v) ?>" <?= ($_POST['employment_type'] ?? 'full_time')===$v?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Salary period</label><select name="salary_period"><?php foreach(['month'=>'Per month','year'=>'Per year','hour'=>'Per hour','day'=>'Per day','project'=>'Per project'] as $v=>$label): ?><option value="<?= e($v) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Minimum salary (₹)</label><input type="number" name="salary_min" min="0" step=".01" value="<?= e($_POST['salary_min'] ?? '') ?>" placeholder="e.g. 15000"></div>
<div class="field"><label>Maximum salary (₹)</label><input type="number" name="salary_max" min="0" step=".01" value="<?= e($_POST['salary_max'] ?? '') ?>" placeholder="e.g. 25000"></div>
<div class="field full"><label>Job description *</label><textarea name="job_detail" required placeholder="Responsibilities, required skills, qualification, experience, and how to apply."><?= e($_POST['job_detail'] ?? '') ?></textarea></div>
</div><div class="inline-actions"><button class="btn" type="submit" name="publish" value="1">Publish job & finish →</button><button class="btn btn-outline" type="submit" name="draft" value="1">Save draft</button></div></form></section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
