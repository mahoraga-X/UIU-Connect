<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

function serve_stored_media(string $raw, string $subDir, ?string $mimeOverride = null, ?string $downloadName = null): never {
    $raw = trim($raw);
    if ($raw === '') {
        http_response_code(404);
        exit;
    }

    $sendHeaders = static function (string $ctype, int $len, ?string $name): void {
        header('Content-Type: ' . $ctype);
        header('Content-Length: ' . $len);
        header('Cache-Control: private, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        $isImg = str_starts_with(strtolower($ctype), 'image/');
        if (!$isImg || !empty($_GET['dl'])) {
            $fallback = $isImg ? ('uiu-connect-photo.' . (explode('/', strtolower($ctype))[1] ?? 'jpg')) : 'attachment';
            $safeName = preg_replace('/[^\w.\- ()]+/', '_', (string)($name ?: $fallback)) ?: $fallback;
            header('Content-Disposition: attachment; filename="' . $safeName . '"');
        }
    };

    if (preg_match('#^data:([^;]+);base64,(.+)$#s', $raw, $m)) {
        $bin = base64_decode($m[2], true);
        if ($bin === false) {
            http_response_code(404);
            exit;
        }
        $ctype = strtolower(trim($mimeOverride ?: $m[1]));
        $sendHeaders($ctype, strlen($bin), $downloadName);
        echo $bin;
        exit;
    }

    $file = __DIR__ . '/../uploads/' . $subDir . '/' . basename($raw);
    if (!is_file($file)) {
        http_response_code(404);
        exit;
    }
    $detected = class_exists('finfo') ? ((new finfo(FILEINFO_MIME_TYPE))->file($file) ?: '') : '';
    $ctype = $mimeOverride ?: ($detected ?: 'application/octet-stream');
    $allowedImages = ['image/jpeg', 'image/png', 'image/webp'];
    $allowedDocs = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain',
        'text/csv',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream',
    ];
    if (!in_array(strtolower($ctype), array_merge($allowedImages, $allowedDocs), true)) {
        http_response_code(415);
        exit;
    }
    $sendHeaders($ctype, (int)filesize($file), $downloadName);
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
    $stmt = db()->prepare("SELECT m.attachment_path, m.attachment_name, m.attachment_mime
        FROM messages m
        JOIN conversations c ON c.id = m.conversation_id
        WHERE m.id = ?
          AND m.deleted_at IS NULL
          AND (
            EXISTS(SELECT 1 FROM conversation_participants cp WHERE cp.conversation_id = c.id AND cp.user_id = ?)
            OR EXISTS(SELECT 1 FROM club_representatives cr WHERE cr.club_id = c.club_id AND cr.user_id = ? AND cr.role IN ('primary_admin', 'officer'))
          )
        LIMIT 1");
    $stmt->execute([$msgId, $uid, $uid]);
    $row = $stmt->fetch();
    if (!$row) {
        http_response_code(404);
        exit;
    }
    serve_stored_media(
        (string)($row['attachment_path'] ?? ''),
        'chat',
        !empty($row['attachment_mime']) ? (string)$row['attachment_mime'] : null,
        !empty($row['attachment_name']) ? (string)$row['attachment_name'] : null
    );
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
    serve_stored_media((string)($stmt->fetchColumn() ?: ''), 'chat');
}

$adminPhotoId = filter_input(INPUT_GET, 'admin_photo', FILTER_VALIDATE_INT);
if ($adminPhotoId && $adminPhotoId > 0) {
    $u = me();
    if (!$u) {
        http_response_code(403);
        exit;
    }
    $apQ = db()->prepare("SELECT ap.photo_path FROM admin_profiles ap JOIN users u ON u.id = ap.user_id WHERE ap.user_id = ? AND u.role = 'admin' AND u.status = 'active' LIMIT 1");
    $apQ->execute([$adminPhotoId]);
    serve_stored_media((string)($apQ->fetchColumn() ?: ''), 'profile');
}

$profilePhotoId = filter_input(INPUT_GET, 'profile_photo', FILTER_VALIDATE_INT);
$profileCoverId = filter_input(INPUT_GET, 'profile_cover', FILTER_VALIDATE_INT);
if (($profilePhotoId && $profilePhotoId > 0) || ($profileCoverId && $profileCoverId > 0)) {
    $u = me();
    if (!$u) {
        http_response_code(403);
        exit;
    }
    $col = $profileCoverId ? 'cover_path' : 'photo_path';
    $pid = $profileCoverId ?: $profilePhotoId;
    $pmQ = db()->prepare("SELECT COALESCE(
            CASE u.role
                WHEN 'student' THEN (SELECT sp.$col FROM student_profiles sp WHERE sp.user_id = u.id LIMIT 1)
                WHEN 'alumni' THEN (SELECT ap.$col FROM alumni_profiles ap WHERE ap.user_id = u.id LIMIT 1)
                WHEN 'faculty' THEN (SELECT fp.$col FROM faculty_profiles fp WHERE fp.user_id = u.id LIMIT 1)
                ELSE NULL
            END, ''
        ) FROM users u WHERE u.id = ? AND (u.status = 'active' OR u.id = ?) LIMIT 1");
    $pmQ->execute([$pid, (int)$u['id']]);
    serve_stored_media((string)($pmQ->fetchColumn() ?: ''), 'profile');
}

$postId = filter_input(INPUT_GET, 'post', FILTER_VALIDATE_INT);
if (!$postId || $postId < 1) {
    http_response_code(404);
    exit;
}

$stmt = db()->prepare("SELECT p.image_path, p.user_id, p.visibility FROM posts p WHERE p.id = ? AND p.status = 'published' LIMIT 1");
$stmt->execute([$postId]);
$postRow = $stmt->fetch();
if (!$postRow) {
    http_response_code(404);
    exit;
}
$vis = (string)($postRow['visibility'] ?? 'signed_in_users');
$authorId = (int)$postRow['user_id'];
$u = current_user();
$uid = (int)($u['id'] ?? 0);
if ($vis === 'limited') {
    if ($uid < 1 || $uid !== $authorId) {
        http_response_code(403);
        exit;
    }
} elseif ($vis === 'connections_only') {
    if ($uid < 1) {
        http_response_code(403);
        exit;
    }
    $isAdm = ($u['role'] ?? '') === 'admin';
    if ($uid !== $authorId && !$isAdm) {
        $cChk = db()->prepare("SELECT 1 FROM connections WHERE user_low_id=LEAST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND user_high_id=GREATEST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND status='accepted' LIMIT 1");
        $cChk->execute([$uid, $authorId, $uid, $authorId]);
        if (!$cChk->fetchColumn()) {
            http_response_code(403);
            exit;
        }
    }
}
serve_stored_media((string)($postRow['image_path'] ?? ''), 'feed');
