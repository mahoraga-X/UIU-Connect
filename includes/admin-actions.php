<?php
declare(strict_types=1);

/** Live site settings backed by PostgreSQL site_settings table. */
function uiu_site_settings(): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $defaults = [
        'allow_registration' => '1',
        'site_banner_text' => '',
        'cv_downloads_enabled' => '1',
        'default_feed_notice' => '',
    ];
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS site_settings (setting_key VARCHAR(80) PRIMARY KEY, setting_value TEXT NOT NULL DEFAULT '', updated_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)");
        $rows = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        foreach ($rows as $r) {
            if (array_key_exists($r['setting_key'], $defaults)) {
                $defaults[$r['setting_key']] = (string)$r['setting_value'];
            }
        }
    } catch (Throwable $e) {
        // Fallback to defaults if read fails
    }
    return $cache = $defaults;
}

function uiu_setting(string $key, string $default = ''): string {
    $all = uiu_site_settings();
    return $all[$key] ?? $default;
}

function admin_active_count(PDO $pdo, int $excludeUid = 0): int {
    $q = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role='admin' AND status='active' AND id<>?");
    $q->execute([$excludeUid]);
    return (int)$q->fetchColumn();
}

function admin_redirect_back(): never {
    $allowedTabs = ['overview', 'users', 'content', 'controls', 'audit'];
    $tab = (string)($_POST['return_tab'] ?? $_GET['tab'] ?? 'overview');
    if (!in_array($tab, $allowedTabs, true)) {
        $tab = 'overview';
    }
    go('admin', ['tab' => $tab]);
}

function admin_delete_post_tx(PDO $pdo, int $postId): void {
    $pdo->prepare('DELETE FROM post_reports WHERE post_id=?')->execute([$postId]);
    $pdo->prepare('DELETE FROM posts WHERE id=?')->execute([$postId]);
}

function admin_delete_job_tx(PDO $pdo, int $jobId): void {
    $pdo->prepare('DELETE FROM job_applications WHERE job_id=?')->execute([$jobId]);
    $pdo->prepare('DELETE FROM saved_jobs WHERE job_id=?')->execute([$jobId]);
    $pdo->prepare('DELETE FROM jobs WHERE id=?')->execute([$jobId]);
}

function admin_delete_research_tx(PDO $pdo, int $resId): void {
    $pdo->prepare('DELETE FROM research_applications WHERE opportunity_id=?')->execute([$resId]);
    $pdo->prepare('DELETE FROM saved_research WHERE opportunity_id=?')->execute([$resId]);
    $pdo->prepare('DELETE FROM research_opportunities WHERE id=?')->execute([$resId]);
}

function admin_delete_project_tx(PDO $pdo, int $projId): void {
    $pdo->prepare('DELETE FROM project_applications WHERE project_id=?')->execute([$projId]);
    $pdo->prepare('DELETE FROM project_members WHERE project_id=?')->execute([$projId]);
    $pdo->prepare('DELETE FROM project_mentor_invites WHERE project_id=?')->execute([$projId]);
    $pdo->prepare('DELETE FROM projects WHERE id=?')->execute([$projId]);
}

function admin_delete_event_tx(PDO $pdo, int $evId): void {
    $pdo->prepare('DELETE FROM event_registrations WHERE event_id=?')->execute([$evId]);
    $pdo->prepare('DELETE FROM events WHERE id=?')->execute([$evId]);
}

