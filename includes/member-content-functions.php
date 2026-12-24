<?php
declare(strict_types=1);

/**
 * Shared rules for member-facing church content: Health/Education department tips,
 * dashboard Bible verses, Orders of Service and Church Songs.
 * Tables are created by database/member_content.sql.
 */

const MC_STATUSES = ['Draft', 'Published'];
const MC_COPYRIGHT_STATUSES = ['Not Entered', 'Public Domain', 'Licensed', 'Permission Granted'];

function mc_tip_departments(): array
{
    return [
        'health'    => ['label' => 'Health Department',    'short' => 'Health Tips',    'icon' => 'fa-heart-pulse',      'permission' => 'health_tips.manage'],
        'education' => ['label' => 'Education Department', 'short' => 'Education Tips', 'icon' => 'fa-graduation-cap', 'permission' => 'education_tips.manage'],
    ];
}

function mc_valid_department(string $department): bool
{
    return array_key_exists($department, mc_tip_departments());
}

function mc_can_manage_tips(string $department): bool
{
    $departments = mc_tip_departments();
    return isset($departments[$department]) && current_user_can($departments[$department]['permission']);
}

/** Department keys the current user may manage, in display order. */
function mc_manageable_departments(): array
{
    return array_values(array_filter(array_keys(mc_tip_departments()), 'mc_can_manage_tips'));
}

/** Recognized languages used by communities in Uganda. */
function mc_ugandan_languages(): array
{
    return ['Acholi','Alur','Ateso','Dhopadhola (Japadhola)','English','Ik','Kakwa','Karamojong (Ngakarimojong)','Kebu','Kumam','Kupsabiny (Sebei)','Lango','Lugbara','Luganda','Lugisu (Lumasaba)','Lunyole (Nyole)','Lusoga',"Ma'di",'Nubi','Nyangia','Runyankole','Rukiga','Runyoro','Rutooro','Samia','Other'];
}

/** Worship resource pages, keyed by page, with the permission that manages each. */
function mc_worship_pages(): array
{
    return [
        'verses'           => ['label' => 'Bible Verses',     'icon' => 'fa-book-bible',  'href' => 'verses.php',           'permission' => 'bible_verses.manage'],
        'prayers'          => ['label' => 'Church Prayers',   'icon' => 'fa-praying-hands','href' => 'prayers.php',          'permission' => 'prayers.manage'],
        'order_of_service' => ['label' => 'Order of Service', 'icon' => 'fa-list-ol',     'href' => 'order-of-service.php', 'permission' => 'order_of_service.manage'],
        'hymns'            => ['label' => 'Church Songs',     'icon' => 'fa-music',       'href' => 'hymns.php',            'permission' => 'hymns.manage'],
    ];
}

/** Tabs linking the worship resource pages the current user may manage. */
function mc_worship_tabs(string $active): void
{
    $pages = array_filter(mc_worship_pages(), fn($p) => current_user_can($p['permission']));
    if (count($pages) < 2) return;
    echo '<div class="mc-tabs">';
    foreach ($pages as $key => $p) {
        echo '<a class="' . ($key === $active ? 'active' : '') . '" href="' . htmlspecialchars($p['href'], ENT_QUOTES, 'UTF-8') . '"><i class="fas ' . htmlspecialchars($p['icon'], ENT_QUOTES, 'UTF-8') . '"></i> ' . htmlspecialchars($p['label'], ENT_QUOTES, 'UTF-8') . '</a>';
    }
    echo '</div>';
}

function mc_tables_ready(mysqli $conn, array $tables): bool
{
    foreach ($tables as $table) {
        if (!access_table_exists($conn, $table)) return false;
    }
    return true;
}

/** Trimmed POST text; throws when required and empty or longer than $max characters. */
function mc_post_text(string $key, string $label, int $max, bool $required = false): string
{
    $value = trim(str_replace("\r\n", "\n", (string)($_POST[$key] ?? '')));
    if ($required && $value === '') throw new RuntimeException($label . ' is required.');
    if (mb_strlen($value) > $max) throw new RuntimeException($label . ' must be ' . number_format($max) . ' characters or fewer.');
    return $value;
}

function mc_post_status(): string
{
    $status = (string)($_POST['status'] ?? 'Draft');
    return in_array($status, MC_STATUSES, true) ? $status : 'Draft';
}

function mc_post_date(string $key, string $label, bool $required = false): ?string
{
    $value = trim((string)($_POST[$key] ?? ''));
    if ($value === '') {
        if ($required) throw new RuntimeException($label . ' is required.');
        return null;
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) throw new RuntimeException('Enter a valid ' . strtolower($label) . '.');
    return $value;
}

