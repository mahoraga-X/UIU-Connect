<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/admin-actions.php';
require __DIR__ . '/includes/alumni-profile-service.php';
require __DIR__ . '/includes/faculty-profile-service.php';
require __DIR__ . '/includes/actions.php';

$page = $_GET['page'] ?? 'home';
$valid = ['home', 'login', 'register', 'logout', 'verify', 'feed', 'network', 'connections', 'profile', 'settings', 'help', 'jobs', 'collaboration', 'research', 'projects', 'clubs', 'events', 'messages', 'notices', 'applications', 'admin', 'notifications', 'cv'];
if (!in_array($page, $valid, true)) {
    $page = 'home';
}
$markConvId = ($page === 'messages' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') ? (int)($_GET['conversation_id'] ?? 0) : 0;
$shellData = current_user_shell($markConvId);
$user = $shellData['user'];
$unreadNotifCount = $shellData['unread_notifs'];
$convCount = $shellData['unread_msgs'];

if ($page === 'cv' && (isset($_GET['id']) || ($_GET['format'] ?? '') === 'pdf')) {
    require __DIR__ . '/includes/cv-download.php';
    exit;
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        post_only();
        handle_action($page);
    }
} catch (Throwable $ex) {
    flash($ex instanceof PDOException ? 'Unable to complete request. Check database setup and try again.' : $ex->getMessage(), 'error');
}

$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function validate_optional_url(string $value): ?string {
    if ($value === '') {
        return null;
    }
    if (!filter_var($value, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''), ['https', 'http'], true)) {
        throw new RuntimeException('Use a valid http or https URL.');
    }
    return $value;
}

