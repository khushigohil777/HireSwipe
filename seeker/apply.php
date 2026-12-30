<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('seeker'); $pageTitle = 'Applications & invitations';
$stmt = db()->prepare("SELECT i.*,j.position_title,u.full_name AS employer_name FROM job_invitations i JOIN jobs j ON j.id=i.job_id JOIN users u ON u.id=i.employer_user_id WHERE i.seeker_user_id=? ORDER BY i.sent_at DESC"); $stmt->execute([$user['id']]); $invitations = $stmt->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id=(int)($_POST['invitation_id']??0); $status=$_POST['status']??'';
    if (in_array($status,['accepted','declined'],true)) {
        db()->prepare("UPDATE job_invitations SET status=?,responded_at=NOW() WHERE id=? AND seeker_user_id=? AND status='sent'")->execute([$status,$id,$user['id']]);
        flash('success','Invitation response saved.'); redirect('seeker/apply.php');
    }
}
$stmt = db()->prepare('SELECT a.*,j.position_title,j.location,j.industry FROM job_applications a JOIN jobs j ON j.id=a.job_id WHERE a.seeker_user_id=? ORDER BY a.applied_at DESC'); $stmt->execute([$user['id']]); $applications = $stmt->fetchAll();
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Your job journey</span><h1>Applications & invitations</h1><p>Everything you have applied to and every invitation you have received.</p></div></div>
<section class="section-card"><h2>Employer invitations</h2><?php if (!$invitations): ?><div class="empty-state">No invitations yet. Keep your profile updated and check back.</div><?php else: foreach($invitations as $i): ?><div class="list-row"><div><strong><?= e($i['position_title']) ?></strong><div class="muted small"><?= e($i['employer_name']) ?> · <?= e($i['sent_at']) ?></div><?php if($i['message']): ?><p class="small"><?= e($i['message']) ?></p><?php endif; ?></div><div><?php if($i['status']==='sent'): ?><form method="post" class="inline-actions"><?= csrf_field() ?><input type="hidden" name="invitation_id" value="<?= (int)$i['id'] ?>"><button class="btn" name="status" value="accepted">Accept</button><button class="btn btn-outline" name="status" value="declined">Decline</button></form><?php else: ?><span class="badge"><?= e($i['status']) ?></span><?php endif; ?></div></div><?php endforeach; endif; ?></section>
<section class="section-card"><h2>Jobs you've applied to</h2><?php if(!$applications): ?><div class="empty-state">Your applications will appear here when you like a job.</div><?php else: foreach($applications as $a): ?><div class="list-row"><div><strong><?= e($a['position_title']) ?></strong><div class="muted small"><?= e($a['industry']) ?> · <?= e($a['location']) ?> · <?= e($a['applied_at']) ?></div></div><span class="badge"><?= e($a['status']) ?></span></div><?php endforeach; endif; ?></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
