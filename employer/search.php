<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('employer'); $pageTitle = 'Discover candidates';
$tab = $_GET['tab'] ?? 'candidates'; $message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $seekerId = (int)($_POST['seeker_id'] ?? 0); $jobId = (int)($_POST['job_id'] ?? 0);
    $jobCheck = db()->prepare("SELECT id FROM jobs WHERE id=? AND employer_user_id=? AND status IN ('published','draft')"); $jobCheck->execute([$jobId,$user['id']]);
    if (!$jobCheck->fetch()) $message = 'Choose one of your jobs first.';
    else {
        $seekerCheck = db()->prepare("SELECT user_id FROM seeker_profiles WHERE user_id=?"); $seekerCheck->execute([$seekerId]);
        if (!$seekerCheck->fetch()) $message = 'Candidate not found.';
        else {
            db()->prepare("INSERT INTO job_invitations (job_id,employer_user_id,seeker_user_id,message) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE message=VALUES(message),status='sent',sent_at=NOW()")
              ->execute([$jobId,$user['id'],$seekerId,trim($_POST['message'] ?? '') ?: null]);
            flash('success','Invitation sent.'); redirect('employer/search.php');
        }
    }
}
$stmt = db()->prepare("SELECT id,position_title FROM jobs WHERE employer_user_id=? AND status IN ('published','draft') ORDER BY created_at DESC"); $stmt->execute([$user['id']]); $jobs = $stmt->fetchAll();
$q = trim($_GET['q'] ?? '');
$sql = "SELECT u.id,u.full_name,sp.location,sp.qualification,sp.experience_years,sp.expected_salary_min,sp.expected_salary_max,sp.industries,sp.profile_summary FROM users u JOIN seeker_profiles sp ON sp.user_id=u.id WHERE u.role='seeker' AND u.account_status='active' AND sp.profile_visibility='visible'";
$params = [];
if ($q !== '') { $sql .= " AND (u.full_name LIKE ? OR sp.location LIKE ? OR sp.qualification LIKE ?)"; $params = ["%$q%","%$q%","%$q%"]; }
$sql .= " ORDER BY sp.updated_at DESC LIMIT 30"; $stmt = db()->prepare($sql); $stmt->execute($params); $candidates = $stmt->fetchAll();
$stmt = db()->prepare("SELECT a.*,j.position_title,u.full_name AS seeker_name FROM job_applications a JOIN jobs j ON j.id=a.job_id JOIN users u ON u.id=a.seeker_user_id WHERE j.employer_user_id=? ORDER BY a.applied_at DESC LIMIT 50"); $stmt->execute([$user['id']]); $applicants = $stmt->fetchAll();
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Talent discovery</span><h1>Meet your next teammate.</h1><p>Search profiles and invite candidates to one of your jobs.</p></div></div>
<div class="inline-actions" style="margin-bottom:20px"><a class="btn <?= $tab==='candidates'?'':'btn-outline' ?>" href="?tab=candidates">Candidates</a><a class="btn <?= $tab==='applicants'?'':'btn-outline' ?>" href="?tab=applicants">Applicants</a></div>
<?php if ($message): ?><div class="alert error"><?= e($message) ?></div><?php endif; ?>
<?php if ($tab === 'applicants'): ?><section class="section-card"><h2>Recent applicants</h2><?php if (!$applicants): ?><div class="empty-state">No applications yet. Publish a job to get started.</div><?php else: foreach($applicants as $a): ?><div class="list-row"><div><strong><?= e($a['seeker_name']) ?></strong><div class="muted small"><?= e($a['position_title']) ?> · <?= e($a['applied_at']) ?></div></div><span class="badge"><?= e($a['status']) ?></span></div><?php endforeach; endif; ?></section>
<?php else: ?><form method="get" class="section-card"><h2>Search talent</h2><div class="inline-actions"><input style="flex:1;min-width:220px;border:1px solid #dfe2ed;border-radius:11px;padding:12px" name="q" value="<?= e($q) ?>" placeholder="Name, location, or qualification"><button class="btn" type="submit">Search</button></div></form>
<div class="grid-3" style="margin-top:18px"><?php if (!$candidates): ?><div class="stat-card">No candidate profiles match this search yet.</div><?php else: foreach($candidates as $c): ?><article class="stat-card"><span class="badge">Candidate</span><h3><?= e($c['full_name']) ?></h3><p><?= e($c['qualification'] ?? 'Qualification not added') ?></p><p class="small">📍 <?= e($c['location'] ?? 'Location not added') ?></p><p class="small"><?= e($c['experience_years'] ?? '0') ?> years experience</p><p class="small">Expected: ₹<?= e($c['expected_salary_min'] ?? '—') ?> – ₹<?= e($c['expected_salary_max'] ?? '—') ?></p>
<?php if ($jobs): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="seeker_id" value="<?= (int)$c['id'] ?>"><div class="field"><label>Invite for job</label><select name="job_id" required><?php foreach($jobs as $j): ?><option value="<?= (int)$j['id'] ?>"><?= e($j['position_title']) ?></option><?php endforeach; ?></select></div><div class="field"><label>Message (optional)</label><input name="message" placeholder="We'd like to speak with you"></div><button class="btn btn-block" type="submit">Send invitation</button></form><?php else: ?><p class="hint">Post a job before inviting candidates.</p><?php endif; ?></article><?php endforeach; endif; ?></div><?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
