<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('seeker'); $pageTitle = 'Discover jobs';
$stmt = db()->prepare('SELECT * FROM seeker_profiles WHERE user_id=?'); $stmt->execute([$user['id']]); $profile = $stmt->fetch() ?: [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $jobId = (int)($_POST['job_id'] ?? 0); $direction = $_POST['direction'] ?? '';
    if (in_array($direction,['like','pass'],true)) {
        $check = db()->prepare("SELECT id FROM jobs WHERE id=? AND status='published'"); $check->execute([$jobId]);
        if ($check->fetch()) {
            db()->prepare('INSERT INTO swipes (actor_user_id,job_id,direction) VALUES (?,?,?) ON DUPLICATE KEY UPDATE direction=VALUES(direction),created_at=NOW()')->execute([$user['id'],$jobId,$direction]);
            if ($direction === 'like') {
                db()->prepare("INSERT IGNORE INTO job_applications (job_id,seeker_user_id,status) VALUES (?,?, 'applied')")->execute([$jobId,$user['id']]);
            }
        }
        redirect('seeker/home.php');
    }
}
$stmt = db()->prepare("SELECT j.* FROM jobs j WHERE j.status='published' AND NOT EXISTS (SELECT 1 FROM swipes s WHERE s.actor_user_id=? AND s.job_id=j.id) ORDER BY j.published_at DESC, j.created_at DESC LIMIT 20"); $stmt->execute([$user['id']]); $jobs = $stmt->fetchAll();
$stmt = db()->prepare("SELECT COUNT(*) FROM job_applications WHERE seeker_user_id=?"); $stmt->execute([$user['id']]); $applied = (int)$stmt->fetchColumn();
$stmt = db()->prepare("SELECT COUNT(*) FROM job_invitations WHERE seeker_user_id=? AND status='sent'"); $stmt->execute([$user['id']]); $invites = (int)$stmt->fetchColumn();
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Your career feed</span><h1>Find a role that feels right.</h1><p>Explore opportunities and swipe through jobs picked for discovery.</p></div><a class="btn btn-outline" href="<?= e(BASE_URL) ?>/seeker/profile.php">Edit profile</a></div>
<div class="grid-3"><div class="stat-card"><span class="muted small">Applications</span><div class="stat"><?= $applied ?></div><p>Jobs you liked or applied to</p></div><div class="stat-card"><span class="muted small">Invitations</span><div class="stat"><?= $invites ?></div><p>Employer invitations to review</p></div><div class="stat-card"><span class="muted small">Profile</span><div class="stat"><?= $profile['qualification'] ? '✓' : '!' ?></div><p><?= $profile['qualification'] ? 'Ready to be discovered' : 'Add your qualifications' ?></p></div></div>
<section class="section-card"><h2>Jobs to explore</h2><?php if (!$jobs): ?><div class="empty-state"><div class="emoji">✨</div><h3>You're all caught up</h3><p>There are no new published jobs in your feed right now. Check back soon.</p></div><?php else: ?><div class="grid-3"><?php foreach($jobs as $job): ?><article class="stat-card"><span class="badge"><?= e(str_replace('_',' ',$job['employment_type'])) ?></span><h3><?= e($job['position_title']) ?></h3><p><?= e($job['industry']) ?> · <?= e($job['location']) ?></p><p class="small"><?= e($job['job_detail']) ?></p><p class="small">Salary: ₹<?= e($job['salary_min'] ?? 'Not listed') ?> – ₹<?= e($job['salary_max'] ?? 'Not listed') ?> / <?= e($job['salary_period']) ?></p><form method="post"><?= csrf_field() ?><input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>"><div class="inline-actions"><button class="btn btn-outline" name="direction" value="pass">← Pass</button><button class="btn" name="direction" value="like">♥ Apply</button></div></form></article><?php endforeach; ?></div><?php endif; ?></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
