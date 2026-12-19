<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function json_out(bool $ok, string $message, mixed $data = null, int $status = 200): never {
    http_response_code($status);
    echo json_encode([
        'success' => $ok,
        'message' => $message,
        'data' => $data,
        'errors' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function relative_time_utc(string $ts, int $now): string {
    $t = strtotime($ts . ' UTC');
    if ($t === false) {
        return '';
    }
    $diff = max(0, $now - $t);
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return (int)floor($diff / 60) . 'm';
    }
    if ($diff < 86400) {
        return (int)floor($diff / 3600) . 'h';
    }
    if ($diff < 604800) {
        return (int)floor($diff / 86400) . 'd';
    }
    return gmdate('M j', $t);
}

function resolve_actor_photo(?string $raw): ?string {
    if (!$raw) {
        return null;
    }
    $clean = ltrim(str_replace('\\', '/', $raw), '/');
    if ($clean === '' || str_contains($clean, '..')) {
        return null;
    }
    $abs = __DIR__ . '/../' . $clean;
    if (is_file($abs)) {
        return $clean;
    }
    return null;
}

function resolve_icon_type(string $kind, ?string $actorRole): string {
    if ($kind === 'connection_request' || $kind === 'connection_accepted') {
        return 'connection';
    }
    if ($kind === 'post_like') {
        return 'like';
    }
    if ($kind === 'post_comment' || $kind === 'comment_reply') {
        return 'comment';
    }
    if ($kind === 'mention') {
        return 'mention';
    }
    if (str_starts_with($kind, 'job_')) {
        return 'job';
    }
    if (str_starts_with($kind, 'research_')) {
        return 'research';
    }
    if ($kind === 'alumni_interaction' || $kind === 'faculty_interaction' || in_array($actorRole, ['alumni', 'faculty'], true)) {
        return 'alumni_faculty';
    }
    if (str_starts_with($kind, 'event_')) {
        return 'event';
    }
    return 'comment';
}

function resolve_target_url(array $row, ?int $actorId): string {
    $normalize = static function (string $u): string {
        $u = trim($u);
        if ($u === '') {
            return 'index.php?page=feed';
        }
        if (str_starts_with($u, '?')) {
            return 'index.php' . $u;
        }
        return $u;
    };

    if (!empty($row['link_url'])) {
        return $normalize((string)$row['link_url']);
    }
    $kind = (string)($row['kind'] ?? '');
    $type = (string)($row['target_type'] ?? '');
    $tid = (int)($row['target_id'] ?? 0);

    if ($kind === 'connection_request') {
        return $normalize(url('network'));
    }
    if ($kind === 'connection_accepted' && $actorId) {
        return $normalize(url('profile', ['id' => $actorId]));
    }
    if ($type === 'user' && $tid > 0) {
        return $normalize(url('profile', ['id' => $tid]));
    }
    if ($type === 'post') {
        return $normalize(url('feed') . ($tid > 0 ? '#post-' . $tid : ''));
    }
    if ($type === 'job') {
        if ($kind === 'job_application') {
            return $normalize(url('applications'));
        }
        return $normalize($tid > 0 ? url('jobs', ['apply_id' => $tid]) : url('jobs'));
    }
    if ($type === 'research') {
        if ($kind === 'research_application') {
            return $normalize(url('applications'));
        }
        return $normalize($tid > 0 ? url('research', ['apply_id' => $tid]) : url('research'));
    }
    if ($type === 'project') {
        if ($kind === 'project_request') {
            return $normalize(url('applications'));
        }
        return $normalize($tid > 0 ? url('projects', ['apply_id' => $tid]) : url('projects'));
    }
    if ($type === 'event') {
        return $normalize(url('events'));
    }
    return $normalize(url('feed'));
}

try {
    $u = current_user();
    if (!$u) {
        json_out(false, 'Sign in required.', null, 401);
    }
    $uid = (int)$u['id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $raw = file_get_contents('php://input');
        $body = (is_string($raw) && $raw !== '') ? (json_decode($raw, true) ?: []) : [];
        $csrfToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? ($body['csrf'] ?? '')));
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
            json_out(false, 'Session expired. Reload and try again.', null, 419);
        }

        $op = (string)($_POST['op'] ?? ($body['op'] ?? ''));
        if ($op === 'mark_read') {
            $id = (int)($_POST['id'] ?? ($body['id'] ?? 0));
            if ($id > 0) {
                db()->prepare("UPDATE notifications SET status='read' WHERE id=? AND user_id=?")->execute([$id, $uid]);
            }
            $ucStmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND status='unread'");
            $ucStmt->execute([$uid]);
            json_out(true, 'Marked as read.', ['unread_count' => (int)$ucStmt->fetchColumn()]);
        }

        if ($op === 'mark_all_read') {
            db()->prepare("UPDATE notifications SET status='read' WHERE user_id=? AND status='unread'")->execute([$uid]);
            json_out(true, 'All notifications marked as read.', ['unread_count' => 0]);
        }

        if ($op === 'save_prefs') {
            $incoming = $_POST['prefs'] ?? ($body['prefs'] ?? []);
            if (!is_array($incoming)) {
                json_out(false, 'Invalid notification preferences.', null, 400);
            }
            $clean = [];
            foreach (['connection_requests', 'post_likes', 'comments_mentions', 'job_research', 'alumni_faculty'] as $k) {
                $clean[$k] = !empty($incoming[$k]);
            }
            db()->prepare('UPDATE users SET notification_prefs=? WHERE id=?')
                ->execute([json_encode($clean), $uid]);
            json_out(true, 'Notification settings saved.', ['prefs' => $clean]);
        }

        json_out(false, 'Unsupported notification operation.', null, 400);
    }

    $filter = ($_GET['filter'] ?? 'all') === 'unread' ? 'unread' : 'all';
    $limit = max(5, min(60, (int)($_GET['limit'] ?? 35)));

    $sql = "SELECT n.id, n.kind, n.body, n.target_type, n.target_id, n.actor_user_id, n.link_url, n.status, n.created_at,
                   COALESCE(
                     n.actor_user_id,
                     CASE
                       WHEN n.target_type = 'user' THEN n.target_id
                       WHEN n.target_type = 'job' THEN (SELECT j.poster_user_id FROM jobs j WHERE j.id = n.target_id LIMIT 1)
                       WHEN n.target_type = 'research' THEN (SELECT r.owner_user_id FROM research_opportunities r WHERE r.id = n.target_id LIMIT 1)
                       WHEN n.target_type = 'project' THEN (SELECT pr.owner_user_id FROM projects pr WHERE pr.id = n.target_id LIMIT 1)
                       WHEN n.target_type = 'post' THEN (SELECT po.user_id FROM posts po WHERE po.id = n.target_id LIMIT 1)
                       ELSE NULL
                     END
                   ) AS resolved_actor_id
            FROM notifications n
            WHERE n.user_id = ?";
    if ($filter === 'unread') {
        $sql .= " AND n.status = 'unread'";
    }
    $sql .= " ORDER BY n.created_at DESC, n.id DESC LIMIT " . $limit;

    $stmt = db()->prepare($sql);
    $stmt->execute([$uid]);
    $rawRows = $stmt->fetchAll();

    $actorIds = [];
    foreach ($rawRows as $r) {
        $aid = (int)($r['resolved_actor_id'] ?? 0);
        if ($aid > 0) {
            $actorIds[$aid] = true;
        }
    }

    $actors = [];
    if ($actorIds) {
        $placeholders = implode(',', array_fill(0, count($actorIds), '?'));
        $aSql = "SELECT u.id, u.name, u.role, COALESCE(sp.photo_path, ap.photo_path, fp.photo_path) AS photo_path
                 FROM users u
                 LEFT JOIN student_profiles sp ON sp.user_id = u.id
                 LEFT JOIN alumni_profiles ap ON ap.user_id = u.id
                 LEFT JOIN faculty_profiles fp ON fp.user_id = u.id
                 WHERE u.id IN ($placeholders)";
        $aStmt = db()->prepare($aSql);
        $aStmt->execute(array_keys($actorIds));
        foreach ($aStmt->fetchAll() as $a) {
            $actors[(int)$a['id']] = $a;
        }
    }

    $now = time();
    $todayYmd = gmdate('Y-m-d', $now);
    $items = [];
    foreach ($rawRows as $r) {
        $aid = (int)($r['resolved_actor_id'] ?? 0);
        $actor = $actors[$aid] ?? null;
        $actorName = $actor ? (string)$actor['name'] : 'UIU Connect';
        $actorRole = $actor ? (string)$actor['role'] : null;
        $photo = $actor ? resolve_actor_photo($actor['photo_path'] ?? null) : null;
        $createdAt = (string)$r['created_at'];
        $ts = strtotime($createdAt . ' UTC') ?: $now;
        $isUnread = ($r['status'] ?? 'unread') === 'unread';

        $group = 'earlier';
        if ($isUnread && ($now - $ts) <= 7200) {
            $group = 'new';
        } elseif (substr($createdAt, 0, 10) === $todayYmd) {
            $group = 'today';
        }

        $items[] = [
            'id' => (int)$r['id'],
            'kind' => (string)$r['kind'],
            'body' => (string)$r['body'],
            'status' => (string)$r['status'],
            'is_unread' => $isUnread,
            'group' => $group,
            'time_ago' => relative_time_utc($createdAt, $now),
            'created_at' => $createdAt,
            'actor_id' => $aid > 0 ? $aid : null,
            'actor_name' => $actorName,
            'actor_role' => $actorRole,
            'actor_initial' => mb_strtoupper(mb_substr($actorName, 0, 1)),
            'actor_photo' => $photo,
            'target_type' => $r['target_type'],
            'target_id' => $r['target_id'] ? (int)$r['target_id'] : null,
            'target_url' => resolve_target_url($r, $aid > 0 ? $aid : null),
            'icon_type' => resolve_icon_type((string)$r['kind'], $actorRole),
        ];
    }

    $ucStmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND status='unread'");
    $ucStmt->execute([$uid]);
    $unreadCount = (int)$ucStmt->fetchColumn();

    json_out(true, 'OK', [
        'notifications' => $items,
        'unread_count' => $unreadCount,
        'unread_messages_count' => unread_messages_count($uid),
        'prefs' => notification_prefs($uid),
    ]);
} catch (Throwable $e) {
    json_out(false, 'Unable to load notifications.', null, 500);
}
