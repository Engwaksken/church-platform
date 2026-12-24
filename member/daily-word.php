<?php
declare(strict_types=1);
$pageTitle = 'Word for Today';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../includes/member-content-functions.php';
require_permission('member.worship.view');

$verses = mc_dashboard_verses($conn, 31);
$today = array_shift($verses);
include __DIR__ . '/../includes/sidebar.php';
?>
<link rel="stylesheet" href="<?= mp_h(BASE_URL . 'assets/css/member-word.css') ?>">
<div class="main-content"><?php include __DIR__ . '/../includes/topbar.php'; ?><div class="content-area">
<div class="page-header"><div><h2><i class="fas fa-book-bible"></i> Word for Today</h2><p class="text-muted">Read it, think about it, and pray with it today.</p></div></div>
<?php if (!$today): ?>
<div class="alert alert-info">No verses have been published yet. Please check again soon.</div>
<?php else: ?>
<article class="word-card word-today">
    <small><?= mp_h(church_now()->format('l, j F Y')) ?></small>
    <blockquote><?= mp_h($today['verse_text']) ?></blockquote>
    <p class="word-ref"><?= mp_h($today['reference']) ?> <span>(<?= mp_h($today['translation']) ?>)</span></p>
    <?php if ($today['reflection'] !== ''): ?><h4>Reflection</h4><p><?= nl2br(mp_h($today['reflection'])) ?></p><?php endif; ?>
    <?php if ($today['prayer_point'] !== ''): ?><h4>Prayer</h4><p><?= nl2br(mp_h($today['prayer_point'])) ?></p><?php endif; ?>
    <div class="word-actions"><a class="btn btn-primary btn-sm" href="notebook.php"><i class="fas fa-pen"></i> Write what you learnt</a><a class="btn btn-outline-primary btn-sm" href="prayers.php"><i class="fas fa-praying-hands"></i> Prayer Guide</a></div>
</article>
<?php if ($verses): ?><h3 class="word-heading">More verses</h3><?php endif; ?>
<?php foreach ($verses as $verse): ?>
<details class="word-card">
    <summary><?= mp_h($verse['reference']) ?><?php if ($verse['display_date']): ?> <span><?= mp_h(mp_date($verse['display_date'])) ?></span><?php endif; ?></summary>
    <blockquote><?= mp_h($verse['verse_text']) ?></blockquote>
    <p class="word-ref"><span><?= mp_h($verse['translation']) ?></span></p>
    <?php if ($verse['reflection'] !== ''): ?><h4>Reflection</h4><p><?= nl2br(mp_h($verse['reflection'])) ?></p><?php endif; ?>
    <?php if ($verse['prayer_point'] !== ''): ?><h4>Prayer</h4><p><?= nl2br(mp_h($verse['prayer_point'])) ?></p><?php endif; ?>
</details>
<?php endforeach; endif; ?>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
