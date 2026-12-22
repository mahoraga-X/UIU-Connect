<?php
declare(strict_types=1);

/**
 * Shared connection, block, and user report operations for both form actions and live JSON APIs.
 */

const UIU_REPORT_REASONS = [
    'Harassment or disrespectful behavior',
    'Spam, scam, or unsolicited promotion',
    'Fake identity or impersonating a UIU member',
    'Inappropriate or abusive content',
    'Academic dishonesty or misleading credentials',
    'Safety concern or privacy violation',
];

function conn_send_request(array $actor, int $targetId): int {
    $uid = (int)$actor['id'];
    if (($actor['role'] ?? '') === 'admin') {
        throw new RuntimeException('Administrator accounts do not send connection requests.');
    }
    if ($targetId < 1 || $targetId === $uid) {
        throw new RuntimeException('That member is unavailable.');
    }
    $s = db()->prepare('SELECT status, role FROM users WHERE id=?');
    $s->execute([$targetId]);
    $targetRow = $s->fetch();
    if (!$targetRow || $targetRow['status'] !== 'active') {
        throw new RuntimeException('That member is unavailable.');
    }
    if ($targetRow['role'] === 'admin') {
        throw new RuntimeException('Connection requests cannot be sent to administrator accounts.');
    }
    $s = db()->prepare('SELECT 1 FROM blocks WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?)');
    $s->execute([$uid, $targetId, $targetId, $uid]);
    if ($s->fetch()) {
        throw new RuntimeException('That connection is unavailable.');
    }
    $lo = min($uid, $targetId);
    $hi = max($uid, $targetId);
    $s = db()->prepare('SELECT id,status,requester_id FROM connections WHERE user_low_id=? AND user_high_id=?');
    $s->execute([$lo, $hi]);
    $old = $s->fetch();
    if ($old && $old['status'] === 'accepted') {
        throw new RuntimeException('You are already connected.');
    }
    if ($old && $old['status'] === 'pending') {
        throw new RuntimeException('A connection request is already pending.');
    }
    $stmt = db()->prepare(
        "INSERT INTO connections(user_low_id,user_high_id,requester_id,status,created_at)
         VALUES(?,?,?,'pending',CURRENT_TIMESTAMP)
         ON CONFLICT (user_low_id,user_high_id)
         DO UPDATE SET requester_id=EXCLUDED.requester_id,status='pending',created_at=CURRENT_TIMESTAMP
         RETURNING id"
    );
    $stmt->execute([$lo, $hi, $uid]);
    $connId = (int)$stmt->fetchColumn();
    notify($targetId, 'connection_request', $actor['name'] . ' sent you a connection request.', 'user', $uid, $uid, '?page=network');
    return $connId;
}

function conn_peer_by_id(int $uid, int $connId): ?array {
    if ($connId < 1 || $uid < 1) {
        return null;
    }
    $q = db()->prepare(
        "SELECT u.id, u.name
         FROM connections c
         JOIN users u ON u.id = CASE WHEN c.user_low_id = ? THEN c.user_high_id ELSE c.user_low_id END
         WHERE c.id = ? AND (c.user_low_id = ? OR c.user_high_id = ?)
         LIMIT 1"
    );
    $q->execute([$uid, $connId, $uid, $uid]);
    $row = $q->fetch();
    if (!$row) {
        return null;
    }
    return [
        'id' => (int)$row['id'],
        'name' => (string)$row['name'],
    ];
}

