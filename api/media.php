<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

function serve_stored_image(string $raw, string $subDir): never {
    $raw = trim($raw);
    if ($raw === '') {
        http_response_code(404);
        exit;
    }
    if (preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#s', $raw, $m)) {
        $bin = base64_decode($m[2], true);
        if ($bin === false) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: image/' . $m[1]);
        header('Content-Length: ' . strlen($bin));
        header('Cache-Control: private, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        echo $bin;
        exit;
    }

    $file = __DIR__ . '/../uploads/' . $subDir . '/' . basename($raw);
    if (!is_file($file)) {
        http_response_code(404);
        exit;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file) ?: 'application/octet-stream';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        http_response_code(415);
        exit;
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($file));
    header('Cache-Control: private, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    exit;
}

$msgId = filter_input(INPUT_GET, 'msg', FILTER_VALIDATE_INT);
if ($msgId && $msgId > 0) {
    $u = me();
    if (!$u || ($u['status'] ?? '') !== 'active') {
        http_response_code(403);
        exit;
    }
    $uid = (int)$u['id'];
    $stmt = db()->prepare("SELECT m.attachment_path
        FROM messages m
        JOIN conversations c ON c.id = m.conversation_id
        WHERE m.id = ?
          AND (
            EXISTS(SELECT 1 FROM conversation_participants cp WHERE cp.conversation_id = c.id AND cp.user_id = ?)
            OR EXISTS(SELECT 1 FROM club_representatives cr WHERE cr.club_id = c.club_id AND cr.user_id = ? AND cr.role IN ('primary_admin', 'officer'))
          )
        LIMIT 1");
    $stmt->execute([$msgId, $uid, $uid]);
    serve_stored_image((string)($stmt->fetchColumn() ?: ''), 'chat');
}

$convId = filter_input(INPUT_GET, 'conv', FILTER_VALIDATE_INT);
if ($convId && $convId > 0) {
    $u = me();
    if (!$u || ($u['status'] ?? '') !== 'active') {
        http_response_code(403);
        exit;
    }
    $uid = (int)$u['id'];
    $stmt = db()->prepare("SELECT c.avatar_path
        FROM conversations c
        WHERE c.id = ?
          AND EXISTS(SELECT 1 FROM conversation_participants cp WHERE cp.conversation_id = c.id AND cp.user_id = ?)
        LIMIT 1");
    $stmt->execute([$convId, $uid]);
    serve_stored_image((string)($stmt->fetchColumn() ?: ''), 'chat');
}

$postId = filter_input(INPUT_GET, 'post', FILTER_VALIDATE_INT);
if (!$postId || $postId < 1) {
    http_response_code(404);
    exit;
}

$stmt = db()->prepare("SELECT image_path FROM posts WHERE id = ? AND status = 'published' LIMIT 1");
$stmt->execute([$postId]);
serve_stored_image((string)($stmt->fetchColumn() ?: ''), 'feed');