function mc_post_time(string $key, string $label): ?string
{
    $value = trim((string)($_POST[$key] ?? ''));
    if ($value === '') return null;
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value)) throw new RuntimeException('Enter a valid ' . strtolower($label) . '.');
    return strlen($value) === 5 ? $value . ':00' : $value;
}

/**
 * Publication date to store after a save: set when content becomes Published,
 * kept while it stays Published, and cleared when it is unpublished.
 */
function mc_published_at(string $newStatus, ?string $oldStatus, ?string $oldPublishedAt): ?string
{
    if ($newStatus !== 'Published') return null;
    if ($oldStatus === 'Published' && $oldPublishedAt) return $oldPublishedAt;
    return date('Y-m-d H:i:s');
}

function mc_format_date(?string $value, string $format = 'd M Y'): string
{
    $value = trim((string)$value);
    if ($value === '' || str_starts_with($value, '0000-00-00')) return '-';
    $timestamp = strtotime($value);
    return $timestamp === false ? '-' : date($format, $timestamp);
}

/** Published verses that may be shown today, newest scheduled first, undated ones last. */
function mc_published_verses(mysqli $conn): array
{
    if (!access_table_exists($conn, 'bible_verses')) return [];
    $result = $conn->query(
        "SELECT * FROM bible_verses
         WHERE status='Published' AND (display_date IS NULL OR display_date<='" . church_now()->format('Y-m-d') . "')
         ORDER BY display_date IS NULL, display_date DESC, published_at DESC, id DESC"
    );
    $verses = [];
    while ($result && $row = $result->fetch_assoc()) {
        // reflection and prayer_point are added by database/word_and_finance_access.sql.
        $verses[] = [
            'id' => (int)$row['id'],
            'reference' => (string)$row['reference'],
            'verse_text' => (string)$row['verse_text'],
            'translation' => (string)$row['translation'],
            'display_date' => $row['display_date'],
            'reflection' => trim((string)($row['reflection'] ?? '')),
            'prayer_point' => trim((string)($row['prayer_point'] ?? '')),
        ];
    }
    return $verses;
}

/**
 * The Word for today: the verse scheduled for today or, when none is, a different one each day from the
 * undated verses (or the earlier scheduled ones), so members always have something new to read.
 */
function mc_daily_word(mysqli $conn, ?array $verses = null): ?array
{
    $verses ??= mc_published_verses($conn);
    $today = church_now()->format('Y-m-d');
    foreach ($verses as $verse) if ($verse['display_date'] === $today) return $verse;
    $pool = array_values(array_filter($verses, fn($v) => $v['display_date'] === null)) ?: $verses;
    if (!$pool) return null;
    usort($pool, fn($a, $b) => $a['id'] <=> $b['id']);
    $day = (int)(new DateTimeImmutable('1970-01-01'))->diff(new DateTimeImmutable($today))->days;
    return $pool[$day % count($pool)];
}

/** Verses for the dashboards and the app: the Word for today first, then other recent ones. */
function mc_dashboard_verses(mysqli $conn, int $limit = 3): array
{
    $verses = mc_published_verses($conn);
    $today = mc_daily_word($conn, $verses);
    if ($today === null) return [];
    $others = array_filter($verses, fn($v) => $v['id'] !== $today['id']);
    return array_slice(array_merge([$today], array_values($others)), 0, $limit);
}

/**
 * Summaries of past services for members, newest first: theme, readings, lessons and recommendations.
 * Drafts, cancelled services and services for departments the member is not in are left out.
 */
