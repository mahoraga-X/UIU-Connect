<?php
declare(strict_types=1);

$u = require_login(true);
require_once __DIR__ . '/admin-actions.php';
if ($u['role'] !== 'admin' && uiu_setting('cv_downloads_enabled', '1') !== '1') {
    http_response_code(403);
    exit('CV downloads are currently disabled by an administrator.');
}

if (($_GET['format'] ?? '') === 'pdf') {
    require_once __DIR__ . '/harvard-cv.php';
    $data = load_portfolio_data((int)$u['id']);
    if (!$data) {
        http_response_code(404);
        exit('Profile unavailable.');
    }
    $pdf = build_harvard_cv_pdf($data);
    $slug = trim(preg_replace('/[^a-z0-9]+/i', '-', strtolower((string)$u['name'])), '-') ?: 'member';
    header('Content-Type: application/pdf');
    header('Content-Length: ' . strlen($pdf));
    header('Content-Disposition: attachment; filename="harvard-cv-' . $slug . '.pdf"');
    header('X-Content-Type-Options: nosniff');
    echo $pdf;
    exit;
}

$student = (int)($_GET['id'] ?? 0);
$q = db()->prepare('SELECT sp.cv_path,sp.cv_visibility,sp.cv_download_allowed,u.status FROM student_profiles sp JOIN users u ON u.id=sp.user_id WHERE sp.user_id=?');
$q->execute([$student]);
$r = $q->fetch();
if (!$r || $r['status'] !== 'active' || !$r['cv_path']) {
    http_response_code(404);
    exit('CV unavailable.');
}
$allowed = (int)$u['id'] === $student;
if (!$allowed && in_array($u['role'], ['alumni', 'faculty'], true) && filter_var($r['cv_download_allowed'], FILTER_VALIDATE_BOOLEAN)) {
    if ($r['cv_visibility'] === 'signed_in_users') {
        $allowed = true;
    } elseif ($r['cv_visibility'] === 'connections') {
        $c = db()->prepare("SELECT 1 FROM connections WHERE user_low_id=LEAST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND user_high_id=GREATEST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND status='accepted'");
        $c->execute([$u['id'], $student, $u['id'], $student]);
        $allowed = (bool)$c->fetchColumn();
    }
}
if (!$allowed) {
    http_response_code(403);
    exit('CV access is not permitted.');
}
$base = realpath($config['upload_dir']);
$file = $base ? realpath($base . DIRECTORY_SEPARATOR . basename($r['cv_path'])) : false;
if (!$base || !$file || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_file($file)) {
    if (str_ends_with(strtolower((string)$r['cv_path']), '.pdf')) {
        require_once __DIR__ . '/harvard-cv.php';
        $data = load_portfolio_data($student);
        if ($data) {
            if ((int)$u['id'] !== $student) {
                db()->prepare('INSERT INTO cv_download_logs(student_user_id,downloaded_by,created_at) VALUES(?,?,CURRENT_TIMESTAMP)')->execute([$student, $u['id']]);
            }
            $pdf = build_harvard_cv_pdf($data);
            header('Content-Type: application/pdf');
            header('Content-Length: ' . strlen($pdf));
            header('Content-Disposition: attachment; filename="student-cv.pdf"');
            header('X-Content-Type-Options: nosniff');
            echo $pdf;
            exit;
        }
    }
    http_response_code(404);
    exit('CV unavailable.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
if (!in_array($mime, ['application/pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], true)) {
    http_response_code(415);
    exit('Unsupported CV file.');
}
if ((int)$u['id'] !== $student) {
    db()->prepare('INSERT INTO cv_download_logs(student_user_id,downloaded_by,created_at) VALUES(?,?,CURRENT_TIMESTAMP)')->execute([$student, $u['id']]);
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
header('Content-Disposition: attachment; filename="student-cv.' . ($mime === 'application/pdf' ? 'pdf' : 'docx') . '"');
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
