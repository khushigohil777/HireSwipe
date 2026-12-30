<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('employer'); $pageTitle = 'Interviews';
$stmt = db()->prepare("SELECT i.*,j.position_title,s.full_name AS seeker_name FROM interview_schedules i JOIN job_applications a ON a.id=i.application_id JOIN jobs j ON j.id=a.job_id JOIN users s ON s.id=a.seeker_user_id WHERE j.employer_user_id=? ORDER BY i.scheduled_at DESC"); $stmt->execute([$user['id']]); $items = $stmt->fetchAll();
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Your calendar</span><h1>Interviews & conversations</h1><p>See scheduled interviews and open meeting links.</p></div></div><section class="section-card"><h2>Upcoming and past interviews</h2><?php if (!$items): ?><div class="empty-state"><div class="emoji">📅</div><h3>No interviews scheduled yet</h3><p>Interview records appear here once an application has an interview scheduled.</p></div><?php else: foreach($items as $i): ?><div class="list-row"><div><strong><?= e($i['seeker_name']) ?> · <?= e($i['position_title']) ?></strong><div class="muted small"><?= e($i['scheduled_at']) ?> · <?= (int)$i['duration_minutes'] ?> minutes · <?= e($i['meeting_type']) ?></div><?php if($i['video_link']): ?><a href="<?= e($i['video_link']) ?>" target="_blank" rel="noopener noreferrer">Open meeting link ↗</a><?php endif; ?></div><span class="badge"><?= e($i['status']) ?></span></div><?php endforeach; endif; ?></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
