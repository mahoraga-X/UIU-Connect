<?php
declare(strict_types=1);

/**
 * Schema guard, media helper, and server-enforced dual-view loader for Faculty profiles.
 */

function ensure_faculty_profile_columns(PDO $pdo): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    try {
        $pdo->exec("
            ALTER TABLE faculty_profiles
              ALTER COLUMN photo_path TYPE TEXT,
              ALTER COLUMN cover_path TYPE TEXT;
            ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS phone VARCHAR(40) NULL;
            ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS contact_visibility VARCHAR(30) NOT NULL DEFAULT 'connections_only';
            ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS posts_visibility VARCHAR(30) NOT NULL DEFAULT 'signed_in_users';
            ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS x_url VARCHAR(500) NULL;
            ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS facebook_url VARCHAR(500) NULL;
        ");
    } catch (Throwable $e) {
        // Ignore DDL errors under restricted roles if already applied
    }
    $ensured = true;
}

function faculty_media_src(?string $path, int $userId, string $kind = 'photo'): string {
    $raw = trim((string)$path);
    if ($raw === '' || $userId < 1) {
        return '';
    }
    if (str_starts_with($raw, 'api/media.php')) {
        return $raw;
    }
    if (str_starts_with($raw, 'data:image/')) {
        return 'api/media.php?profile_' . ($kind === 'cover' ? 'cover' : 'photo') . '=' . $userId;
    }
    return 'uploads/profile/' . basename($raw);
}

/**
 * Server-enforced dual-view bundle for Faculty profiles.
 * Strips private contact info, account controls, and restricted posts before returning.
 */
