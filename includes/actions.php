<?php
declare(strict_types=1);

/** State-changing handlers for the community modules. Each mutation is CSRF gated by index.php. */
function extended_action(string $p): bool {
    global $config;
    $op = (string)($_POST['op'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($p === 'cv' && $op === 'generate_harvard_cv') {
        $u = require_login(true);
        if ($u['role'] === 'admin') {
            throw new RuntimeException('Administrator accounts do not generate member CVs.');
        }
        require_once __DIR__ . '/harvard-cv.php';
        $overrides = [
            'target_role' => txt('target_role', 180, false),
            'summary' => txt('summary', 3000, false),
        ];
        $result = generate_and_store_harvard_cv($u, $overrides);
        log_action('generate_harvard_cv', 'user', (int)$u['id']);

        $intent = (string)($_POST['intent'] ?? 'save');
        if ($intent === 'download') {
            if ($u['role'] !== 'admin' && uiu_setting('cv_downloads_enabled', '1') !== '1') {
                throw new RuntimeException('CV downloads are currently disabled by an administrator.');
            }
            header('Content-Type: application/pdf');
            header('Content-Length: ' . strlen($result['bytes']));
            header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
            header('X-Content-Type-Options: nosniff');
            echo $result['bytes'];
            exit;
        }
        if ($intent === 'apply') {
            $applyJob = (int)($_POST['apply_job'] ?? 0);
            $applyResearch = (int)($_POST['apply_research'] ?? 0);
            $applyProject = (int)($_POST['apply_project'] ?? 0);
            if ($applyJob > 0) {
                flash($result['saved_to_profile']
                    ? 'Harvard CV created and attached to your profile! Review and submit your job application below.'
                    : 'Harvard CV generated! Review and submit your job application below.');
                go('jobs', ['apply_id' => $applyJob]);
            }
            if ($applyResearch > 0) {
                flash($result['saved_to_profile']
                    ? 'Harvard CV created and attached to your profile! Submit your research application below.'
                    : 'Harvard CV generated! Submit your research application below.');
                go('research', ['apply_id' => $applyResearch]);
            }
            if ($applyProject > 0) {
                flash('Harvard CV created! Submit your project join request below.');
                go('projects', ['apply_id' => $applyProject]);
            }
            $next = (string)($_POST['next'] ?? 'jobs');
            if (!in_array($next, ['jobs', 'research', 'projects'], true)) {
                $next = 'jobs';
            }
            flash($result['saved_to_profile']
                ? 'CV generated and saved to your profile. Pick an opportunity to apply!'
                : 'CV generated! Pick an opportunity to start your application.');
            go($next);
        }

        flash($result['saved_to_profile']
            ? 'Harvard CV PDF generated and saved to your profile.'
            : 'Harvard CV preview updated. Use Download PDF inside Generate CV to save a copy.');
        go('cv');
    }

    if ($p === 'profile' && $op === 'update_bio') {
        $u = require_login();
        $table = [
            'student' => 'student_profiles',
            'alumni' => 'alumni_profiles',
            'faculty' => 'faculty_profiles',
        ][$u['role']] ?? null;
        if (!$table) {
            throw new RuntimeException('Bio editing is unavailable for this account.');
        }
        $bio = txt('bio', 3000, false);
        db()->prepare("UPDATE $table SET bio = ? WHERE user_id = ?")->execute([$bio ?: null, $u['id']]);
        flash('Bio updated.');
        go('profile', ['tab' => 'about']);
    }

    if ($p === 'profile' && $op === 'alumni_privacy') {
        $u = require_login();
        if ($u['role'] !== 'alumni') {
            throw new RuntimeException('Alumni access required.');
        }
        ensure_alumni_profile_columns(db());
        $connVis = (string)($_POST['connections_visibility'] ?? 'connected_people');
        if (!in_array($connVis, ['connections_of_connections', 'connected_people', 'only_me'], true)) {
            $connVis = 'connected_people';
        }
        $contactVis = (string)($_POST['contact_visibility'] ?? 'connections_only');
        if (!in_array($contactVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
            $contactVis = 'connections_only';
        }
        $postsVis = (string)($_POST['posts_visibility'] ?? 'signed_in_users');
        if (!in_array($postsVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
            $postsVis = 'signed_in_users';
        }
        db()->prepare('UPDATE users SET connections_visibility=? WHERE id=?')->execute([$connVis, $u['id']]);
        db()->prepare('INSERT INTO alumni_profiles(user_id, contact_visibility, posts_visibility) VALUES(?,?,?) ON CONFLICT (user_id) DO UPDATE SET contact_visibility=EXCLUDED.contact_visibility, posts_visibility=EXCLUDED.posts_visibility')
            ->execute([$u['id'], $contactVis, $postsVis]);
        flash('Alumni privacy settings updated.');
        go('profile', ['tab' => 'account']);
    }

    if ($p === 'profile' && $op === 'mentor_decision') {
        $u = require_login(true);
        $decision = (string)($_POST['decision'] ?? '');
        if (!in_array($decision, ['accepted', 'declined'], true)) {
            throw new RuntimeException('Invalid mentorship decision.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $iq = $pdo->prepare("SELECT pmi.id, pmi.project_id, p.title, p.owner_user_id FROM project_mentor_invites pmi JOIN projects p ON p.id=pmi.project_id WHERE pmi.id=? AND pmi.mentor_user_id=? AND pmi.status='pending' FOR UPDATE");
            $iq->execute([$id, $u['id']]);
            $inv = $iq->fetch();
            if (!$inv) {
                throw new RuntimeException('Mentorship invite is no longer pending.');
            }
            $pdo->prepare("UPDATE project_mentor_invites SET status=?, responded_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$decision, $id]);
            if ($decision === 'accepted') {
                $pdo->prepare("UPDATE projects SET mentor_user_id=? WHERE id=? AND mentor_user_id IS NULL")->execute([$u['id'], (int)$inv['project_id']]);
            }
            $pdo->commit();
            notify((int)$inv['owner_user_id'], $u['role'] . '_interaction', $u['name'] . ' ' . $decision . ' your project mentorship invite for "' . $inv['title'] . '".', 'project', (int)$inv['project_id'], (int)$u['id'], '?page=projects');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        flash($decision === 'accepted' ? 'Mentorship invitation accepted.' : 'Mentorship invitation declined.');
        go('profile', ['tab' => 'opportunities']);
    }

    if ($p === 'profile' && $op === 'faculty_privacy') {
        $u = require_login();
        if ($u['role'] !== 'faculty') {
            throw new RuntimeException('Faculty access required.');
        }
        ensure_faculty_profile_columns(db());
        $connVis = (string)($_POST['connections_visibility'] ?? 'connected_people');
        if (!in_array($connVis, ['connections_of_connections', 'connected_people', 'only_me'], true)) {
            $connVis = 'connected_people';
        }
        $contactVis = (string)($_POST['contact_visibility'] ?? 'connections_only');
        if (!in_array($contactVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
            $contactVis = 'connections_only';
        }
        $postsVis = (string)($_POST['posts_visibility'] ?? 'signed_in_users');
        if (!in_array($postsVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
            $postsVis = 'signed_in_users';
        }
        db()->prepare('UPDATE users SET connections_visibility=? WHERE id=?')->execute([$connVis, $u['id']]);
        db()->prepare('INSERT INTO faculty_profiles(user_id, contact_visibility, posts_visibility) VALUES(?,?,?) ON CONFLICT (user_id) DO UPDATE SET contact_visibility=EXCLUDED.contact_visibility, posts_visibility=EXCLUDED.posts_visibility')
            ->execute([$u['id'], $contactVis, $postsVis]);
        flash('Faculty privacy settings updated.');
        go('profile', ['tab' => 'account']);
    }

    if (in_array($p, ['profile', 'settings'], true) && $op === 'password_change') {
        $u = require_login();
        $q = db()->prepare('SELECT password_hash FROM users WHERE id=?');
        $q->execute([$u['id']]);
        $hash = $q->fetchColumn();
        if (!$hash || !password_verify((string)($_POST['current_password'] ?? ''), $hash)) {
            throw new RuntimeException('Current password is incorrect.');
        }
        $new = (string)($_POST['new_password'] ?? '');
        if ($new === '') {
            throw new RuntimeException('Enter a new password.');
        }
        if ($new !== (string)($_POST['confirm_password'] ?? '')) {
            throw new RuntimeException('The new passwords do not match.');
        }
        db()->prepare('UPDATE users SET password_hash=?,updated_at=CURRENT_TIMESTAMP WHERE id=?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        flash('Password changed.');
        if ($p === 'settings' || ($_POST['return_to'] ?? '') === 'settings') {
            go('settings');
        }
        $pwRet = (string)($_POST['return_tab'] ?? ($u['role'] === 'faculty' ? 'account' : 'cv'));
        if (!in_array($pwRet, ['cv', 'account'], true)) {
            $pwRet = 'cv';
        }
        go('profile', ['tab' => $pwRet]);
    }

    if ($p === 'settings') {
        $u = require_login();
        if ($op === 'save_privacy') {
            $connVis = (string)($_POST['connections_visibility'] ?? 'connected_people');
            if (!in_array($connVis, ['connections_of_connections', 'connected_people', 'only_me'], true)) {
                $connVis = 'connected_people';
            }
            db()->prepare('UPDATE users SET connections_visibility=? WHERE id=?')->execute([$connVis, $u['id']]);
            if ($u['role'] === 'student') {
                $vis = (string)($_POST['visibility'] ?? 'signed_in_users');
                if (!in_array($vis, ['signed_in_users', 'connections_only', 'limited'], true)) {
                    $vis = 'signed_in_users';
                }
                $resAvail = (string)($_POST['research_availability'] ?? 'unavailable');
                if (!in_array($resAvail, ['available', 'limited', 'unavailable'], true)) {
                    $resAvail = 'unavailable';
                }
                $cvVis = (string)($_POST['cv_visibility'] ?? 'private');
                if (!in_array($cvVis, ['private', 'connections', 'signed_in_users'], true)) {
                    $cvVis = 'private';
                }
                db()->prepare('UPDATE student_profiles SET visibility=?,research_availability=?,cv_visibility=?,cv_download_allowed=? WHERE user_id=?')
                    ->execute([$vis, $resAvail, $cvVis, isset($_POST['cv_download_allowed']) ? '1' : '0', $u['id']]);
            } elseif ($u['role'] === 'alumni') {
                ensure_alumni_profile_columns(db());
                $contactVis = (string)($_POST['contact_visibility'] ?? 'connections_only');
                if (!in_array($contactVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
                    $contactVis = 'connections_only';
                }
                $postsVis = (string)($_POST['posts_visibility'] ?? 'signed_in_users');
                if (!in_array($postsVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
                    $postsVis = 'signed_in_users';
                }
                $phone = txt('phone', 40, false) ?: null;
                db()->prepare('INSERT INTO alumni_profiles(user_id,contact_visibility,posts_visibility,phone) VALUES(?,?,?,?) ON CONFLICT (user_id) DO UPDATE SET contact_visibility=EXCLUDED.contact_visibility,posts_visibility=EXCLUDED.posts_visibility,phone=EXCLUDED.phone')
                    ->execute([$u['id'], $contactVis, $postsVis, $phone]);
            } elseif ($u['role'] === 'faculty') {
                ensure_faculty_profile_columns(db());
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
                $phone = txt('phone', 40, false) ?: null;
                db()->prepare('INSERT INTO faculty_profiles(user_id,research_availability,contact_visibility,posts_visibility,phone) VALUES(?,?,?,?,?) ON CONFLICT (user_id) DO UPDATE SET research_availability=EXCLUDED.research_availability,contact_visibility=EXCLUDED.contact_visibility,posts_visibility=EXCLUDED.posts_visibility,phone=EXCLUDED.phone')
                    ->execute([$u['id'], $resAvail, $contactVis, $postsVis, $phone]);
            }
            flash('Settings and privacy preferences saved.');
            go('settings');
        }
        if ($op === 'save_notifications') {
            $prefs = [
                'connection_requests' => isset($_POST['pref_connection_requests']),
                'post_likes' => isset($_POST['pref_post_likes']),
                'comments_mentions' => isset($_POST['pref_comments_mentions']),
                'job_research' => isset($_POST['pref_job_research']),
                'alumni_faculty' => isset($_POST['pref_alumni_faculty']),
            ];
            db()->prepare('UPDATE users SET notification_prefs=? WHERE id=?')
                ->execute([json_encode($prefs, JSON_UNESCAPED_UNICODE), $u['id']]);
            flash('Notification settings saved.');
            go('settings');
        }
        if ($op === 'report_problem') {
            $cat = txt('category', 120);
            $desc = txt('description', 2000);
            $pageUrl = txt('page_url', 500, false);
            db()->prepare('INSERT INTO problem_reports(user_id,category,page_url,description,status,created_at) VALUES(?,?,?,?,?,CURRENT_TIMESTAMP)')
                ->execute([$u['id'], $cat, $pageUrl ?: null, $desc, 'open']);
            audit((int)$u['id'], 'problem_report', 'system', 0, $cat);
            flash('Thank you! Your problem report has been submitted to UIU Connect support.');
            $nextPage = (string)($_POST['next_page'] ?? 'feed');
            $safePages = ['feed', 'network', 'profile', 'settings', 'help', 'jobs', 'collaboration', 'clubs', 'messages', 'events', 'notices', 'notifications', 'cv', 'applications'];
            go(in_array($nextPage, $safePages, true) ? $nextPage : 'feed');
        }
        if ($op === 'unmute_user') {
            $target = (int)($_POST['target_id'] ?? $id);
            db()->prepare('DELETE FROM user_feed_mutes WHERE user_id=? AND target_user_id=?')->execute([$u['id'], $target]);
            flash('Posts from that member will now appear in your feed again.');
            go('settings');
        }
        if ($op === 'remove_favorite') {
            $target = (int)($_POST['target_id'] ?? $id);
            db()->prepare('DELETE FROM user_favorites WHERE user_id=? AND target_user_id=?')->execute([$u['id'], $target]);
            flash('Removed member from favorites.');
            go('settings');
        }
        if ($op === 'unsave_post') {
            db()->prepare('DELETE FROM saved_posts WHERE user_id=? AND post_id=?')->execute([$u['id'], $id]);
            flash('Removed post from saved items.');
            go('settings');
        }
        if ($op === 'unarchive_post') {
            db()->prepare("UPDATE posts SET status='published' WHERE id=? AND user_id=? AND status='archived'")->execute([$id, $u['id']]);
            flash('Post restored from archive.');
            go('settings');
        }
    }

    if ($p === 'profile' && $op === 'item_add') {
        $u = require_login();
        if ($u['role'] === 'admin') {
            throw new RuntimeException('Use Edit Profile on your administrator work hub.');
        }
        $kind = (string)($_POST['kind'] ?? '');
        if ($kind === 'skill' || $kind === 'interest') {
            $table = $kind === 'skill' ? 'user_skills' : 'user_interests';
            $col = $kind;
            $val = txt('value', $kind === 'skill' ? 100 : 120);
            db()->prepare("INSERT INTO $table(user_id,$col) VALUES(?,?) ON CONFLICT DO NOTHING")->execute([$u['id'], $val]);
        } else {
            $maps = [
                'project' => ['profile_projects', ['user_id', 'title', 'description', 'url']],
                'achievement' => ['profile_achievements', ['user_id', 'title', 'description']],
                'experience' => ['profile_experience', ['user_id', 'title', 'organization', 'description']],
                'education' => ['profile_education', ['user_id', 'institution', 'program', 'year', 'details']],
            ];
            if (!isset($maps[$kind])) {
                throw new RuntimeException('Choose a supported portfolio item.');
            }
            [$table, $fields] = $maps[$kind];
            $cols = implode(',', array_slice($fields, 1));
            $values = [];
            foreach (array_slice($fields, 1) as $col) {
                $max = ($col === 'description' || $col === 'details') ? 3000 : ($col === 'url' ? 500 : ($col === 'year' ? 40 : 180));
                $value = txt($col, $max, !in_array($col, ['url', 'details'], true));
                if ($col === 'url' && $value !== '') {
                    if (!filter_var($value, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''), ['https', 'http'], true)) {
                        throw new RuntimeException('Use a valid http or https portfolio link.');
                    }
                }
                $values[] = $value ?: null;
            }
            $marks = implode(',', array_fill(0, count($fields), '?'));
            db()->prepare("INSERT INTO $table(user_id,$cols) VALUES($marks)")->execute(array_merge([$u['id']], $values));
        }
        flash('Portfolio item added.');
        $returnTo = ($_POST['return_to'] ?? '') === 'cv' ? 'cv' : 'profile';
        if ($returnTo === 'cv') {
            go('cv');
        }
        $returnTab = (string)($_POST['return_tab'] ?? 'about');
        if (!in_array($returnTab, ['about', 'activity', 'posts', 'projects', 'cv', 'achievements', 'edit', 'opportunities', 'connections'], true)) {
            $returnTab = 'about';
        }
        go('profile', ['tab' => $returnTab]);
    }

    if ($p === 'profile' && $op === 'item_delete') {
        $u = require_login();
        if ($u['role'] === 'admin') {
            throw new RuntimeException('Use Edit Profile on your administrator work hub.');
        }
        $kind = (string)($_POST['kind'] ?? '');
        if (in_array($kind, ['skill', 'interest'], true)) {
            $table = $kind === 'skill' ? 'user_skills' : 'user_interests';
            $col = $kind;
            db()->prepare("DELETE FROM $table WHERE user_id=? AND $col=?")->execute([$u['id'], txt('value', 120)]);
        } else {
            $maps = [
                'project' => 'profile_projects',
                'achievement' => 'profile_achievements',
                'experience' => 'profile_experience',
                'education' => 'profile_education',
            ];
            if (!isset($maps[$kind])) {
                throw new RuntimeException('Invalid portfolio item.');
            }
            $table = $maps[$kind];
            db()->prepare("DELETE FROM $table WHERE id=? AND user_id=?")->execute([$id, $u['id']]);
        }
        flash('Portfolio item removed.');
        $returnTab = (string)($_POST['return_tab'] ?? 'about');
        if (!in_array($returnTab, ['about', 'activity', 'posts', 'projects', 'cv', 'achievements', 'edit', 'opportunities', 'connections'], true)) {
            $returnTab = 'about';
        }
        go('profile', ['tab' => $returnTab]);
    }

    if ($p === 'profile' && in_array($op, ['cv_upload', 'cv_delete', 'cv_settings'], true)) {
        $u = require_login(true);
        if ($u['role'] !== 'student') {
            throw new RuntimeException('Only student profiles manage a CV.');
        }
        $q = db()->prepare('SELECT cv_path FROM student_profiles WHERE user_id=?');
        $q->execute([$u['id']]);
        $previous = $q->fetchColumn();
        if ($op === 'cv_settings') {
            $visibility = (string)($_POST['cv_visibility'] ?? 'private');
            if (!in_array($visibility, ['private', 'connections', 'signed_in_users'], true)) {
                throw new RuntimeException('Invalid CV visibility.');
            }
            db()->prepare('UPDATE student_profiles SET cv_visibility=?,cv_download_allowed=? WHERE user_id=?')
                ->execute([$visibility, isset($_POST['cv_download_allowed']) ? '1' : '0', $u['id']]);
        } elseif ($op === 'cv_delete') {
            db()->prepare('UPDATE student_profiles SET cv_path=NULL WHERE user_id=?')->execute([$u['id']]);
            if ($previous) {
                $old = realpath($config['upload_dir'] . DIRECTORY_SEPARATOR . basename($previous));
                $base = realpath($config['upload_dir']);
                if ($old && $base && str_starts_with($old, $base . DIRECTORY_SEPARATOR)) {
                    @unlink($old);
                }
            }
        } else {
            if (empty($_FILES['cv']['tmp_name']) || !is_uploaded_file($_FILES['cv']['tmp_name'])) {
                throw new RuntimeException('Choose a CV file to upload.');
            }
            $file = $_FILES['cv'];
            if ($file['error'] !== UPLOAD_ERR_OK || (int)$file['size'] > (int)$config['max_upload_bytes']) {
                throw new RuntimeException('CV is too large or the upload failed.');
            }
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $allowed = ['pdf' => 'application/pdf', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            if (!isset($allowed[$ext]) || $mime !== $allowed[$ext]) {
                throw new RuntimeException('Only valid PDF or DOCX CV files are accepted.');
            }
            if (!is_dir($config['upload_dir']) && !mkdir($config['upload_dir'], 0700, true)) {
                throw new RuntimeException('Private upload storage is unavailable.');
            }
            $name = bin2hex(random_bytes(24)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $config['upload_dir'] . DIRECTORY_SEPARATOR . $name)) {
                throw new RuntimeException('Could not store the upload.');
            }
            try {
                db()->prepare('UPDATE student_profiles SET cv_path=? WHERE user_id=?')->execute([$name, $u['id']]);
            } catch (Throwable $e) {
                @unlink($config['upload_dir'] . DIRECTORY_SEPARATOR . $name);
                throw $e;
            }
            if ($previous) {
                $old = realpath($config['upload_dir'] . DIRECTORY_SEPARATOR . basename($previous));
                $base = realpath($config['upload_dir']);
                if ($old && $base && str_starts_with($old, $base . DIRECTORY_SEPARATOR)) {
                    @unlink($old);
                }
            }
        }
        flash('CV settings saved.');
        go('profile', ['tab' => 'cv']);
    }

    if ($p === 'network') {
        $u = require_login(true);
        require_once __DIR__ . '/connection-service.php';
        $target = (int)($_POST['target_id'] ?? $id);
        if ($op === 'request') {
            conn_send_request($u, $target);
            flash('Connection request sent.');
        } elseif (in_array($op, ['accept', 'reject', 'cancel', 'disconnect'], true)) {
            conn_update_status($u, $id, $op);
            flash('Network updated.');
        } elseif ($op === 'block') {
            conn_block_user((int)$u['id'], $target);
            flash('Member blocked.');
        } elseif ($op === 'unblock') {
            db()->prepare('DELETE FROM blocks WHERE blocker_id=? AND blocked_id=?')->execute([$u['id'], $target]);
            flash('Member unblocked.');
        } elseif ($op === 'report_user') {
            $reason = (string)($_POST['reason'] ?? '');
            $details = (string)($_POST['details'] ?? '');
            conn_report_user((int)$u['id'], $target, $reason, $details);
            flash('Thank you. Your report has been submitted to UIU Connect moderation.');
        } else {
            return false;
        }
        $returnTo = (string)($_POST['return_to'] ?? '');
        $profileId = (int)($_POST['profile_id'] ?? 0);
        if ($returnTo === 'profile' && $profileId > 0) {
            go('profile', ['id' => $profileId]);
        }
        if ($returnTo === 'settings') {
            go('settings');
        }
        go($returnTo === 'feed' ? 'feed' : 'network');
    }

    if ($p === 'feed' && $op) {
        $u = require_login(true);
        if ($op === 'like') {
            $lk = db()->prepare("INSERT INTO post_likes(post_id,user_id,created_at) SELECT id,?,CURRENT_TIMESTAMP FROM posts WHERE id=? AND status='published' AND (user_id=? OR visibility<>'limited') ON CONFLICT DO NOTHING");
            $lk->execute([$u['id'], $id, $u['id']]);
            if ($lk->rowCount() > 0) {
                $ownerQ = db()->prepare("SELECT user_id FROM posts WHERE id=? AND status='published' AND (user_id=? OR visibility<>'limited')");
                $ownerQ->execute([$id, $u['id']]);
                $owner = (int)$ownerQ->fetchColumn();
                if ($owner && $owner !== (int)$u['id']) {
                    $dupQ = db()->prepare("SELECT 1 FROM notifications WHERE user_id=? AND kind='post_like' AND target_type='post' AND target_id=? AND actor_user_id=? AND status='unread' LIMIT 1");
                    $dupQ->execute([$owner, $id, (int)$u['id']]);
                    if (!$dupQ->fetchColumn()) {
                        notify($owner, 'post_like', $u['name'] . ' reacted to your post.', 'post', $id, (int)$u['id']);
                    }
                }
            }
        } elseif ($op === 'unlike') {
            db()->prepare('DELETE FROM post_likes WHERE post_id=? AND user_id=?')->execute([$id, $u['id']]);
        } elseif ($op === 'comment') {
            $ownerQ = db()->prepare("SELECT user_id FROM posts WHERE id=? AND status='published' AND (user_id=? OR visibility<>'limited')");
            $ownerQ->execute([$id, $u['id']]);
            $owner = $ownerQ->fetchColumn();
            if ($owner === false) {
                throw new RuntimeException('Post unavailable or private.');
            }
            $owner = (int)$owner;
            $commentText = txt('comment', 2000);
            db()->prepare("INSERT INTO post_comments(post_id,user_id,content,created_at) SELECT id,?,?,CURRENT_TIMESTAMP FROM posts WHERE id=? AND status='published' AND (user_id=? OR visibility<>'limited')")
                ->execute([$u['id'], $commentText, $id, $u['id']]);
            if ($owner && $owner !== (int)$u['id']) {
                $commentKind = in_array($u['role'], ['alumni', 'faculty'], true) ? $u['role'] . '_interaction' : 'post_comment';
                notify($owner, $commentKind, $u['name'] . ' commented on your post.', 'post', $id, (int)$u['id']);
            }
            notify_mentions($commentText, (int)$u['id'], (string)$u['name'], 'post', $id, $owner);
        } elseif ($op === 'report') {
            $visChk = db()->prepare("SELECT 1 FROM posts WHERE id=? AND status='published' AND (user_id=? OR visibility<>'limited') LIMIT 1");
            $visChk->execute([$id, $u['id']]);
            if (!$visChk->fetchColumn()) {
                throw new RuntimeException('Post unavailable or private.');
            }
            $reason = txt('reason', 200);
            $details = txt('details', 1000, false);
            $fullReason = $details !== '' ? ($reason . ' — ' . $details) : $reason;
            db()->prepare("INSERT INTO post_reports(post_id,reporter_id,reason,status,created_at) VALUES(?,?,?,'open',CURRENT_TIMESTAMP)")
                ->execute([$id, $u['id'], mb_substr($fullReason, 0, 500)]);
            flash('Thank you. The post has been reported for moderation review.');
        } elseif ($op === 'toggle_save') {
            $chk = db()->prepare('SELECT 1 FROM saved_posts WHERE user_id=? AND post_id=?');
            $chk->execute([$u['id'], $id]);
            if ($chk->fetchColumn()) {
                db()->prepare('DELETE FROM saved_posts WHERE user_id=? AND post_id=?')->execute([$u['id'], $id]);
                flash('Post removed from your saved items.');
            } else {
                db()->prepare("INSERT INTO saved_posts(user_id,post_id,created_at) SELECT ?,id,CURRENT_TIMESTAMP FROM posts WHERE id=? AND status='published' AND (user_id=? OR visibility<>'limited') ON CONFLICT DO NOTHING")
                    ->execute([$u['id'], $id, $u['id']]);
                flash('Post saved.');
            }
        } elseif ($op === 'edit_post') {
            $ownQ = db()->prepare('SELECT image_path FROM posts WHERE id=? AND user_id=? LIMIT 1');
            $ownQ->execute([$id, $u['id']]);
            $hasImage = trim((string)$ownQ->fetchColumn()) !== '';
            $newContent = txt('content', 4000, false);
            if ($newContent === '' && !$hasImage) {
                throw new RuntimeException('Post cannot be empty without an image.');
            }
            $postType = (string)($_POST['post_type'] ?? 'general');
            if (!in_array($postType, ['general', 'project_update', 'achievement', 'question', 'opportunity'], true)) {
                $postType = 'general';
            }
            db()->prepare('UPDATE posts SET content=?, post_type=? WHERE id=? AND user_id=?')
                ->execute([$newContent, $postType, $id, $u['id']]);
            flash('Post updated.');
        } elseif ($op === 'edit_privacy') {
            $vis = (string)($_POST['visibility'] ?? 'signed_in_users');
            if (!in_array($vis, ['signed_in_users', 'connections_only', 'limited'], true)) {
                throw new RuntimeException('Invalid post privacy setting.');
            }
            db()->prepare('UPDATE posts SET visibility=? WHERE id=? AND user_id=?')->execute([$vis, $id, $u['id']]);
            flash('Post privacy updated.');
        } elseif ($op === 'archive' || $op === 'delete') {
            db()->prepare("UPDATE posts SET status='archived' WHERE id=? AND user_id=?")->execute([$id, $u['id']]);
            flash('Post moved to archive.');
        } elseif ($op === 'delete_post') {
            $ownChk = db()->prepare('SELECT image_path FROM posts WHERE id=? AND user_id=? LIMIT 1');
            $ownChk->execute([$id, $u['id']]);
            $imgPath = $ownChk->fetchColumn();
            if ($imgPath === false) {
                throw new RuntimeException('You can only delete your own posts.');
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('DELETE FROM post_likes WHERE post_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM post_comments WHERE post_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM post_reports WHERE post_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM saved_posts WHERE post_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM posts WHERE id=? AND user_id=?')->execute([$id, $u['id']]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            if (is_string($imgPath) && $imgPath !== '' && !str_starts_with($imgPath, 'data:image/') && !str_contains($imgPath, '/')) {
                $localImg = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'feed' . DIRECTORY_SEPARATOR . basename($imgPath);
                if (is_file($localImg)) {
                    @unlink($localImg);
                }
            }
            flash('Post permanently deleted.');
        } elseif ($op === 'toggle_favorite') {
            $targetUser = (int)($_POST['target_id'] ?? 0);
            if ($targetUser <= 0 || $targetUser === (int)$u['id']) {
                throw new RuntimeException('Choose another member.');
            }
            $chk = db()->prepare('SELECT 1 FROM user_favorites WHERE user_id=? AND target_user_id=?');
            $chk->execute([$u['id'], $targetUser]);
            if ($chk->fetchColumn()) {
                db()->prepare('DELETE FROM user_favorites WHERE user_id=? AND target_user_id=?')->execute([$u['id'], $targetUser]);
                flash('Removed user from favorites.');
            } else {
                db()->prepare('INSERT INTO user_favorites(user_id,target_user_id,created_at) VALUES(?,?,CURRENT_TIMESTAMP) ON CONFLICT DO NOTHING')
                    ->execute([$u['id'], $targetUser]);
                flash('Added user to favorites.');
            }
        } elseif ($op === 'mute_user') {
            $targetUser = (int)($_POST['target_id'] ?? 0);
            if ($targetUser <= 0 || $targetUser === (int)$u['id']) {
                throw new RuntimeException('Choose another member.');
            }
            db()->prepare('INSERT INTO user_feed_mutes(user_id,target_user_id,created_at) VALUES(?,?,CURRENT_TIMESTAMP) ON CONFLICT DO NOTHING')
                ->execute([$u['id'], $targetUser]);
            flash('You will no longer see posts from this user in your feed. Re-enable anytime in Settings and privacy.');
        } elseif ($op === 'unmute_user') {
            $targetUser = (int)($_POST['target_id'] ?? 0);
            db()->prepare('DELETE FROM user_feed_mutes WHERE user_id=? AND target_user_id=?')->execute([$u['id'], $targetUser]);
            flash('Posts from this user are visible again.');
        } else {
            return false;
        }
        $returnTo = (string)($_POST['return_to'] ?? '');
        if ($returnTo === 'profile') {
            $pRetTab = in_array($u['role'], ['alumni', 'faculty'], true) ? 'posts' : 'activity';
            go('profile', ['id' => (int)($_POST['profile_id'] ?? $u['id']), 'tab' => $pRetTab]);
        }
        if ($returnTo === 'settings') {
            go('settings');
        }
        go('feed');
    }

    if ($p === 'jobs' && $op) {
        $u = require_login(true);
        if ($u['role'] === 'admin' && in_array($op, ['save', 'unsave', 'apply'], true)) {
            throw new RuntimeException('Administrator accounts do not apply to or save personal job listings.');
        }
        if ($op === 'save') {
            db()->prepare('INSERT INTO saved_jobs(user_id,job_id,created_at) VALUES(?,?,CURRENT_TIMESTAMP) ON CONFLICT DO NOTHING')->execute([$u['id'], $id]);
        } elseif ($op === 'unsave') {
            db()->prepare('DELETE FROM saved_jobs WHERE user_id=? AND job_id=?')->execute([$u['id'], $id]);
        } elseif ($op === 'apply') {
            $attachment = null;
            if ($u['role'] === 'student' && ($_POST['attach_cv'] ?? '1') === '1') {
                $cvq = db()->prepare('SELECT cv_path FROM student_profiles WHERE user_id=?');
                $cvq->execute([$u['id']]);
                $attachment = $cvq->fetchColumn() ?: null;
            }
            $s = db()->prepare("INSERT INTO job_applications(user_id,job_id,message,attachment_path,status,created_at) SELECT ?,j.id,?,?,'pending',CURRENT_TIMESTAMP FROM jobs j WHERE j.id=? AND j.poster_user_id<>? AND j.status='open' AND (j.deadline IS NULL OR j.deadline>=(CURRENT_TIMESTAMP AT TIME ZONE 'UTC')::date)");
            $s->execute([$u['id'], txt('message', 1500, false), $attachment, $id, $u['id']]);
            if (!$s->rowCount()) {
                throw new RuntimeException('This opportunity is closed, expired, or unavailable.');
            }
            $ownerQ = db()->prepare('SELECT poster_user_id FROM jobs WHERE id=?');
            $ownerQ->execute([$id]);
            notify((int)$ownerQ->fetchColumn(), 'job_application', $u['name'] . ' applied to your job post.', 'job', $id);
        } elseif ($op === 'review') {
            $status = (string)($_POST['status'] ?? '');
            if (!in_array($status, ['reviewed', 'shortlisted', 'accepted', 'rejected'], true)) {
                throw new RuntimeException('Invalid application decision.');
            }
            $appId = (int)($_POST['application_id'] ?? 0);
            $upd = db()->prepare('UPDATE job_applications a SET status=? FROM jobs j WHERE j.id=a.job_id AND a.id=? AND j.poster_user_id=?');
            $upd->execute([$status, $appId, $u['id']]);
            if ($upd->rowCount() > 0) {
                $aq = db()->prepare('SELECT a.applicant_user_id, j.id AS job_id, j.title FROM job_applications a JOIN jobs j ON j.id=a.job_id WHERE a.id=? LIMIT 1');
                $aq->execute([$appId]);
                if ($ar = $aq->fetch()) {
                    $revKind = in_array($u['role'], ['alumni', 'faculty'], true) ? $u['role'] . '_interaction' : 'job_opportunity';
                    notify((int)$ar['applicant_user_id'], $revKind, $u['name'] . ' updated your application for "' . $ar['title'] . '" to ' . status_label($status) . '.', 'job', (int)$ar['job_id'], (int)$u['id'], '?page=applications');
                }
            }
        } elseif ($op === 'close') {
            db()->prepare("UPDATE jobs SET status='closed' WHERE id=? AND poster_user_id=?")->execute([$id, $u['id']]);
        } else {
            return false;
        }
        flash($op === 'apply' ? 'Job application submitted!' : 'Job action saved.');
        go(($_POST['op'] === 'review' || $_POST['op'] === 'apply') ? 'applications' : 'jobs');
    }

    if ($p === 'research' && $op) {
        $u = require_login(true);
        if ($op === 'create') {
            if (!in_array($u['role'], ['faculty', 'alumni'], true)) {
                throw new RuntimeException('Research offers are posted by faculty or alumni.');
            }
            $resTitle = txt('title', 180);
            $ins = db()->prepare("INSERT INTO research_opportunities(owner_user_id,title,area,organization,description,required_skills,duration,status,deadline,created_at) VALUES(?,?,?,?,?,?,?,'open',?,CURRENT_TIMESTAMP) RETURNING id");
            $ins->execute([
                    $u['id'],
                    $resTitle,
                    txt('category', 100, false) ?: null,
                    txt('organization', 180, false) ?: null,
                    txt('description', 5000),
                    txt('required_skills', 1000, false) ?: null,
                    txt('duration', 120, false) ?: null,
                    txt('deadline', 10, false) ?: null,
                ]);
            $newResId = (int)$ins->fetchColumn();
            if ($newResId > 0) {
                $recips = db()->prepare("SELECT id FROM users WHERE status='active' AND id<>? AND role='student' LIMIT 40");
                $recips->execute([$u['id']]);
                foreach ($recips->fetchAll(PDO::FETCH_COLUMN) as $sid) {
                    notify((int)$sid, 'research_opportunity', $u['name'] . ' posted a research opportunity: ' . $resTitle, 'research', $newResId, (int)$u['id'], '?page=research&apply_id=' . $newResId);
                }
            }
        } elseif ($op === 'apply') {
            if ($u['role'] !== 'student') {
                throw new RuntimeException('Only students can apply to research opportunities.');
            }
            $attachment = null;
            if (($_POST['attach_cv'] ?? '1') === '1') {
                $cvq = db()->prepare('SELECT cv_path FROM student_profiles WHERE user_id=?');
                $cvq->execute([$u['id']]);
                $attachment = $cvq->fetchColumn() ?: null;
            }
            $s = db()->prepare("INSERT INTO research_applications(user_id,opportunity_id,message,attachment_path,status,created_at) SELECT ?,r.id,?,?,'pending',CURRENT_TIMESTAMP FROM research_opportunities r WHERE r.id=? AND r.owner_user_id<>? AND r.status='open' AND (r.deadline IS NULL OR r.deadline>=(CURRENT_TIMESTAMP AT TIME ZONE 'UTC')::date)");
            $s->execute([$u['id'], txt('message', 3000), $attachment, $id, $u['id']]);
            if (!$s->rowCount()) {
                throw new RuntimeException('Offer is closed, expired, or unavailable.');
            }
            $ownerQ = db()->prepare('SELECT owner_user_id FROM research_opportunities WHERE id=?');
            $ownerQ->execute([$id]);
            notify((int)$ownerQ->fetchColumn(), 'research_application', $u['name'] . ' applied to your research offer.', 'research', $id);
        } elseif ($op === 'review') {
            if (!in_array($_POST['status'] ?? '', ['reviewed', 'accepted', 'rejected'], true)) {
                throw new RuntimeException('Invalid application decision.');
            }
            $appId = (int)($_POST['application_id'] ?? 0);
            $upd = db()->prepare('UPDATE research_applications a SET status=? FROM research_opportunities r WHERE r.id=a.opportunity_id AND a.id=? AND r.owner_user_id=?');
            $upd->execute([$_POST['status'], $appId, $u['id']]);
            if ($upd->rowCount() > 0) {
                $aq = db()->prepare('SELECT a.user_id, r.id AS res_id, r.title FROM research_applications a JOIN research_opportunities r ON r.id=a.opportunity_id WHERE a.id=? LIMIT 1');
                $aq->execute([$appId]);
                if ($ar = $aq->fetch()) {
                    $revKind = in_array($u['role'], ['alumni', 'faculty'], true) ? $u['role'] . '_interaction' : 'research_opportunity';
                    notify((int)$ar['user_id'], $revKind, $u['name'] . ' marked your research application "' . $ar['title'] . '" as ' . status_label((string)$_POST['status']) . '.', 'research', (int)$ar['res_id'], (int)$u['id'], '?page=applications');
                }
            }
        } else {
            return false;
        }
        flash($op === 'apply' ? 'Research application submitted!' : 'Research action saved.');
        go(($op === 'review' || $op === 'apply') ? 'applications' : 'research');
    }

    if ($p === 'projects' && $op) {
        $u = require_login(true);
        if ($u['role'] === 'admin' && in_array($op, ['create', 'apply'], true)) {
            throw new RuntimeException('Administrator accounts do not submit project proposals or join requests.');
        }
        if ($op === 'create') {
            db()->prepare("INSERT INTO projects(owner_user_id,title,category,description,skills_needed,status,team_size,deadline,created_at) VALUES(?,?,?,?,'open',?,?,CURRENT_TIMESTAMP)")
                ->execute([
                    $u['id'],
                    txt('title', 180),
                    txt('category', 100, false) ?: null,
                    txt('description', 5000),
                    txt('skills_needed', 1000, false) ?: null,
                    max(2, min(50, (int)($_POST['team_size'] ?? 5))),
                    txt('deadline', 10, false) ?: null,
                ]);
        } elseif ($op === 'apply') {
            $s = db()->prepare("INSERT INTO project_applications(project_id,user_id,message,status,created_at) SELECT id,?,?,'pending',CURRENT_TIMESTAMP FROM projects WHERE id=? AND owner_user_id<>? AND status='open' AND (deadline IS NULL OR deadline>=(CURRENT_TIMESTAMP AT TIME ZONE 'UTC')::date)");
            $s->execute([$u['id'], txt('message', 2000, false), $id, $u['id']]);
            if (!$s->rowCount()) {
                throw new RuntimeException('Project is closed, filled, expired, or unavailable.');
            }
            $ownerQ = db()->prepare('SELECT owner_user_id FROM projects WHERE id=?');
            $ownerQ->execute([$id]);
            notify((int)$ownerQ->fetchColumn(), 'project_request', $u['name'] . ' asked to join your project.', 'project', $id);
        } elseif ($op === 'decision') {
            $status = (string)($_POST['status'] ?? '');
            if (!in_array($status, ['accepted', 'rejected'], true)) {
                throw new RuntimeException('Invalid join decision.');
            }
            $app = (int)($_POST['application_id'] ?? 0);
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $q = $pdo->prepare('SELECT p.id,p.team_size,p.status,a.user_id FROM projects p JOIN project_applications a ON a.project_id=p.id WHERE p.id=? AND a.id=? AND p.owner_user_id=? FOR UPDATE');
                $q->execute([$id, $app, $u['id']]);
                $r = $q->fetch();
                if (!$r || $r['status'] !== 'open') {
                    throw new RuntimeException('Project is no longer open.');
                }
                if ($status === 'accepted') {
                    $n = $pdo->prepare('SELECT COUNT(*) FROM project_members WHERE project_id=?');
                    $n->execute([$id]);
                    if ((int)$n->fetchColumn() >= (int)$r['team_size']) {
                        throw new RuntimeException('The project team is full.');
                    }
                    $pdo->prepare('INSERT INTO project_members(project_id,user_id,joined_at) VALUES(?,?,CURRENT_TIMESTAMP) ON CONFLICT DO NOTHING')
                        ->execute([$id, $r['user_id']]);
                }
                $pdo->prepare('UPDATE project_applications SET status=? WHERE id=?')->execute([$status, $app]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        } else {
            return false;
        }
        flash($op === 'apply' ? 'Project join request sent!' : 'Project action saved.');
        go(($op === 'decision' || $op === 'apply') ? 'applications' : 'projects');
    }

    if ($p === 'events' && $op) {
        $u = require_login(true);
        if ($op === 'create') {
            $dt = txt('event_at', 40);
            try {
                $when = (new DateTimeImmutable($dt, new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
            } catch (Throwable) {
                throw new RuntimeException('Enter a valid UTC event date and time.');
            }
            if (strtotime($when . ' UTC') <= time()) {
                throw new RuntimeException('Event date must be in the future.');
            }
            db()->prepare("INSERT INTO events(created_by_user_id,title,category,description,event_at,venue,capacity,status,created_at) VALUES(?,?,?,?,?,?,?,'upcoming',CURRENT_TIMESTAMP)")
                ->execute([$u['id'], txt('title', 180), txt('category', 100, false), txt('description', 5000), $when, txt('venue', 180, false), max(1, (int)($_POST['capacity'] ?? 0)) ?: null]);
            flash('Event published.');
            go('events');
        } elseif ($op === 'cancel_registration') {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare('SELECT id FROM events WHERE id=? FOR UPDATE');
                $lock->execute([$id]);
                if (!$lock->fetch()) {
                    throw new RuntimeException('Event unavailable.');
                }
                $pdo->prepare("UPDATE event_registrations SET status='cancelled' WHERE event_id=? AND user_id=? AND status IN ('registered','waitlisted')")
                    ->execute([$id, $u['id']]);
                $wait = $pdo->prepare("SELECT user_id FROM event_registrations WHERE event_id=? AND status='waitlisted' ORDER BY created_at,user_id LIMIT 1 FOR UPDATE");
                $wait->execute([$id]);
                $next = $wait->fetchColumn();
                if ($next) {
                    $pdo->prepare("UPDATE event_registrations SET status='registered' WHERE event_id=? AND user_id=?")->execute([$id, $next]);
                    notify((int)$next, 'event_waitlist', 'A place opened and you are now registered.', 'event', $id);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            flash('Your registration was cancelled.');
            go('events');
        } elseif ($op === 'cancel_event') {
            $q = db()->prepare('SELECT created_by_user_id FROM events WHERE id=?');
            $q->execute([$id]);
            $owner = (int)$q->fetchColumn();
            if ($owner !== (int)$u['id'] && $u['role'] !== 'admin') {
                throw new RuntimeException('Only the event organizer can cancel it.');
            }
            db()->prepare("UPDATE events SET status='cancelled' WHERE id=?")->execute([$id]);
            $att = db()->prepare("SELECT user_id FROM event_registrations WHERE event_id=? AND status='registered'");
            $att->execute([$id]);
            foreach ($att as $a) {
                notify((int)$a['user_id'], 'event_cancelled', 'An event you registered for was cancelled.', 'event', $id);
            }
            flash('Event cancelled; registered attendees were notified.');
            go('events');
        } elseif ($op === 'register') {
            if ($u['role'] === 'admin') {
                throw new RuntimeException('Administrator accounts do not register as event attendees.');
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $q = $pdo->prepare('SELECT id,capacity,status,registration_deadline,event_at FROM events WHERE id=? FOR UPDATE');
                $q->execute([$id]);
                $ev = $q->fetch();
                if (!$ev || $ev['status'] !== 'upcoming' || ($ev['registration_deadline'] && strtotime($ev['registration_deadline'] . ' UTC') < time()) || ($ev['event_at'] && strtotime($ev['event_at'] . ' UTC') < time())) {
                    throw new RuntimeException('Registration is closed.');
                }
                $q = $pdo->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id=? AND status='registered'");
                $q->execute([$id]);
                $n = (int)$q->fetchColumn();
                $state = $ev['capacity'] && $n >= (int)$ev['capacity'] ? 'waitlisted' : 'registered';
                $pdo->prepare('INSERT INTO event_registrations(event_id,user_id,status,created_at) VALUES(?,?,?,CURRENT_TIMESTAMP) ON CONFLICT (event_id,user_id) DO UPDATE SET status=EXCLUDED.status,created_at=CURRENT_TIMESTAMP')
                    ->execute([$id, $u['id'], $state]);
                $pdo->commit();
                flash($state === 'registered' ? 'You are registered.' : 'Event full; you are on the waitlist.');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            go('events');
        }
        return false;
    }

    if ($p === 'clubs' && $op) {
        $u = require_login(true);
        if ($u['role'] === 'admin' && in_array($op, ['create', 'join', 'leave'], true)) {
            throw new RuntimeException('Administrator accounts cannot propose or join clubs as members.');
        }
        if ($op === 'create') {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $s = $pdo->prepare("INSERT INTO club_profiles(created_by_user_id,name,category,description,status,created_at) VALUES(?,?,?,?,'pending',CURRENT_TIMESTAMP) RETURNING id");
                $s->execute([$u['id'], txt('title', 180), txt('category', 100, false), txt('description', 5000)]);
                $cid = (int)$s->fetchColumn();
                $pdo->prepare("INSERT INTO club_representatives(club_id,user_id,role,is_primary,acted_by_user_id,created_at) VALUES(?,?,'primary_admin',TRUE,?,CURRENT_TIMESTAMP)")
                    ->execute([$cid, $u['id'], $u['id']]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        } elseif ($op === 'join') {
            db()->prepare("INSERT INTO club_members(club_id,user_id,joined_at) SELECT id,?,CURRENT_TIMESTAMP FROM club_profiles WHERE id=? AND status='active' ON CONFLICT DO NOTHING")
                ->execute([$u['id'], $id]);
        } elseif ($op === 'leave') {
            db()->prepare('DELETE FROM club_members WHERE club_id=? AND user_id=?')->execute([$id, $u['id']]);
        } elseif ($op === 'approve_club') {
            if ($u['role'] !== 'admin') {
                throw new RuntimeException('Administrator access required.');
            }
            db()->prepare("UPDATE club_profiles SET status='active' WHERE id=? AND status='pending'")->execute([$id]);
        } elseif ($op === 'add_officer' || $op === 'revoke_officer' || $op === 'handover') {
            $club = (int)($_POST['club_id'] ?? 0);
            $s = db()->prepare('SELECT role FROM club_representatives WHERE club_id=? AND user_id=?');
            $s->execute([$club, $u['id']]);
            $myRole = $s->fetchColumn();
            if ($u['role'] !== 'admin' && $myRole !== 'primary_admin') {
                throw new RuntimeException('Only the primary club representative can manage officers.');
            }
            $other = (int)($_POST['target_id'] ?? 0);
            if ($op === 'add_officer') {
                db()->prepare("INSERT INTO club_representatives(club_id,user_id,role,is_primary,acted_by_user_id,created_at) SELECT ?,id,'officer',FALSE,?,CURRENT_TIMESTAMP FROM users WHERE id=? AND status='active'")
                    ->execute([$club, $u['id'], $other]);
            } elseif ($op === 'revoke_officer') {
                db()->prepare('DELETE FROM club_representatives WHERE club_id=? AND user_id=? AND is_primary=FALSE')->execute([$club, $other]);
            } else {
                $check = db()->prepare("SELECT 1 FROM club_representatives cr JOIN users u ON u.id=cr.user_id WHERE cr.club_id=? AND cr.user_id=? AND u.status='active'");
                $check->execute([$club, $other]);
                if (!$check->fetch()) {
                    throw new RuntimeException('New primary representative must be an active club officer.');
                }
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    $pdo->prepare("UPDATE club_representatives SET is_primary=FALSE,role='officer',acted_by_user_id=? WHERE club_id=?")->execute([$u['id'], $club]);
                    $pdo->prepare("UPDATE club_representatives SET is_primary=TRUE,role='primary_admin',acted_by_user_id=? WHERE club_id=? AND user_id=?")->execute([$u['id'], $club, $other]);
                    $pdo->commit();
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    throw $e;
                }
            }
            log_action('club_' . $op, 'club', $club);
        } else {
            return false;
        }
        flash('Club action saved.');
        go('clubs');
    }

    if ($p === 'messages' && $op) {
        $u = require_login(true);
        if ($u['role'] === 'admin') {
            throw new RuntimeException('Personal messaging is unavailable for administrator accounts.');
        }
        $uid = (int)$u['id'];
        if ($op === 'start_direct') {
            $other = (int)($_POST['target_id'] ?? 0);
            if ($other === $uid || $other < 1) {
                throw new RuntimeException('Choose another member.');
            }
            $chkUser = db()->prepare("SELECT status, role FROM users WHERE id=? LIMIT 1");
            $chkUser->execute([$other]);
            $targetUser = $chkUser->fetch();
            if (!$targetUser || $targetUser['status'] !== 'active') {
                throw new RuntimeException('That member is unavailable.');
            }
            if ($targetUser['role'] === 'admin') {
                throw new RuntimeException('Direct messages and message requests cannot be sent to administrator accounts.');
            }
            $s = db()->prepare('SELECT 1 FROM blocks WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?)');
            $s->execute([$uid, $other, $other, $uid]);
            if ($s->fetch()) {
                throw new RuntimeException('Messaging is unavailable.');
            }
            $existingQ = db()->prepare("SELECT c.id FROM conversations c
                JOIN conversation_participants p1 ON p1.conversation_id = c.id AND p1.user_id = ?
                JOIN conversation_participants p2 ON p2.conversation_id = c.id AND p2.user_id = ?
                WHERE c.type = 'direct'
                ORDER BY c.id DESC LIMIT 1");
            $existingQ->execute([$uid, $other]);
            $existingCid = (int)$existingQ->fetchColumn();
            if ($existingCid > 0) {
                db()->prepare("UPDATE conversation_participants SET request_status='accepted' WHERE conversation_id=? AND user_id=?")
                    ->execute([$existingCid, $uid]);
                $connChk = db()->prepare("SELECT 1 FROM connections WHERE user_low_id=LEAST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND user_high_id=GREATEST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND status='accepted' LIMIT 1");
                $connChk->execute([$uid, $other, $uid, $other]);
                if (!$connChk->fetchColumn()) {
                    $otherSent = db()->prepare('SELECT 1 FROM messages WHERE conversation_id=? AND sender_user_id=? LIMIT 1');
                    $otherSent->execute([$existingCid, $other]);
                    if (!$otherSent->fetchColumn()) {
                        db()->prepare("UPDATE conversation_participants SET request_status='pending' WHERE conversation_id=? AND user_id=? AND last_read_at IS NULL")
                            ->execute([$existingCid, $other]);
                    }
                }
                go('messages', ['conversation_id' => $existingCid]);
            }
            $connChk = db()->prepare("SELECT 1 FROM connections WHERE user_low_id=LEAST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND user_high_id=GREATEST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND status='accepted' LIMIT 1");
            $connChk->execute([$uid, $other, $uid, $other]);
            $targetReqStatus = $connChk->fetchColumn() ? 'accepted' : 'pending';

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $s = $pdo->prepare("INSERT INTO conversations(type,created_at,updated_at) VALUES('direct',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP) RETURNING id");
                $s->execute();
                $cid = (int)$s->fetchColumn();
                $pdo->prepare("INSERT INTO conversation_participants(conversation_id,user_id,role,request_status,last_read_at) VALUES(?,?,'member','accepted',CURRENT_TIMESTAMP),(?,?,'member',?,NULL)")
                    ->execute([$cid, $uid, $cid, $other, $targetReqStatus]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            flash('Conversation started.');
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'create_group') {
            $title = txt('title', 120);
            $rawIds = $_POST['member_ids'] ?? [];
            if (!is_array($rawIds)) {
                $rawIds = [];
            }
            $candidateIds = array_values(array_unique(array_filter(
                array_map('intval', $rawIds),
                static fn (int $mid): bool => $mid > 0 && $mid !== $uid
            )));
            if (!$candidateIds) {
                throw new RuntimeException('Select at least one connected person to create a group chat.');
            }
            $inList = implode(',', array_fill(0, count($candidateIds), '?'));
            $chkSql = "SELECT u.id
                FROM users u
                JOIN connections c
                  ON c.user_low_id = LEAST(CAST(? AS BIGINT), u.id)
                 AND c.user_high_id = GREATEST(CAST(? AS BIGINT), u.id)
                 AND c.status = 'accepted'
                WHERE u.id IN ($inList)
                  AND u.status = 'active'
                  AND u.role <> 'admin'
                  AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=? AND b.blocked_id=u.id) OR (b.blocker_id=u.id AND b.blocked_id=?))";
            $chkQ = db()->prepare($chkSql);
            $chkQ->execute(array_merge([$uid, $uid], $candidateIds, [$uid, $uid]));
            $validMembers = array_map('intval', $chkQ->fetchAll(PDO::FETCH_COLUMN));
            if (!$validMembers) {
                throw new RuntimeException('Group members must be active accepted connections.');
            }
            $requireApproval = isset($_POST['require_member_approval']) ? ($_POST['require_member_approval'] !== '0') : true;
            $avatarPath = null;
            if (!empty($_FILES['group_photo']['name'])) {
                $avatarPath = store_uploaded_image($_FILES['group_photo'], 'chat', 640);
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $s = $pdo->prepare("INSERT INTO conversations(type,title,avatar_path,created_by_user_id,require_member_approval,created_at,updated_at) VALUES('group',?,?,?,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP) RETURNING id");
                $s->execute([$title, $avatarPath, $uid, $requireApproval ? '1' : '0']);
                $cid = (int)$s->fetchColumn();
                $pIns = $pdo->prepare("INSERT INTO conversation_participants(conversation_id,user_id,role,request_status,last_read_at) VALUES(?,?,'admin','accepted',CURRENT_TIMESTAMP)");
                $pIns->execute([$cid, $uid]);
                $mIns = $pdo->prepare("INSERT INTO conversation_participants(conversation_id,user_id,role,request_status,last_read_at) VALUES(?,?,'member','accepted',NULL) ON CONFLICT DO NOTHING");
                foreach ($validMembers as $mid) {
                    $mIns->execute([$cid, $mid]);
                }
                $pdo->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,created_at) VALUES(?,?,?,CURRENT_TIMESTAMP)')
                    ->execute([$cid, $uid, $u['name'] . ' created the group "' . $title . '"']);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            flash('Group chat "' . $title . '" created. You are the group admin.');
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'update_group') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $chk = db()->prepare("SELECT c.id, c.title, c.avatar_path, cp.role FROM conversations c JOIN conversation_participants cp ON cp.conversation_id=c.id WHERE c.id=? AND c.type='group' AND cp.user_id=? LIMIT 1");
            $chk->execute([$cid, $uid]);
            $grp = $chk->fetch();
            if (!$grp) {
                throw new RuntimeException('Group conversation not found or access denied.');
            }
            $newTitle = txt('title', 120, false);
            $finalTitle = $newTitle !== '' ? $newTitle : (string)$grp['title'];
            $finalAvatar = $grp['avatar_path'];
            if (!empty($_FILES['group_photo']['name'])) {
                $finalAvatar = store_uploaded_image($_FILES['group_photo'], 'chat', 640);
            }
            db()->prepare('UPDATE conversations SET title=?, avatar_path=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
                ->execute([$finalTitle, $finalAvatar, $cid]);
            flash('Group details updated.');
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'toggle_group_approval') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $chk = db()->prepare("SELECT c.require_member_approval, cp.role FROM conversations c JOIN conversation_participants cp ON cp.conversation_id=c.id WHERE c.id=? AND c.type='group' AND cp.user_id=? LIMIT 1");
            $chk->execute([$cid, $uid]);
            $grp = $chk->fetch();
            if (!$grp || ($grp['role'] ?? '') !== 'admin') {
                throw new RuntimeException('Only group admins can change member approval settings.');
            }
            $currentlyOn = filter_var($grp['require_member_approval'] ?? true, FILTER_VALIDATE_BOOLEAN);
            $nextOn = !$currentlyOn;
            db()->prepare('UPDATE conversations SET require_member_approval=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
                ->execute([$nextOn ? '1' : '0', $cid]);
            db()->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,created_at) VALUES(?,?,?,CURRENT_TIMESTAMP)')
                ->execute([$cid, $uid, $u['name'] . ' turned member approval ' . ($nextOn ? 'ON' : 'OFF')]);
            flash('Member approval turned ' . ($nextOn ? 'ON' : 'OFF') . '.');
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'add_group_members') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $chk = db()->prepare("SELECT c.require_member_approval, cp.role FROM conversations c JOIN conversation_participants cp ON cp.conversation_id=c.id WHERE c.id=? AND c.type='group' AND cp.user_id=? LIMIT 1");
            $chk->execute([$cid, $uid]);
            $grp = $chk->fetch();
            if (!$grp) {
                throw new RuntimeException('Group not found or access denied.');
            }
            $isAdmin = ($grp['role'] ?? '') === 'admin';
            $requireApproval = filter_var($grp['require_member_approval'] ?? true, FILTER_VALIDATE_BOOLEAN);

            $rawIds = $_POST['member_ids'] ?? [];
            if (!is_array($rawIds)) {
                $rawIds = [];
            }
            $candidateIds = array_values(array_unique(array_filter(
                array_map('intval', $rawIds),
                static fn (int $mid): bool => $mid > 0 && $mid !== $uid
            )));
            if (!$candidateIds) {
                throw new RuntimeException('Choose at least one connected person to add.');
            }
            $inList = implode(',', array_fill(0, count($candidateIds), '?'));
            $qValid = db()->prepare("SELECT u.id, u.name
                FROM users u
                JOIN connections c
                  ON c.user_low_id = LEAST(CAST(? AS BIGINT), u.id)
                 AND c.user_high_id = GREATEST(CAST(? AS BIGINT), u.id)
                 AND c.status = 'accepted'
                WHERE u.id IN ($inList)
                  AND u.status = 'active'
                  AND u.role <> 'admin'
                  AND NOT EXISTS(SELECT 1 FROM conversation_participants cp WHERE cp.conversation_id=? AND cp.user_id=u.id)
                  AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=? AND b.blocked_id=u.id) OR (b.blocker_id=u.id AND b.blocked_id=?))");
            $qValid->execute(array_merge([$uid, $uid], $candidateIds, [$cid, $uid, $uid]));
            $validUsers = $qValid->fetchAll();
            if (!$validUsers) {
                throw new RuntimeException('No eligible connected members were selected (they may already be in the group).');
            }

            if ($requireApproval && !$isAdmin) {
                $reqIns = db()->prepare("INSERT INTO group_join_requests(conversation_id,target_user_id,invited_by_user_id,status,created_at,reviewed_by_user_id,reviewed_at)
                    VALUES(?,?,?,'pending',CURRENT_TIMESTAMP,NULL,NULL)
                    ON CONFLICT (conversation_id,target_user_id) DO UPDATE SET
                        status='pending', invited_by_user_id=EXCLUDED.invited_by_user_id, created_at=CURRENT_TIMESTAMP, reviewed_by_user_id=NULL, reviewed_at=NULL");
                foreach ($validUsers as $vu) {
                    $reqIns->execute([$cid, (int)$vu['id'], $uid]);
                }
                flash(count($validUsers) === 1
                    ? $validUsers[0]['name'] . ' was submitted for group admin approval.'
                    : count($validUsers) . ' member requests submitted for group admin approval.');
            } else {
                $mIns = db()->prepare("INSERT INTO conversation_participants(conversation_id,user_id,role,request_status,last_read_at) VALUES(?,?,'member','accepted',NULL) ON CONFLICT DO NOTHING");
                $reqUpd = db()->prepare("UPDATE group_join_requests SET status='approved', reviewed_by_user_id=?, reviewed_at=CURRENT_TIMESTAMP WHERE conversation_id=? AND target_user_id=?");
                $names = [];
                foreach ($validUsers as $vu) {
                    $mIns->execute([$cid, (int)$vu['id']]);
                    $reqUpd->execute([$uid, $cid, (int)$vu['id']]);
                    $names[] = $vu['name'];
                }
                db()->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,created_at) VALUES(?,?,?,CURRENT_TIMESTAMP)')
                    ->execute([$cid, $uid, $u['name'] . ' added ' . implode(', ', $names) . ' to the group']);
                db()->prepare('UPDATE conversations SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$cid]);
                flash(implode(', ', $names) . ' added to the group.');
            }
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'approve_group_member' || $op === 'reject_group_member') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $targetId = (int)($_POST['target_id'] ?? 0);
            $chk = db()->prepare("SELECT cp.role FROM conversations c JOIN conversation_participants cp ON cp.conversation_id=c.id WHERE c.id=? AND c.type='group' AND cp.user_id=? LIMIT 1");
            $chk->execute([$cid, $uid]);
            if ($chk->fetchColumn() !== 'admin') {
                throw new RuntimeException('Only group admins can review member requests.');
            }
            $rq = db()->prepare("SELECT r.id, u.name FROM group_join_requests r JOIN users u ON u.id=r.target_user_id WHERE r.conversation_id=? AND r.target_user_id=? AND r.status='pending' LIMIT 1");
            $rq->execute([$cid, $targetId]);
            $reqRow = $rq->fetch();
            if (!$reqRow) {
                throw new RuntimeException('Member request is no longer pending.');
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                if ($op === 'approve_group_member') {
                    $pdo->prepare("UPDATE group_join_requests SET status='approved', reviewed_by_user_id=?, reviewed_at=CURRENT_TIMESTAMP WHERE id=?")
                        ->execute([$uid, (int)$reqRow['id']]);
                    $pdo->prepare("INSERT INTO conversation_participants(conversation_id,user_id,role,request_status,last_read_at) VALUES(?,?,'member','accepted',NULL) ON CONFLICT DO NOTHING")
                        ->execute([$cid, $targetId]);
                    $pdo->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,created_at) VALUES(?,?,?,CURRENT_TIMESTAMP)')
                        ->execute([$cid, $uid, $u['name'] . ' approved ' . $reqRow['name'] . ' to join the group']);
                    $pdo->prepare('UPDATE conversations SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$cid]);
                    flash($reqRow['name'] . ' joined the group.');
                } else {
                    $pdo->prepare("UPDATE group_join_requests SET status='rejected', reviewed_by_user_id=?, reviewed_at=CURRENT_TIMESTAMP WHERE id=?")
                        ->execute([$uid, (int)$reqRow['id']]);
                    flash('Declined ' . $reqRow['name'] . '\'s group request.');
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'set_group_member_role') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $targetId = (int)($_POST['target_id'] ?? 0);
            $newRole = (string)($_POST['member_role'] ?? 'member');
            if (!in_array($newRole, ['admin', 'member'], true)) {
                throw new RuntimeException('Invalid group role.');
            }
            $chk = db()->prepare("SELECT cp.role FROM conversations c JOIN conversation_participants cp ON cp.conversation_id=c.id WHERE c.id=? AND c.type='group' AND cp.user_id=? LIMIT 1");
            $chk->execute([$cid, $uid]);
            if ($chk->fetchColumn() !== 'admin') {
                throw new RuntimeException('Only group admins can manage admin permissions.');
            }
            if ($newRole === 'member') {
                $admCnt = (int)db()->query("SELECT COUNT(*) FROM conversation_participants WHERE conversation_id=" . (int)$cid . " AND role='admin' AND user_id<>" . (int)$targetId)->fetchColumn();
                if ($admCnt < 1) {
                    throw new RuntimeException('A group must keep at least one admin.');
                }
            }
            $tQ = db()->prepare("SELECT u.name FROM conversation_participants cp JOIN users u ON u.id=cp.user_id WHERE cp.conversation_id=? AND cp.user_id=? LIMIT 1");
            $tQ->execute([$cid, $targetId]);
            $targetName = $tQ->fetchColumn();
            if (!$targetName) {
                throw new RuntimeException('Member is not in this group.');
            }
            db()->prepare('UPDATE conversation_participants SET role=? WHERE conversation_id=? AND user_id=?')
                ->execute([$newRole, $cid, $targetId]);
            db()->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,created_at) VALUES(?,?,?,CURRENT_TIMESTAMP)')
                ->execute([$cid, $uid, $u['name'] . ($newRole === 'admin' ? " made $targetName a group admin" : " removed admin role from $targetName")]);
            flash($newRole === 'admin' ? "$targetName is now a group admin." : "Removed admin role from $targetName.");
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'remove_group_member') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $targetId = (int)($_POST['target_id'] ?? 0);
            $chk = db()->prepare("SELECT cp.role FROM conversations c JOIN conversation_participants cp ON cp.conversation_id=c.id WHERE c.id=? AND c.type='group' AND cp.user_id=? LIMIT 1");
            $chk->execute([$cid, $uid]);
            if ($chk->fetchColumn() !== 'admin') {
                throw new RuntimeException('Only group admins can remove members.');
            }
            if ($targetId === $uid || $targetId < 1) {
                throw new RuntimeException('Use Leave group to exit the group yourself.');
            }
            $tQ = db()->prepare("SELECT u.name FROM conversation_participants cp JOIN users u ON u.id=cp.user_id WHERE cp.conversation_id=? AND cp.user_id=? LIMIT 1");
            $tQ->execute([$cid, $targetId]);
            $targetName = $tQ->fetchColumn();
            if (!$targetName) {
                throw new RuntimeException('Member is not in this group.');
            }
            db()->prepare('DELETE FROM conversation_participants WHERE conversation_id=? AND user_id=?')->execute([$cid, $targetId]);
            db()->prepare("DELETE FROM group_join_requests WHERE conversation_id=? AND target_user_id=?")->execute([$cid, $targetId]);
            db()->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,created_at) VALUES(?,?,?,CURRENT_TIMESTAMP)')
                ->execute([$cid, $uid, $u['name'] . " removed $targetName from the group"]);
            db()->prepare('UPDATE conversations SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$cid]);
            flash("$targetName removed from the group.");
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'leave_group') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $chk = db()->prepare("SELECT cp.role FROM conversations c JOIN conversation_participants cp ON cp.conversation_id=c.id WHERE c.id=? AND c.type='group' AND cp.user_id=? LIMIT 1");
            $chk->execute([$cid, $uid]);
            $myRole = $chk->fetchColumn();
            if (!$myRole) {
                throw new RuntimeException('Group not found.');
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('DELETE FROM conversation_participants WHERE conversation_id=? AND user_id=?')->execute([$cid, $uid]);
                $remQ = $pdo->prepare('SELECT user_id, role FROM conversation_participants WHERE conversation_id=? ORDER BY joined_at ASC, user_id ASC');
                $remQ->execute([$cid]);
                $remaining = $remQ->fetchAll();
                if (!$remaining) {
                    $pdo->prepare('DELETE FROM conversations WHERE id=?')->execute([$cid]);
                } else {
                    $hasAdmin = false;
                    foreach ($remaining as $rm) {
                        if (($rm['role'] ?? '') === 'admin') {
                            $hasAdmin = true;
                            break;
                        }
                    }
                    if (!$hasAdmin) {
                        $pdo->prepare("UPDATE conversation_participants SET role='admin' WHERE conversation_id=? AND user_id=?")
                            ->execute([$cid, (int)$remaining[0]['user_id']]);
                    }
                    $pdo->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,created_at) VALUES(?,?,?,CURRENT_TIMESTAMP)')
                        ->execute([$cid, $uid, $u['name'] . ' left the group']);
                    $pdo->prepare('UPDATE conversations SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$cid]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            flash('You left the group chat.');
            go('messages');
        } elseif ($op === 'toggle_mute') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $chk = db()->prepare('SELECT is_muted FROM conversation_participants WHERE conversation_id=? AND user_id=? LIMIT 1');
            $chk->execute([$cid, $uid]);
            $row = $chk->fetch();
            if (!$row) {
                throw new RuntimeException('Conversation not found.');
            }
            $nextMuted = !filter_var($row['is_muted'] ?? false, FILTER_VALIDATE_BOOLEAN);
            db()->prepare('UPDATE conversation_participants SET is_muted=? WHERE conversation_id=? AND user_id=?')
                ->execute([$nextMuted ? '1' : '0', $cid, $uid]);
            flash($nextMuted ? 'Notifications muted for this chat.' : 'Notifications unmuted for this chat.');
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'accept_request') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            db()->prepare("UPDATE conversation_participants SET request_status='accepted', last_read_at=CURRENT_TIMESTAMP WHERE conversation_id=? AND user_id=?")
                ->execute([$cid, $uid]);
            flash('Message request accepted. Moved to Chats.');
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'delete_request') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            db()->prepare("UPDATE conversation_participants SET request_status='declined', last_read_at=CURRENT_TIMESTAMP WHERE conversation_id=? AND user_id=?")
                ->execute([$cid, $uid]);
            flash('Message request removed.');
            go('messages');
        } elseif ($op === 'club_inquiry') {
            $club = (int)($_POST['club_id'] ?? 0);
            $s = db()->prepare("INSERT INTO conversations(type,club_id,created_at) VALUES('club_inquiry',?,CURRENT_TIMESTAMP) RETURNING id");
            $s->execute([$club]);
            $cid = (int)$s->fetchColumn();
            db()->prepare('INSERT INTO conversation_participants(conversation_id,user_id) VALUES(?,?)')->execute([$cid, $uid]);
            db()->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,created_at) VALUES(?,?,?,CURRENT_TIMESTAMP)')->execute([$cid, $uid, txt('body', 2000)]);
            flash('Inquiry sent to the club inbox.');
            go('messages', ['conversation_id' => $cid]);
        } elseif ($op === 'delete_message') {
            $delMsgId = (int)($_POST['message_id'] ?? $id);
            $delCid = (int)($_POST['conversation_id'] ?? 0);
            $chk = db()->prepare("SELECT id, conversation_id, attachment_path FROM messages WHERE id=? AND sender_user_id=? AND deleted_at IS NULL LIMIT 1");
            $chk->execute([$delMsgId, $uid]);
            $mRow = $chk->fetch();
            if (!$mRow) {
                throw new RuntimeException('You can only delete your own sent messages.');
            }
            $oldAtt = trim((string)($mRow['attachment_path'] ?? ''));
            db()->prepare("UPDATE messages SET deleted_at=CURRENT_TIMESTAMP, body='', attachment_path=NULL, attachment_name=NULL, attachment_mime=NULL, attachment_size=NULL WHERE id=? AND sender_user_id=?")
                ->execute([$delMsgId, $uid]);
            safe_unlink_chat_file($oldAtt);
            flash('Message deleted.');
            go('messages', ['conversation_id' => $delCid > 0 ? $delCid : (int)$mRow['conversation_id']]);
        } elseif ($op === 'forward_message') {
            $srcMsgId = (int)($_POST['message_id'] ?? $id);
            $fConvIds = $_POST['conversation_ids'] ?? [];
            $fUserIds = $_POST['user_ids'] ?? [];
            $fwdCount = perform_forward_message(
                $uid,
                $srcMsgId,
                is_array($fConvIds) ? $fConvIds : [],
                is_array($fUserIds) ? $fUserIds : []
            );
            $backCid = (int)($_POST['conversation_id'] ?? 0);
            flash("Message forwarded to $fwdCount " . ($fwdCount === 1 ? 'chat.' : 'chats.'));
            go('messages', $backCid > 0 ? ['conversation_id' => $backCid] : []);
        } elseif ($op === 'send') {
            throttle('message:' . $uid, 30, 60);
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $s = db()->prepare('SELECT c.type,c.club_id,cp.user_id FROM conversations c JOIN conversation_participants cp ON cp.conversation_id=c.id WHERE c.id=? AND cp.user_id=?');
            $s->execute([$cid, $uid]);
            $part = $s->fetch();
            if (!$part) {
                $s = db()->prepare("SELECT c.club_id FROM conversations c JOIN club_representatives cr ON cr.club_id=c.club_id AND cr.user_id=? AND cr.role IN ('primary_admin','officer') WHERE c.id=? AND c.type='club_inquiry' AND EXISTS(SELECT 1 FROM users WHERE id=? AND status='active')");
                $s->execute([$uid, $cid, $uid]);
                $club = $s->fetchColumn();
                if (!$club) {
                    throw new RuntimeException('You do not have access to that conversation.');
                }
            }
            $bodyText = txt('body', 2000, false);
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
            if ($bodyText === '' && $attachmentPath === null) {
                throw new RuntimeException('Write a message or attach a file.');
            }
            $replyToId = resolve_reply_target_id((int)($_POST['reply_to_message_id'] ?? 0), $cid);
            db()->prepare('INSERT INTO messages(conversation_id,sender_user_id,body,attachment_path,attachment_name,attachment_mime,attachment_size,reply_to_message_id,created_at) VALUES(?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP)')
                ->execute([$cid, $uid, $bodyText, $attachmentPath, $attachmentName, $attachmentMime, $attachmentSize, $replyToId]);
            $pdo = db();
            $pdo->prepare('UPDATE conversations SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$cid]);
            $pdo->prepare("INSERT INTO conversation_participants(conversation_id,user_id,request_status,last_read_at) VALUES(?,?,'accepted',CURRENT_TIMESTAMP) ON CONFLICT (conversation_id,user_id) DO UPDATE SET last_read_at=CURRENT_TIMESTAMP, request_status='accepted'")
                ->execute([$cid, $uid]);
            if ((int)($part['club_id'] ?? $club ?? 0) > 0) {
                $pdo->prepare("INSERT INTO conversation_participants(conversation_id,user_id) SELECT ?,user_id FROM club_representatives WHERE club_id=? AND role IN ('primary_admin','officer') ON CONFLICT DO NOTHING")
                    ->execute([$cid, (int)($part['club_id'] ?? $club ?? 0)]);
            }
            go('messages', ['conversation_id' => $cid]);
        } else {
            return false;
        }
    }

    if ($p === 'notifications' && $op) {
        $u = require_login();
        if ($op === 'read') {
            db()->prepare("UPDATE notifications SET status='read' WHERE id=? AND user_id=?")->execute([$id, $u['id']]);
        } elseif ($op === 'read_all') {
            db()->prepare("UPDATE notifications SET status='read' WHERE user_id=?")->execute([$u['id']]);
        } else {
            return false;
        }
        flash('Notifications updated.');
        go('notifications');
    }

    if ($p === 'profile' && $op === 'alumni_upgrade') {
        $u = require_login(true);
        if ($u['role'] !== 'student') {
            throw new RuntimeException('Only a student can request graduation transition.');
        }
        db()->prepare("INSERT INTO user_verifications(user_id,kind,graduation_year,proof_note,status,created_at) VALUES(?,'alumni_upgrade',?,?,'pending',CURRENT_TIMESTAMP)")
            ->execute([$u['id'], txt('graduation_year', 4), txt('proof_note', 1000)]);
        flash('Graduation transition request sent for review.');
        go('profile', ['tab' => 'cv']);
    }

    if ($p === 'admin' && $op) {
        return admin_handle_action();
    }

    return false;
}
