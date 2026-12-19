<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$postId = filter_input(INPUT_GET, 'post', FILTER_VALIDATE_INT);
if (!$postId || $postId < 1) {
    http_response_code(404);
    exit;
}

$stmt = db()->prepare("SELECT image_path FROM posts WHERE id = ? AND status = 'published' LIMIT 1");
$stmt->execute([$postId]);
$raw = (string)($stmt->fetchColumn() ?: '');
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
    header('Cache-Control: public, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    echo $bin;
    exit;
}

$file = __DIR__ . '/../uploads/feed/' . basename($raw);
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
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
