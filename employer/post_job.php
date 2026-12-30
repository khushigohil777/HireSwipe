<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('employer'); $pageTitle = 'Post a job'; $errors = [];
$stmt = db()->prepare('SELECT * FROM employer_profiles WHERE user_id=?'); $stmt->execute([$user['id']]); $company = $stmt->fetch();
if (!$company) redirect('onboarding/employer/step1_company.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['position_title'] ?? ''); $detail = trim($_POST['job_detail'] ?? '');
    $type = $_POST['employment_type'] ?? ''; $min = trim($_POST['salary_min'] ?? ''); $max = trim($_POST['salary_max'] ?? '');
    if ($title === '' || $detail === '') $errors[] = 'Position title and description are required.';
    if (!in_array($type,['full_time','part_time','contract','internship','temporary','freelance'],true)) $errors[] = 'Select a valid employment type.';
    if ($min !== '' && $max !== '' && (float)$max < (float)$min) $errors[] = 'Maximum salary must be at least the minimum salary.';
    if (!$errors) {
        db()->prepare("INSERT INTO jobs (employer_user_id,position_title,location,industry,employment_type,salary_min,salary_max,salary_currency,salary_period,job_detail,status,published_at) VALUES (?,?,?,?,?,?,?,'INR',?,?,?,IF(?='published',NOW(),NULL))")
          ->execute([$user['id'],$title,trim($_POST['location'] ?? $company['location']),trim($_POST['industry'] ?? $company['industry']),$type,$min===''?null:$min,$max===''?null:$max,$_POST['salary_period'] ?? 'month',$detail,isset($_POST['publish'])?'published':'draft',isset($_POST['publish'])?'published':'draft']);
        flash('success', 'Job saved successfully.'); redirect('employer/home.php');
    }
}
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Hiring tools</span><h1>Post a new job</h1><p>Write a clear listing so the right candidates can find you.</p></div></div><section class="card"><h2>Job details</h2><?php foreach($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?><form method="post"><?= csrf_field() ?><div class="form-grid">
<div class="field full"><label>Position title *</label><input name="position_title" required value="<?= e($_POST['position_title'] ?? '') ?>"></div>
<div class="field"><label>Location</label><input name="location" value="<?= e($_POST['location'] ?? $company['location']) ?>"></div><div class="field"><label>Industry</label><input name="industry" value="<?= e($_POST['industry'] ?? $company['industry']) ?>"></div>
<div class="field"><label>Employment type *</label><select name="employment_type"><?php foreach(['full_time'=>'Full time','part_time'=>'Part time','contract'=>'Contract','internship'=>'Internship','temporary'=>'Temporary','freelance'=>'Freelance'] as $v=>$l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Salary period</label><select name="salary_period"><?php foreach(['month'=>'Per month','year'=>'Per year','hour'=>'Per hour','day'=>'Per day','project'=>'Per project'] as $v=>$l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Minimum salary (₹)</label><input type="number" min="0" step=".01" name="salary_min" value="<?= e($_POST['salary_min'] ?? '') ?>"></div><div class="field"><label>Maximum salary (₹)</label><input type="number" min="0" step=".01" name="salary_max" value="<?= e($_POST['salary_max'] ?? '') ?>"></div>
<div class="field full"><label>Job description *</label><textarea name="job_detail" required><?= e($_POST['job_detail'] ?? '') ?></textarea></div></div><div class="inline-actions"><button class="btn" name="publish" value="1">Publish job</button><button class="btn btn-outline" name="draft" value="1">Save draft</button></div></form></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