function conn_update_status(array $actor, int $connId, string $op): void {
    $states = [
        'accept' => 'accepted',
        'reject' => 'rejected',
        'cancel' => 'cancelled',
        'disconnect' => 'cancelled',
    ];
    if (!isset($states[$op]) || $connId < 1) {
        throw new RuntimeException('Invalid connection operation.');
    }
    $uid = (int)$actor['id'];
    if (($actor['role'] ?? '') === 'admin') {
        throw new RuntimeException('Administrator accounts do not manage personal connection requests.');
    }
    $reqIdToNotify = 0;
    if ($op === 'disconnect') {
        $peerQ = db()->prepare("SELECT u.role FROM connections c JOIN users u ON u.id = CASE WHEN c.user_low_id = ? THEN c.user_high_id ELSE c.user_low_id END WHERE c.id = ? LIMIT 1");
        $peerQ->execute([$uid, $connId]);
        if ($peerQ->fetchColumn() === 'admin') {
            throw new RuntimeException('Administrator links cannot be removed or disconnected.');
        }
    }
    if ($op === 'accept') {
        $rq = db()->prepare("SELECT requester_id FROM connections WHERE id=? AND (user_low_id=? OR user_high_id=?) AND requester_id<>? AND status='pending'");
        $rq->execute([$connId, $uid, $uid, $uid]);
        $reqIdToNotify = (int)$rq->fetchColumn();
    }
    $sql = 'UPDATE connections SET status=? WHERE id=? AND (user_low_id=? OR user_high_id=?)';
    $params = [$states[$op], $connId, $uid, $uid];
    if (in_array($op, ['accept', 'reject'], true)) {
        $sql .= ' AND requester_id<>?';
        $params[] = $uid;
    }
    if ($op === 'cancel') {
        $sql .= ' AND requester_id=?';
        $params[] = $uid;
    }
    db()->prepare($sql)->execute($params);
    if ($reqIdToNotify > 0) {
        $connKind = in_array($actor['role'], ['alumni', 'faculty'], true) ? $actor['role'] . '_interaction' : 'connection_accepted';
        notify(
            $reqIdToNotify,
            $connKind,
            $actor['name'] . ' (' . ucfirst($actor['role']) . ') accepted your connection request.',
            'user',
            $uid,
            $uid,
            '?page=profile&id=' . $uid
        );
    }
}

function conn_block_user(int $uid, int $targetId): void {
    if ($targetId === $uid || $targetId < 1) {
        throw new RuntimeException('You cannot block yourself.');
    }
    $rq = db()->prepare('SELECT id, role FROM users WHERE id IN (?, ?)');
    $rq->execute([$uid, $targetId]);
    foreach ($rq->fetchAll() as $ur) {
        if ($ur['role'] === 'admin') {
            throw new RuntimeException((int)$ur['id'] === $uid
                ? 'Administrator accounts should use moderation controls instead of personal blocks.'
                : 'Administrator accounts cannot be blocked or disconnected.');
        }
    }
    db()->prepare('INSERT INTO blocks(blocker_id,blocked_id,created_at) VALUES(?,?,CURRENT_TIMESTAMP) ON CONFLICT DO NOTHING')
        ->execute([$uid, $targetId]);
    db()->prepare("UPDATE connections SET status='cancelled' WHERE user_low_id=? AND user_high_id=?")
        ->execute([min($uid, $targetId), max($uid, $targetId)]);
}

function conn_report_user(int $uid, int $targetId, string $reason, string $details = ''): void {
    if ($targetId === $uid || $targetId < 1) {
        throw new RuntimeException('Invalid member selected to report.');
    }
    $reason = trim($reason);
    if ($reason === '' || !in_array($reason, UIU_REPORT_REASONS, true)) {
        throw new RuntimeException('Please choose a valid report reason.');
    }
    $details = trim(mb_substr($details, 0, 1000));
    db()->prepare('INSERT INTO user_reports(reporter_id,target_user_id,reason,details,status,created_at) VALUES(?,?,?,?,?,CURRENT_TIMESTAMP)')
        ->execute([$uid, $targetId, $reason, $details !== '' ? $details : null, 'open']);
    audit($uid, 'user_report', 'user', $targetId, $reason);
}

