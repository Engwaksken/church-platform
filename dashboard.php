<?php
$pageTitle = 'Dashboard';
require_once 'config/config.php';
requireLogin();

$isMember = function_exists('is_member_user') && is_member_user();

if ($isMember) {
    $memberId = current_member_id();
    $member = null;
    $eventCertificateCount = 0;
    $pendingAppointmentCount = 0;

    if ($memberId > 0) {
        $stmt = $conn->prepare("SELECT m.* FROM members m WHERE m.id=? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $memberId);
            $stmt->execute();
            $member = $stmt->get_result()->fetch_assoc() ?: null;
            $stmt->close();
        }
    }

    if ($memberId > 0 && access_table_exists($conn, 'event_certificates') && access_table_exists($conn, 'event_attendance')) {
        require_once __DIR__ . '/events/certificate-functions.php';
        event_certificate_ensure_payment_columns($conn);
        $stmt = $conn->prepare('SELECT COUNT(*) total FROM event_certificates ec JOIN events e ON e.id=ec.event_id JOIN event_attendance ea ON ea.event_id=ec.event_id AND ea.member_id=ec.member_id AND ea.attended=1 WHERE ec.member_id=? AND ' . event_certificate_paid_sql('e', 'ea'));
        if ($stmt) { $stmt->bind_param('i', $memberId); $stmt->execute(); $eventCertificateCount = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0); $stmt->close(); }
    }
    if ($memberId > 0 && access_table_exists($conn, 'appointment_requests')) {
        $stmt = $conn->prepare("SELECT COUNT(*) total FROM appointment_requests WHERE member_id=? AND status='Pending'");
        if ($stmt) { $stmt->bind_param('i', $memberId); $stmt->execute(); $pendingAppointmentCount = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0); $stmt->close(); }
    }

    require_once 'includes/member-content-functions.php';
    $word = mc_daily_word($conn);
    require_once 'includes/member-word-card.php';
    $latestService = mc_service_summaries($conn, $memberId, 1)[0] ?? null;
    $comingUp = mc_coming_up($conn);
    $notices = [];
    if (access_table_exists($conn, 'church_announcements')) {
        $result = $conn->query("SELECT title, message FROM church_announcements WHERE status='Published' AND (publish_from IS NULL OR publish_from<=NOW()) AND (publish_until IS NULL OR publish_until>=NOW()) ORDER BY FIELD(priority,'Urgent','Important','Normal'), publish_from DESC, id DESC LIMIT 3");
        while ($result && $row = $result->fetch_assoc()) $notices[] = $row;
    }
    $hour = (int)church_now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $memberFirstName = explode(' ', trim((string)($member['full_name'] ?? ($_SESSION['full_name'] ?? 'Member'))))[0];
    // Shortcuts: page, icon, label, count to show, and whether it is about the Word.
    $tiles = [
        ['member/service-summary.php', 'fa-book-open', 'Service Summaries', 0, true],
        ['member/prayers.php', 'fa-praying-hands', 'Prayer Guide', 0, true],
        ['member/order-of-service.php', 'fa-list-ol', 'Order of Service', 0, true],
        ['member/hymns.php', 'fa-music', 'Church Songs', 0, true],
        ['member/services.php', 'fa-video', 'Live & Recorded', 0, true],
        ['member/notebook.php', 'fa-book', 'My Notebook', 0, true],
        ['member/events.php', 'fa-calendar-days', 'Church Events', 0, false],
        ['member/appointments.php', 'fa-calendar-check', 'Appointments', $pendingAppointmentCount, false],
        ['member/children.php', 'fa-child', 'My Children', 0, false],
        ['member/attendance.php', 'fa-clipboard-check', 'My Attendance', 0, false],
        ['member/event-certificates.php', 'fa-certificate', 'Certificates', $eventCertificateCount, false],
        ['member/projects.php', 'fa-building-columns', 'Projects', 0, false],
        ['member/tips.php?dept=health', 'fa-heart-pulse', 'Health Tips', 0, false],
        ['member/tips.php?dept=education', 'fa-graduation-cap', 'Education Tips', 0, false],
        ['member/giving.php', 'fa-handshake', 'Pledges & Support', 0, false],
        ['member/profile.php', 'fa-circle-user', 'My Profile', 0, false],
    ];

    include 'includes/header.php';
    include 'includes/sidebar.php';
    ?>
    <div class="main-content">
        <?php include 'includes/topbar.php'; ?>
        <div class="content-area member-dashboard">
            <?= showFlash(); ?>
            <div class="mh-greet">
                <div><h2><?= h($greeting . ', ' . $memberFirstName) ?></h2><p><?= church_now()->format('l, j F Y') ?></p></div>
                <span class="mh-no">Member No. <?= h((string)($member['member_no'] ?? '-')) ?></span>
            </div>

            <?php member_word_card($word, mc_word_reading($conn, $memberId)); ?>

            <div class="mh-columns">
                <section class="mh-panel mh-service">
                    <div class="mh-panel-head"><h3>From our last service</h3><a href="<?= h(BASE_URL . 'member/service-summary.php') ?>">All summaries</a></div>
                    <?php if ($latestService): ?>
                        <h4><?= h($latestService['theme'] !== '' ? $latestService['theme'] : $latestService['title']) ?></h4>
                        <p class="mh-meta"><?= h(implode(' · ', array_filter([date('l, j F', strtotime($latestService['service_date'])), $latestService['preacher']]))) ?></p>
                        <?php foreach (['readings' => 'Readings', 'lessons' => 'What we learnt', 'recommendations' => 'Live it this week'] as $key => $label): if ($latestService[$key] === '') continue; ?>
                            <h5><?= h($label) ?></h5><p><?= nl2br(h($latestService[$key])) ?></p>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="mh-empty">The summary of our last service will appear here once it is published.</p>
                    <?php endif; ?>
                </section>
                <div>
                    <section class="mh-panel">
                        <div class="mh-panel-head"><h3>Coming up</h3><a href="<?= h(BASE_URL . 'member/programs.php') ?>">All programs</a></div>
                        <?php if ($comingUp): ?><ul class="mh-list"><?php foreach ($comingUp as $item): ?>
                            <li><div class="mh-date"><b><?= date('j', strtotime($item['date'])) ?></b><span><?= date('M', strtotime($item['date'])) ?></span></div>
                                <div><strong><?= h((string)$item['title']) ?></strong><small><?= h(implode(' · ', array_filter([date('l', strtotime($item['date'])), $item['time'] ? date('g:i a', strtotime($item['time'])) : '', (string)$item['venue']]))) ?></small></div></li>
                        <?php endforeach; ?></ul><?php else: ?><p class="mh-empty">Nothing is planned yet.</p><?php endif; ?>
                    </section>
                    <?php if ($notices): ?>
                    <section class="mh-panel">
                        <div class="mh-panel-head"><h3>Church news</h3><a href="<?= h(BASE_URL . 'member/announcements.php') ?>">All news</a></div>
                        <ul class="mh-list"><?php foreach ($notices as $notice): ?>
                            <li><div><strong><?= h((string)$notice['title']) ?></strong><small><?= h(mb_strimwidth(trim(strip_tags((string)$notice['message'])), 0, 110, '…')) ?></small></div></li>
                        <?php endforeach; ?></ul>
                    </section>
                    <?php endif; ?>
                </div>
            </div>

            <?php foreach ([['Grow in the Word', true], ['My church life', false]] as [$heading, $isWord]): ?>
            <h3 class="mh-title"><?= h($heading) ?></h3>
            <nav class="mh-tiles" aria-label="<?= h($heading) ?>">
                <?php foreach ($tiles as [$page, $icon, $label, $count, $wordTile]): if ($wordTile !== $isWord) continue; ?>
                <a href="<?= h(BASE_URL . $page) ?>"<?= $wordTile ? ' class="word"' : '' ?>><i class="fas <?= h($icon) ?>" aria-hidden="true"></i><span><?= h($label) ?></span><?php if ($count > 0): ?><em><?= number_format($count) ?></em><?php endif; ?></a>
                <?php endforeach; ?>
            </nav>
            <?php endforeach; ?>
        </div>
    </div>
    <?php require_once 'includes/footer.php';
    exit;
}

