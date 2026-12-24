<?php
declare(strict_types=1);

/**
 * The Word for Today card on the member home and Word for Today pages: verse, reflection, prayer, sharing,
 * the "I have read it" button and the member's week. Needs includes/member-content-functions.php.
 */
function member_word_card(array $word, ?array $reading, bool $linkToMore = true): void
{
    $e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    $share = '"' . $word['verse_text'] . '" - ' . $word['reference'] . ' (' . $word['translation'] . ')';
    if (empty($_SESSION['word_csrf'])) $_SESSION['word_csrf'] = bin2hex(random_bytes(32));
    ?>
    <section class="mw-hero">
        <div class="mw-hero-main">
            <span class="mw-tag"><i class="fas fa-book-bible" aria-hidden="true"></i> The Word for Today</span>
            <blockquote><?= $e($word['verse_text']) ?></blockquote>
            <p class="mw-ref"><?= $e($word['reference']) ?> <span><?= $e($word['translation']) ?></span></p>
            <div class="mw-actions">
                <a class="mw-pill" href="https://wa.me/?text=<?= rawurlencode($share) ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> Share</a>
                <button type="button" class="mw-pill" data-copy-word="<?= $e($share) ?>"><i class="fas fa-copy" aria-hidden="true"></i> <span>Copy</span></button>
                <a class="mw-pill" href="<?= $e(BASE_URL . 'member/notebook.php') ?>"><i class="fas fa-pen" aria-hidden="true"></i> Write a note</a>
                <?php if ($linkToMore): ?><a class="mw-pill" href="<?= $e(BASE_URL . 'member/daily-word.php') ?>"><i class="fas fa-book-open" aria-hidden="true"></i> More verses</a><?php endif; ?>
            </div>
        </div>
        <?php if ($word['reflection'] !== '' || $word['prayer_point'] !== ''): ?>
        <div class="mw-hero-side">
            <?php if ($word['reflection'] !== ''): ?><h4><i class="fas fa-lightbulb" aria-hidden="true"></i> Think about it</h4><p><?= nl2br($e($word['reflection'])) ?></p><?php endif; ?>
            <?php if ($word['prayer_point'] !== ''): ?><h4><i class="fas fa-praying-hands" aria-hidden="true"></i> Pray</h4><p><?= nl2br($e($word['prayer_point'])) ?></p><?php endif; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php if ($reading): ?>
    <section class="mw-week">
        <div class="mw-week-text">
            <strong><?= $e($reading['message']) ?></strong>
            <span>Your week in the Word</span>
        </div>
        <ol class="mw-days">
            <?php foreach ($reading['week'] as $day): ?>
            <li class="<?= $day['read'] ? 'read' : '' ?><?= $day['today'] ? ' today' : '' ?>"><span><?= $day['read'] ? '<i class="fas fa-check" aria-hidden="true"></i>' : '' ?></span><small><?= $e(date('D', strtotime($day['date']))) ?></small><b class="mw-sr"><?= $day['read'] ? 'read' : 'not read' ?></b></li>
            <?php endforeach; ?>
        </ol>
        <?php if ($reading['read_today']): ?>
        <span class="mw-done"><i class="fas fa-circle-check" aria-hidden="true"></i> Read today</span>
        <?php else: ?>
        <form method="post" action="<?= $e(BASE_URL . 'member/daily-word.php') ?>">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['word_csrf']) ?>">
            <input type="hidden" name="back" value="<?= $linkToMore ? 'home' : 'word' ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-check" aria-hidden="true"></i> I have read it</button>
        </form>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <script>
    document.querySelectorAll('[data-copy-word]').forEach(function (button) {
        button.addEventListener('click', function () {
            const label = button.querySelector('span');
            const text = button.dataset.copyWord;
            const done = function (ok) { label.textContent = ok ? 'Copied' : 'Could not copy'; setTimeout(function () { label.textContent = 'Copy'; }, 2000); };
            if (navigator.clipboard) navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(false); });
            else done(false);
        });
    });
    </script>
    <?php
}
