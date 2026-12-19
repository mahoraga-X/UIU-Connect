<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../includes/bootstrap.php';
$email = 'admin@gmail.com';
$query = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$query->execute([$email]);
if ($query->fetchColumn()) {
    fwrite(STDOUT, "Admin account already exists; left unchanged.\n");
    exit(0);
}
db()->prepare("INSERT INTO users(name,email,password_hash,role,status,created_at) VALUES(?,?,?,'admin','active',CURRENT_TIMESTAMP)")
    ->execute(['Administrator', $email, password_hash('admin1234', PASSWORD_DEFAULT)]);
fwrite(STDOUT, "Created admin@gmail.com. Change its password after first sign-in.\n");