function conn_live_snapshot(int $uid, int $profileId = 0, bool $includeNetwork = false): array {
    $vq = db()->prepare('SELECT role FROM users WHERE id=? LIMIT 1');
    $vq->execute([$uid]);
    if ($vq->fetchColumn() === 'admin') {
        return [
            'pending_incoming' => [],
            'pending_count' => 0,
            'accepted_count' => 0,
        ];
    }
    $pendingStmt = db()->prepare(
        "SELECT c.id AS connection_id, c.requester_id, u.name AS requester_name, u.role AS requester_role,
                COALESCE(sp.program, ap.\"current_role\", fp.designation, '') AS subtitle,
                COALESCE(sp.department, ap.department, fp.department, 'UIU') AS department
         FROM connections c
         JOIN users u ON u.id = c.requester_id
         LEFT JOIN student_profiles sp ON sp.user_id = u.id
         LEFT JOIN alumni_profiles ap ON ap.user_id = u.id
         LEFT JOIN faculty_profiles fp ON fp.user_id = u.id
         WHERE (c.user_low_id = ? OR c.user_high_id = ?)
           AND c.status = 'pending'
           AND c.requester_id <> ?
           AND u.status = 'active'
         ORDER BY c.created_at DESC
         LIMIT 25"
    );
    $pendingStmt->execute([$uid, $uid, $uid]);
    $pendingIncoming = [];
    foreach ($pendingStmt->fetchAll() as $row) {
        $pendingIncoming[] = [
            'connection_id' => (int)$row['connection_id'],
            'requester_id' => (int)$row['requester_id'],
            'requester_name' => (string)$row['requester_name'],
            'requester_role' => (string)$row['requester_role'],
            'initial' => mb_strtoupper(mb_substr((string)$row['requester_name'], 0, 1)),
            'subtitle' => (string)$row['subtitle'],
            'department' => (string)$row['department'],
            'profile_url' => 'index.php?page=profile&id=' . (int)$row['requester_id'],
        ];
    }

    $accStmt = db()->prepare("SELECT COUNT(*) FROM connections WHERE (user_low_id = ? OR user_high_id = ?) AND status = 'accepted'");
    $accStmt->execute([$uid, $uid]);

    $out = [
        'pending_incoming' => $pendingIncoming,
        'pending_count' => count($pendingIncoming),
        'accepted_count' => (int)$accStmt->fetchColumn(),
    ];

    if ($profileId > 0 && $profileId !== $uid) {
        $tq = db()->prepare('SELECT role FROM users WHERE id=? LIMIT 1');
        $tq->execute([$profileId]);
        if ($tq->fetchColumn() !== 'admin') {
            $blk = db()->prepare('SELECT 1 FROM blocks WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?)');
        $blk->execute([$uid, $profileId, $profileId, $uid]);
        $isBlocked = (bool)$blk->fetchColumn();

        $cq = db()->prepare("SELECT id, status, requester_id FROM connections WHERE user_low_id=LEAST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND user_high_id=GREATEST(CAST(? AS BIGINT),CAST(? AS BIGINT))");
        $cq->execute([$uid, $profileId, $uid, $profileId]);
        $cr = $cq->fetch();

        $pAccStmt = db()->prepare("SELECT COUNT(*) FROM connections WHERE (user_low_id = ? OR user_high_id = ?) AND status = 'accepted'");
        $pAccStmt->execute([$profileId, $profileId]);

        $status = 'none';
        if ($isBlocked) {
            $status = 'blocked';
        } elseif ($cr) {
            if ($cr['status'] === 'pending') {
                $status = ((int)$cr['requester_id'] === $uid) ? 'pending_outgoing' : 'pending_incoming';
            } else {
                $status = (string)$cr['status'];
            }
        }
        $out['profile'] = [
            'user_id' => $profileId,
            'connection_id' => $cr ? (int)$cr['id'] : 0,
            'status' => $status,
            'connections_count' => (int)$pAccStmt->fetchColumn(),
        ];
        }
    }

    if ($includeNetwork) {
        $ns = db()->prepare(
            "SELECT c.id AS connection_id, c.status, c.requester_id,
                    CASE WHEN c.user_low_id = ? THEN c.user_high_id ELSE c.user_low_id END AS peer_id
             FROM connections c
             WHERE c.user_low_id = ? OR c.user_high_id = ?"
        );
        $ns->execute([$uid, $uid, $uid]);
        $statuses = [];
        foreach ($ns->fetchAll() as $r) {
            $peerId = (int)$r['peer_id'];
            $st = (string)$r['status'];
            if ($st === 'pending') {
                $st = ((int)$r['requester_id'] === $uid) ? 'pending_outgoing' : 'pending_incoming';
            }
            $statuses[(string)$peerId] = [
                'connection_id' => (int)$r['connection_id'],
                'status' => $st,
            ];
        }
        $out['network_statuses'] = $statuses;
    }

    return $out;
}

const UIU_CONN_VISIBILITY_OPTIONS = [
    'connections_of_connections' => 'Connections of connection',
    'connected_people' => 'Connected people',
    'only_me' => 'Only me',
];

function conn_can_view_connections(int $viewerId, int $ownerId, string $visibility): bool {
    if ($viewerId > 0 && $viewerId === $ownerId) {
        return true;
    }
    if ($visibility === 'only_me' || $viewerId < 1 || $ownerId < 1) {
        return false;
    }
    $blk = db()->prepare('SELECT 1 FROM blocks WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?)');
    $blk->execute([$viewerId, $ownerId, $ownerId, $viewerId]);
    if ($blk->fetchColumn()) {
        return false;
    }

    $lo = min($viewerId, $ownerId);
    $hi = max($viewerId, $ownerId);
    $direct = db()->prepare("SELECT 1 FROM connections WHERE user_low_id=? AND user_high_id=? AND status='accepted' LIMIT 1");
    $direct->execute([$lo, $hi]);
    if ($direct->fetchColumn()) {
        return true;
    }

    if ($visibility === 'connections_of_connections') {
        $mutual = db()->prepare(
            "SELECT 1
             FROM connections c1
             JOIN connections c2 ON (
                 CASE WHEN c1.user_low_id = ? THEN c1.user_high_id ELSE c1.user_low_id END
             ) = (
                 CASE WHEN c2.user_low_id = ? THEN c2.user_high_id ELSE c2.user_low_id END
             )
             JOIN users mu ON mu.id = (CASE WHEN c1.user_low_id = ? THEN c1.user_high_id ELSE c1.user_low_id END)
             WHERE (c1.user_low_id = ? OR c1.user_high_id = ?) AND c1.status = 'accepted'
               AND (c2.user_low_id = ? OR c2.user_high_id = ?) AND c2.status = 'accepted'
               AND mu.status = 'active'
             LIMIT 1"
        );
        $mutual->execute([$viewerId, $ownerId, $viewerId, $viewerId, $viewerId, $ownerId, $ownerId]);
        return (bool)$mutual->fetchColumn();
    }

    return false;
}

function conn_list_for_user(int $ownerId, int $viewerId, string $search = ''): array {
    $sql = "SELECT u.id, u.name, u.role,
                sp.department, sp.program,
                ap.department AS alumni_department, ap.graduation_year, ap.\"current_role\", ap.company,
                fp.department AS faculty_department, fp.designation,
                vc.id AS viewer_connection_id, vc.status AS viewer_connection_status, vc.requester_id AS viewer_requester_id
            FROM connections c
            JOIN users u ON u.id = CASE WHEN c.user_low_id = ? THEN c.user_high_id ELSE c.user_low_id END
            LEFT JOIN student_profiles sp ON sp.user_id = u.id
            LEFT JOIN alumni_profiles ap ON ap.user_id = u.id
            LEFT JOIN faculty_profiles fp ON fp.user_id = u.id
            LEFT JOIN connections vc ON vc.user_low_id = LEAST(CAST(? AS BIGINT), u.id) AND vc.user_high_id = GREATEST(CAST(? AS BIGINT), u.id)
            WHERE (c.user_low_id = ? OR c.user_high_id = ?)
              AND c.status = 'accepted'
              AND u.status = 'active'
              AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id = ? AND b.blocked_id = u.id) OR (b.blocker_id = u.id AND b.blocked_id = ?))";
    $params = [$ownerId, $viewerId, $viewerId, $ownerId, $ownerId, $viewerId, $viewerId];
    $search = trim($search);
    if ($search !== '') {
        $sql .= ' AND (u.name ILIKE ? OR COALESCE(sp.department, ap.department, fp.department, \'\') ILIKE ? OR COALESCE(sp.program, ap."current_role", fp.designation, \'\') ILIKE ? OR COALESCE(ap.company, \'\') ILIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }
    $sql .= ' ORDER BY u.name ASC LIMIT 200';
    $q = db()->prepare($sql);
    $q->execute($params);
    return $q->fetchAll();
}

