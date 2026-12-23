<?php
declare(strict_types=1);

/**
 * Schema guard, media URL helper, and server-enforced dual-view loader for Alumni profiles.
 */

function ensure_alumni_profile_columns(PDO $pdo): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    try {
        $pdo->exec("
            ALTER TABLE alumni_profiles
              ALTER COLUMN photo_path TYPE TEXT,
              ALTER COLUMN cover_path TYPE TEXT;
            ALTER TABLE alumni_profiles ADD COLUMN IF NOT EXISTS phone VARCHAR(40) NULL;
            ALTER TABLE alumni_profiles ADD COLUMN IF NOT EXISTS contact_visibility VARCHAR(30) NOT NULL DEFAULT 'connections_only';
            ALTER TABLE alumni_profiles ADD COLUMN IF NOT EXISTS posts_visibility VARCHAR(30) NOT NULL DEFAULT 'signed_in_users';
            ALTER TABLE alumni_profiles ADD COLUMN IF NOT EXISTS x_url VARCHAR(500) NULL;
            ALTER TABLE alumni_profiles ADD COLUMN IF NOT EXISTS facebook_url VARCHAR(500) NULL;
        ");
    } catch (Throwable $e) {
        // Columns may already be altered/created under restricted DDL roles
    }
    $ensured = true;
}

function alumni_media_src(?string $path, int $userId, string $kind = 'photo'): string {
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
 * Server-enforced loader for alumni profiles.
 * Strips restricted contact details, private account data, and unauthorized posts before returning.
 */
function load_alumni_profile_bundle(int $targetId, array $viewer): ?array {
    if ($targetId < 1) {
        return null;
    }
    $pdo = db();
    ensure_alumni_profile_columns($pdo);

    $viewerId = (int)($viewer['id'] ?? 0);
    $viewerRole = (string)($viewer['role'] ?? '');
    $isOwner = ($viewerId > 0 && $viewerId === $targetId && $viewerRole === 'alumni');
    $viewerIsAdmin = ($viewerRole === 'admin');

    $q = $pdo->prepare("SELECT
            u.id, u.name, u.email, u.role, u.status,
            COALESCE(u.connections_visibility, 'connected_people') AS connections_visibility,
            u.created_at,
            ap.photo_path, ap.cover_path, ap.bio, ap.department, ap.graduation_year,
            ap.\"current_role\", ap.company, ap.industry, ap.location,
            ap.phone, ap.website_url, ap.linkedin_url, ap.github_url, ap.x_url, ap.facebook_url,
            COALESCE(ap.contact_visibility, 'connections_only') AS contact_visibility,
            COALESCE(ap.posts_visibility, 'signed_in_users') AS posts_visibility
        FROM users u
        LEFT JOIN alumni_profiles ap ON ap.user_id = u.id
        WHERE u.id = ? AND u.role = 'alumni'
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

    // Enforce server-side contact visibility: admins are treated as connected for alumni posts,
    // while contact details strictly obey contact_visibility (never leaked when disallowed or only_me).
    $canViewContact = $isOwner
        || $contactVis === 'signed_in_users'
        || ($contactVis === 'connections_only' && $isConnected);

    // Server-enforced post query matching owner / admin / other users rules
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
        // Admin views all posts of this alumnus except 'Only me' (limited)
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

    $skQ = $pdo->prepare('SELECT skill FROM user_skills WHERE user_id = ? ORDER BY skill');
    $skQ->execute([$targetId]);
    $skills = $skQ->fetchAll(PDO::FETCH_COLUMN);

    $inQ = $pdo->prepare('SELECT interest FROM user_interests WHERE user_id = ? ORDER BY interest');
    $inQ->execute([$targetId]);
    $interests = $inQ->fetchAll(PDO::FETCH_COLUMN);

    $connCountQ = $pdo->prepare("SELECT COUNT(*) FROM connections WHERE (user_low_id = ? OR user_high_id = ?) AND status = 'accepted'");
    $connCountQ->execute([$targetId, $targetId]);
    $connectionsCount = (int)$connCountQ->fetchColumn();

    $openJobsQ = $pdo->prepare("SELECT id, title, organization, location, work_mode, deadline, status, created_at,
            (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = jobs.id) AS applicant_count
        FROM jobs
        WHERE poster_user_id = ? " . ($isOwner ? '' : "AND status = 'open'") . '
        ORDER BY created_at DESC LIMIT 12');
    $openJobsQ->execute([$targetId]);
    $jobsPosted = $openJobsQ->fetchAll();

    $resQ = $pdo->prepare("SELECT id, title, area, organization, duration, status, created_at,
            (SELECT COUNT(*) FROM research_applications ra WHERE ra.opportunity_id = research_opportunities.id) AS applicant_count
        FROM research_opportunities
        WHERE owner_user_id = ? " . ($isOwner ? '' : "AND status = 'open'") . '
        ORDER BY created_at DESC LIMIT 12');
    $resQ->execute([$targetId]);
    $researchPosted = $resQ->fetchAll();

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
            'role' => 'alumni',
            'status' => (string)$row['status'],
            'connections_visibility' => $isOwner ? $connVis : null,
        ],
        'profile' => [
            'photo_path' => $row['photo_path'] ?? null,
            'cover_path' => $row['cover_path'] ?? null,
            'bio' => $row['bio'] ?? null,
            'department' => $row['department'] ?? null,
            'graduation_year' => $row['graduation_year'] ? (int)$row['graduation_year'] : null,
            'current_role' => $row['current_role'] ?? null,
            'company' => $row['company'] ?? null,
            'industry' => $row['industry'] ?? null,
            'location' => $row['location'] ?? null,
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
        'skills' => $skills,
        'interests' => $interests,
        'posts' => $posts,
        'archived_posts_count' => $archivedCount,
        'connections_count' => $connectionsCount,
        'pending_incoming' => $pendingIncoming,
        'connections_list' => $connectionsList,
        'jobs_posted' => $jobsPosted,
        'research_posted' => $researchPosted,
        'mentor_invites' => $mentorInvites,
        'mentored_projects' => $mentoredProjects,
    ];
}
