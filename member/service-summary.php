<?php
declare(strict_types=1);
$pageTitle = 'Service Summaries';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../includes/member-content-functions.php';
require_permission('member.services.view');

$summaries = mc_service_summaries($conn, current_member_id(), 50);
include __DIR__ . '/../includes/sidebar.php';
?>
<link rel="stylesheet" href="<?= mp_h(BASE_URL . 'assets/css/member-word.css') ?>">
<div class="main-content"><?php include __DIR__ . '/../includes/topbar.php'; ?><div class="content-area">
<div class="page-header"><div><h2><i class="fas fa-book-open"></i> Service Summaries</h2><p class="text-muted">The readings, the message and how to live it through the week.</p></div></div>
<?php if (!$summaries): ?><div class="alert alert-info">No service summaries have been published yet.</div><?php endif; ?>
<?php foreach ($summaries as $i => $s): ?>
<details class="word-card"<?= $i === 0 ? ' open' : '' ?>>
    <summary><?= mp_h($s['theme'] !== '' ? $s['theme'] : $s['title']) ?> <span><?= mp_h(mp_date($s['service_date'], 'l, j F Y')) ?></span></summary>
    <p class="word-ref"><span><?= mp_h(implode(' · ', array_filter([$s['title'], $s['preacher'] !== '' ? 'Preacher: ' . $s['preacher'] : '']))) ?></span></p>
    <?php foreach (['readings' => 'Readings', 'lessons' => 'What we learnt', 'recommendations' => 'Live it this week'] as $key => $label): if ($s[$key] === '') continue; ?>
    <h4><?= mp_h($label) ?></h4><p><?= nl2br(mp_h($s[$key])) ?></p>
    <?php endforeach; ?>
    <div class="word-actions"><?php if ($s['recording_url'] !== ''): ?><a class="btn btn-primary btn-sm" href="<?= mp_h($s['recording_url']) ?>" target="_blank" rel="noopener"><i class="fas fa-play"></i> Watch or listen</a><?php endif; ?><a class="btn btn-outline-primary btn-sm" href="notebook.php"><i class="fas fa-pen"></i> Write a note</a></div>
</details>
<?php endforeach; ?>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
