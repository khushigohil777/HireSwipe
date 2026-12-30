<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
$user = require_role('employer');
$pageTitle = 'Company setup';
$errors = [];
$stmt = db()->prepare('SELECT * FROM employer_profiles WHERE user_id=?'); $stmt->execute([$user['id']]); $profile = $stmt->fetch() ?: [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $company = trim($_POST['company_name'] ?? ''); $location = trim($_POST['location'] ?? ''); $industry = trim($_POST['industry'] ?? '');
    if ($company === '' || $location === '' || $industry === '') $errors[] = 'Company name, location, and industry are required.';
    if (!$errors) {
        try {
            $logo = upload_file('logo', ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'], 'logos');
            db()->prepare('INSERT INTO employer_profiles (user_id,company_name,location,industry,company_website,company_description,logo_path) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE company_name=VALUES(company_name),location=VALUES(location),industry=VALUES(industry),company_website=VALUES(company_website),company_description=VALUES(company_description),logo_path=COALESCE(VALUES(logo_path),logo_path)')
                ->execute([$user['id'],$company,$location,$industry,trim($_POST['company_website'] ?? '') ?: null,trim($_POST['company_description'] ?? '') ?: null,$logo]);
            redirect('onboarding/employer/step2_first_job.php');
        } catch (Throwable $e) { $errors[] = $e->getMessage(); }
    }
}
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Employer · Step 1 of 2</span><h1>Introduce your company</h1><p>Give candidates a clear idea of who you are and what your team does.</p></div></div><div class="progress"><span class="active"></span><span></span></div>
<section class="card"><h2>Company details</h2><p class="subtext">Start with the basics; you can edit them later.</p><?php foreach($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><div class="form-grid">
<div class="field"><label>Company name *</label><input name="company_name" required maxlength="180" value="<?= e($_POST['company_name'] ?? $profile['company_name'] ?? '') ?>" placeholder="Your company"></div>
<div class="field"><label>Location *</label><input name="location" required maxlength="180" value="<?= e($_POST['location'] ?? $profile['location'] ?? '') ?>" placeholder="City, State"></div>
<div class="field"><label>Industry *</label><input name="industry" required maxlength="120" value="<?= e($_POST['industry'] ?? $profile['industry'] ?? '') ?>" placeholder="e.g. Information Technology"></div>
<div class="field"><label>Company website</label><input type="url" name="company_website" value="<?= e($_POST['company_website'] ?? $profile['company_website'] ?? '') ?>" placeholder="https://example.com"></div>
<div class="field full"><label>Company description</label><textarea name="company_description" placeholder="Tell candidates about your company."><?= e($_POST['company_description'] ?? $profile['company_description'] ?? '') ?></textarea></div>
<div class="field full"><label>Company logo</label><input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><span class="hint">JPG, PNG, or WebP · up to 5 MB</span></div>
</div><button class="btn" type="submit">Continue to first job →</button></form></section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