$total_members   = numRows("SELECT id FROM members WHERE status='Active'");
$total_youth     = numRows("SELECT id FROM youth WHERE status='Active'");
$total_baptisms  = numRows("SELECT id FROM baptisms");
$total_ss        = numRows("SELECT id FROM sunday_school_pupils WHERE status='Active'");
$fu_count        = numRows("SELECT id FROM fathers_union WHERE status='Active'");
$mu_count        = numRows("SELECT id FROM mothers_union WHERE status='Active'");
$recent_members = mysqli_query($conn,"SELECT * FROM members ORDER BY created_at DESC LIMIT 6");
require_once 'includes/member-content-functions.php';
$dailyVerse = mc_dashboard_verses($conn, 1)[0] ?? null;
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main-content"><?php include 'includes/topbar.php'; ?><div class="content-area"><?= showFlash(); ?>
<div style="background:linear-gradient(135deg,#4a1e8f,#7b3fcf);border-radius:12px;color:#fff;padding:18px 24px;margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;"><div><h4 style="margin:0;font-weight:700;">Welcome back, <?= h(explode(' ', $_SESSION['full_name'] ?? 'Admin')[0]) ?></h4><small><?= date('l, d F Y') ?></small><?php if ($dailyVerse): ?><blockquote style="margin:10px 0 0;padding-left:12px;border-left:3px solid rgba(255,255,255,.5);font-style:italic;white-space:pre-wrap;max-width:720px;"><?= h((string)$dailyVerse['verse_text']) ?><footer style="margin-top:4px;font-style:normal;font-weight:700;font-size:13px;"><?= h((string)$dailyVerse['reference']) ?> <span style="font-weight:400;opacity:.8;">(<?= h((string)$dailyVerse['translation']) ?>)</span></footer></blockquote><?php endif; ?></div><i class="fas fa-church" style="font-size:42px;opacity:.25;"></i></div>
<div class="dashboard-stat-grid">
<?php foreach ([[$total_members,'Members','fa-users','#4a1e8f'],[$total_youth,'Youth','fa-user-friends','#6f42c1'],[$total_baptisms,'Baptisms','fa-water','#007bff'],[$total_ss,'Pupils','fa-child','#17a2b8'],[$fu_count,'Fathers','fa-male','#20c997'],[$mu_count,'Mothers','fa-female','#e83e8c']] as $stat): ?>
<div class="stat-card"><div class="stat-icon"><i class="fas <?= h($stat[2]) ?>"></i></div><div><div class="stat-number"><?= (int)$stat[0] ?></div><div class="stat-label"><?= h($stat[1]) ?></div></div></div>
<?php endforeach; ?></div>
<div class="card"><div class="card-header d-flex justify-content-between align-items-center"><span><i class="fas fa-users"></i> Recent Members</span><a href="<?= BASE_URL ?>members/index.php" class="btn btn-sm btn-primary"><i class="fas fa-user-plus"></i> Add</a></div><div class="card-body p-0"><table class="table table-sm mb-0"><tbody><?php while($m=mysqli_fetch_assoc($recent_members)): ?><tr><td style="width:50px"><span class="avatar-sm"><?= h(strtoupper(substr(trim((string)$m['full_name']),0,1))) ?></span></td><td><strong><?= h((string)$m['full_name']) ?></strong><br><small class="text-muted"><?= h((string)$m['member_no']) ?></small></td><td><small class="text-muted"><?= h((string)($m['department']??'')) ?></small></td></tr><?php endwhile; ?></tbody></table></div><div class="card-footer"><a href="<?= BASE_URL ?>members/">View all members <i class="fas fa-arrow-right"></i></a></div></div>
<div class="card mt-3"><div class="card-header"><i class="fas fa-bolt"></i> Quick Actions</div><div class="card-body"><div class="row"><?php foreach ([['members/index.php','fa-user-plus','Add Member','#4a1e8f'],['baptism/index.php','fa-water','Baptism','#007bff'],['sunday_school/index.php','fa-child','Enrol Pupil','#17a2b8'],['attendance/index.php','fa-clipboard-check','Attendance','#d4a017']] as $q): ?><div class="col-md-3 col-6 mb-2"><a href="<?= BASE_URL.h($q[0]) ?>" class="btn btn-block text-white" style="background:<?= h($q[3]) ?>"><i class="fas <?= h($q[1]) ?>"></i> <?= h($q[2]) ?></a></div><?php endforeach; ?></div></div></div>
</div></div><?php require_once 'includes/footer.php'; ?>
