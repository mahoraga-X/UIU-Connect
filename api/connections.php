<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/connection-service.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function conn_json_out(bool $ok, string $message, mixed $data = null, int $status = 200): never {
    http_response_code($status);
    echo json_encode([
        'success' => $ok,
        'message' => $message,
        'data' => $data,
        'errors' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    $u = current_user();
    if (!$u) {
        conn_json_out(false, 'Sign in required.', null, 401);
    }
    $uid = (int)$u['id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $raw = file_get_contents('php://input');
        $body = (is_string($raw) && $raw !== '') ? (json_decode($raw, true) ?: []) : [];
        $csrfToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? ($body['csrf'] ?? '')));
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
            conn_json_out(false, 'Session expired. Reload and try again.', null, 419);
        }

        $op = (string)($_POST['op'] ?? ($body['op'] ?? ''));
        $targetId = (int)($_POST['target_id'] ?? ($body['target_id'] ?? 0));
        $connId = (int)($_POST['id'] ?? ($body['id'] ?? ($_POST['connection_id'] ?? ($body['connection_id'] ?? 0))));
        $profileId = (int)($_POST['profile_id'] ?? ($body['profile_id'] ?? 0));
        $includeNetwork = !empty($_POST['network']) || !empty($body['network']);

        if ($op === 'request') {
            $newId = conn_send_request($u, $targetId);
            $snap = conn_live_snapshot($uid, $profileId ?: $targetId, $includeNetwork);
            $snap['connection_id'] = $newId;
            $pq = db()->prepare('SELECT id, name FROM users WHERE id = ? LIMIT 1');
            $pq->execute([$targetId]);
            if ($pr = $pq->fetch()) {
                $snap['peer'] = ['id' => (int)$pr['id'], 'name' => (string)$pr['name']];
            }
            $msg = !empty($snap['peer']['name']) ? ('Connection request sent to ' . $snap['peer']['name'] . '.') : 'Connection request sent.';
            conn_json_out(true, $msg, $snap);
        }

        if (in_array($op, ['accept', 'reject', 'cancel', 'disconnect'], true)) {
            $peer = conn_peer_by_id($uid, $connId);
            conn_update_status($u, $connId, $op);
            $snap = conn_live_snapshot($uid, $profileId, $includeNetwork);
            if ($peer) {
                $snap['peer'] = $peer;
            }
            if ($op === 'accept') {
                $snap['accepted_peer'] = $peer;
                $msg = $peer ? ('You are now connected with ' . $peer['name'] . '.') : 'Connection request accepted.';
            } elseif ($op === 'reject') {
                $msg = 'Connection request declined.';
            } elseif ($op === 'cancel') {
                $msg = 'Connection request withdrawn.';
            } else {
                $msg = 'Disconnected.';
            }
            conn_json_out(true, $msg, $snap);
        }

        if ($op === 'block') {
            conn_block_user($uid, $targetId);
            $snap = conn_live_snapshot($uid, $profileId, $includeNetwork);
            conn_json_out(true, 'Member blocked.', $snap);
        }

        if ($op === 'report_user') {
            $reason = (string)($_POST['reason'] ?? ($body['reason'] ?? ''));
            $details = (string)($_POST['details'] ?? ($body['details'] ?? ''));
            conn_report_user($uid, $targetId, $reason, $details);
            conn_json_out(true, 'Report submitted to UIU Connect moderation.');
        }

        conn_json_out(false, 'Unsupported operation.', null, 400);
    }

    $profileId = (int)($_GET['profile_id'] ?? 0);
    $includeNetwork = ($_GET['network'] ?? '') === '1';
    $snap = conn_live_snapshot($uid, $profileId, $includeNetwork);
    conn_json_out(true, 'Connections loaded.', $snap);
} catch (Throwable $e) {
    conn_json_out(false, $e->getMessage(), null, 400);
}
