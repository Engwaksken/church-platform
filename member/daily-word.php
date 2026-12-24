<?php
declare(strict_types=1);
$pageTitle = 'Word for Today';
require_once __DIR__ . '/../config/config.php';
requireLogin();
require_once __DIR__ . '/../includes/member-content-functions.php';

// "I have read it" on this page and the home page.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (is_member_user() && hash_equals((string)($_SESSION['word_csrf'] ?? ''), (string)($_POST['csrf_token'] ?? '')) && !empty($_SESSION['word_csrf'])) {
        mc_mark_word_read($conn, current_member_id());
    }
    redirect(BASE_URL . (($_POST['back'] ?? '') === 'home' ? 'dashboard.php' : 'member/daily-word.php'));
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../includes/member-word-card.php';
require_permission('member.worship.view');

$verses = mc_dashboard_verses($conn, 31);
$today = array_shift($verses);
include __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content"><?php include __DIR__ . '/../includes/topbar.php'; ?><div class="content-area">
<div class="page-header"><div><h2><i class="fas fa-book-bible"></i> Word for Today</h2><p class="text-muted">Read it, think about it, and pray with it today.</p></div></div>
<?php member_word_card($today, mc_word_reading($conn, current_member_id()), false); ?>
<?php if ($verses): ?><h3 class="mh-title">More verses</h3><?php endif; ?>
<?php foreach ($verses as $verse): ?>
<details class="word-card">
    <summary><?= mp_h($verse['reference']) ?><?php if ($verse['display_date']): ?> <span><?= mp_h(mp_date($verse['display_date'])) ?></span><?php endif; ?></summary>
    <blockquote><?= mp_h($verse['verse_text']) ?></blockquote>
    <p class="word-ref"><span><?= mp_h($verse['translation']) ?></span></p>
    <?php if ($verse['reflection'] !== ''): ?><h4>Reflection</h4><p><?= nl2br(mp_h($verse['reflection'])) ?></p><?php endif; ?>
    <?php if ($verse['prayer_point'] !== ''): ?><h4>Prayer</h4><p><?= nl2br(mp_h($verse['prayer_point'])) ?></p><?php endif; ?>
</details>
<?php endforeach; ?>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
