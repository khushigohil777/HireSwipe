<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
$user = require_role('seeker');
$pageTitle = 'Profile photo and CV';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $picture = upload_file('picture', ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'], 'avatars');
        $cv = upload_file('cv', ['application/pdf'=>'pdf'], 'cvs');
        $sql = 'UPDATE seeker_profiles SET picture_path = COALESCE(?, picture_path), cv_path = COALESCE(?, cv_path) WHERE user_id = ?';
        db()->prepare($sql)->execute([$picture, $cv, $user['id']]);
        db()->prepare('UPDATE users SET onboarding_completed = 1 WHERE id = ?')->execute([$user['id']]);
        flash('success', 'Your job-seeker profile is ready. Welcome to HireSwipe!');
        redirect('seeker/home.php');
    } catch (Throwable $e) { $errors[] = $e->getMessage(); }
}
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Job seeker · Step 3 of 3</span><h1>Add your photo and CV</h1><p>Give employers a better first impression. You can update these files later.</p></div></div><div class="progress"><span class="active"></span><span class="active"></span><span class="active"></span></div>
<section class="card"><h2>Profile uploads</h2><p class="subtext">Photo: JPG, PNG, or WebP. CV: PDF only. Maximum 5 MB per file.</p><?php foreach($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><div class="field"><label for="picture">Profile picture</label><input id="picture" type="file" name="picture" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><span class="hint">Optional, but recommended.</span></div><div class="field"><label for="cv">CV / résumé (PDF)</label><input id="cv" type="file" name="cv" accept=".pdf,application/pdf"><span class="hint">You can upload the CV now or later.</span></div><button class="btn" type="submit">Finish profile →</button></form></section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