function mc_service_summaries(mysqli $conn, int $memberId, int $limit = 20): array
{
    if (!access_table_exists($conn, 'church_services')) return [];
    $columns = [];
    $result = $conn->query('SHOW COLUMNS FROM church_services');
    while ($result && $row = $result->fetch_assoc()) $columns[(string)$row['Field']] = true;

    $audience = '';
    if (isset($columns['audience']) && access_table_exists($conn, 'church_service_departments') && access_table_exists($conn, 'department_members')) {
        $audience = " AND (s.audience<>'Selected Departments' OR EXISTS (SELECT 1 FROM church_service_departments sd
            JOIN department_members dm ON dm.dept_id=sd.department_id WHERE sd.service_id=s.id AND dm.member_id=" . $memberId . '))';
    }
    $result = $conn->query("SELECT s.* FROM church_services s
        WHERE s.service_date<='" . church_now()->format('Y-m-d') . "' AND s.status NOT IN ('Draft','Cancelled','Upcoming')$audience
        ORDER BY s.service_date DESC, s.service_time DESC, s.id DESC LIMIT 200");
    $summaries = [];
    while ($result && $row = $result->fetch_assoc()) {
        $recording = trim((string)($row['recording_path'] ?? $row['recording_link'] ?? ''));
        if ($recording !== '' && !preg_match('~^https?://~i', $recording)) $recording = BASE_URL . ltrim($recording, '/');
        $summary = [
            'id' => (int)$row['id'],
            'title' => (string)$row['service_title'],
            'service_type' => (string)($row['service_type'] ?? ''),
            'service_date' => (string)$row['service_date'],
            'preacher' => trim((string)($row['preacher'] ?? '')),
            'theme' => trim((string)($row['theme'] ?? '')),
            'readings' => trim((string)($row['readings'] ?? '')),
            'lessons' => trim((string)($row['lessons_learnt'] ?? '')),
            'recommendations' => trim((string)($row['recommendations'] ?? $row['recommendation_message'] ?? '')),
            'recording_url' => $recording,
        ];
        if ($summary['theme'] . $summary['readings'] . $summary['lessons'] . $summary['recommendations'] === '') continue;
        $summaries[] = $summary;
        if (count($summaries) >= $limit) break;
    }
    return $summaries;
}

/** Rows of a query about one member. */
function mc_member_rows(mysqli $conn, string $sql, int $memberId): array
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) throw new RuntimeException($conn->error);
    $stmt->bind_param('i', $memberId);
    if (!$stmt->execute()) throw new RuntimeException($stmt->error);
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/** What a member gave to projects and fundraising campaigns, newest first (My Pledges & Support, and the app). */
function mc_project_contributions(mysqli $conn, int $memberId): array
{
    $rows = [];
    if (access_table_exists($conn, 'contributions') && access_table_exists($conn, 'projects')) {
        $rows = mc_member_rows($conn, "SELECT c.contributed_on AS date, COALESCE(pr.name,'Church project') AS project, c.amount, c.payment_method, c.receipt_no
            FROM contributions c LEFT JOIN projects pr ON pr.id=c.project_id WHERE c.member_id=?", $memberId);
    }
    if (access_table_exists($conn, 'fundraising_collections') && access_table_exists($conn, 'fundraising')) {
        $rows = array_merge($rows, mc_member_rows($conn, "SELECT fc.collection_date AS date, COALESCE(f.title,'Fundraising') AS project, fc.amount, fc.payment_method, fc.receipt_no
            FROM fundraising_collections fc LEFT JOIN fundraising f ON f.id=fc.campaign_id WHERE fc.member_id=?", $memberId));
    }
    usort($rows, fn($a, $b) => strcmp((string)$b['date'], (string)$a['date']));
    return $rows;
}

/** A member's event pledges and the event fees they paid, newest first. Needs includes/pledge-types.php. */
function mc_event_contributions(mysqli $conn, int $memberId): array
{
    $rows = [];
    if (access_table_exists($conn, 'pledges') && pledge_types_ready($conn)) {
        [$typeSelect, $typeJoin] = pledge_purpose_sql($conn);
        foreach (mc_member_rows($conn, "SELECT p.pledge_date, p.pledge_reason, p.amount_pledged, p.amount_paid $typeSelect
            FROM pledges p $typeJoin WHERE p.member_id=? AND p.pledge_type='Event' AND p.status<>'Cancelled'", $memberId) as $p) {
            $rows[] = ['date' => $p['pledge_date'], 'event' => pledge_purpose($p), 'type' => 'Pledge', 'amount_pledged' => $p['amount_pledged'], 'amount_paid' => $p['amount_paid']];
        }
    }
    if (access_table_exists($conn, 'event_attendance') && access_table_exists($conn, 'events')) {
        $column = $conn->query("SHOW COLUMNS FROM event_attendance LIKE 'amount_paid'");
        if ($column && $column->num_rows > 0) {
            foreach (mc_member_rows($conn, 'SELECT e.event_date, e.title, ea.amount_paid FROM event_attendance ea JOIN events e ON e.id=ea.event_id
                WHERE ea.member_id=? AND ea.amount_paid>0', $memberId) as $fee) {
                $rows[] = ['date' => $fee['event_date'], 'event' => $fee['title'], 'type' => 'Event fee', 'amount_pledged' => '', 'amount_paid' => $fee['amount_paid']];
            }
        }
    }
    usort($rows, fn($a, $b) => strcmp((string)$b['date'], (string)$a['date']));
    return $rows;
}