function admin_handle_action(): bool {
    $op = (string)($_POST['op'] ?? '');
    if ($op === '') {
        return false;
    }
    $u = require_admin();
    $adminId = (int)$u['id'];
    $id = (int)($_POST['id'] ?? 0);
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $entityType = 'user';
        $entityId = $id ?: null;
        $flashMsg = 'Administrative action recorded.';

        switch ($op) {
            case 'verify':
            case 'reject_verification': {
                $status = $op === 'verify' ? 'active' : 'rejected';
                $pdo->prepare("UPDATE users SET status=?, updated_at=CURRENT_TIMESTAMP WHERE id=? AND status='pending_verification'")
                    ->execute([$status, $id]);
                $pdo->prepare("UPDATE user_verifications SET status=?, reviewed_by=?, reviewed_at=CURRENT_TIMESTAMP, decision_note=? WHERE user_id=? AND kind='initial' AND status='pending'")
                    ->execute([$op === 'verify' ? 'approved' : 'rejected', $adminId, txt('reason', 1000, false), $id]);
                $flashMsg = $op === 'verify' ? 'Account verified and activated.' : 'Verification rejected.';
                break;
            }

            case 'change_role': {
                $newRole = (string)($_POST['role'] ?? '');
                if (!in_array($newRole, ['student', 'alumni', 'faculty', 'club', 'admin'], true)) {
                    throw new RuntimeException('Invalid role selected.');
                }
                $curQ = $pdo->prepare('SELECT role, status FROM users WHERE id=? FOR UPDATE');
                $curQ->execute([$id]);
                $cur = $curQ->fetch();
                if (!$cur) {
                    throw new RuntimeException('User account not found.');
                }
                if ($cur['role'] === 'admin' && $newRole !== 'admin' && admin_active_count($pdo, $id) < 1) {
                    throw new RuntimeException('Cannot demote the last active administrator.');
                }
                $pdo->prepare('UPDATE users SET role=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$newRole, $id]);
                if (in_array($newRole, ['student', 'alumni', 'faculty'], true)) {
                    $tbl = $newRole . '_profiles';
                    $pdo->prepare("INSERT INTO $tbl(user_id) VALUES(?) ON CONFLICT (user_id) DO NOTHING")->execute([$id]);
                }
                $flashMsg = 'Member role updated to ' . ucfirst($newRole) . '.';
                break;
            }

            case 'suspend': {
                $reason = txt('reason', 1000, false) ?: 'Suspended by administrator';
                $curQ = $pdo->prepare('SELECT role FROM users WHERE id=? FOR UPDATE');
                $curQ->execute([$id]);
                $curRole = $curQ->fetchColumn();
                if ($curRole === false) {
                    throw new RuntimeException('User account not found.');
                }
                if ($curRole === 'admin' && admin_active_count($pdo, $id) < 1) {
                    throw new RuntimeException('Cannot suspend the last active administrator.');
                }
                if ($id === $adminId) {
                    throw new RuntimeException('You cannot suspend your own active admin session.');
                }
                $pdo->prepare("UPDATE users SET status='suspended', updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$id]);
                foreach (['jobs' => 'poster_user_id', 'research_opportunities' => 'owner_user_id', 'projects' => 'owner_user_id'] as $t => $col) {
                    $pdo->prepare("UPDATE $t SET status='paused' WHERE $col=? AND status='open'")->execute([$id]);
                }
                $flashMsg = 'Account suspended (' . $reason . ').';
                break;
            }

            case 'restore':
            case 'activate': {
                $pdo->prepare("UPDATE users SET status='active', updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$id]);
                foreach (['jobs' => 'poster_user_id', 'research_opportunities' => 'owner_user_id', 'projects' => 'owner_user_id'] as $t => $col) {
                    $pdo->prepare("UPDATE $t SET status='open' WHERE $col=? AND status='paused'")->execute([$id]);
                }
                $flashMsg = 'Member account restored to active.';
                break;
            }

            case 'delete_user': {
                if ($id === $adminId) {
                    throw new RuntimeException('You cannot delete your own administrator account.');
                }
                $curQ = $pdo->prepare('SELECT role FROM users WHERE id=? FOR UPDATE');
                $curQ->execute([$id]);
                $curRole = $curQ->fetchColumn();
                if ($curRole === false) {
                    throw new RuntimeException('User account not found.');
                }
                if ($curRole === 'admin' && admin_active_count($pdo, $id) < 1) {
                    throw new RuntimeException('Cannot delete the last active administrator account.');
                }
                // Remove user-owned non-cascading dependencies cleanly
                $pdo->prepare('DELETE FROM job_applications WHERE user_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM research_applications WHERE user_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM project_applications WHERE user_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM project_members WHERE user_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM project_mentor_invites WHERE invited_by_user_id=? OR mentor_user_id=?')->execute([$id, $id]);
                $pdo->prepare('DELETE FROM event_registrations WHERE user_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM post_comments WHERE user_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM post_reports WHERE reporter_id=?')->execute([$id]);
                $pdo->prepare('UPDATE post_reports SET reviewer_id=NULL WHERE reviewer_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM user_reports WHERE reporter_id=? OR target_user_id=?')->execute([$id, $id]);
                $pdo->prepare('DELETE FROM problem_reports WHERE user_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM cv_download_logs WHERE student_user_id=? OR downloaded_by=?')->execute([$id, $id]);
                $pdo->prepare('DELETE FROM user_verifications WHERE user_id=?')->execute([$id]);
                $pdo->prepare('UPDATE user_verifications SET reviewed_by=NULL WHERE reviewed_by=?')->execute([$id]);
                $pdo->prepare('DELETE FROM messages WHERE sender_user_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM university_notices WHERE author_user_id=?')->execute([$id]);

                $uJobs = $pdo->prepare('SELECT id FROM jobs WHERE poster_user_id=?');
                $uJobs->execute([$id]);
                foreach ($uJobs->fetchAll(PDO::FETCH_COLUMN) as $jid) admin_delete_job_tx($pdo, (int)$jid);

                $uRes = $pdo->prepare('SELECT id FROM research_opportunities WHERE owner_user_id=?');
                $uRes->execute([$id]);
                foreach ($uRes->fetchAll(PDO::FETCH_COLUMN) as $rid) admin_delete_research_tx($pdo, (int)$rid);

                $uProj = $pdo->prepare('SELECT id FROM projects WHERE owner_user_id=?');
                $uProj->execute([$id]);
                foreach ($uProj->fetchAll(PDO::FETCH_COLUMN) as $prid) admin_delete_project_tx($pdo, (int)$prid);

                $uEv = $pdo->prepare('SELECT id FROM events WHERE created_by_user_id=?');
                $uEv->execute([$id]);
                foreach ($uEv->fetchAll(PDO::FETCH_COLUMN) as $evid) admin_delete_event_tx($pdo, (int)$evid);

                $uPosts = $pdo->prepare('SELECT id FROM posts WHERE user_id=?');
                $uPosts->execute([$id]);
                foreach ($uPosts->fetchAll(PDO::FETCH_COLUMN) as $pid) admin_delete_post_tx($pdo, (int)$pid);
                $pdo->prepare('UPDATE posts SET acted_by_user_id=NULL WHERE acted_by_user_id=?')->execute([$id]);

                $pdo->prepare('DELETE FROM club_profiles WHERE created_by_user_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
                $flashMsg = 'Member account permanently deleted.';
                break;
            }

            case 'approve_upgrade': {
                $s = $pdo->prepare("SELECT user_id, graduation_year FROM user_verifications WHERE id=? AND kind='alumni_upgrade' AND status='pending' FOR UPDATE");
                $s->execute([$id]);
                $row = $s->fetch();
                if (!$row) {
                    throw new RuntimeException('Transition request is no longer pending.');
                }
                $uid = (int)$row['user_id'];
                $pdo->prepare("UPDATE users SET role='alumni', updated_at=CURRENT_TIMESTAMP WHERE id=? AND role='student' AND status='active'")->execute([$uid]);
                $pdo->prepare('INSERT INTO alumni_profiles(user_id, graduation_year) VALUES(?,?) ON CONFLICT (user_id) DO NOTHING')->execute([$uid, $row['graduation_year']]);
                $pdo->prepare("UPDATE user_verifications SET status='approved', reviewed_by=?, reviewed_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$adminId, $id]);
                $entityId = $uid;
                $flashMsg = 'Student upgraded to Alumni.';
                break;
            }

            case 'moderate_report': {
                $report = (int)($_POST['report_id'] ?? $id);
                $decision = (string)($_POST['decision'] ?? 'dismissed');
                if (!in_array($decision, ['dismissed', 'resolved_action_taken'], true)) {
                    throw new RuntimeException('Invalid moderation decision.');
                }
                $q = $pdo->prepare("SELECT post_id FROM post_reports WHERE id=? AND status IN ('open','under_review')");
                $q->execute([$report]);
                $postId = $q->fetchColumn();
                if ($postId === false) {
                    throw new RuntimeException('Report is no longer open.');
                }
                if ($decision === 'resolved_action_taken') {
                    $pdo->prepare("UPDATE posts SET status='hidden', updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$postId]);
                }
                $pdo->prepare('UPDATE post_reports SET status=?, reviewer_id=?, reviewed_at=CURRENT_TIMESTAMP WHERE id=?')
                    ->execute([$decision, $adminId, $report]);
                $entityType = 'report';
                $entityId = $report;
                $flashMsg = $decision === 'resolved_action_taken' ? 'Post hidden and report resolved.' : 'Report dismissed.';
                break;
            }

            case 'resolve_user_report': {
                $st = (string)($_POST['decision'] ?? 'resolved');
                if (!in_array($st, ['resolved', 'dismissed'], true)) $st = 'resolved';
                $pdo->prepare('UPDATE user_reports SET status=? WHERE id=?')->execute([$st, $id]);
                $entityType = 'user_report';
                $flashMsg = 'User report marked ' . $st . '.';
                break;
            }

            case 'resolve_problem_report': {
                $st = (string)($_POST['decision'] ?? 'resolved');
                if (!in_array($st, ['resolved', 'dismissed'], true)) $st = 'resolved';
                $pdo->prepare('UPDATE problem_reports SET status=? WHERE id=?')->execute([$st, $id]);
                $entityType = 'problem_report';
                $flashMsg = 'Problem report marked ' . $st . '.';
                break;
            }

            case 'approve_club':
            case 'suspend_club': {
                $newSt = $op === 'approve_club' ? 'active' : 'suspended';
                $pdo->prepare('UPDATE club_profiles SET status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$newSt, $id]);
                $entityType = 'club';
                $flashMsg = $op === 'approve_club' ? 'Club approved and active.' : 'Club suspended.';
                break;
            }

            // Content CRUD across all types: post | job | research | project | club | event
            case 'content_create': {
                $ctype = (string)($_POST['ctype'] ?? 'post');
                if ($ctype === 'post') {
                    $pt = (string)($_POST['post_type'] ?? 'general');
                    $vis = (string)($_POST['visibility'] ?? 'signed_in_users');
                    if (!in_array($vis, ['signed_in_users', 'connections_only', 'limited'], true)) $vis = 'signed_in_users';
                    $ins = $pdo->prepare("INSERT INTO posts(user_id, content, post_type, visibility, status, created_at) VALUES(?,?,?,?,'published',CURRENT_TIMESTAMP) RETURNING id");
                    $ins->execute([$adminId, txt('content', 4000), $pt, $vis]);
                    $entityType = 'post';
                    $entityId = (int)$ins->fetchColumn();
                } elseif ($ctype === 'job') {
                    $wm = (string)($_POST['work_mode'] ?? 'hybrid');
                    if (!in_array($wm, ['onsite', 'hybrid', 'remote'], true)) $wm = 'hybrid';
                    $dl = txt('deadline', 10, false) ?: null;
                    $ins = $pdo->prepare("INSERT INTO jobs(poster_user_id, title, organization, category, location, work_mode, description, required_skills, deadline, status, created_at) VALUES(?,?,?,?,?,?,?,?,?,'open',CURRENT_TIMESTAMP) RETURNING id");
                    $ins->execute([$adminId, txt('title', 180), txt('organization', 180), txt('category', 60, false) ?: 'full_time', txt('location', 160, false) ?: 'Dhaka', $wm, txt('description', 5000), txt('required_skills', 1000, false) ?: null, $dl]);
                    $entityType = 'job';
                    $entityId = (int)$ins->fetchColumn();
                } elseif ($ctype === 'research') {
                    $ins = $pdo->prepare("INSERT INTO research_opportunities(owner_user_id, title, area, organization, description, required_skills, status, created_at) VALUES(?,?,?,?,?,?,'open',CURRENT_TIMESTAMP) RETURNING id");
                    $ins->execute([$adminId, txt('title', 180), txt('category', 100, false) ?: 'Computing', txt('organization', 180, false) ?: 'UIU Research Lab', txt('description', 5000), txt('required_skills', 1000, false) ?: null]);
                    $entityType = 'research';
                    $entityId = (int)$ins->fetchColumn();
                } elseif ($ctype === 'project') {
                    $ins = $pdo->prepare("INSERT INTO projects(owner_user_id, title, category, description, skills_needed, team_size, status, created_at) VALUES(?,?,?,?,?,5,'open',CURRENT_TIMESTAMP) RETURNING id");
                    $ins->execute([$adminId, txt('title', 180), txt('category', 100, false) ?: 'Campus Project', txt('description', 5000), txt('required_skills', 1000, false) ?: null]);
                    $entityType = 'project';
                    $entityId = (int)$ins->fetchColumn();
                } elseif ($ctype === 'club') {
                    $ins = $pdo->prepare("INSERT INTO club_profiles(created_by_user_id, name, category, description, status, created_at) VALUES(?,?,?,?,'active',CURRENT_TIMESTAMP) RETURNING id");
                    $ins->execute([$adminId, txt('title', 180), txt('category', 100, false) ?: 'Organization', txt('description', 5000)]);
                    $entityType = 'club';
                    $entityId = (int)$ins->fetchColumn();
                    $pdo->prepare("INSERT INTO club_representatives(club_id, user_id, role, is_primary, acted_by_user_id, created_at) VALUES(?,?,'primary_admin',TRUE,?,CURRENT_TIMESTAMP) ON CONFLICT DO NOTHING")
                        ->execute([$entityId, $adminId, $adminId]);
                } elseif ($ctype === 'event') {
                    $evAt = txt('event_at', 30, false) ?: gmdate('Y-m-d H:i:s', strtotime('+7 days'));
                    $ins = $pdo->prepare("INSERT INTO events(created_by_user_id, title, category, description, event_at, venue, status, visibility, created_at) VALUES(?,?,?,?,?,?,'upcoming','signed_in_users',CURRENT_TIMESTAMP) RETURNING id");
                    $ins->execute([$adminId, txt('title', 180), txt('category', 100, false) ?: 'Campus Event', txt('description', 5000), $evAt, txt('location', 180, false) ?: 'UIU Campus']);
                    $entityType = 'event';
                    $entityId = (int)$ins->fetchColumn();
                } else {
                    throw new RuntimeException('Unsupported content type.');
                }
                $flashMsg = ucfirst($ctype) . ' created and published.';
                break;
            }

            case 'content_edit': {
                $ctype = (string)($_POST['ctype'] ?? 'post');
                $status = (string)($_POST['status'] ?? '');
                $entityType = $ctype;
                if ($ctype === 'post') {
                    if (!in_array($status, ['published', 'hidden', 'archived'], true)) $status = 'published';
                    $pdo->prepare('UPDATE posts SET content=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([txt('content', 4000), $status, $id]);
                } elseif ($ctype === 'job') {
                    if (!in_array($status, ['open', 'closed', 'paused', 'expired'], true)) $status = 'open';
                    $pdo->prepare('UPDATE jobs SET title=?, organization=?, description=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
                        ->execute([txt('title', 180), txt('organization', 180), txt('description', 5000), $status, $id]);
                } elseif ($ctype === 'research') {
                    if (!in_array($status, ['open', 'closed', 'filled', 'paused'], true)) $status = 'open';
                    $pdo->prepare('UPDATE research_opportunities SET title=?, area=?, description=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
                        ->execute([txt('title', 180), txt('category', 100, false), txt('description', 5000), $status, $id]);
                } elseif ($ctype === 'project') {
                    if (!in_array($status, ['open', 'filled', 'closed', 'paused'], true)) $status = 'open';
                    $pdo->prepare('UPDATE projects SET title=?, category=?, description=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
                        ->execute([txt('title', 180), txt('category', 100, false), txt('description', 5000), $status, $id]);
                } elseif ($ctype === 'club') {
                    if (!in_array($status, ['pending', 'active', 'suspended'], true)) $status = 'active';
                    $pdo->prepare('UPDATE club_profiles SET name=?, category=?, description=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
                        ->execute([txt('title', 180), txt('category', 100, false), txt('description', 5000), $status, $id]);
                } elseif ($ctype === 'event') {
                    if (!in_array($status, ['upcoming', 'ongoing', 'completed', 'cancelled'], true)) $status = 'upcoming';
                    $pdo->prepare('UPDATE events SET title=?, category=?, description=?, venue=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
                        ->execute([txt('title', 180), txt('category', 100, false), txt('description', 5000), txt('location', 180, false), $status, $id]);
                } else {
                    throw new RuntimeException('Unsupported content type.');
                }
                $flashMsg = ucfirst($ctype) . ' updated.';
                break;
            }

            case 'content_toggle': {
                $ctype = (string)($_POST['ctype'] ?? 'post');
                $nextSt = (string)($_POST['next_status'] ?? '');
                $entityType = $ctype;
                $map = [
                    'post' => ['posts', ['published', 'hidden', 'archived']],
                    'job' => ['jobs', ['open', 'closed', 'paused']],
                    'research' => ['research_opportunities', ['open', 'closed', 'paused', 'filled']],
                    'project' => ['projects', ['open', 'closed', 'paused', 'filled']],
                    'club' => ['club_profiles', ['active', 'suspended', 'pending']],
                    'event' => ['events', ['upcoming', 'cancelled', 'completed']],
                ];
                if (!isset($map[$ctype]) || !in_array($nextSt, $map[$ctype][1], true)) {
                    throw new RuntimeException('Invalid status change.');
                }
                $tbl = $map[$ctype][0];
                $pdo->prepare("UPDATE $tbl SET status=? WHERE id=?")->execute([$nextSt, $id]);
                $flashMsg = ucfirst($ctype) . ' status changed to ' . status_label($nextSt) . '.';
                break;
            }

            case 'content_delete': {
                $ctype = (string)($_POST['ctype'] ?? 'post');
                $entityType = $ctype;
                if ($ctype === 'post') admin_delete_post_tx($pdo, $id);
                elseif ($ctype === 'job') admin_delete_job_tx($pdo, $id);
                elseif ($ctype === 'research') admin_delete_research_tx($pdo, $id);
                elseif ($ctype === 'project') admin_delete_project_tx($pdo, $id);
                elseif ($ctype === 'club') $pdo->prepare('DELETE FROM club_profiles WHERE id=?')->execute([$id]);
                elseif ($ctype === 'event') admin_delete_event_tx($pdo, $id);
                else throw new RuntimeException('Unsupported content type.');
                $flashMsg = ucfirst($ctype) . ' deleted.';
                break;
            }

            case 'notice': {
                $aud = (string)($_POST['audience'] ?? 'all');
                if (!in_array($aud, ['all', 'students', 'alumni', 'faculty'], true)) $aud = 'all';
                $pinned = isset($_POST['pinned']);
                $urgent = isset($_POST['urgent']);
                $ins = $pdo->prepare('INSERT INTO university_notices(author_user_id, title, content, category, audience, pinned, urgent, published_at, created_at) VALUES(?,?,?,?,?,?,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP) RETURNING id');
                $ins->execute([$adminId, txt('title', 180), txt('content', 5000), txt('category', 80, false) ?: 'Notice', $aud, $pinned ? 1 : 0, $urgent ? 1 : 0]);
                $entityType = 'notice';
                $entityId = (int)$ins->fetchColumn();
                $flashMsg = 'Official announcement published.';
                break;
            }

            case 'notice_edit': {
                $aud = (string)($_POST['audience'] ?? 'all');
                if (!in_array($aud, ['all', 'students', 'alumni', 'faculty'], true)) $aud = 'all';
                $pinned = isset($_POST['pinned']) ? 1 : 0;
                $urgent = isset($_POST['urgent']) ? 1 : 0;
                $pub = isset($_POST['published']);
                $pdo->prepare("UPDATE university_notices SET title=?, category=?, audience=?, content=?, pinned=?, urgent=?, published_at=CASE WHEN ? THEN COALESCE(published_at, CURRENT_TIMESTAMP) ELSE NULL END WHERE id=?")
                    ->execute([txt('title', 180), txt('category', 80, false) ?: 'Notice', $aud, txt('content', 5000), $pinned, $urgent, $pub ? 1 : 0, $id]);
                $entityType = 'notice';
                $flashMsg = 'Announcement updated.';
                break;
            }

            case 'notice_toggle': {
                $mode = (string)($_POST['mode'] ?? 'publish');
                if ($mode === 'pin') {
                    $pdo->prepare('UPDATE university_notices SET pinned = NOT pinned WHERE id=?')->execute([$id]);
                } else {
                    $pdo->prepare('UPDATE university_notices SET published_at = CASE WHEN published_at IS NULL THEN CURRENT_TIMESTAMP ELSE NULL END WHERE id=?')->execute([$id]);
                }
                $entityType = 'notice';
                $flashMsg = 'Announcement visibility updated.';
                break;
            }

            case 'notice_delete': {
                $pdo->prepare('DELETE FROM university_notices WHERE id=?')->execute([$id]);
                $entityType = 'notice';
                $flashMsg = 'Announcement deleted.';
                break;
            }

            case 'save_settings': {
                $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (setting_key VARCHAR(80) PRIMARY KEY, setting_value TEXT NOT NULL DEFAULT '', updated_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)");
                $vals = [
                    'allow_registration' => isset($_POST['allow_registration']) ? '1' : '0',
                    'cv_downloads_enabled' => isset($_POST['cv_downloads_enabled']) ? '1' : '0',
                    'site_banner_text' => txt('site_banner_text', 300, false),
                    'default_feed_notice' => txt('default_feed_notice', 500, false),
                ];
                $up = $pdo->prepare('INSERT INTO site_settings(setting_key, setting_value, updated_by, updated_at) VALUES(?,?,?,CURRENT_TIMESTAMP) ON CONFLICT (setting_key) DO UPDATE SET setting_value=EXCLUDED.setting_value, updated_by=EXCLUDED.updated_by, updated_at=CURRENT_TIMESTAMP');
                foreach ($vals as $k => $v) {
                    $up->execute([$k, $v, $adminId]);
                }
                $entityType = 'settings';
                $entityId = null;
                $flashMsg = 'Site settings saved and applied live.';
                break;
            }

            default:
                throw new RuntimeException('Unsupported admin action.');
        }

        log_action('admin_' . $op, $entityType, $entityId);
        $pdo->commit();
        flash($flashMsg);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    admin_redirect_back();
}