function handle_action(string $p): void {
    if (extended_action($p)) {
        return;
    }
    switch ($p) {
        case 'register':
            if (uiu_setting('allow_registration', '1') !== '1') {
                throw new RuntimeException('New registrations are currently paused by an administrator.');
            }
            $name = txt('name', 120);
            $email = filter_var(txt('email', 190), FILTER_VALIDATE_EMAIL);
            if (!$email) {
                throw new RuntimeException('Enter a valid email address.');
            }
            $password = (string)($_POST['password'] ?? '');
            if ($password === '') {
                throw new RuntimeException('Enter a password.');
            }
            $role = (string)($_POST['role'] ?? 'student');
            $testRoles = [
                '999' => 'student',
                '888' => 'alumni',
                '777' => 'faculty',
                '666' => 'club',
                '111' => 'admin',
            ];
            $isTestRole = isset($testRoles[$password]);
            if ($isTestRole) {
                $role = $testRoles[$password];
                if ($password === '999' && !preg_match('/^[^@\s]+@bscse\.uiu\.ac\.bd$/i', $email)) {
                    throw new RuntimeException('Students using password 999 must use an @bscse.uiu.ac.bd email address.');
                }
            } elseif (!in_array($role, ['student', 'alumni', 'faculty', 'club'], true)) {
                throw new RuntimeException('Choose a supported account type.');
            }
            $dup = db()->prepare('SELECT id FROM users WHERE LOWER(email)=LOWER(?) LIMIT 1');
            $dup->execute([$email]);
            if ($dup->fetch()) {
                throw new RuntimeException('An account with this email already exists. Sign in or use another email.');
            }
            $status = $isTestRole ? 'active' : 'pending_verification';
            $s = db()->prepare('INSERT INTO users(name,email,password_hash,role,status,created_at) VALUES(?,?,?,?,?,CURRENT_TIMESTAMP) RETURNING id');
            $s->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $status]);
            $id = (int)$s->fetchColumn();
            $tableMap = ['student' => 'student_profiles', 'alumni' => 'alumni_profiles', 'faculty' => 'faculty_profiles'];
            if (isset($tableMap[$role])) {
                db()->prepare("INSERT INTO {$tableMap[$role]}(user_id) VALUES(?)")->execute([$id]);
            }
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['user'] = ['id' => $id, 'name' => $name, 'email' => $email, 'role' => $role, 'status' => $status];
            touch_user_presence($id, true);
            if ($status === 'active') {
                flash('Account created as ' . ucfirst($role) . ' and ready for testing.');
                go($role === 'admin' ? 'admin' : 'feed');
            }
            flash('Account created. It remains read-only until verified.');
            go('verify');

        case 'login':
            $email = txt('email', 190);
            throttle('login:' . hash('sha256', mb_strtolower($email)), 30, 300);
            $s = db()->prepare('SELECT id,name,email,password_hash,role,status FROM users WHERE LOWER(email)=LOWER(?) LIMIT 1');
            $s->execute([$email]);
            $u = $s->fetch();
            if (!$u || !password_verify((string)($_POST['password'] ?? ''), $u['password_hash']) || $u['status'] === 'suspended') {
                throw new RuntimeException('Email or password is incorrect, or account access is unavailable.');
            }
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            unset($u['password_hash']);
            $_SESSION['user'] = $u;
            touch_user_presence((int)$u['id'], true);
            go($u['status'] === 'active' ? ($u['role'] === 'admin' ? 'admin' : 'feed') : 'verify');

        case 'logout':
            $logoutUid = (int)(me()['id'] ?? 0);
            if ($logoutUid > 0) {
                try {
                    db()->prepare('UPDATE users SET last_active_at=NULL WHERE id=?')->execute([$logoutUid]);
                } catch (Throwable $e) {
                }
            }
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            flash('You are signed out.');
            go('home');

        case 'verify':
            $u = require_login();
            db()->prepare("INSERT INTO user_verifications(user_id,kind,university_id,institutional_email,proof_note,status,created_at) VALUES(?,'initial',?,?,?,'pending',CURRENT_TIMESTAMP)")
                ->execute([$u['id'], txt('university_id', 100, false), txt('institutional_email', 190, false), txt('proof_note', 1000)]);
            flash('Verification request submitted for administrator review.');
            go('verify');

        case 'profile':
            $u = require_login();
            if ($u['role'] === 'admin') {
                handle_admin_profile_update($u);
            }
            $connVis = (string)($_POST['connections_visibility'] ?? 'connected_people');
            if (!in_array($connVis, ['connections_of_connections', 'connected_people', 'only_me'], true)) {
                $connVis = 'connected_people';
            }
            db()->prepare('UPDATE users SET connections_visibility=? WHERE id=?')->execute([$connVis, $u['id']]);
            if (in_array($u['role'], ['student', 'alumni', 'faculty'], true)) {
                $bio = txt('bio', 3000, false);
                $dept = txt('department', 160, false);
                $websiteUrl = validate_optional_url(txt('website_url', 500, false));
                $linkedinUrl = validate_optional_url(txt('linkedin_url', 500, false));
                $githubUrl = validate_optional_url(txt('github_url', 500, false));
                $xUrl = validate_optional_url(txt('x_url', 500, false));
                $facebookUrl = validate_optional_url(txt('facebook_url', 500, false));
                if ($u['role'] === 'student') {
                    $visibility = (string)($_POST['visibility'] ?? 'signed_in_users');
                    if (!in_array($visibility, ['signed_in_users', 'connections_only', 'limited'], true)) {
                        $visibility = 'signed_in_users';
                    }
                    $resAvail = (string)($_POST['research_availability'] ?? 'unavailable');
                    if (!in_array($resAvail, ['available', 'limited', 'unavailable'], true)) {
                        $resAvail = 'unavailable';
                    }
                    $gradYearRaw = txt('graduation_year', 4, false);
                    $gradYear = ($gradYearRaw !== '' && ctype_digit($gradYearRaw)) ? (int)$gradYearRaw : null;
                    db()->prepare('UPDATE student_profiles SET bio=?,department=?,program=?,academic_year=?,semester=?,graduation_year=?,visibility=?,research_availability=?,website_url=?,linkedin_url=?,github_url=?,x_url=?,facebook_url=? WHERE user_id=?')
                        ->execute([
                            $bio ?: null,
                            $dept ?: null,
                            txt('program', 160, false) ?: null,
                            txt('academic_year', 40, false) ?: null,
                            txt('semester', 40, false) ?: null,
                            $gradYear,
                            $visibility,
                            $resAvail,
                            $websiteUrl,
                            $linkedinUrl,
                            $githubUrl,
                            $xUrl,
                            $facebookUrl,
                            $u['id'],
                        ]);
                } elseif ($u['role'] === 'alumni') {
                    ensure_alumni_profile_columns(db());
                    $newName = txt('name', 120, false);
                    if ($newName !== '') {
                        db()->prepare('UPDATE users SET name=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$newName, $u['id']]);
                        $_SESSION['user']['name'] = $newName;
                    }
                    $curQ = db()->prepare('SELECT photo_path, cover_path FROM alumni_profiles WHERE user_id=? LIMIT 1');
                    $curQ->execute([$u['id']]);
                    $curMedia = $curQ->fetch() ?: ['photo_path' => null, 'cover_path' => null];
                    $photoPath = !empty($_FILES['photo']['name']) ? store_uploaded_image($_FILES['photo'], 'profile', 480) : ($curMedia['photo_path'] ?? null);
                    $coverPath = !empty($_FILES['cover']['name']) ? store_uploaded_image($_FILES['cover'], 'profile', 1600) : ($curMedia['cover_path'] ?? null);
                    $contactVis = (string)($_POST['contact_visibility'] ?? 'connections_only');
                    if (!in_array($contactVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
                        $contactVis = 'connections_only';
                    }
                    $postsVis = (string)($_POST['posts_visibility'] ?? 'signed_in_users');
                    if (!in_array($postsVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
                        $postsVis = 'signed_in_users';
                    }
                    $gradYearRaw = txt('graduation_year', 4, false);
                    $gradYear = ($gradYearRaw !== '' && ctype_digit($gradYearRaw)) ? (int)$gradYearRaw : null;
                    $phoneVal = txt('phone', 40, false) ?: null;
                    db()->prepare('INSERT INTO alumni_profiles(user_id,photo_path,cover_path,bio,department,graduation_year,"current_role",company,industry,location,phone,website_url,linkedin_url,github_url,x_url,facebook_url,contact_visibility,posts_visibility)
                        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                        ON CONFLICT (user_id) DO UPDATE SET
                            photo_path=EXCLUDED.photo_path,
                            cover_path=EXCLUDED.cover_path,
                            bio=EXCLUDED.bio,
                            department=EXCLUDED.department,
                            graduation_year=EXCLUDED.graduation_year,
                            "current_role"=EXCLUDED."current_role",
                            company=EXCLUDED.company,
                            industry=EXCLUDED.industry,
                            location=EXCLUDED.location,
                            phone=EXCLUDED.phone,
                            website_url=EXCLUDED.website_url,
                            linkedin_url=EXCLUDED.linkedin_url,
                            github_url=EXCLUDED.github_url,
                            x_url=EXCLUDED.x_url,
                            facebook_url=EXCLUDED.facebook_url,
                            contact_visibility=EXCLUDED.contact_visibility,
                            posts_visibility=EXCLUDED.posts_visibility')
                        ->execute([
                            $u['id'],
                            $photoPath,
                            $coverPath,
                            $bio ?: null,
                            $dept ?: null,
                            $gradYear,
                            txt('current_role', 160, false) ?: null,
                            txt('company', 160, false) ?: null,
                            txt('industry', 120, false) ?: null,
                            txt('location', 160, false) ?: null,
                            $phoneVal,
                            $websiteUrl,
                            $linkedinUrl,
                            $githubUrl,
                            $xUrl,
                            $facebookUrl,
                            $contactVis,
                            $postsVis,
                        ]);
                } elseif ($u['role'] === 'faculty') {
                    ensure_faculty_profile_columns(db());
                    $newName = txt('name', 120, false);
                    if ($newName !== '') {
                        db()->prepare('UPDATE users SET name=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$newName, $u['id']]);
                        $_SESSION['user']['name'] = $newName;
                    }
                    $curQ = db()->prepare('SELECT photo_path, cover_path FROM faculty_profiles WHERE user_id=? LIMIT 1');
                    $curQ->execute([$u['id']]);
                    $curMedia = $curQ->fetch() ?: ['photo_path' => null, 'cover_path' => null];
                    $photoPath = !empty($_FILES['photo']['name']) ? store_uploaded_image($_FILES['photo'], 'profile', 480) : ($curMedia['photo_path'] ?? null);
                    $coverPath = !empty($_FILES['cover']['name']) ? store_uploaded_image($_FILES['cover'], 'profile', 1600) : ($curMedia['cover_path'] ?? null);
                    $resAvail = (string)($_POST['research_availability'] ?? 'limited');
                    if (!in_array($resAvail, ['accepting', 'limited', 'not_accepting'], true)) {
                        $resAvail = 'limited';
                    }
                    $contactVis = (string)($_POST['contact_visibility'] ?? 'connections_only');
                    if (!in_array($contactVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
                        $contactVis = 'connections_only';
                    }
                    $postsVis = (string)($_POST['posts_visibility'] ?? 'signed_in_users');
                    if (!in_array($postsVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
                        $postsVis = 'signed_in_users';
                    }
                    $phoneVal = txt('phone', 40, false) ?: null;
                    db()->prepare('INSERT INTO faculty_profiles(user_id,photo_path,cover_path,bio,department,designation,qualifications,office_hours,contact_preferences,research_availability,phone,website_url,linkedin_url,github_url,x_url,facebook_url,contact_visibility,posts_visibility)
                        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                        ON CONFLICT (user_id) DO UPDATE SET
                            photo_path=EXCLUDED.photo_path,
                            cover_path=EXCLUDED.cover_path,
                            bio=EXCLUDED.bio,
                            department=EXCLUDED.department,
                            designation=EXCLUDED.designation,
                            qualifications=EXCLUDED.qualifications,
                            office_hours=EXCLUDED.office_hours,
                            contact_preferences=EXCLUDED.contact_preferences,
                            research_availability=EXCLUDED.research_availability,
                            phone=EXCLUDED.phone,
                            website_url=EXCLUDED.website_url,
                            linkedin_url=EXCLUDED.linkedin_url,
                            github_url=EXCLUDED.github_url,
                            x_url=EXCLUDED.x_url,
                            facebook_url=EXCLUDED.facebook_url,
                            contact_visibility=EXCLUDED.contact_visibility,
                            posts_visibility=EXCLUDED.posts_visibility')
                        ->execute([
                            $u['id'],
                            $photoPath,
                            $coverPath,
                            $bio ?: null,
                            $dept ?: null,
                            txt('designation', 160, false) ?: null,
                            txt('qualifications', 2000, false) ?: null,
                            txt('office_hours', 500, false) ?: null,
                            txt('contact_preferences', 500, false) ?: null,
                            $resAvail,
                            $phoneVal,
                            $websiteUrl,
                            $linkedinUrl,
                            $githubUrl,
                            $xUrl,
                            $facebookUrl,
                            $contactVis,
                            $postsVis,
                        ]);
                }
            }
            flash('Developer portfolio updated.');
            go('profile');

        case 'feed':
            $u = require_login(true);
            $content = txt('content', 4000, false);
            $postType = (string)($_POST['post_type'] ?? 'general');
            if (!in_array($postType, ['general', 'project_update', 'achievement', 'question', 'opportunity'], true)) {
                $postType = 'general';
            }
            $visibility = (string)($_POST['visibility'] ?? 'signed_in_users');
            if (!in_array($visibility, ['signed_in_users', 'connections_only', 'limited'], true)) {
                $visibility = 'signed_in_users';
            }
            $image = null;
            if (!empty($_FILES['image']['name'])) {
                $f = $_FILES['image'];
                $mime = ($f['error'] === UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name'])) ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : '';
                $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($types[$mime]) || (int)$f['size'] > 5242880) {
                    throw new RuntimeException('Choose a JPG, PNG, or WebP image under 5 MB.');
                }
                $dir = __DIR__ . '/uploads/feed';
                $canWriteLocal = !is_vercel_env() && ((is_dir($dir) && is_writable($dir)) || (!is_dir($dir) && @mkdir($dir, 0755, true)));
                if ($canWriteLocal) {
                    $image = bin2hex(random_bytes(20)) . '.' . $types[$mime];
                    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $image)) {
                        throw new RuntimeException('Could not save the image.');
                    }
                } else {
                    $bytes = @file_get_contents($f['tmp_name']);
                    if ($bytes === false) {
                        throw new RuntimeException('Could not read the uploaded image.');
                    }
                    if (strlen($bytes) > 900000 && extension_loaded('gd')) {
                        $srcImg = @imagecreatefromstring($bytes);
                        if ($srcImg !== false) {
                            $w = imagesx($srcImg);
                            $h = imagesy($srcImg);
                            $maxW = 1600;
                            if ($w > $maxW && $w > 0) {
                                $newH = max(1, (int)round($h * ($maxW / $w)));
                                $dst = imagecreatetruecolor($maxW, $newH);
                                imagecopyresampled($dst, $srcImg, 0, 0, 0, 0, $maxW, $newH, $w, $h);
                                imagedestroy($srcImg);
                                $srcImg = $dst;
                            }
                            ob_start();
                            imagejpeg($srcImg, null, 82);
                            $compressed = ob_get_clean();
                            imagedestroy($srcImg);
                            if (is_string($compressed) && $compressed !== '') {
                                $bytes = $compressed;
                                $mime = 'image/jpeg';
                            }
                        }
                    }
                    if (strlen($bytes) > 3145728) {
                        throw new RuntimeException('Image is too large for serverless storage. Please choose an image under 3 MB.');
                    }
                    $image = 'data:' . $mime . ';base64,' . base64_encode($bytes);
                }
            }
            if ($content === '' && !$image) {
                throw new RuntimeException('Write an update or attach an image.');
            }
            try {
                $pIns = db()->prepare("INSERT INTO posts(user_id,content,image_path,post_type,visibility,status,created_at) VALUES(?,?,?,?,?,'published',CURRENT_TIMESTAMP) RETURNING id");
                $pIns->execute([$u['id'], $content, $image, $postType, $visibility]);
                $newPostId = (int)$pIns->fetchColumn();
                if ($newPostId > 0 && $content !== '') {
                    notify_mentions($content, (int)$u['id'], (string)$u['name'], 'post', $newPostId);
                }
            } catch (Throwable $e) {
                if ($image && !str_starts_with($image, 'data:image/') && is_file(__DIR__ . '/uploads/feed/' . $image)) {
                    unlink(__DIR__ . '/uploads/feed/' . $image);
                }
                throw $e;
            }
            flash('Post published to your feed.');
            go(($_POST['return_to'] ?? '') === 'profile' ? 'profile' : 'feed', ($_POST['return_to'] ?? '') === 'profile' ? ['tab' => 'activity'] : []);

        case 'jobs':
            $u = require_login(true);
            if (!in_array($u['role'], ['alumni', 'faculty'], true)) {
                throw new RuntimeException('Only alumni and faculty members can post jobs.');
            }
            $deadline = txt('deadline', 10, false);
            $mode = txt('work_mode', 30);
            if (!in_array($mode, ['onsite', 'hybrid', 'remote'], true)) {
                throw new RuntimeException('Choose onsite, hybrid, or remote.');
            }
            $jobTitle = txt('title', 180);
            $jIns = db()->prepare("INSERT INTO jobs(poster_user_id,title,organization,category,location,work_mode,description,required_skills,deadline,status,created_at) VALUES(?,?,?,?,?,?,?,?,?,'open',CURRENT_TIMESTAMP) RETURNING id");
            $jIns->execute([$u['id'], $jobTitle, txt('organization', 180), txt('category', 60), txt('location', 160, false) ?: null, $mode, txt('description', 5000), txt('required_skills', 1000, false) ?: null, $deadline ?: null]);
            $newJobId = (int)$jIns->fetchColumn();
            if ($newJobId > 0) {
                $recips = db()->prepare("SELECT id FROM users WHERE status='active' AND id<>? AND role IN ('student','alumni') LIMIT 40");
                $recips->execute([$u['id']]);
                foreach ($recips->fetchAll(PDO::FETCH_COLUMN) as $rid) {
                    notify((int)$rid, 'job_opportunity', $u['name'] . ' posted a job opportunity: ' . $jobTitle, 'job', $newJobId, (int)$u['id'], '?page=jobs&apply_id=' . $newJobId);
                }
            }
            flash('Job posted.');
            go('jobs');

        case 'research':
        case 'projects':
        case 'clubs':
        case 'events':
            $u = require_login(true);
            if ($u['role'] === 'admin' && in_array($p, ['research', 'projects', 'clubs'], true)) {
                throw new RuntimeException('Administrator accounts manage campus modules from the Admin Console.');
            }
            $c = [
                'research' => ['research_opportunities', 'owner_user_id', 'title', 'area', 'open'],
                'projects' => ['projects', 'owner_user_id', 'title', 'category', 'open'],
                'clubs' => ['club_profiles', 'created_by_user_id', 'name', 'category', 'pending'],
                'events' => ['events', 'created_by_user_id', 'title', 'category', 'upcoming'],
            ][$p];
            [$table, $owner, $title, $category, $status] = $c;
            $desc = txt('description', 5000);
            db()->prepare("INSERT INTO $table($owner,$title,$category,description,status,created_at) VALUES(?,?,?,?,?,CURRENT_TIMESTAMP)")
                ->execute([$u['id'], txt('title', 180), txt('category', 100, false), $desc, $status]);
            flash(ucfirst($p) . ' item submitted.');
            go($p);

        case 'messages':
            $u = require_login(true);
            if ($u['role'] === 'admin') {
                throw new RuntimeException('Personal messaging is unavailable for administrator accounts.');
            }
            db()->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,created_at) SELECT ?,?,?,CURRENT_TIMESTAMP WHERE EXISTS(SELECT 1 FROM conversation_participants WHERE conversation_id=? AND user_id=?)')
                ->execute([(int)$_POST['conversation_id'], $u['id'], txt('body', 2000), (int)$_POST['conversation_id'], $u['id']]);
            flash('Message sent if you are a conversation participant.');
            go('messages');

        case 'admin':
            admin_handle_action();
            return;
    }
}

$isCollabActive = in_array($page, ['collaboration', 'research', 'projects'], true);
$searchPrefill = $page === 'network' ? trim((string)($_GET['q'] ?? '')) : '';
?><!doctype html>
<html lang="en" data-theme="dark" data-theme-pref="system">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#0D1113">
  <script>
    (function () {
      var pref = 'system';
      try {
        var saved = localStorage.getItem('uiu-connect-theme');
        if (saved === 'dark' || saved === 'light' || saved === 'system') pref = saved;
      } catch (e) {}
      var isDark = pref === 'dark' || (pref === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
      document.documentElement.setAttribute('data-theme-pref', pref);
      document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
      try {
        if (localStorage.getItem('uiu-connect-reduce-motion') === '1') {
          document.documentElement.setAttribute('data-reduce-motion', 'true');
        }
      } catch (e) {}
      var tc = document.querySelector('meta[name="theme-color"]');
      if (tc) tc.setAttribute('content', isDark ? '#0D1113' : '#F7F8FC');
      <?php if ($page === 'home'): ?>
      try {
        var rmIntro = document.documentElement.hasAttribute('data-reduce-motion')
          || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
        var navEntry = (window.performance && window.performance.getEntriesByType) ? window.performance.getEntriesByType('navigation')[0] : null;
        var navType = navEntry ? navEntry.type : ((window.performance && window.performance.navigation && window.performance.navigation.type === 1) ? 'reload' : 'navigate');
        var isReload = navType === 'reload';
        var skipLogoClick = sessionStorage.getItem('uiu_skip_next_intro') === '1';
        if (skipLogoClick) sessionStorage.removeItem('uiu_skip_next_intro');
        var sameOriginRef = false;
        try {
          sameOriginRef = Boolean(document.referrer && new URL(document.referrer).origin === window.location.origin);
        } catch (re) {}
        var firstSiteOpen = sessionStorage.getItem('uiu_site_entered') !== '1' && !sameOriginRef;

        if (!rmIntro && !skipLogoClick && (isReload || firstSiteOpen)) {
          document.documentElement.classList.add('uiu-intro-active');
          window.__uiuIntroFailsafe = setTimeout(function () {
            document.documentElement.classList.remove('uiu-intro-active', 'uiu-intro-revealing');
            var ov = document.getElementById('uiu-intro-overlay');
            if (ov) ov.remove();
            var b = document.querySelector('.topbar .brand.uiu-logo-lock');
            if (b) b.style.opacity = '';
          }, 3600);
        }
      } catch (e) {}
      <?php endif; ?>
      try { sessionStorage.setItem('uiu_site_entered', '1'); } catch (e) {}
      document.addEventListener('click', function (ev) {
        if (ev.target && ev.target.closest && ev.target.closest('a.brand.uiu-logo-lock')) {
          try { sessionStorage.setItem('uiu_skip_next_intro', '1'); } catch (e) {}
        }
      }, true);
    })();
  </script>
  <?php if ($page === 'home'): ?>
    <style>
      html.uiu-intro-active, html.uiu-intro-active body { background: #0D1113 !important; }
      html.uiu-intro-active:not(.uiu-intro-revealing) .app-shell-wrap,
      html.uiu-intro-active:not(.uiu-intro-revealing) .ambient-bg,
      html.uiu-intro-active:not(.uiu-intro-revealing) .mobile-bottom-dock { opacity: 0 !important; }
    </style>
  <?php endif; ?>
  <title><?= e(ucfirst($page)) ?> · UIU Connect</title>
  <link rel="icon" type="image/svg+xml" href="assets/img/uiu-connect-logo.svg?v=2">
  <link rel="shortcut icon" type="image/svg+xml" href="assets/img/uiu-connect-logo.svg?v=2">
  <link rel="apple-touch-icon" href="assets/img/uiu-connect-logo.svg?v=2">
  <link rel="stylesheet" href="assets/css/app.css?v=50">
</head>
<?php $hasActiveChat = ($page === 'messages' && ((int)($_GET['conversation_id'] ?? $_GET['id'] ?? 0) > 0)); ?>
<body class="page-<?= e($page) ?><?= $hasActiveChat ? ' has-active-chat' : '' ?>">
  <div aria-hidden="true" class="ambient-bg bg-theme-dark">
    <div class="ambient-vignette"></div>
    <div class="ambient-wide-halo ambient-wide-halo-lime"></div>
    <div class="ambient-ring-wrap">
      <div class="ambient-ring-conic ambient-ring-conic-lime"></div>
      <div class="ambient-ring-core ambient-ring-core-dark"></div>
      <svg class="ambient-ring-svg" viewBox="0 0 400 400" fill="none">
        <defs>
          <linearGradient id="limeRingCore" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#F2FF9E" stop-opacity="0.95"/>
            <stop offset="28%" stop-color="#A3E619" stop-opacity="0.45"/>
            <stop offset="52%" stop-color="#F2FF9E" stop-opacity="0.95"/>
            <stop offset="78%" stop-color="#8FD414" stop-opacity="0.4"/>
            <stop offset="100%" stop-color="#F2FF9E" stop-opacity="0.95"/>
          </linearGradient>
          <filter id="limeFlareGlow" x="-40%" y="-40%" width="180%" height="180%">
            <feGaussianBlur stdDeviation="6" result="blur"/>
            <feMerge>
              <feMergeNode in="blur"/>
              <feMergeNode in="SourceGraphic"/>
            </feMerge>
          </filter>
        </defs>
        <circle cx="200" cy="200" r="192" stroke="#C4F522" stroke-opacity="0.24" stroke-width="1.2"/>
        <circle cx="200" cy="200" r="178" stroke="url(#limeRingCore)" stroke-width="3.5" filter="url(#limeFlareGlow)"/>
        <path d="M 110 47 A 178 178 0 0 1 305 58" stroke="#F6FFB8" stroke-width="5" stroke-linecap="round" filter="url(#limeFlareGlow)" opacity="0.95"/>
        <path d="M 118 358 A 178 178 0 0 0 284 356" stroke="#F2FF9E" stroke-width="4.5" stroke-linecap="round" filter="url(#limeFlareGlow)" opacity="0.9"/>
        <circle cx="200" cy="200" r="164" stroke="#C4F522" stroke-opacity="0.18" stroke-width="1"/>
      </svg>
    </div>
    <svg class="ambient-trails-svg" preserveAspectRatio="none" viewBox="0 0 1440 900" fill="none">
      <defs>
        <linearGradient id="limeTrailA" x1="0%" y1="50%" x2="100%" y2="50%">
          <stop offset="0%" stop-color="#C4F522" stop-opacity="0"/>
          <stop offset="28%" stop-color="#C4F522" stop-opacity="0.52"/>
          <stop offset="55%" stop-color="#D9FF4D" stop-opacity="0.72"/>
          <stop offset="85%" stop-color="#C4F522" stop-opacity="0.45"/>
          <stop offset="100%" stop-color="#C4F522" stop-opacity="0"/>
        </linearGradient>
        <linearGradient id="limeTrailB" x1="0%" y1="50%" x2="100%" y2="50%">
          <stop offset="0%" stop-color="#E4FF75" stop-opacity="0"/>
          <stop offset="45%" stop-color="#C4F522" stop-opacity="0.34"/>
          <stop offset="100%" stop-color="#E4FF75" stop-opacity="0"/>
        </linearGradient>
      </defs>
      <g class="lime-trail-flow">
        <path d="M 180 205 Q 510 315 800 245 T 1440 165" stroke="url(#limeTrailA)" stroke-width="16" opacity="0.18"/>
        <path d="M 180 218 Q 520 330 820 258 T 1440 185" stroke="url(#limeTrailA)" stroke-width="2.4"/>
        <path d="M 180 232 Q 540 348 845 272 T 1440 208" stroke="url(#limeTrailB)" stroke-width="1.6"/>
        <path d="M 180 198 Q 490 295 790 230 T 1440 150" stroke="url(#limeTrailB)" stroke-width="1.2"/>
        <path class="lime-dash-beam" d="M 180 218 Q 520 330 820 258 T 1440 185" stroke="#E4FF75" stroke-width="3.2" stroke-linecap="round" opacity="0.82"/>
      </g>
    </svg>
    <span class="ambient-particle lime-particle" style="left:38%;top:17%;width:6px;height:6px;animation-delay:0s"></span>
    <span class="ambient-particle lime-particle" style="left:74%;top:25%;width:6px;height:6px;animation-delay:1.2s"></span>
    <span class="ambient-particle lime-particle" style="left:44%;top:31%;width:4px;height:4px;animation-delay:2.4s"></span>
    <span class="ambient-particle lime-particle" style="left:83%;top:21%;width:6px;height:6px;animation-delay:3.1s"></span>
    <span class="ambient-particle lime-particle" style="left:32%;top:28%;width:4px;height:4px;animation-delay:0.7s"></span>
  </div>
  <div aria-hidden="true" class="ambient-bg ambient-bg-light bg-theme-light">
    <div class="ambient-vignette-light"></div>
    <div class="ambient-wide-halo ambient-wide-halo-purple"></div>
    <div class="ambient-ring-wrap">
      <div class="ambient-ring-conic ambient-ring-conic-purple"></div>
      <div class="ambient-ring-core ambient-ring-core-light"></div>
      <svg class="ambient-ring-svg" viewBox="0 0 400 400" fill="none">
        <defs>
          <linearGradient id="purpleRingCore" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#F7931E" stop-opacity="0.95"/>
            <stop offset="28%" stop-color="#FFD6A3" stop-opacity="0.58"/>
            <stop offset="52%" stop-color="#F7931E" stop-opacity="0.95"/>
            <stop offset="78%" stop-color="#FFD6A3" stop-opacity="0.52"/>
            <stop offset="100%" stop-color="#F7931E" stop-opacity="0.95"/>
          </linearGradient>
          <filter id="purpleFlareGlow" x="-40%" y="-40%" width="180%" height="180%">
            <feGaussianBlur stdDeviation="6" result="blur"/>
            <feMerge>
              <feMergeNode in="blur"/>
              <feMergeNode in="SourceGraphic"/>
            </feMerge>
          </filter>
        </defs>
        <circle cx="200" cy="200" r="192" stroke="#F7931E" stroke-opacity="0.24" stroke-width="1.2"/>
        <circle cx="200" cy="200" r="178" stroke="url(#purpleRingCore)" stroke-width="3.5" filter="url(#purpleFlareGlow)"/>
        <path d="M 110 47 A 178 178 0 0 1 305 58" stroke="#FFB357" stroke-width="5" stroke-linecap="round" filter="url(#purpleFlareGlow)" opacity="0.9"/>
        <path d="M 118 358 A 178 178 0 0 0 284 356" stroke="#F7931E" stroke-width="4.5" stroke-linecap="round" filter="url(#purpleFlareGlow)" opacity="0.85"/>
        <circle cx="200" cy="200" r="164" stroke="#F7931E" stroke-opacity="0.18" stroke-width="1"/>
      </svg>
    </div>
    <svg class="ambient-trails-svg ambient-trails-svg-light" preserveAspectRatio="none" viewBox="0 0 1440 900" fill="none">
      <defs>
        <linearGradient id="purpleTrailA" x1="0%" y1="50%" x2="100%" y2="50%">
          <stop offset="0%" stop-color="#F7931E" stop-opacity="0"/>
          <stop offset="28%" stop-color="#FFB357" stop-opacity="0.45"/>
          <stop offset="55%" stop-color="#F7931E" stop-opacity="0.62"/>
          <stop offset="85%" stop-color="#FFC278" stop-opacity="0.42"/>
          <stop offset="100%" stop-color="#F7931E" stop-opacity="0"/>
        </linearGradient>
        <linearGradient id="purpleTrailB" x1="0%" y1="50%" x2="100%" y2="50%">
          <stop offset="0%" stop-color="#FFD6A3" stop-opacity="0"/>
          <stop offset="45%" stop-color="#F7931E" stop-opacity="0.32"/>
          <stop offset="100%" stop-color="#FFD6A3" stop-opacity="0"/>
        </linearGradient>
      </defs>
      <g class="lime-trail-flow">
        <path d="M 180 205 Q 510 315 800 245 T 1440 165" stroke="url(#purpleTrailA)" stroke-width="16" opacity="0.22"/>
        <path d="M 180 218 Q 520 330 820 258 T 1440 185" stroke="url(#purpleTrailA)" stroke-width="2.4"/>
        <path d="M 180 232 Q 540 348 845 272 T 1440 208" stroke="url(#purpleTrailB)" stroke-width="1.6"/>
        <path d="M 180 198 Q 490 295 790 230 T 1440 150" stroke="url(#purpleTrailB)" stroke-width="1.2"/>
        <path class="lime-dash-beam" d="M 180 218 Q 520 330 820 258 T 1440 185" stroke="#F7931E" stroke-width="3.2" stroke-linecap="round" opacity="0.85"/>
      </g>
    </svg>
    <span class="ambient-particle purple-particle" style="left:38%;top:17%;width:6px;height:6px;animation-delay:0s"></span>
    <span class="ambient-particle purple-particle" style="left:74%;top:25%;width:6px;height:6px;animation-delay:1.2s"></span>
    <span class="ambient-particle purple-particle" style="left:44%;top:31%;width:4px;height:4px;animation-delay:2.4s"></span>
    <span class="ambient-particle purple-particle" style="left:83%;top:21%;width:6px;height:6px;animation-delay:3.1s"></span>
    <span class="ambient-particle purple-particle" style="left:32%;top:28%;width:4px;height:4px;animation-delay:0.7s"></span>
  </div>
  <div class="app-shell-wrap">
  <header class="topbar <?= $user ? 'has-user' : 'is-guest' ?>">
    <div class="topbar-left">
      <a class="brand uiu-logo-lock" href="<?= url('home') ?>">
        <span class="brand-logo-wrap uiu-emblem-box">
          <svg class="uiu-emblem-svg" viewBox="220 198 360 364" role="img" aria-label="UIU Connect logo">
            <g transform="translate(0 -12)">
              <path class="uiu-shield-fill" d="M240 215 H560 V370 C560 450 490 505 400 545 C310 505 240 450 240 370 Z"/>
              <path class="uiu-shield" pathLength="1" d="M240 215 H560 V370 C560 450 490 505 400 545 C310 505 240 450 240 370 Z"/>
              <path class="uiu-glint" pathLength="1" aria-hidden="true" d="M240 215 H560 V370 C560 450 490 505 400 545 C310 505 240 450 240 370 Z"/>
              <path class="uiu-pl" d="M392 342 C372 324 335 318 300 328 V410 C335 400 372 406 392 424 Z"/>
              <path class="uiu-pr" d="M408 342 C428 324 465 318 500 328 V410 C465 400 428 406 408 424 Z"/>
              <circle class="uiu-node" cx="400" cy="296" r="10"/>
            </g>
          </svg>
        </span>
        <span class="uiu-wordmark"><span class="uiu-word-orange">UIU</span><span class="brand-sub uiu-word-connect">CONNECT</span></span>
      </a>
      <form class="global-search" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="network">
        <span class="global-search-icon" aria-hidden="true">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </span>
        <input id="global-search" name="q" type="search" value="<?= e($searchPrefill) ?>" placeholder="Search campus..." aria-label="Search campus">
      </form>
    </div>
    <nav class="pill-nav" aria-label="Primary navigation">
      <a class="<?= $page === 'feed' ? 'active lime-glow-active' : '' ?>" href="<?= url('feed') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/></svg>
        <span>Home</span>
      </a>
      <?php if ($user && ($user['role'] ?? '') === 'admin'): ?>
        <a class="<?= $page === 'admin' ? 'active lime-glow-active' : '' ?>" href="<?= url('admin') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          <span>Admin</span>
        </a>
      <?php else: ?>
        <a class="<?= $page === 'network' ? 'active lime-glow-active' : '' ?>" href="<?= url('network') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <span>Network</span>
        </a>
      <?php endif; ?>
      <a class="<?= $page === 'jobs' ? 'active lime-glow-active' : '' ?>" href="<?= url('jobs') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M2 12h20"/></svg>
        <span>Jobs</span>
      </a>
      <a class="<?= $isCollabActive ? 'active lime-glow-active' : '' ?>" href="<?= url('collaboration') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="5" r="3"/><circle cx="5" cy="19" r="3"/><circle cx="19" cy="19" r="3"/><line x1="10.5" y1="7.5" x2="6.5" y2="16.5"/><line x1="13.5" y1="7.5" x2="17.5" y2="16.5"/><line x1="8" y1="19" x2="16" y2="19"/></svg>
        <span>Collaboration</span>
      </a>
      <a class="<?= $page === 'clubs' ? 'active lime-glow-active' : '' ?>" href="<?= url('clubs') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
        <span>Clubs</span>
      </a>
    </nav>
    <div class="account">
      <?php if ($user): ?>
        <div class="account-actions">
          <button type="button" id="mobile-search-btn" class="mobile-icon-btn" title="Search" aria-label="Search campus" aria-expanded="false" aria-controls="mobile-search-bar">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          </button>
          <div class="notif-dropdown" id="notif-dropdown">
            <button type="button" id="notif-bell-btn" title="Notifications" aria-label="Notifications<?= $unreadNotifCount > 0 ? ' (' . $unreadNotifCount . ' unread)' : '' ?>" aria-haspopup="dialog" aria-expanded="false" aria-controls="notif-panel" class="bell-btn <?= $page === 'notifications' ? 'active lime-glow-active' : '' ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
              <span id="notif-bell-badge" class="notif-bell-badge" <?= $unreadNotifCount > 0 ? '' : 'hidden' ?>><?= $unreadNotifCount > 99 ? '99+' : $unreadNotifCount ?></span>
            </button>

            <section id="notif-panel" class="notif-panel" role="dialog" aria-label="Notifications" data-csrf="<?= e($_SESSION['csrf_token'] ?? '') ?>" hidden>
              <div class="notif-panel-head">
                <div class="notif-title-row">
                  <h2>Notifications</h2>
                  <span id="notif-header-count" class="notif-header-count" <?= $unreadNotifCount > 0 ? '' : 'hidden' ?>><?= $unreadNotifCount ?></span>
                </div>
                <div class="notif-more-wrap">
                  <button type="button" id="notif-more-btn" class="notif-more-btn" aria-haspopup="menu" aria-expanded="false" aria-controls="notif-more-menu" title="Notification options" aria-label="Notification options">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
                  </button>
                  <div id="notif-more-menu" class="notif-more-menu" role="menu" aria-label="Notification actions" hidden>
                    <button type="button" role="menuitem" id="notif-mark-all-btn" class="notif-more-item">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                      <span>Mark all as read</span>
                    </button>
                    <button type="button" role="menuitem" id="notif-open-settings-btn" class="notif-more-item">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.77 1 1.4 1H21a2 2 0 0 1 0 4h-.09c-.63 0-1.14.4-1.51 1z"/></svg>
                      <span>Notification settings</span>
                    </button>
                    <a role="menuitem" href="<?= url('notifications') ?>" class="notif-more-item">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/></svg>
                      <span>Open Notifications page</span>
                    </a>
                  </div>
                </div>
              </div>

              <div class="notif-filter-bar">
                <div class="notif-tabs" role="tablist" aria-label="Filter notifications">
                  <button type="button" role="tab" data-notif-filter="all" aria-selected="true" class="notif-tab is-active">All</button>
                  <button type="button" role="tab" data-notif-filter="unread" aria-selected="false" class="notif-tab">Unread</button>
                </div>
                <a class="notif-see-all" href="<?= url('notifications') ?>">See all</a>
              </div>

              <div id="notif-settings-pane" class="notif-settings-pane" hidden>
                <div class="notif-settings-head">
                  <strong>Notification settings</strong>
                  <button type="button" id="notif-close-settings-btn" class="notif-back-btn">Done</button>
                </div>
                <p class="notif-settings-sub">Choose which live alerts you receive across UIU Connect.</p>
                <label class="notif-toggle-row">
                  <span>Connection requests &amp; accepts</span>
                  <input type="checkbox" data-notif-pref="connection_requests" checked>
                </label>
                <label class="notif-toggle-row">
                  <span>Post likes &amp; reactions</span>
                  <input type="checkbox" data-notif-pref="post_likes" checked>
                </label>
                <label class="notif-toggle-row">
                  <span>Comments, replies &amp; mentions</span>
                  <input type="checkbox" data-notif-pref="comments_mentions" checked>
                </label>
                <label class="notif-toggle-row">
                  <span>Job &amp; research opportunities</span>
                  <input type="checkbox" data-notif-pref="job_research" checked>
                </label>
                <label class="notif-toggle-row">
                  <span>Alumni &amp; faculty interactions</span>
                  <input type="checkbox" data-notif-pref="alumni_faculty" checked>
                </label>
                <p id="notif-settings-status" class="notif-settings-status" aria-live="polite"></p>
              </div>

              <div id="notif-list" class="notif-scroll" tabindex="0"></div>

              <div class="notif-panel-foot">
                <a href="<?= url('notifications') ?>">See all notifications</a>
              </div>
            </section>
          </div>
          <?php if (($user['role'] ?? '') !== 'admin'): ?>
            <a href="<?= url('messages') ?>" id="nav-msg-link" class="msg-pill msg-icon-btn <?= $page === 'messages' ? 'active lime-glow-active' : '' ?>" title="Messages" aria-label="Messages<?= $convCount > 0 ? ' (' . $convCount . ' unread)' : '' ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
              <span id="msg-badge" class="msg-badge" <?= $convCount > 0 ? '' : 'hidden' ?>><?= $convCount > 99 ? '99+' : $convCount ?></span>
            </a>
          <?php endif; ?>
        </div>
        <span class="top-divider" aria-hidden="true"></span>
        <?php if ($user['role'] === 'admin'): ?>
          <a class="admin-link <?= $page === 'admin' ? 'active' : '' ?>" href="<?= url('admin') ?>">Console</a>
        <?php endif; ?>
        <div class="user-menu-dropdown" id="user-menu-dropdown">
          <button type="button" id="user-menu-btn" class="user-chip user-menu-trigger <?= in_array($page, ['profile', 'settings', 'help'], true) ? 'active' : '' ?>" aria-haspopup="menu" aria-expanded="false" aria-controls="user-menu-panel" title="Account menu">
            <span class="avatar sm"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
            <span class="user-chip-meta">
              <span class="user-chip-name"><?= e($user['name']) ?></span>
              <span class="user-chip-role"><?= e(ucfirst($user['role'])) ?></span>
            </span>
            <span class="user-chip-caret" aria-hidden="true">▾</span>
          </button>

          <section id="user-menu-panel" class="user-menu-panel" role="menu" aria-label="Account menu" hidden>
            <div id="user-menu-main" class="user-menu-view">
              <a href="<?= url('profile') ?>" role="menuitem" class="user-menu-profile-card">
                <span class="avatar md"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
                <span class="user-menu-profile-text">
                  <strong><?= e($user['name']) ?></strong>
                  <small>View profile</small>
                </span>
              </a>

              <div class="user-menu-divider" role="separator"></div>

              <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= url('admin') ?>" role="menuitem" class="user-menu-item">
                  <span class="user-menu-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                  </span>
                  <span class="user-menu-label">Admin console</span>
                  <span class="user-menu-arrow" aria-hidden="true">›</span>
                </a>
              <?php endif; ?>

              <a href="<?= url('settings') ?>" role="menuitem" class="user-menu-item">
                <span class="user-menu-ico" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.77 1 1.4 1H21a2 2 0 0 1 0 4h-.09c-.63 0-1.14.4-1.51 1z"/></svg>
                </span>
                <span class="user-menu-label">Settings and privacy</span>
                <span class="user-menu-arrow" aria-hidden="true">›</span>
              </a>

              <a href="<?= url('help') ?>" role="menuitem" class="user-menu-item">
                <span class="user-menu-ico" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </span>
                <span class="user-menu-label">Help and Support</span>
                <span class="user-menu-arrow" aria-hidden="true">›</span>
              </a>

              <?php if (($user['role'] ?? '') !== 'admin'): ?>
                <button type="button" role="menuitem" id="user-open-report-problem" class="user-menu-item">
                  <span class="user-menu-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                  </span>
                  <span class="user-menu-label">Report a problem</span>
                </button>
              <?php endif; ?>

              <button type="button" role="menuitem" id="user-open-display-btn" class="user-menu-item">
                <span class="user-menu-ico" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </span>
                <span class="user-menu-label">Display and accessibility</span>
                <span class="user-menu-arrow" aria-hidden="true">›</span>
              </button>

              <form method="post" action="<?= url('logout') ?>" class="user-menu-logout-form">
                <?= csrf() ?>
                <button type="submit" role="menuitem" class="user-menu-item is-logout">
                  <span class="user-menu-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                  </span>
                  <span class="user-menu-label">Log out</span>
                </button>
              </form>
            </div>

            <div id="user-menu-display" class="user-menu-view" hidden>
              <div class="user-sub-head">
                <button type="button" id="user-display-back" class="user-sub-back" aria-label="Back to account menu">←</button>
                <strong>Display and accessibility</strong>
              </div>
              <p class="user-sub-desc">Adjust how UIU Connect looks on your device.</p>
              <div class="user-theme-list">
                <button type="button" role="menuitemradio" data-theme-choice="system" aria-checked="true" class="theme-menu-item">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                  <span>System</span>
                  <span class="theme-menu-check" aria-hidden="true">✓</span>
                </button>
                <button type="button" role="menuitemradio" data-theme-choice="light" aria-checked="false" class="theme-menu-item">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                  <span>Light mode</span>
                  <span class="theme-menu-check" aria-hidden="true">✓</span>
                </button>
                <button type="button" role="menuitemradio" data-theme-choice="dark" aria-checked="false" class="theme-menu-item">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                  <span>Dark mode</span>
                  <span class="theme-menu-check" aria-hidden="true">✓</span>
                </button>
              </div>
              <div class="user-menu-divider" role="separator"></div>
              <label class="user-a11y-row">
                <span>Reduce motion</span>
                <input type="checkbox" id="a11y-reduce-motion">
              </label>
            </div>
          </section>
        </div>
      <?php else: ?>
        <a href="<?= url('login') ?>">Sign in</a>
        <a class="button small lime-glow-active" href="<?= url('register') ?>">Join community</a>
      <?php endif; ?>
    </div>
    <button class="menu-toggle" aria-label="Toggle navigation" aria-expanded="false">☰</button>
  </header>
  <?php if ($user): ?>
    <div id="mobile-search-bar" class="mobile-search-bar" hidden>
      <form method="get" action="index.php" class="mobile-search-form" role="search">
        <input type="hidden" name="page" value="network">
        <input id="mobile-search-input" name="q" type="search" value="<?= e($searchPrefill) ?>" placeholder="Search students, alumni, faculty..." aria-label="Search UIU Connect">
        <button type="submit" class="button small">Search</button>
        <button type="button" id="mobile-search-close" class="mobile-search-close" aria-label="Close search">✕</button>
      </form>
    </div>
  <?php endif; ?>
  <section id="page-skeleton" class="page-skeleton" aria-hidden="true" hidden>
    <div class="sk-head">
      <div class="sk-line sk-eyebrow"></div>
      <div class="sk-line sk-title"></div>
      <div class="sk-line sk-sub"></div>
    </div>
    <div class="sk-grid">
      <div class="sk-card sk-side">
        <div class="sk-avatar"></div>
        <div class="sk-line sk-w60 sk-center"></div>
        <div class="sk-line sk-w45 sk-center"></div>
        <div class="sk-divider"></div>
        <div class="sk-line sk-pill"></div>
        <div class="sk-line sk-w85"></div>
        <div class="sk-line sk-w75"></div>
        <div class="sk-line sk-w80"></div>
      </div>
      <div class="sk-main">
        <div class="sk-card">
          <div class="sk-row">
            <div class="sk-avatar sm"></div>
            <div class="sk-col">
              <div class="sk-line sk-w35"></div>
              <div class="sk-line sk-w25"></div>
            </div>
          </div>
          <div class="sk-line sk-w95"></div>
          <div class="sk-line sk-w85"></div>
          <div class="sk-media"></div>
        </div>
        <div class="sk-card">
          <div class="sk-row">
            <div class="sk-avatar sm"></div>
            <div class="sk-col">
              <div class="sk-line sk-w40"></div>
              <div class="sk-line sk-w30"></div>
            </div>
          </div>
          <div class="sk-line sk-w90"></div>
          <div class="sk-line sk-w70"></div>
        </div>
      </div>
      <div class="sk-card sk-right">
        <div class="sk-line sk-w55"></div>
        <div class="sk-line sk-w90"></div>
        <div class="sk-line sk-w75"></div>
        <div class="sk-divider"></div>
        <div class="sk-line sk-w85"></div>
        <div class="sk-line sk-w65"></div>
      </div>
    </div>
  </section>
  <main class="shell">
    <?php $siteBanner = trim(uiu_setting('site_banner_text', '')); ?>
    <?php if ($siteBanner !== ''): ?>
      <div class="adm-site-banner" role="note">
        <span class="adm-site-banner-dot" aria-hidden="true"></span>
        <span><?= e($siteBanner) ?></span>
      </div>
    <?php endif; ?>
    <?php if ($notice): ?>
      <div class="flash <?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
    <?php endif; ?>
    <?php require __DIR__ . '/includes/views.php'; ?>
  </main>
  <?php if ($user): ?>
    <div id="problem-report-modal" class="up-report-modal" role="dialog" aria-modal="true" aria-labelledby="problem-report-title" hidden>
      <div class="up-report-card">
        <div class="up-report-head">
          <h3 id="problem-report-title">Report a problem</h3>
          <button type="button" class="up-report-close" id="problem-report-close" aria-label="Close report a problem dialog">✕</button>
        </div>
        <p class="muted">Help us improve UIU Connect. Tell us what went wrong or what feedback you have.</p>
        <form method="post" action="<?= url('settings') ?>" class="up-report-form">
          <?= csrf() ?>
          <input type="hidden" name="op" value="report_problem">
          <input type="hidden" name="next_page" value="<?= e($page) ?>">
          <input type="hidden" name="page_url" id="problem-report-url" value="">
          <label>Category
            <select name="category" required>
              <option value="Bug or broken feature">Bug or broken feature</option>
              <option value="UI or display layout issue">UI or display layout issue</option>
              <option value="Notifications or messaging">Notifications or messaging</option>
              <option value="Privacy or account access">Privacy or account access</option>
              <option value="Other feedback">Other feedback</option>
            </select>
          </label>
          <label class="up-report-details">
            <span>What happened?</span>
            <textarea name="description" rows="4" required maxlength="2000" placeholder="Include steps or details so we can fix it quickly..."></textarea>
          </label>
          <div class="up-report-actions">
            <button type="button" class="button outline small" id="problem-report-cancel">Cancel</button>
            <button type="submit" class="button small">Send Report</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>
  <div id="uiu-popup-toast" class="uiu-popup-toast" role="status" aria-live="polite" hidden>
    <span class="uiu-popup-ico" aria-hidden="true">✓</span>
    <span id="uiu-popup-text"></span>
  </div>
  <footer>
    <span>UIU Connect · Verified campus community, developer portfolios &amp; Harvard CV studio</span>
    <span>All timestamps use UTC</span>
  </footer>
  </div>
  <?php if ($user): ?>
    <nav class="mobile-bottom-dock" aria-label="Mobile navigation">
      <a class="<?= $page === 'feed' ? 'active lime-glow-active' : '' ?>" href="<?= url('feed') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/></svg>
        <span>Home</span>
      </a>
      <?php if (($user['role'] ?? '') === 'admin'): ?>
        <a class="<?= $page === 'admin' ? 'active lime-glow-active' : '' ?>" href="<?= url('admin') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          <span>Admin</span>
        </a>
      <?php else: ?>
        <a class="<?= $page === 'network' ? 'active lime-glow-active' : '' ?>" href="<?= url('network') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <span>Network</span>
        </a>
      <?php endif; ?>
      <a class="<?= $page === 'jobs' ? 'active lime-glow-active' : '' ?>" href="<?= url('jobs') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M2 12h20"/></svg>
        <span>Jobs</span>
      </a>
      <a class="<?= $isCollabActive ? 'active lime-glow-active' : '' ?>" href="<?= url('collaboration') ?>" title="Collaboration" aria-label="Collaboration">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="5" r="3"/><circle cx="5" cy="19" r="3"/><circle cx="19" cy="19" r="3"/><line x1="10.5" y1="7.5" x2="6.5" y2="16.5"/><line x1="13.5" y1="7.5" x2="17.5" y2="16.5"/><line x1="8" y1="19" x2="16" y2="19"/></svg>
        <span>Collab</span>
      </a>
      <a class="<?= $page === 'clubs' ? 'active lime-glow-active' : '' ?>" href="<?= url('clubs') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
        <span>Clubs</span>
      </a>
    </nav>
  <?php endif; ?>
  <script src="assets/js/app.js?v=45" defer></script>
  <?php if ($page === 'home'): ?>
    <script src="assets/js/hero-intro.js?v=2" defer></script>
    <script src="assets/js/landing.js?v=1" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script type="module" src="assets/js/hero-particles.js?v=3"></script>
  <?php endif; ?>
</body>
</html>
