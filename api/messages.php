<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function msg_json(bool $ok, string $message, mixed $data = null, int $status = 200): never {
    http_response_code($status);
    echo json_encode([
        'success' => $ok,
        'message' => $message,
        'data' => $data,
        'errors' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function wa_format_time(string $ts): string {
    $t = strtotime($ts . ' UTC');
    return $t !== false ? gmdate('H:i', $t) : '';
}

function wa_format_date_label(string $ts): string {
    $t = strtotime($ts . ' UTC');
    if ($t === false) {
        return '';
    }
    $ymd = gmdate('Y-m-d', $t);
    $today = gmdate('Y-m-d');
    $yesterday = gmdate('Y-m-d', strtotime('-1 day'));
    if ($ymd === $today) {
        return 'Today';
    }
    if ($ymd === $yesterday) {
        return 'Yesterday';
    }
    return gmdate('M j, Y', $t);
}

try {
    $u = current_user();
    if (!$u || $u['status'] !== 'active') {
        msg_json(false, 'Sign in required.', null, 401);
    }
    $uid = (int)$u['id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $raw = file_get_contents('php://input');
        $jsonBody = (is_string($raw) && $raw !== '') ? (json_decode($raw, true) ?: []) : [];
        $csrfToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? ($jsonBody['csrf'] ?? '')));
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
            msg_json(false, 'Session expired. Reload and try again.', null, 419);
        }

        throttle('message:' . $uid, 45, 60);
        $cid = (int)($_POST['conversation_id'] ?? ($jsonBody['conversation_id'] ?? 0));
        $bodyText = trim((string)($_POST['body'] ?? ($jsonBody['body'] ?? '')));
        if ($cid <= 0 || $bodyText === '') {
            msg_json(false, 'Message cannot be empty.', null, 400);
        }
        if (mb_strlen($bodyText) > 2000) {
            msg_json(false, 'Message is too long (max 2000 characters).', null, 400);
        }

        $s = db()->prepare('SELECT c.type, c.club_id, cp.user_id FROM conversations c JOIN conversation_participants cp ON cp.conversation_id=c.id WHERE c.id=? AND cp.user_id=?');
        $s->execute([$cid, $uid]);
        $part = $s->fetch();
        $clubId = (int)($part['club_id'] ?? 0);
        if (!$part) {
            $s = db()->prepare("SELECT c.club_id FROM conversations c JOIN club_representatives cr ON cr.club_id=c.club_id AND cr.user_id=? AND cr.role IN ('primary_admin','officer') WHERE c.id=? AND c.type='club_inquiry'");
            $s->execute([$uid, $cid]);
            $clubId = (int)$s->fetchColumn();
            if (!$clubId) {
                msg_json(false, 'Access denied.', null, 403);
            }
        }

        $ins = db()->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,created_at) VALUES(?,?,?,CURRENT_TIMESTAMP) RETURNING id, created_at');
        $ins->execute([$cid, $uid, $bodyText]);
        $row = $ins->fetch();

        db()->prepare('UPDATE conversations SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$cid]);
        db()->prepare('INSERT INTO conversation_participants(conversation_id,user_id,last_read_at) VALUES(?,?,CURRENT_TIMESTAMP) ON CONFLICT (conversation_id,user_id) DO UPDATE SET last_read_at=CURRENT_TIMESTAMP')
            ->execute([$cid, $uid]);

        if ($clubId > 0) {
            db()->prepare("INSERT INTO conversation_participants(conversation_id,user_id) SELECT ?,user_id FROM club_representatives WHERE club_id=? AND role IN ('primary_admin','officer') ON CONFLICT DO NOTHING")
                ->execute([$cid, $clubId]);
        }

        msg_json(true, 'Sent', [
            'message' => [
                'id' => (int)$row['id'],
                'sender_user_id' => $uid,
                'name' => $u['name'],
                'body' => $bodyText,
                'created_at' => (string)$row['created_at'],
                'time_short' => wa_format_time((string)$row['created_at']),
                'date_label' => wa_format_date_label((string)$row['created_at']),
                'is_read' => false,
            ],
        ]);
    }

    $action = (string)($_GET['action'] ?? 'poll');
    if ($action === 'conversations') {
        $q = db()->prepare("SELECT DISTINCT c.id, c.type, c.club_id,
                COALESCE(cp2.user_id, c.club_id) AS peer_id,
                COALESCE(u.name, cl.name, 'Club inbox') AS peer_name,
                u.role AS peer_role,
                (SELECT body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_body,
                (SELECT created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_at,
                (SELECT sender_user_id FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_sender_id,
                (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_user_id <> ? AND (cp.last_read_at IS NULL OR m.created_at > cp.last_read_at)) AS unread_count
            FROM conversations c
            LEFT JOIN conversation_participants cp ON cp.conversation_id = c.id AND cp.user_id = ?
            LEFT JOIN club_representatives cr ON cr.club_id = c.club_id AND cr.user_id = ? AND cr.role IN ('primary_admin', 'officer')
            LEFT JOIN conversation_participants cp2 ON cp2.conversation_id = c.id AND cp2.user_id <> ?
            LEFT JOIN users u ON u.id = cp2.user_id
            LEFT JOIN club_profiles cl ON cl.id = c.club_id
            WHERE cp.user_id IS NOT NULL OR cr.user_id IS NOT NULL
            ORDER BY last_at DESC NULLS LAST, c.id DESC");
        $q->execute([$uid, $uid, $uid, $uid]);
        $rows = $q->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['unread_count'] = (int)$r['unread_count'];
            $r['last_sender_id'] = $r['last_sender_id'] ? (int)$r['last_sender_id'] : null;
            $r['time_short'] = !empty($r['last_at']) ? wa_format_time((string)$r['last_at']) : '';
        }
        msg_json(true, 'OK', ['conversations' => $rows]);
    }

    $cid = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $after = filter_input(INPUT_GET, 'after', FILTER_VALIDATE_INT);
    if ($after === null || $after === false) {
        $after = 0;
    }
    if (!$cid || $after < 0) {
        msg_json(false, 'Invalid conversation.', null, 400);
    }

    $q = db()->prepare("SELECT 1 FROM conversations c WHERE c.id=? AND (EXISTS(SELECT 1 FROM conversation_participants cp WHERE cp.conversation_id=c.id AND cp.user_id=?) OR EXISTS(SELECT 1 FROM club_representatives cr JOIN users ru ON ru.id=cr.user_id WHERE cr.club_id=c.club_id AND cr.user_id=? AND ru.status='active' AND cr.role IN ('primary_admin','officer')))");
    $q->execute([$cid, $uid, $uid]);
    if (!$q->fetch()) {
        msg_json(false, 'Access denied.', null, 403);
    }

    // Mark conversation read for viewer on poll
    db()->prepare('INSERT INTO conversation_participants(conversation_id,user_id,last_read_at) VALUES(?,?,CURRENT_TIMESTAMP) ON CONFLICT (conversation_id,user_id) DO UPDATE SET last_read_at=CURRENT_TIMESTAMP')
        ->execute([$cid, $uid]);

    $prQ = db()->prepare('SELECT MAX(last_read_at) FROM conversation_participants WHERE conversation_id=? AND user_id<>?');
    $prQ->execute([$cid, $uid]);
    $peerLastRead = $prQ->fetchColumn() ?: null;
    $peerReadTs = $peerLastRead ? (strtotime((string)$peerLastRead . ' UTC') ?: 0) : 0;

    $m = db()->prepare("SELECT m.id, m.body, m.created_at, m.sender_user_id, u.name
        FROM messages m
        JOIN users u ON u.id = m.sender_user_id
        WHERE m.conversation_id = ? AND m.id > ? AND u.status = 'active'
        ORDER BY m.id ASC LIMIT 100");
    $m->execute([$cid, $after]);
    $msgs = $m->fetchAll();
    foreach ($msgs as &$msg) {
        $msg['id'] = (int)$msg['id'];
        $msg['sender_user_id'] = (int)$msg['sender_user_id'];
        $msg['time_short'] = wa_format_time((string)$msg['created_at']);
        $msg['date_label'] = wa_format_date_label((string)$msg['created_at']);
        $msgTs = strtotime((string)$msg['created_at'] . ' UTC') ?: 0;
        $msg['is_read'] = $peerReadTs > 0 && $msgTs <= $peerReadTs;
    }

    msg_json(true, 'OK', [
        'messages' => $msgs,
        'peer_last_read_at' => $peerLastRead,
        'peer_last_read_ts' => $peerReadTs,
        'unread_total' => unread_messages_count($uid),
    ]);
} catch (Throwable $e) {
    msg_json(false, 'Could not load messages.', null, 500);
}
