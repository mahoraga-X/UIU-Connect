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
    if (($u['role'] ?? '') === 'admin') {
        msg_json(false, 'Messaging is unavailable for administrator accounts.', null, 403);
    }
    $uid = (int)$u['id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $ctype = (string)($_SERVER['CONTENT_TYPE'] ?? '');
        $isJson = str_contains(strtolower($ctype), 'application/json');
        $jsonBody = [];
        if ($isJson) {
            $raw = file_get_contents('php://input');
            $jsonBody = (is_string($raw) && $raw !== '') ? (json_decode($raw, true) ?: []) : [];
        }
        $csrfToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? ($jsonBody['csrf'] ?? '')));
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
            msg_json(false, 'Session expired. Reload and try again.', null, 419);
        }

        $postOp = (string)($_POST['op'] ?? ($jsonBody['op'] ?? 'send'));
        if ($postOp === 'delete_message') {
            $delMsgId = (int)($_POST['message_id'] ?? ($jsonBody['message_id'] ?? 0));
            $delCid = (int)($_POST['conversation_id'] ?? ($jsonBody['conversation_id'] ?? 0));
            if ($delMsgId <= 0) {
                msg_json(false, 'Invalid message.', null, 400);
            }
            $chk = db()->prepare("SELECT id, conversation_id, attachment_path FROM messages WHERE id=? AND sender_user_id=? AND deleted_at IS NULL LIMIT 1");
            $chk->execute([$delMsgId, $uid]);
            $mRow = $chk->fetch();
            if (!$mRow || ($delCid > 0 && (int)$mRow['conversation_id'] !== $delCid)) {
                msg_json(false, 'You can only delete your own sent messages.', null, 403);
            }
            $oldAtt = trim((string)($mRow['attachment_path'] ?? ''));
            db()->prepare("UPDATE messages SET deleted_at=CURRENT_TIMESTAMP, body='', attachment_path=NULL, attachment_name=NULL, attachment_mime=NULL, attachment_size=NULL WHERE id=? AND sender_user_id=?")
                ->execute([$delMsgId, $uid]);
            safe_unlink_chat_file($oldAtt);
            msg_json(true, 'Message deleted.', [
                'deleted_id' => $delMsgId,
                'conversation_id' => (int)$mRow['conversation_id'],
            ]);
        }

        if ($postOp === 'forward_message') {
            $srcMsgId = (int)($_POST['message_id'] ?? ($jsonBody['message_id'] ?? 0));
            $fConvIds = $_POST['conversation_ids'] ?? ($jsonBody['conversation_ids'] ?? []);
            $fUserIds = $_POST['user_ids'] ?? ($jsonBody['user_ids'] ?? []);
            $fwdCount = perform_forward_message(
                $uid,
                $srcMsgId,
                is_array($fConvIds) ? $fConvIds : [],
                is_array($fUserIds) ? $fUserIds : []
            );
            msg_json(true, "Forwarded to $fwdCount " . ($fwdCount === 1 ? 'chat.' : 'chats.'), ['forwarded_count' => $fwdCount]);
        }

        throttle('message:' . $uid, 45, 60);
        $cid = (int)($_POST['conversation_id'] ?? ($jsonBody['conversation_id'] ?? 0));
        $bodyText = trim((string)($_POST['body'] ?? ($jsonBody['body'] ?? '')));
        $rawReplyId = (int)($_POST['reply_to_message_id'] ?? ($jsonBody['reply_to_message_id'] ?? 0));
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

        $attachmentPath = null;
        $attachmentName = null;
        $attachmentMime = null;
        $attachmentSize = null;
        $uploadFile = !empty($_FILES['attachment']['name']) ? $_FILES['attachment'] : (!empty($_FILES['image']['name']) ? $_FILES['image'] : null);
        if ($uploadFile) {
            $attMeta = store_uploaded_chat_attachment($uploadFile);
            $attachmentPath = $attMeta['path'];
            $attachmentName = $attMeta['name'];
            $attachmentMime = $attMeta['mime'];
            $attachmentSize = $attMeta['size'];
        }
        if ($cid <= 0 || ($bodyText === '' && $attachmentPath === null)) {
            msg_json(false, 'Write a message or attach a file.', null, 400);
        }

        $replyToId = resolve_reply_target_id($rawReplyId, $cid);
        $ins = db()->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,attachment_path,attachment_name,attachment_mime,attachment_size,reply_to_message_id,created_at) VALUES(?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP) RETURNING id, created_at');
        $ins->execute([$cid, $uid, $bodyText, $attachmentPath, $attachmentName, $attachmentMime, $attachmentSize, $replyToId]);
        $row = $ins->fetch();

        db()->prepare('UPDATE conversations SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$cid]);
        db()->prepare("INSERT INTO conversation_participants(conversation_id,user_id,request_status,last_read_at) VALUES(?,?,'accepted',CURRENT_TIMESTAMP) ON CONFLICT (conversation_id,user_id) DO UPDATE SET last_read_at=CURRENT_TIMESTAMP, request_status='accepted'")
            ->execute([$cid, $uid]);

        if ($clubId > 0) {
            db()->prepare("INSERT INTO conversation_participants(conversation_id,user_id) SELECT ?,user_id FROM club_representatives WHERE club_id=? AND role IN ('primary_admin','officer') ON CONFLICT DO NOTHING")
                ->execute([$cid, $clubId]);
        }

        $msgId = (int)$row['id'];
        $replyQuote = null;
        if ($replyToId) {
            $rq = db()->prepare("SELECT rm.id AS reply_to_message_id, rm.body AS reply_body, rm.attachment_name AS reply_att_name, rm.attachment_mime AS reply_att_mime, (rm.attachment_path IS NOT NULL AND rm.attachment_path <> '') AS reply_has_att, rm.deleted_at AS reply_deleted_at, ru.name AS reply_sender_name
                FROM messages rm JOIN users ru ON ru.id = rm.sender_user_id WHERE rm.id = ? LIMIT 1");
            $rq->execute([$replyToId]);
            if ($rqRow = $rq->fetch()) {
                $replyQuote = format_reply_quote($rqRow);
            }
        }
        $isImg = $attachmentMime ? str_starts_with(strtolower($attachmentMime), 'image/') : ($attachmentPath !== null);
        msg_json(true, 'Sent', [
            'message' => [
                'id' => $msgId,
                'sender_user_id' => $uid,
                'name' => $u['name'],
                'body' => $bodyText,
                'attachment_url' => $attachmentPath ? chat_image_src($attachmentPath, $msgId) : null,
                'attachment_name' => $attachmentName,
                'attachment_mime' => $attachmentMime,
                'attachment_size_label' => $attachmentSize ? format_bytes_short((int)$attachmentSize) : null,
                'is_image' => $isImg,
                'is_forwarded' => false,
                'reply_to' => $replyQuote,
                'created_at' => (string)$row['created_at'],
                'time_short' => wa_format_time((string)$row['created_at']),
                'date_label' => wa_format_date_label((string)$row['created_at']),
                'is_read' => false,
            ],
        ]);
    }

    $action = (string)($_GET['action'] ?? 'poll');
    if ($action === 'conversations') {
        $q = db()->prepare("SELECT c.id, c.type, c.club_id,
                COALESCE(cp.is_muted, FALSE) AS is_muted,
                COALESCE(cp.request_status, 'accepted') AS request_status,
                peer.id AS peer_id,
                CASE
                    WHEN c.type = 'group' THEN COALESCE(NULLIF(c.title, ''), 'Group chat')
                    WHEN c.type = 'club_inquiry' THEN COALESCE(cl.name, 'Club inbox')
                    ELSE COALESCE(peer.name, 'UIU Connect member')
                END AS peer_name,
                peer.role AS peer_role,
                (peer.id IS NOT NULL AND peer.last_active_at IS NOT NULL AND peer.last_active_at >= CURRENT_TIMESTAMP - INTERVAL '90 seconds') AS peer_is_online,
                (c.type = 'group' AND c.avatar_path IS NOT NULL AND c.avatar_path <> '') AS has_group_avatar,
                (SELECT COUNT(*) FROM conversation_participants cp_cnt WHERE cp_cnt.conversation_id = c.id) AS member_count,
                (SELECT COUNT(*) FROM conversation_participants cp_on JOIN users u_on ON u_on.id = cp_on.user_id WHERE cp_on.conversation_id = c.id AND u_on.last_active_at IS NOT NULL AND u_on.last_active_at >= CURRENT_TIMESTAMP - INTERVAL '90 seconds') AS group_online_count,
                (SELECT body FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_body,
                (SELECT attachment_mime FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_att_mime,
                (SELECT attachment_name FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_att_name,
                (SELECT (attachment_path IS NOT NULL AND attachment_path <> '') FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_has_image,
                (SELECT created_at FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_at,
                (SELECT sender_user_id FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_sender_id,
                (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL AND m.sender_user_id <> ? AND (cp.last_read_at IS NULL OR m.created_at > cp.last_read_at)) AS unread_count
            FROM conversations c
            LEFT JOIN conversation_participants cp ON cp.conversation_id = c.id AND cp.user_id = ?
            LEFT JOIN club_representatives cr ON cr.club_id = c.club_id AND cr.user_id = ? AND cr.role IN ('primary_admin', 'officer')
            LEFT JOIN LATERAL (
                SELECT u2.id, u2.name, u2.role, u2.last_active_at
                FROM conversation_participants cp2
                JOIN users u2 ON u2.id = cp2.user_id
                WHERE c.type = 'direct' AND cp2.conversation_id = c.id AND cp2.user_id <> ?
                ORDER BY cp2.user_id ASC
                LIMIT 1
            ) peer ON TRUE
            LEFT JOIN club_profiles cl ON cl.id = c.club_id
            WHERE (cp.user_id IS NOT NULL OR cr.user_id IS NOT NULL)
              AND COALESCE(cp.request_status, 'accepted') <> 'declined'
            ORDER BY last_at DESC NULLS LAST, c.id DESC");
        $q->execute([$uid, $uid, $uid, $uid]);
        $rows = $q->fetchAll();
        $reqCount = 0;
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['peer_id'] = $r['peer_id'] ? (int)$r['peer_id'] : null;
            $r['peer_is_online'] = filter_var($r['peer_is_online'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $r['is_muted'] = filter_var($r['is_muted'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $r['is_message_request'] = ($r['type'] === 'direct' && ($r['request_status'] ?? 'accepted') === 'pending');
            if ($r['is_message_request']) {
                $reqCount++;
            }
            $r['has_group_avatar'] = filter_var($r['has_group_avatar'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $r['avatar_url'] = $r['has_group_avatar'] ? ('api/media.php?conv=' . $r['id']) : null;
            $r['member_count'] = (int)($r['member_count'] ?? 0);
            $r['group_online_count'] = (int)($r['group_online_count'] ?? 0);
            $r['unread_count'] = (int)$r['unread_count'];
            $r['last_sender_id'] = $r['last_sender_id'] ? (int)$r['last_sender_id'] : null;
            $r['last_has_image'] = filter_var($r['last_has_image'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $r['last_att_name'] = !empty($r['last_att_name']) ? (string)$r['last_att_name'] : null;
            $r['last_att_is_image'] = $r['last_has_image'] && (empty($r['last_att_mime']) || str_starts_with(strtolower((string)$r['last_att_mime']), 'image/'));
            $r['time_short'] = !empty($r['last_at']) ? wa_format_time((string)$r['last_at']) : '';
        }
        msg_json(true, 'OK', [
            'conversations' => $rows,
            'unread_total' => unread_messages_count($uid),
            'requests_count' => $reqCount,
        ]);
    }

    $cid = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $after = filter_input(INPUT_GET, 'after', FILTER_VALIDATE_INT);
    if ($after === null || $after === false) {
        $after = 0;
    }
    if (!$cid || $after < 0) {
        msg_json(false, 'Invalid conversation.', null, 400);
    }

    $q = db()->prepare("SELECT c.type FROM conversations c WHERE c.id=? AND (EXISTS(SELECT 1 FROM conversation_participants cp WHERE cp.conversation_id=c.id AND cp.user_id=?) OR EXISTS(SELECT 1 FROM club_representatives cr JOIN users ru ON ru.id=cr.user_id WHERE cr.club_id=c.club_id AND cr.user_id=? AND ru.status='active' AND cr.role IN ('primary_admin','officer'))) LIMIT 1");
    $q->execute([$cid, $uid, $uid]);
    $convType = $q->fetchColumn();
    if (!$convType) {
        msg_json(false, 'Access denied.', null, 403);
    }

    // Mark conversation read for viewer on poll
    db()->prepare('INSERT INTO conversation_participants(conversation_id,user_id,last_read_at) VALUES(?,?,CURRENT_TIMESTAMP) ON CONFLICT (conversation_id,user_id) DO UPDATE SET last_read_at=CURRENT_TIMESTAMP')
        ->execute([$cid, $uid]);

    $prQ = db()->prepare('SELECT MAX(last_read_at) FROM conversation_participants WHERE conversation_id=? AND user_id<>?');
    $prQ->execute([$cid, $uid]);
    $peerLastRead = $prQ->fetchColumn() ?: null;
    $peerReadTs = $peerLastRead ? (strtotime((string)$peerLastRead . ' UTC') ?: 0) : 0;

    $peerIsOnline = false;
    $peerRole = '';
    $groupOnlineCount = 0;
    $groupMemberCount = 0;
    $groupMembersStatus = [];
    if ($convType === 'direct') {
        $pSt = db()->prepare("SELECT u.role, (u.last_active_at IS NOT NULL AND u.last_active_at >= CURRENT_TIMESTAMP - INTERVAL '90 seconds') AS is_online
            FROM conversation_participants cp
            JOIN users u ON u.id = cp.user_id
            WHERE cp.conversation_id = ? AND cp.user_id <> ?
            LIMIT 1");
        $pSt->execute([$cid, $uid]);
        if ($prRow = $pSt->fetch()) {
            $peerRole = (string)($prRow['role'] ?? '');
            $peerIsOnline = filter_var($prRow['is_online'] ?? false, FILTER_VALIDATE_BOOLEAN);
        }
    } elseif ($convType === 'group') {
        $gmSt = db()->prepare("SELECT u.id, (u.last_active_at IS NOT NULL AND u.last_active_at >= CURRENT_TIMESTAMP - INTERVAL '90 seconds') AS is_online
            FROM conversation_participants cp
            JOIN users u ON u.id = cp.user_id
            WHERE cp.conversation_id = ?");
        $gmSt->execute([$cid]);
        foreach ($gmSt->fetchAll() as $gmRow) {
            $gmOn = filter_var($gmRow['is_online'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $groupMemberCount++;
            if ($gmOn) {
                $groupOnlineCount++;
            }
            $groupMembersStatus[] = [
                'id' => (int)$gmRow['id'],
                'is_online' => $gmOn,
            ];
        }
    }

    $m = db()->prepare("SELECT m.id, m.body, m.attachment_path, m.attachment_name, m.attachment_mime, m.attachment_size,
            m.reply_to_message_id, m.is_forwarded, m.created_at, m.sender_user_id, u.name,
            rm.body AS reply_body, rm.attachment_name AS reply_att_name, rm.attachment_mime AS reply_att_mime,
            (rm.attachment_path IS NOT NULL AND rm.attachment_path <> '') AS reply_has_att,
            rm.deleted_at AS reply_deleted_at, ru.name AS reply_sender_name
        FROM messages m
        JOIN users u ON u.id = m.sender_user_id
        LEFT JOIN messages rm ON rm.id = m.reply_to_message_id
        LEFT JOIN users ru ON ru.id = rm.sender_user_id
        WHERE m.conversation_id = ? AND m.id > ? AND m.deleted_at IS NULL AND u.status = 'active'
        ORDER BY m.id ASC LIMIT 100");
    $m->execute([$cid, $after]);
    $msgs = $m->fetchAll();
    foreach ($msgs as &$msg) {
        $msg['id'] = (int)$msg['id'];
        $msg['sender_user_id'] = (int)$msg['sender_user_id'];
        $att = trim((string)($msg['attachment_path'] ?? ''));
        $attMime = trim((string)($msg['attachment_mime'] ?? ''));
        $attName = trim((string)($msg['attachment_name'] ?? ''));
        $attSize = (int)($msg['attachment_size'] ?? 0);
        $msg['is_forwarded'] = filter_var($msg['is_forwarded'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $msg['reply_to'] = format_reply_quote($msg);
        unset(
            $msg['attachment_path'],
            $msg['reply_to_message_id'],
            $msg['reply_body'],
            $msg['reply_att_name'],
            $msg['reply_att_mime'],
            $msg['reply_has_att'],
            $msg['reply_deleted_at'],
            $msg['reply_sender_name']
        );
        $msg['attachment_url'] = $att !== '' ? chat_image_src($att, $msg['id']) : null;
        $msg['attachment_name'] = $attName !== '' ? $attName : null;
        $msg['attachment_mime'] = $attMime !== '' ? $attMime : null;
        $msg['attachment_size_label'] = $attSize > 0 ? format_bytes_short($attSize) : null;
        $msg['is_image'] = $att !== '' && ($attMime === '' || str_starts_with(strtolower($attMime), 'image/'));
        $msg['time_short'] = wa_format_time((string)$msg['created_at']);
        $msg['date_label'] = wa_format_date_label((string)$msg['created_at']);
        $msgTs = strtotime((string)$msg['created_at'] . ' UTC') ?: 0;
        $msg['is_read'] = $peerReadTs > 0 && $msgTs <= $peerReadTs;
    }

    $delQ = db()->prepare('SELECT id FROM messages WHERE conversation_id = ? AND deleted_at IS NOT NULL ORDER BY id DESC LIMIT 60');
    $delQ->execute([$cid]);
    $deletedIds = array_map('intval', $delQ->fetchAll(PDO::FETCH_COLUMN));

    msg_json(true, 'OK', [
        'messages' => $msgs,
        'deleted_ids' => $deletedIds,
        'conv_type' => $convType,
        'peer_role' => $peerRole,
        'peer_is_online' => $peerIsOnline,
        'group_member_count' => $groupMemberCount,
        'group_online_count' => $groupOnlineCount,
        'group_members' => $groupMembersStatus,
        'peer_last_read_at' => $peerLastRead,
        'peer_last_read_ts' => $peerReadTs,
        'unread_total' => unread_messages_count($uid),
    ]);
} catch (RuntimeException $e) {
    msg_json(false, $e->getMessage(), null, 400);
} catch (Throwable $e) {
    msg_json(false, 'Unable to send or sync messages right now. Please try again.', null, 500);
}