function load_faculty_profile_bundle(int $targetId, array $viewer): ?array {
    if ($targetId < 1) {
        return null;
    }
    $pdo = db();
    ensure_faculty_profile_columns($pdo);

    $viewerId = (int)($viewer['id'] ?? 0);
    $viewerRole = (string)($viewer['role'] ?? '');
    $isOwner = ($viewerId > 0 && $viewerId === $targetId && $viewerRole === 'faculty');
    $viewerIsAdmin = ($viewerRole === 'admin');

    $q = $pdo->prepare("SELECT
            u.id, u.name, u.email, u.role, u.status,
            COALESCE(u.connections_visibility, 'connected_people') AS connections_visibility,
            u.created_at,
            fp.photo_path, fp.cover_path, fp.bio, fp.department, fp.designation,
            fp.qualifications, fp.office_hours, fp.contact_preferences, fp.research_availability,
            fp.phone, fp.website_url, fp.linkedin_url, fp.github_url, fp.x_url, fp.facebook_url,
            COALESCE(fp.contact_visibility, 'connections_only') AS contact_visibility,
            COALESCE(fp.posts_visibility, 'signed_in_users') AS posts_visibility
        FROM users u
        LEFT JOIN faculty_profiles fp ON fp.user_id = u.id
        WHERE u.id = ? AND u.role = 'faculty'
        LIMIT 1");
    $q->execute([$targetId]);
    $row = $q->fetch();
    if (!$row || (!$isOwner && $row['status'] !== 'active')) {
        return null;
    }

    $connRow = null;
    $isConnected = false;
    if (!$isOwner && !$viewerIsAdmin && $viewerId > 0) {
        $blk = $pdo->prepare('SELECT 1 FROM blocks WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?) LIMIT 1');
        $blk->execute([$viewerId, $targetId, $targetId, $viewerId]);
        if ($blk->fetchColumn()) {
            return ['restricted' => true, 'reason' => 'blocked'];
        }
        $cq = $pdo->prepare("SELECT id, status, requester_id FROM connections WHERE user_low_id=LEAST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND user_high_id=GREATEST(CAST(? AS BIGINT),CAST(? AS BIGINT)) LIMIT 1");
        $cq->execute([$viewerId, $targetId, $viewerId, $targetId]);
        $connRow = $cq->fetch() ?: null;
        $isConnected = ($connRow && ($connRow['status'] ?? '') === 'accepted');
    }

    $contactVis = (string)($row['contact_visibility'] ?: 'connections_only');
    if (!in_array($contactVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
        $contactVis = 'connections_only';
    }
    $postsVis = (string)($row['posts_visibility'] ?: 'signed_in_users');
    if (!in_array($postsVis, ['signed_in_users', 'connections_only', 'only_me'], true)) {
        $postsVis = 'signed_in_users';
    }
    $connVis = (string)($row['connections_visibility'] ?: 'connected_people');

    $canViewContact = $isOwner
        || $contactVis === 'signed_in_users'
        || ($contactVis === 'connections_only' && $isConnected);

    // Server-enforced posts query matching Owner / Admin / Other user rules
    $posts = [];
    if ($isOwner) {
        $pq = $pdo->prepare("SELECT p.id, p.user_id, p.content, p.post_type, p.visibility, p.status, p.created_at,
                CASE
                    WHEN p.image_path IS NULL OR p.image_path = '' THEN ''
                    WHEN LEFT(p.image_path, 11) = 'data:image/' THEN 'api/media.php?post=' || p.id
                    ELSE p.image_path
                END AS image_path,
                (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.id) AS like_count,
                (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id AND c.status = 'visible') AS comment_count,
                EXISTS(SELECT 1 FROM saved_posts spv WHERE spv.post_id = p.id AND spv.user_id = ?) AS is_saved
            FROM posts p
            WHERE p.user_id = ? AND p.status = 'published'
            ORDER BY p.created_at DESC
            LIMIT 40");
        $pq->execute([$viewerId, $targetId]);
        $posts = $pq->fetchAll();
    } elseif ($viewerIsAdmin) {
        $pq = $pdo->prepare("SELECT p.id, p.user_id, p.content, p.post_type, p.visibility, p.status, p.created_at,
                CASE
                    WHEN p.image_path IS NULL OR p.image_path = '' THEN ''
                    WHEN LEFT(p.image_path, 11) = 'data:image/' THEN 'api/media.php?post=' || p.id
                    ELSE p.image_path
                END AS image_path,
                (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.id) AS like_count,
                (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id AND c.status = 'visible') AS comment_count,
                EXISTS(SELECT 1 FROM saved_posts spv WHERE spv.post_id = p.id AND spv.user_id = ?) AS is_saved
            FROM posts p
            WHERE p.user_id = ? AND p.status = 'published' AND p.visibility <> 'limited'
            ORDER BY p.created_at DESC
            LIMIT 40");
        $pq->execute([$viewerId, $targetId]);
        $posts = $pq->fetchAll();
    } elseif ($postsVis !== 'only_me' && ($postsVis !== 'connections_only' || $isConnected)) {
        $allowedPostVis = $isConnected ? "('signed_in_users', 'connections_only')" : "('signed_in_users')";
        $pq = $pdo->prepare("SELECT p.id, p.user_id, p.content, p.post_type, p.visibility, p.status, p.created_at,
                CASE
                    WHEN p.image_path IS NULL OR p.image_path = '' THEN ''
                    WHEN LEFT(p.image_path, 11) = 'data:image/' THEN 'api/media.php?post=' || p.id
                    ELSE p.image_path
                END AS image_path,
                (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.id) AS like_count,
                (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id AND c.status = 'visible') AS comment_count,
                EXISTS(SELECT 1 FROM saved_posts spv WHERE spv.post_id = p.id AND spv.user_id = ?) AS is_saved,
                EXISTS(SELECT 1 FROM user_favorites ufv WHERE ufv.user_id = ? AND ufv.target_user_id = p.user_id) AS is_favorited
            FROM posts p
            WHERE p.user_id = ? AND p.status = 'published' AND p.visibility IN $allowedPostVis
            ORDER BY p.created_at DESC
            LIMIT 40");
        $pq->execute([$viewerId, $viewerId, $targetId]);
        $posts = $pq->fetchAll();
    }

    $eduQ = $pdo->prepare('SELECT id, institution, program, year, details FROM profile_education WHERE user_id = ? ORDER BY id DESC');
    $eduQ->execute([$targetId]);
    $education = $eduQ->fetchAll();
    usort($education, static function (array $a, array $b): int {
        $score = static function (array $r): int {
            $yr = strtolower(trim((string)($r['year'] ?? '')));
            if ($yr !== '' && (str_contains($yr, 'present') || str_contains($yr, 'expected') || str_contains($yr, 'current'))) {
                return 9999;
            }
            if (preg_match_all('/\b(19\d{2}|20\d{2}|2100)\b/', $yr, $m) && !empty($m[1])) {
                return (int)max($m[1]);
            }
            return 0;
        };
        $cmp = $score($b) <=> $score($a);
        return $cmp !== 0 ? $cmp : ((int)$b['id'] <=> (int)$a['id']);
    });

    $expQ = $pdo->prepare('SELECT id, title, organization, description FROM profile_experience WHERE user_id = ? ORDER BY id DESC');
    $expQ->execute([$targetId]);
    $experience = $expQ->fetchAll();

    $inQ = $pdo->prepare('SELECT interest FROM user_interests WHERE user_id = ? ORDER BY interest');
    $inQ->execute([$targetId]);
    $interests = $inQ->fetchAll(PDO::FETCH_COLUMN);

    $skQ = $pdo->prepare('SELECT skill FROM user_skills WHERE user_id = ? ORDER BY skill');
    $skQ->execute([$targetId]);
    $skills = $skQ->fetchAll(PDO::FETCH_COLUMN);

    $projQ = $pdo->prepare('SELECT id, title, description, url FROM profile_projects WHERE user_id = ? ORDER BY id DESC');
    $projQ->execute([$targetId]);
    $projects = $projQ->fetchAll();

    $achQ = $pdo->prepare('SELECT id, title, description FROM profile_achievements WHERE user_id = ? ORDER BY id DESC');
    $achQ->execute([$targetId]);
    $achievements = $achQ->fetchAll();

    $resQ = $pdo->prepare("SELECT id, title, area, organization, duration, status, created_at,
            (SELECT COUNT(*) FROM research_applications ra WHERE ra.opportunity_id = research_opportunities.id) AS applicant_count
        FROM research_opportunities
        WHERE owner_user_id = ? " . ($isOwner ? '' : "AND status = 'open'") . '
        ORDER BY created_at DESC LIMIT 15');
    $resQ->execute([$targetId]);
    $researchPosted = $resQ->fetchAll();

    $jobsQ = $pdo->prepare("SELECT id, title, organization, work_mode, location, status, created_at,
            (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = jobs.id) AS applicant_count
        FROM jobs
        WHERE poster_user_id = ? " . ($isOwner ? '' : "AND status = 'open'") . '
        ORDER BY created_at DESC LIMIT 12');
    $jobsQ->execute([$targetId]);
    $jobsPosted = $jobsQ->fetchAll();

    $connCountQ = $pdo->prepare("SELECT COUNT(*) FROM connections WHERE (user_low_id = ? OR user_high_id = ?) AND status = 'accepted'");
    $connCountQ->execute([$targetId, $targetId]);
    $connectionsCount = (int)$connCountQ->fetchColumn();

    $pendingIncoming = [];
    $connectionsList = [];
    $mentorInvites = [];
    $mentoredProjects = [];
    $archivedCount = 0;

    if ($isOwner) {
        $snap = conn_live_snapshot($targetId, 0, false);
        $pendingIncoming = $snap['pending_incoming'] ?? [];
        $connectionsList = conn_list_for_user($targetId, $targetId, '');

        $archQ = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ? AND status = 'archived'");
        $archQ->execute([$targetId]);
        $archivedCount = (int)$archQ->fetchColumn();

        $miQ = $pdo->prepare("SELECT pmi.id, pmi.project_id, pmi.status, pmi.message, pmi.created_at,
                p.title AS project_title, p.category, u.id AS inviter_id, u.name AS inviter_name
            FROM project_mentor_invites pmi
            JOIN projects p ON p.id = pmi.project_id
            JOIN users u ON u.id = pmi.invited_by_user_id
            WHERE pmi.mentor_user_id = ? AND pmi.status = 'pending'
            ORDER BY pmi.created_at DESC LIMIT 20");
        $miQ->execute([$targetId]);
        $mentorInvites = $miQ->fetchAll();

        $mpQ = $pdo->prepare("SELECT p.id, p.title, p.category, p.status, p.created_at, u.name AS owner_name, u.id AS owner_id
            FROM projects p
            JOIN users u ON u.id = p.owner_user_id
            WHERE p.mentor_user_id = ?
            ORDER BY p.created_at DESC LIMIT 15");
        $mpQ->execute([$targetId]);
        $mentoredProjects = $mpQ->fetchAll();
    }

    return [
        'restricted' => false,
        'is_owner' => $isOwner,
        'viewer_is_admin' => $viewerIsAdmin,
        'is_connected' => $isConnected,
        'connection_row' => $connRow,
        'can_view_contact' => $canViewContact,
        'can_view_connections' => $isOwner || conn_can_view_connections($viewerId, $targetId, $connVis),
        'user' => [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'email' => $canViewContact ? (string)$row['email'] : null,
            'role' => 'faculty',
            'status' => (string)$row['status'],
            'connections_visibility' => $isOwner ? $connVis : null,
        ],
        'profile' => [
            'photo_path' => $row['photo_path'] ?? null,
            'cover_path' => $row['cover_path'] ?? null,
            'bio' => $row['bio'] ?? null,
            'department' => $row['department'] ?? null,
            'designation' => $row['designation'] ?? null,
            'qualifications' => $row['qualifications'] ?? null,
            'office_hours' => $row['office_hours'] ?? null,
            'contact_preferences' => $canViewContact ? ($row['contact_preferences'] ?? null) : null,
            'research_availability' => (string)($row['research_availability'] ?: 'limited'),
            'phone' => $canViewContact ? ($row['phone'] ?? null) : null,
            'website_url' => $row['website_url'] ?? null,
            'linkedin_url' => $row['linkedin_url'] ?? null,
            'github_url' => $row['github_url'] ?? null,
            'x_url' => $row['x_url'] ?? null,
            'facebook_url' => $row['facebook_url'] ?? null,
            'contact_visibility' => $isOwner ? $contactVis : null,
            'posts_visibility' => $isOwner ? $postsVis : null,
        ],
        'education' => $education,
        'experience' => $experience,
        'interests' => $interests,
        'skills' => $skills,
        'projects' => $projects,
        'achievements' => $achievements,
        'research_posted' => $researchPosted,
        'jobs_posted' => $jobsPosted,
        'posts' => $posts,
        'archived_posts_count' => $archivedCount,
        'connections_count' => $connectionsCount,
        'pending_incoming' => $pendingIncoming,
        'connections_list' => $connectionsList,
        'mentor_invites' => $mentorInvites,
        'mentored_projects' => $mentoredProjects,
    ];
}
