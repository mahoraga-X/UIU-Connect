<?php
declare(strict_types=1);

function post_visibility_meta(string $vis): array {
    if ($vis === 'connections_only') {
        return ['label' => 'Connections', 'icon' => '👥'];
    }
    if ($vis === 'limited') {
        return ['label' => 'Only me', 'icon' => '🔒'];
    }
    return ['label' => 'Public', 'icon' => '🌐'];
}

function render_post_more_menu(array $post, int $viewerId, string $returnTo = 'feed', int $profileId = 0): void {
    $pid = (int)$post['id'];
    $authorId = (int)($post['user_id'] ?? $profileId);
    $isOwn = $authorId === $viewerId;
    $isSaved = filter_var($post['is_saved'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $isFav = filter_var($post['is_favorited'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $vis = (string)($post['visibility'] ?? 'signed_in_users');
    $ptype = (string)($post['post_type'] ?? 'general');
    $contentRaw = (string)($post['content'] ?? '');
    $authorName = (string)($post['name'] ?? 'this member');
    ?>
    <div class="post-more-wrap">
      <button type="button" class="post-more-btn" aria-haspopup="menu" aria-expanded="false" aria-label="Post options">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">
          <circle cx="5" cy="12" r="2"/>
          <circle cx="12" cy="12" r="2"/>
          <circle cx="19" cy="12" r="2"/>
        </svg>
      </button>
      <div class="post-more-menu" role="menu" hidden>
        <form method="post" action="<?= url('feed') ?>">
          <?= csrf() ?>
          <input type="hidden" name="op" value="toggle_save">
          <input type="hidden" name="id" value="<?= $pid ?>">
          <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
          <input type="hidden" name="profile_id" value="<?= $profileId ?>">
          <button type="submit" role="menuitem" class="post-more-item">
            <span class="post-more-ico" aria-hidden="true"><?= $isSaved ? '★' : '🔖' ?></span>
            <span><?= $isSaved ? 'Unsave post' : 'Save post' ?></span>
          </button>
        </form>

        <?php if ($isOwn): ?>
          <button type="button" role="menuitem" class="post-more-item"
                  data-post-edit="1"
                  data-post-id="<?= $pid ?>"
                  data-post-type="<?= e($ptype) ?>"
                  data-post-content="<?= e($contentRaw) ?>"
                  data-return-to="<?= e($returnTo) ?>"
                  data-profile-id="<?= $profileId ?>">
            <span class="post-more-ico" aria-hidden="true">✏️</span>
            <span>Edit post</span>
          </button>
          <button type="button" role="menuitem" class="post-more-item"
                  data-post-privacy="1"
                  data-post-id="<?= $pid ?>"
                  data-post-vis="<?= e($vis) ?>"
                  data-return-to="<?= e($returnTo) ?>"
                  data-profile-id="<?= $profileId ?>">
            <span class="post-more-ico" aria-hidden="true">🔒</span>
            <span>Edit privacy</span>
          </button>
          <form method="post" action="<?= url('feed') ?>">
            <?= csrf() ?>
            <input type="hidden" name="op" value="archive">
            <input type="hidden" name="id" value="<?= $pid ?>">
            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
            <input type="hidden" name="profile_id" value="<?= $profileId ?>">
            <button type="submit" role="menuitem" class="post-more-item">
              <span class="post-more-ico" aria-hidden="true">🗄️</span>
              <span>Move to archive</span>
            </button>
          </form>
          <form method="post" action="<?= url('feed') ?>" class="js-confirm-action"
                data-confirm-title="Delete this post?"
                data-confirm-message="This permanently deletes the post along with all reactions and comments. If you only want to hide it from your profile and feed, choose Move to archive instead."
                data-confirm-ok="Delete post"
                data-confirm-tone="danger">
            <?= csrf() ?>
            <input type="hidden" name="op" value="delete_post">
            <input type="hidden" name="id" value="<?= $pid ?>">
            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
            <input type="hidden" name="profile_id" value="<?= $profileId ?>">
            <button type="submit" role="menuitem" class="post-more-item is-danger">
              <span class="post-more-ico" aria-hidden="true">🗑️</span>
              <span>Delete post</span>
            </button>
          </form>
        <?php else: ?>
          <button type="button" role="menuitem" class="post-more-item is-warn"
                  data-post-report="1"
                  data-post-id="<?= $pid ?>"
                  data-post-author="<?= e($authorName) ?>"
                  data-return-to="<?= e($returnTo) ?>"
                  data-profile-id="<?= $profileId ?>">
            <span class="post-more-ico" aria-hidden="true">⚑</span>
            <span>Report post</span>
          </button>
          <form method="post" action="<?= url('feed') ?>">
            <?= csrf() ?>
            <input type="hidden" name="op" value="toggle_favorite">
            <input type="hidden" name="id" value="<?= $pid ?>">
            <input type="hidden" name="target_id" value="<?= $authorId ?>">
            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
            <input type="hidden" name="profile_id" value="<?= $profileId ?>">
            <button type="submit" role="menuitem" class="post-more-item">
              <span class="post-more-ico" aria-hidden="true"><?= $isFav ? '★' : '☆' ?></span>
              <span><?= $isFav ? 'Remove from favorites' : 'Add user to favorites' ?></span>
            </button>
          </form>
          <form method="post" action="<?= url('feed') ?>">
            <?= csrf() ?>
            <input type="hidden" name="op" value="mute_user">
            <input type="hidden" name="id" value="<?= $pid ?>">
            <input type="hidden" name="target_id" value="<?= $authorId ?>">
            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
            <input type="hidden" name="profile_id" value="<?= $profileId ?>">
            <button type="submit" role="menuitem" class="post-more-item is-warn">
              <span class="post-more-ico" aria-hidden="true">⊘</span>
              <span>Stop seeing post from this user</span>
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>
    <?php
}

function render_post_modals(): void {
    static $rendered = false;
    if ($rendered) {
        return;
    }
    $rendered = true;
    ?>
    <div id="up-confirm-modal" class="up-report-modal" role="dialog" aria-modal="true" aria-labelledby="up-confirm-title" hidden>
      <div class="up-report-card up-confirm-card">
        <div class="up-report-head">
          <h3 id="up-confirm-title">Confirm action</h3>
          <button type="button" class="up-report-close" id="up-confirm-close" aria-label="Close confirmation dialog">✕</button>
        </div>
        <p id="up-confirm-msg" class="muted" style="margin:6px 0 16px;"></p>
        <div class="up-report-actions">
          <button type="button" class="button outline small" id="up-confirm-cancel">Cancel</button>
          <button type="button" class="button small" id="up-confirm-proceed">Confirm</button>
        </div>
      </div>
    </div>

    <div id="post-edit-modal" class="up-report-modal" role="dialog" aria-modal="true" aria-labelledby="post-edit-title" hidden>
      <div class="up-report-card">
        <div class="up-report-head">
          <h3 id="post-edit-title">Edit post</h3>
          <button type="button" class="up-report-close" id="post-edit-close" aria-label="Close edit post dialog">✕</button>
        </div>
        <form method="post" action="<?= url('feed') ?>" class="up-report-form">
          <?= csrf() ?>
          <input type="hidden" name="op" value="edit_post">
          <input type="hidden" name="id" id="post-edit-id" value="0">
          <input type="hidden" name="return_to" id="post-edit-return" value="feed">
          <input type="hidden" name="profile_id" id="post-edit-profile" value="0">
          <label class="up-report-details">Category
            <select name="post_type" id="post-edit-type">
              <option value="general">General update</option>
              <option value="project_update">Project update</option>
              <option value="achievement">Milestone / Achievement</option>
              <option value="question">Question</option>
              <option value="opportunity">Opportunity</option>
            </select>
          </label>
          <label class="up-report-details">Content
            <textarea name="content" id="post-edit-content" rows="5" maxlength="4000" placeholder="Update your post text..."></textarea>
          </label>
          <div class="up-report-actions">
            <button type="button" class="button outline small" id="post-edit-cancel">Cancel</button>
            <button type="submit" class="button small">Save changes</button>
          </div>
        </form>
      </div>
    </div>

    <div id="post-privacy-modal" class="up-report-modal" role="dialog" aria-modal="true" aria-labelledby="post-privacy-title" hidden>
      <div class="up-report-card">
        <div class="up-report-head">
          <h3 id="post-privacy-title">Edit post privacy</h3>
          <button type="button" class="up-report-close" id="post-privacy-close" aria-label="Close privacy dialog">✕</button>
        </div>
        <p class="muted" style="margin:4px 0 0;">Choose who can view this post across UIU Connect.</p>
        <form method="post" action="<?= url('feed') ?>" class="up-report-form">
          <?= csrf() ?>
          <input type="hidden" name="op" value="edit_privacy">
          <input type="hidden" name="id" id="post-privacy-id" value="0">
          <input type="hidden" name="return_to" id="post-privacy-return" value="feed">
          <input type="hidden" name="profile_id" id="post-privacy-profile" value="0">
          <div class="up-report-reasons">
            <label class="up-report-option">
              <input type="radio" name="visibility" value="signed_in_users" checked>
              <div>
                <strong>🌐 Public</strong>
                <small class="muted" style="display:block;">Visible on your profile to any signed-in member and in your connections' feeds.</small>
              </div>
            </label>
            <label class="up-report-option">
              <input type="radio" name="visibility" value="connections_only">
              <div>
                <strong>👥 Connections</strong>
                <small class="muted" style="display:block;">Visible only to your accepted UIU Connect connections.</small>
              </div>
            </label>
            <label class="up-report-option">
              <input type="radio" name="visibility" value="limited">
              <div>
                <strong>🔒 Only me (Private)</strong>
                <small class="muted" style="display:block;">Visible only to you on your feed and profile Activity tab.</small>
              </div>
            </label>
          </div>
          <div class="up-report-actions">
            <button type="button" class="button outline small" id="post-privacy-cancel">Cancel</button>
            <button type="submit" class="button small">Save privacy</button>
          </div>
        </form>
      </div>
    </div>

    <div id="post-report-modal" class="up-report-modal" role="dialog" aria-modal="true" aria-labelledby="post-report-title" hidden>
      <div class="up-report-card">
        <div class="up-report-head">
          <h3 id="post-report-title">Report post</h3>
          <button type="button" class="up-report-close" id="post-report-close" aria-label="Close report post dialog">✕</button>
        </div>
        <p class="muted" style="margin:4px 0 0;">Tell administrators why this post violates UIU Connect campus guidelines.</p>
        <form method="post" action="<?= url('feed') ?>" class="up-report-form">
          <?= csrf() ?>
          <input type="hidden" name="op" value="report">
          <input type="hidden" name="id" id="post-report-id" value="0">
          <input type="hidden" name="return_to" id="post-report-return" value="feed">
          <input type="hidden" name="profile_id" id="post-report-profile" value="0">
          <div class="up-report-reasons">
            <?php foreach ([
                'Spam or misleading promotion',
                'Harassment or disrespectful conduct',
                'Inappropriate or unsafe content',
                'False information or impersonation',
                'Academic dishonesty or plagiarism',
            ] as $idx => $rOpt): ?>
              <label class="up-report-option">
                <input type="radio" name="reason" value="<?= e($rOpt) ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                <span><?= e($rOpt) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <label class="up-report-details">Additional context (optional)
            <textarea name="details" rows="2" maxlength="300" placeholder="Add brief details for reviewers..."></textarea>
          </label>
          <div class="up-report-actions">
            <button type="button" class="button outline small" id="post-report-cancel">Cancel</button>
            <button type="submit" class="button small danger-outline">Submit report</button>
          </div>
        </form>
      </div>
    </div>
    <?php
}

function feature_view(string $p, ?array $u): bool {
    if (!$u) {
        return false;
    }

    // -------------------------------------------------------------------------
    // SINGLE POST DIRECT LINK VIEW (SERVER-SIDE PRIVACY ENFORCED)
    // -------------------------------------------------------------------------
    if ($p === 'post') {
        $uid = (int)$u['id'];
        $viewerIsAdmin = ($u['role'] === 'admin');
        $postId = (int)($_GET['id'] ?? 0);
        if ($postId <= 0) {
            echo '<section class="restricted"><h1>Post unavailable</h1><p class="muted">The requested post could not be found.</p><a class="button" href="' . url('feed') . '">Back to feed</a></section>';
            return true;
        }
        $pq = db()->prepare("SELECT p.*, u.name, u.role,
                CASE
                    WHEN p.image_path IS NULL OR p.image_path = '' THEN ''
                    WHEN LEFT(p.image_path, 11) = 'data:image/' THEN 'api/media.php?post=' || p.id
                    ELSE p.image_path
                END AS image_path,
                COALESCE(sp.department, ap.department, fp.department) AS department,
                COALESCE(sp.program, ap.\"current_role\", fp.designation) AS subtitle,
                (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.id) AS like_count,
                (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id AND c.status = 'visible') AS comment_count,
                EXISTS(SELECT 1 FROM post_likes l2 WHERE l2.post_id = p.id AND l2.user_id = ?) AS liked_by_me,
                EXISTS(SELECT 1 FROM saved_posts spv WHERE spv.post_id = p.id AND spv.user_id = ?) AS is_saved
            FROM posts p
            JOIN users u ON u.id = p.user_id
            LEFT JOIN student_profiles sp ON sp.user_id = u.id
            LEFT JOIN alumni_profiles ap ON ap.user_id = u.id
            LEFT JOIN faculty_profiles fp ON fp.user_id = u.id
            WHERE p.id = ? AND p.status = 'published'
              AND (
                p.user_id = ?
                OR (? = 1 AND p.visibility IN ('signed_in_users', 'connections_only'))
                OR (? = 0 AND (
                  (u.role <> 'alumni' OR COALESCE(ap.posts_visibility, 'signed_in_users') <> 'only_me')
                  AND (u.role <> 'faculty' OR COALESCE(fp.posts_visibility, 'signed_in_users') <> 'only_me')
                  AND (
                    u.role NOT IN ('alumni', 'faculty')
                    OR (u.role = 'alumni' AND COALESCE(ap.posts_visibility, 'signed_in_users') = 'signed_in_users')
                    OR (u.role = 'faculty' AND COALESCE(fp.posts_visibility, 'signed_in_users') = 'signed_in_users')
                    OR EXISTS(
                      SELECT 1 FROM connections cx
                      WHERE cx.user_low_id = LEAST(CAST(? AS BIGINT), p.user_id)
                        AND cx.user_high_id = GREATEST(CAST(? AS BIGINT), p.user_id)
                        AND cx.status = 'accepted'
                    )
                  )
                  AND (
                    p.visibility = 'signed_in_users'
                    OR (
                      p.visibility = 'connections_only'
                      AND (
                        u.role = 'admin'
                        OR EXISTS(
                          SELECT 1 FROM connections c
                          WHERE c.user_low_id = LEAST(CAST(? AS BIGINT), p.user_id)
                            AND c.user_high_id = GREATEST(CAST(? AS BIGINT), p.user_id)
                            AND c.status = 'accepted'
                        )
                      )
                    )
                  )
                ))
              )
            LIMIT 1");
        $pq->execute([$uid, $uid, $postId, $uid, $viewerIsAdmin ? 1 : 0, $viewerIsAdmin ? 1 : 0, $uid, $uid, $uid, $uid]);
        $r = $pq->fetch();
        if (!$r) {
            http_response_code(404);
            echo '<section class="restricted"><h1>Post unavailable</h1><p class="muted">This post does not exist or is set to private (Only me).</p><a class="button" href="' . url('feed') . '">Back to feed</a></section>';
            return true;
        }
        $liked = filter_var($r['liked_by_me'], FILTER_VALIDATE_BOOLEAN);
        $isSaved = filter_var($r['is_saved'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $visMeta = post_visibility_meta((string)($r['visibility'] ?? 'signed_in_users'));
        ?>
        <div class="up-strip">
          <a class="up-back" href="<?= url('feed') ?>">← Back to feed</a>
          <span class="pill accent"><?= e(status_label((string)$r['post_type'])) ?></span>
        </div>
        <article class="panel post-card" id="post-<?= (int)$r['id'] ?>">
          <div class="post-head">
            <div class="post-author">
              <span class="avatar md"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span>
              <div>
                <a class="post-author-name" href="<?= url('profile', ['id' => $r['user_id']]) ?>"><?= e($r['name']) ?></a>
                <span class="post-meta"><?= e(ucfirst($r['role'])) ?> · <?= e($r['created_at']) ?> UTC · <?= $visMeta['icon'] ?> <?= e($visMeta['label']) ?></span>
              </div>
            </div>
            <?php render_post_more_menu($r, $uid, 'feed'); ?>
          </div>
          <?php if (trim((string)$r['content']) !== ''): ?><div class="post-body"><?= content($r['content']) ?></div><?php endif; ?>
          <?php if (!empty($r['image_path'])): ?><div class="post-media"><img src="<?= e(post_image_src((string)$r['image_path'], (int)$r['id'])) ?>" alt="Post media"></div><?php endif; ?>
          <div class="post-stats"><span><?= (int)$r['like_count'] ?> reactions</span><span><?= (int)$r['comment_count'] ?> comments</span></div>
          <div class="post-actions">
            <div class="inline-form">
              <form method="post" action="<?= url('feed') ?>"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="op" value="<?= $liked ? 'unlike' : 'like' ?>"><button class="action-btn <?= $liked ? 'liked' : '' ?>"><?= $liked ? '♥ Liked' : '♡ Like' ?></button></form>
              <form method="post" action="<?= url('feed') ?>"><?= csrf() ?><input type="hidden" name="op" value="toggle_save"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="action-btn <?= $isSaved ? 'saved' : '' ?>"><?= $isSaved ? '🔖 Saved' : '🔖 Save' ?></button></form>
            </div>
          </div>
        </article>
        <?php
        render_post_modals();
        return true;
    }

    // -------------------------------------------------------------------------
    // LINKEDIN-STYLE FEED
    // -------------------------------------------------------------------------
    if ($p === 'feed') {
        $uid = (int)$u['id'];
        $viewerIsAdmin = ($u['role'] === 'admin');
        $filterType = (string)($_GET['type'] ?? 'all');
        $allowedTypes = ['all', 'general', 'project_update', 'achievement', 'question', 'opportunity'];
        if (!in_array($filterType, $allowedTypes, true)) {
            $filterType = 'all';
        }

        $railQ = db()->prepare("SELECT
                COALESCE(sp.department, ap.department, fp.department) AS department,
                sp.cv_path,
                (SELECT COUNT(*) FROM connections WHERE (user_low_id = u.id OR user_high_id = u.id) AND status = 'accepted') AS my_connections,
                (SELECT COUNT(*) FROM posts WHERE user_id = u.id AND status = 'published') AS my_posts
            FROM users u
            LEFT JOIN student_profiles sp ON sp.user_id = u.id
            LEFT JOIN alumni_profiles ap ON ap.user_id = u.id
            LEFT JOIN faculty_profiles fp ON fp.user_id = u.id
            WHERE u.id = ? LIMIT 1");
        $railQ->execute([$uid]);
        $railRow = $railQ->fetch() ?: [];
        $myProfile = ['department' => $railRow['department'] ?? null, 'cv_path' => $railRow['cv_path'] ?? null];
        $myConnections = (int)($railRow['my_connections'] ?? 0);
        $myPosts = (int)($railRow['my_posts'] ?? 0);

        $sql = "SELECT p.id, p.user_id, p.content, p.post_type, p.visibility, p.status, p.created_at,
                    CASE
                        WHEN p.image_path IS NULL OR p.image_path = '' THEN ''
                        WHEN LEFT(p.image_path, 11) = 'data:image/' THEN 'api/media.php?post=' || p.id
                        ELSE p.image_path
                    END AS image_path,
                    u.name, u.role,
                    COALESCE(sp.department, ap.department, fp.department) AS department,
                    COALESCE(sp.program, ap.\"current_role\", fp.designation) AS subtitle,
                    (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.id) AS like_count,
                    (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id) AS comment_count,
                    EXISTS(SELECT 1 FROM post_likes l2 WHERE l2.post_id = p.id AND l2.user_id = ?) AS liked_by_me,
                    EXISTS(SELECT 1 FROM saved_posts spv WHERE spv.post_id = p.id AND spv.user_id = ?) AS is_saved,
                    EXISTS(SELECT 1 FROM user_favorites ufv WHERE ufv.user_id = ? AND ufv.target_user_id = p.user_id) AS is_favorited
                FROM posts p
                JOIN users u ON u.id = p.user_id
                LEFT JOIN student_profiles sp ON sp.user_id = u.id
                LEFT JOIN alumni_profiles ap ON ap.user_id = u.id
                LEFT JOIN faculty_profiles fp ON fp.user_id = u.id
                WHERE p.status = 'published'
                  AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id = ? AND b.blocked_id = u.id) OR (b.blocker_id = u.id AND b.blocked_id = ?))
                  AND NOT EXISTS(SELECT 1 FROM user_feed_mutes ufm WHERE ufm.user_id = ? AND ufm.target_user_id = p.user_id)
                  AND (
                    p.user_id = ?
                    OR (? = 1 AND p.visibility IN ('signed_in_users', 'connections_only'))
                    OR (? = 0 AND (
                      p.visibility IN ('signed_in_users', 'connections_only')
                      AND (u.role <> 'alumni' OR COALESCE(ap.posts_visibility, 'signed_in_users') <> 'only_me')
                      AND (u.role <> 'faculty' OR COALESCE(fp.posts_visibility, 'signed_in_users') <> 'only_me')
                      AND (
                        u.role = 'admin'
                        OR EXISTS(
                          SELECT 1 FROM connections c
                          WHERE c.user_low_id = LEAST(CAST(? AS BIGINT), p.user_id)
                            AND c.user_high_id = GREATEST(CAST(? AS BIGINT), p.user_id)
                            AND c.status = 'accepted'
                        )
                      )
                    ))
                  )";
        $params = [$uid, $uid, $uid, $uid, $uid, $uid, $uid, $viewerIsAdmin ? 1 : 0, $viewerIsAdmin ? 1 : 0, $uid, $uid];
        if ($filterType !== 'all') {
            $sql .= ' AND p.post_type = ?';
            $params[] = $filterType;
        }
        $sql .= ' ORDER BY is_favorited DESC, p.created_at DESC LIMIT 40';
        $st = db()->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();

        $commentsByPost = [];
        if ($rows) {
            $postIds = array_values(array_unique(array_map(static fn (array $row): int => (int)$row['id'], $rows)));
            $inList = implode(',', array_fill(0, count($postIds), '?'));
            $cmQ = db()->prepare("SELECT post_id, content, created_at, commenter_id, name FROM (
                    SELECT c.post_id, c.id, c.content, c.created_at, u.id AS commenter_id, u.name,
                           ROW_NUMBER() OVER (PARTITION BY c.post_id ORDER BY c.id DESC) AS rn
                    FROM post_comments c
                    JOIN users u ON u.id = c.user_id
                    WHERE c.post_id IN ($inList) AND c.status = 'visible'
                ) sub WHERE rn <= 4 ORDER BY id ASC");
            $cmQ->execute($postIds);
            foreach ($cmQ->fetchAll() as $cm) {
                $commentsByPost[(int)$cm['post_id']][] = $cm;
            }
        }

        $sideQ = db()->prepare("SELECT
                COALESCE((SELECT json_agg(t ORDER BY t.pinned DESC, t.published_at DESC) FROM (SELECT id, title, category, published_at, pinned FROM university_notices WHERE published_at IS NOT NULL AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP) ORDER BY pinned DESC, published_at DESC LIMIT 3) t), '[]'::json) AS notices_json,
                COALESCE((SELECT json_agg(t ORDER BY t.id DESC) FROM (
                    SELECT u.id, u.name, u.role, COALESCE(sp.department, ap.department, fp.department) AS department
                    FROM users u
                    LEFT JOIN student_profiles sp ON sp.user_id = u.id
                    LEFT JOIN alumni_profiles ap ON ap.user_id = u.id
                    LEFT JOIN faculty_profiles fp ON fp.user_id = u.id
                    LEFT JOIN connections c ON c.user_low_id = LEAST(CAST(? AS BIGINT), u.id) AND c.user_high_id = GREATEST(CAST(? AS BIGINT), u.id)
                    WHERE u.id <> ? AND u.status = 'active' AND u.role <> 'admin'
                      AND (c.id IS NULL OR c.status IN ('cancelled', 'rejected'))
                      AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id = ? AND b.blocked_id = u.id) OR (b.blocker_id = u.id AND b.blocked_id = ?))
                    ORDER BY u.id DESC LIMIT 4
                ) t), '[]'::json) AS suggested_json,
                COALESCE((SELECT json_agg(t ORDER BY t.created_at DESC) FROM (SELECT id, title, organization, work_mode, created_at FROM jobs WHERE status = 'open' ORDER BY created_at DESC LIMIT 3) t), '[]'::json) AS jobs_json");
        $sideQ->execute([$uid, $uid, $uid, $uid, $uid]);
        $sideRow = $sideQ->fetch() ?: [];
        $notices = json_decode((string)($sideRow['notices_json'] ?? '[]'), true) ?: [];
        $suggested = $viewerIsAdmin ? [] : (json_decode((string)($sideRow['suggested_json'] ?? '[]'), true) ?: []);
        $openJobs = json_decode((string)($sideRow['jobs_json'] ?? '[]'), true) ?: [];
        $typeLabels = [
            'all' => 'All updates',
            'general' => 'General',
            'project_update' => 'Project update',
            'achievement' => 'Milestone',
            'question' => 'Question',
            'opportunity' => 'Opportunity',
        ];
        ?>
        <div class="feed-layout">
          <aside class="feed-rail">
            <section class="panel rail-card">
              <div class="rail-cover"></div>
              <div class="rail-profile">
                <span class="avatar large"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
                <h2><a href="<?= url('profile') ?>"><?= e($u['name']) ?></a></h2>
                <p class="rail-sub">
                  <?= e(ucfirst($u['role'])) ?>
                  <?= !empty($myProfile['department']) ? ' · ' . e($myProfile['department']) : '' ?>
                </p>
                <span class="pill <?= $u['status'] === 'active' ? 'active' : 'pending' ?>"><?= e(status_label($u['status'])) ?></span>
              </div>
              <div class="rail-stats">
                <?php if ($viewerIsAdmin): ?>
                  <div class="rail-stat-row"><span>Feed scope</span><b>All campus members</b></div>
                  <div class="rail-stat-row"><span>Visibility rule</span><b>All except Only me</b></div>
                <?php else: ?>
                  <a class="rail-stat-row rail-stat-link" href="<?= url('connections') ?>"><span>Connections</span><b><?= $myConnections ?></b></a>
                  <div class="rail-stat-row"><span>Published posts</span><b><?= $myPosts ?></b></div>
                  <?php if ($u['role'] === 'student'): ?>
                    <div class="rail-stat-row"><span>Harvard CV</span><b><?= !empty($myProfile['cv_path']) ? 'Ready' : 'Not set' ?></b></div>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
              <div class="rail-links">
                <?php if ($viewerIsAdmin): ?>
                  <a class="active" href="<?= url('feed') ?>"><span>Community feed</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('profile') ?>"><span>Admin work hub</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('admin', ['tab' => 'overview']) ?>"><span>Dashboard</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('admin', ['tab' => 'users']) ?>"><span>Manage users</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('admin', ['tab' => 'content']) ?>"><span>Manage content</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('admin', ['tab' => 'controls']) . '#announcements' ?>"><span>Announcements</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('admin', ['tab' => 'controls']) . '#site-settings' ?>"><span>Site settings</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                <?php else: ?>
                  <a class="active" href="<?= url('feed') ?>"><span>Community feed</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('profile') ?>"><span>Developer portfolio</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('cv') ?>"><span>Generate CV</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('collaboration') ?>"><span>Collaboration hub</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('events') ?>"><span>Campus events</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('notices') ?>"><span>Campus notices</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('clubs') ?>"><span>Clubs &amp; societies</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                  <a href="<?= url('applications') ?>"><span>My applications</span><span class="rail-arrow" aria-hidden="true">→</span></a>
                <?php endif; ?>
              </div>
            </section>
          </aside>

          <section class="feed-main">
            <?php if ($u['status'] === 'active'): ?>
              
<section class="panel composer-card feed-composer">
  <form method="post" enctype="multipart/form-data" action="<?= url('feed') ?>">
    <?= csrf() ?>

    <!-- Composer heading -->
    <div class="feed-composer-heading">
      <span class="avatar md">
        <?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?>
      </span>

      <div class="feed-composer-heading-text">
        <h3>Create a post</h3>
        <p>Share something with your campus community.</p>
      </div>
    </div>

    <!-- Post content -->
    <div class="feed-composer-editor">
      <textarea
        name="content"
        maxlength="4000"
        placeholder="Share a project milestone, technical insight, research update, or question..."
        aria-label="Write your post"
      ></textarea>
    </div>

    <!-- Post settings -->
    <div class="feed-composer-settings">
      <div class="feed-composer-field">
        <label for="feed-post-type">Post category</label>
        <select id="feed-post-type" name="post_type" aria-label="Post category">
          <option value="general">General update</option>
          <option value="project_update">Project update</option>
          <option value="achievement">Milestone / Achievement</option>
          <option value="question">Question</option>
          <option value="opportunity">Opportunity</option>
        </select>
      </div>

      <div class="feed-composer-field">
        <label for="feed-post-visibility">Who can see this?</label>
        <select id="feed-post-visibility" name="visibility" aria-label="Post privacy">
          <option value="signed_in_users">🌐 Public</option>
          <option value="connections_only">👥 Connections</option>
          <option value="limited">🔒 Only me</option>
        </select>
      </div>
    </div>

    <!-- Image upload -->
    <div class="feed-composer-upload">
      <label class="feed-upload-label" for="feed-post-image">
        <span class="feed-upload-icon">＋</span>
        <span>
          <strong>Add an image</strong>
          <small>JPG, PNG or WebP · Optional</small>
        </span>
      </label>

      <input
        type="file"
        id="feed-post-image"
        name="image"
        accept="image/jpeg,image/png,image/webp"
      >
    </div>

    <!-- Publish action -->
    <div class="feed-composer-footer">
      <p>Your post will appear in the community feed.</p>
      <button type="submit" class="button feed-publish-button">
        Publish post <span aria-hidden="true">→</span>
      </button>
    </div>

  </form>
</section>

            <?php else: ?>
              <section class="panel">
                <p class="form-note">Your account is currently read-only until verified. <a class="text-link" href="<?= url('verify') ?>">Check verification status</a>.</p>
              </section>
            <?php endif; ?>

            <div class="toolbar">
              <div class="filter-tabs">
                <?php foreach ($typeLabels as $k => $lbl): ?>
                  <a class="filter-tab <?= $filterType === $k ? 'active' : '' ?>" href="<?= url('feed', $k === 'all' ? [] : ['type' => $k]) ?>"><?= e($lbl) ?></a>
                <?php endforeach; ?>
              </div>
            </div>

            <?php if (!$rows): ?>
              <div class="panel empty">
                <span>✳</span>
                <h2>Your campus feed starts here</h2>
                <p>Share an update above or connect with students, alumni, and faculty in the Network tab.</p>
              </div>
            <?php endif; ?>

            <?php
            $postIdx = 0;
            foreach ($rows as $r):
                $postIdx++;
                $liked = filter_var($r['liked_by_me'], FILTER_VALIDATE_BOOLEAN);
                $isSaved = filter_var($r['is_saved'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $isFavAuthor = (int)$r['user_id'] !== $uid && filter_var($r['is_favorited'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $postTypeLabel = $typeLabels[$r['post_type']] ?? status_label((string)$r['post_type']);
                $visMeta = post_visibility_meta((string)($r['visibility'] ?? 'signed_in_users'));
                ?>
              <article class="panel post-card" id="post-<?= (int)$r['id'] ?>">
                <div class="post-head">
                  <div class="post-author">
                    <span class="avatar md"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span>
                    <div>
                      <div class="post-author-row">
                        <a class="post-author-name" href="<?= url('profile', ['id' => $r['user_id']]) ?>"><?= e($r['name']) ?></a>
                        <?php if ($isFavAuthor): ?>
                          <span class="pill fav-pill" title="Favorite member">★ Favorite</span>
                        <?php endif; ?>
                      </div>
                      <span class="post-meta">
                        <?= e(ucfirst($r['role'])) ?>
                        <?= !empty($r['subtitle']) ? ' · ' . e($r['subtitle']) : '' ?>
                        <?= !empty($r['department']) ? ' · ' . e($r['department']) : '' ?>
                        · <?= e($r['created_at']) ?> UTC
                        · <span title="Post privacy: <?= e($visMeta['label']) ?>"><?= $visMeta['icon'] ?> <?= e($visMeta['label']) ?></span>
                      </span>
                    </div>
                  </div>
                  <div class="post-head-right">
                    <span class="pill accent"><?= e($postTypeLabel) ?></span>
                    <?php render_post_more_menu($r, $uid, 'feed'); ?>
                  </div>
                </div>

                <?php if (trim((string)$r['content']) !== ''): ?>
                  <div class="post-body"><?= content($r['content']) ?></div>
                <?php endif; ?>

                <?php if (!empty($r['image_path'])): ?>
                  <div class="post-media">
                    <img src="<?= e(post_image_src((string)$r['image_path'], (int)$r['id'])) ?>" alt="Post attachment by <?= e($r['name']) ?>" loading="lazy">
                  </div>
                <?php endif; ?>

                <div class="post-stats">
                  <span><?= (int)$r['like_count'] ?> <?= (int)$r['like_count'] === 1 ? 'reaction' : 'reactions' ?></span>
                  <span><?= (int)$r['comment_count'] ?> <?= (int)$r['comment_count'] === 1 ? 'comment' : 'comments' ?></span>
                </div>

                <div class="post-actions">
                  <div class="inline-form">
                    <form method="post" action="<?= url('feed') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <input type="hidden" name="op" value="<?= $liked ? 'unlike' : 'like' ?>">
                      <button class="action-btn <?= $liked ? 'liked' : '' ?>"><?= $liked ? '♥ Liked' : '♡ Like' ?></button>
                    </form>
                    <a class="action-btn" href="#comment-box-<?= $r['id'] ?>">💬 Comment</a>
                    <form method="post" action="<?= url('feed') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="toggle_save">
                      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                      <input type="hidden" name="return_to" value="feed">
                      <button class="action-btn <?= $isSaved ? 'saved' : '' ?>"><?= $isSaved ? '🔖 Saved' : '🔖 Save' ?></button>
                    </form>
                  </div>
                </div>

                <?php
                $comments = $commentsByPost[(int)$r['id']] ?? [];
                ?>
                <?php if ($comments): ?>
                  <div class="comment-list">
                    <?php foreach ($comments as $com): ?>
                      <div class="comment-item">
                        <span class="avatar sm"><?= e(mb_strtoupper(mb_substr($com['name'], 0, 1))) ?></span>
                        <div class="comment-item-body">
                          <div class="comment-item-head">
                            <b><a href="<?= url('profile', ['id' => $com['commenter_id']]) ?>"><?= e($com['name']) ?></a></b>
                            <small><?= e($com['created_at']) ?> UTC</small>
                          </div>
                          <div><?= content($com['content']) ?></div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <?php if ($u['status'] === 'active'): ?>
                  <form id="comment-box-<?= $r['id'] ?>" method="post" action="<?= url('feed') ?>" class="comment-form">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="comment">
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <input name="comment" required maxlength="2000" placeholder="Add a thoughtful comment...">
                    <button class="button small outline">Comment</button>
                  </form>
                <?php endif; ?>
              </article>

              <?php if ($suggested && ($postIdx === 4 || ($postIdx > 4 && ($postIdx - 4) % 6 === 0))): ?>
                <section class="panel mobile-connect-inline" aria-label="People to connect with">
                  <div class="mobile-connect-head">
                    <div>
                      <span class="eyebrow">EXPAND YOUR NETWORK</span>
                      <h2>People to connect</h2>
                    </div>
                    <a class="text-link" href="<?= url('network') ?>">See all</a>
                  </div>
                  <div class="mobile-connect-cards">
                    <?php foreach (array_slice($suggested, 0, 3) as $person): ?>
                      <div class="mobile-connect-item">
                        <div class="post-author">
                          <span class="avatar sm"><?= e(mb_strtoupper(mb_substr($person['name'], 0, 1))) ?></span>
                          <div style="min-width:0;">
                            <b><a href="<?= url('profile', ['id' => $person['id']]) ?>"><?= e($person['name']) ?></a></b>
                            <small class="muted" style="display:block;"><?= e(ucfirst($person['role'])) ?><?= !empty($person['department']) ? ' · ' . e($person['department']) : '' ?></small>
                          </div>
                        </div>
                        <?php if ($u['status'] === 'active'): ?>
                          <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-conn-name="<?= e($person['name']) ?>">
                            <?= csrf() ?>
                            <input type="hidden" name="op" value="request">
                            <input type="hidden" name="return_to" value="feed">
                            <input type="hidden" name="target_id" value="<?= $person['id'] ?>">
                            <button class="button small soft">Connect</button>
                          </form>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </section>
              <?php endif; ?>
            <?php endforeach; ?>
          </section>

          <aside class="feed-rail feed-right-rail">
            <section class="panel">
              <h2>Campus notices</h2>
              <?php if (!$notices): ?>
                <p class="muted small-text">No active official notices.</p>
              <?php else: ?>
                <div class="mini-list">
                  <?php foreach ($notices as $n): ?>
                    <div class="mini-item">
                      <div>
                        <b><a href="<?= url('notices') ?>"><?= e($n['title']) ?></a></b>
                        <small><?= e($n['category'] ?: 'Notice') ?> · <?= e(substr((string)$n['published_at'], 0, 10)) ?></small>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </section>

            <?php if (!$viewerIsAdmin): ?>
              <section class="panel">
                <h2>People to connect</h2>
                <?php if (!$suggested): ?>
                  <p class="muted small-text">Explore the <a class="text-link" href="<?= url('network') ?>">member directory</a>.</p>
                <?php else: ?>
                  <div class="mini-list">
                    <?php foreach ($suggested as $person): ?>
                      <div class="mini-item">
                        <div>
                          <b><a href="<?= url('profile', ['id' => $person['id']]) ?>"><?= e($person['name']) ?></a></b>
                          <small><?= e(ucfirst($person['role'])) ?><?= !empty($person['department']) ? ' · ' . e($person['department']) : '' ?></small>
                        </div>
                        <?php if ($u['status'] === 'active'): ?>
                          <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-conn-name="<?= e($person['name']) ?>">
                            <?= csrf() ?>
                            <input type="hidden" name="op" value="request">
                            <input type="hidden" name="return_to" value="feed">
                            <input type="hidden" name="target_id" value="<?= $person['id'] ?>">
                            <button class="button small soft">Connect</button>
                          </form>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </section>
            <?php endif; ?>

            <section class="panel">
              <h2>Open opportunities</h2>
              <?php if (!$openJobs): ?>
                <p class="muted small-text">No open jobs yet.</p>
              <?php else: ?>
                <div class="mini-list">
                  <?php foreach ($openJobs as $job): ?>
                    <div class="mini-item">
                      <div>
                        <b><a href="<?= url('jobs') ?>"><?= e($job['title']) ?></a></b>
                        <small><?= e($job['organization']) ?> · <?= e(ucfirst($job['work_mode'])) ?></small>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </section>
          </aside>
        </div>
        <?php
        render_post_modals();
        return true;
    }

    // -------------------------------------------------------------------------
    // NETWORK DIRECTORY
    // -------------------------------------------------------------------------
    if ($p === 'network') {
        $uid = (int)$u['id'];
        $search = trim((string)($_GET['q'] ?? ''));
        $roleFilter = (string)($_GET['role'] ?? 'all');
        if (!in_array($roleFilter, ['all', 'student', 'alumni', 'faculty'], true)) {
            $roleFilter = 'all';
        }

        $sql = "SELECT u.id, u.name, u.role,
                    sp.department, sp.program, sp.visibility,
                    ap.department AS alumni_department, ap.graduation_year, ap.\"current_role\", ap.company,
                    fp.department AS faculty_department, fp.designation,
                    c.id AS connection_id, c.status AS connection_status, c.requester_id,
                    EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id = ? AND b.blocked_id = u.id) OR (b.blocker_id = u.id AND b.blocked_id = ?)) AS blocked
                FROM users u
                LEFT JOIN student_profiles sp ON sp.user_id = u.id
                LEFT JOIN alumni_profiles ap ON ap.user_id = u.id
                LEFT JOIN faculty_profiles fp ON fp.user_id = u.id
                LEFT JOIN connections c ON c.user_low_id = LEAST(CAST(? AS BIGINT), u.id) AND c.user_high_id = GREATEST(CAST(? AS BIGINT), u.id)
                WHERE u.id <> ?
                  AND u.status = 'active'
                  AND (u.role <> 'student' OR sp.visibility IS NULL OR sp.visibility = 'signed_in_users' OR (sp.visibility = 'connections_only' AND c.status = 'accepted'))";
        $params = [$uid, $uid, $uid, $uid, $uid];
        if ($search === '') {
            $sql .= " AND u.role <> 'admin'";
        }
        if ($roleFilter !== 'all') {
            $sql .= ' AND u.role = ?';
            $params[] = $roleFilter;
        }
        if ($search !== '') {
            $sql .= ' AND (u.name ILIKE ? OR sp.department ILIKE ? OR sp.program ILIKE ? OR ap.department ILIKE ? OR ap.company ILIKE ? OR fp.department ILIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        $sql .= ' ORDER BY u.name LIMIT 100';
        $q = db()->prepare($sql);
        $q->execute($params);
        $people = $q->fetchAll();
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">PEOPLE &amp; PORTFOLIOS</span>
            <h1>Your university network</h1>
            <p>Discover students, alumni, and faculty, view their developer portfolios, and build trusted connections.</p>
          </div>
        </section>

        <div class="toolbar">
          <form class="search-bar" method="get">
            <input type="hidden" name="page" value="network">
            <?php if ($roleFilter !== 'all'): ?><input type="hidden" name="role" value="<?= e($roleFilter) ?>"><?php endif; ?>
            <input name="q" value="<?= e($search) ?>" placeholder="Search by name, department, program, or company...">
            <button class="button small">Search</button>
          </form>
          <div class="filter-tabs">
            <?php foreach (['all' => 'All', 'student' => 'Students', 'alumni' => 'Alumni', 'faculty' => 'Faculty'] as $rk => $rl): ?>
              <a class="filter-tab <?= $roleFilter === $rk ? 'active' : '' ?>" href="<?= url('network', array_filter(['role' => $rk === 'all' ? null : $rk, 'q' => $search ?: null])) ?>"><?= e($rl) ?></a>
            <?php endforeach; ?>
          </div>
        </div>

        <?php
        $viewerIsAdminNet = ($u['role'] === 'admin');
        $incomingReqs = [];
        if (!$viewerIsAdminNet) {
            if ($search === '' && $roleFilter === 'all' && count($people) < 100) {
                foreach ($people as $pr) {
                    if (!$pr['blocked'] && $pr['role'] !== 'admin' && $pr['connection_status'] === 'pending' && (int)$pr['requester_id'] !== $uid) {
                        $incomingReqs[] = [
                            'connection_id' => (int)$pr['connection_id'],
                            'requester_id' => (int)$pr['id'],
                            'requester_name' => (string)$pr['name'],
                            'requester_role' => (string)$pr['role'],
                            'initial' => mb_strtoupper(mb_substr((string)$pr['name'], 0, 1)),
                            'subtitle' => (string)($pr['program'] ?? $pr['current_role'] ?? $pr['designation'] ?? ''),
                            'department' => (string)($pr['department'] ?? $pr['alumni_department'] ?? $pr['faculty_department'] ?? 'UIU'),
                            'profile_url' => 'index.php?page=profile&id=' . (int)$pr['id'],
                        ];
                    }
                }
            } else {
                require_once __DIR__ . '/connection-service.php';
                $liveNetSnap = conn_live_snapshot($uid, 0, false);
                $incomingReqs = $liveNetSnap['pending_incoming'] ?? [];
            }
        }
        ?>
        <?php if (!$viewerIsAdminNet): ?>
        <section id="network-incoming-wrap" class="panel net-incoming-panel" data-csrf="<?= e($_SESSION['csrf_token'] ?? '') ?>" <?= $incomingReqs ? '' : 'hidden' ?>>
          <div class="net-incoming-head">
            <div>
              <span class="eyebrow">REAL-TIME REQUESTS</span>
              <h2>Incoming Connection Requests (<span id="net-incoming-count"><?= count($incomingReqs) ?></span>)</h2>
            </div>
          </div>
          <div id="network-incoming-list" class="net-incoming-list">
            <?php foreach ($incomingReqs as $ir): ?>
              <div class="net-incoming-row"
                   data-incoming-user="<?= (int)$ir['requester_id'] ?>"
                   data-conn-id="<?= (int)$ir['connection_id'] ?>"
                   data-requester-name="<?= e($ir['requester_name']) ?>"
                   data-requester-role="<?= e($ir['requester_role']) ?>"
                   data-initial="<?= e($ir['initial']) ?>"
                   data-subtitle="<?= e($ir['subtitle']) ?>"
                   data-department="<?= e($ir['department']) ?>"
                   data-profile-url="<?= e($ir['profile_url']) ?>">
                <div class="post-author">
                  <span class="avatar md"><?= e($ir['initial']) ?></span>
                  <div>
                    <strong><a href="<?= e($ir['profile_url']) ?>"><?= e($ir['requester_name']) ?></a></strong>
                    <p class="org"><?= e(ucfirst($ir['requester_role'])) ?><?= $ir['subtitle'] !== '' ? ' · ' . e($ir['subtitle']) : '' ?> · <?= e($ir['department']) ?></p>
                  </div>
                </div>
                <div class="net-incoming-actions">
                  <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-conn-name="<?= e($ir['requester_name']) ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="accept">
                    <input type="hidden" name="id" value="<?= (int)$ir['connection_id'] ?>">
                    <button class="button small">Accept</button>
                  </form>
                  <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-conn-name="<?= e($ir['requester_name']) ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="reject">
                    <input type="hidden" name="id" value="<?= (int)$ir['connection_id'] ?>">
                    <button class="button small outline">Decline</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>

        <section class="card-grid" id="network-card-grid" data-csrf="<?= e($_SESSION['csrf_token'] ?? '') ?>">
          <?php $shown = 0; foreach ($people as $r):
              if ($r['blocked']) {
                  continue;
              }
              $shown++;
              $dept = $r['department'] ?? $r['alumni_department'] ?? $r['faculty_department'] ?? 'University member';
              $sub = $r['program'] ?? $r['current_role'] ?? $r['designation'] ?? '';
              $cardConnState = 'none';
              if ($r['connection_status'] === 'accepted') {
                  $cardConnState = 'accepted';
              } elseif ($r['connection_status'] === 'pending') {
                  $cardConnState = ((int)$r['requester_id'] !== $uid) ? 'pending_incoming' : 'pending_outgoing';
              }
              ?>
            <article class="panel opportunity" data-net-card="1" data-user-id="<?= (int)$r['id'] ?>" data-user-name="<?= e($r['name']) ?>" data-conn-id="<?= (int)($r['connection_id'] ?? 0) ?>" data-conn-status="<?= e($cardConnState) ?>">
              <div class="opportunity-head">
                <div class="post-author">
                  <span class="avatar md"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span>
                  <div>
                    <h2><a href="<?= url('profile', ['id' => $r['id']]) ?>"><?= e($r['name']) ?></a></h2>
                    <p class="org"><?= e(ucfirst($r['role'])) ?><?= $sub ? ' · ' . e($sub) : '' ?></p>
                  </div>
                </div>
                <span class="net-status-slot">
                  <?php if ($r['connection_status'] === 'accepted'): ?>
                    <span class="pill active">Connected</span>
                  <?php elseif ($r['connection_status'] === 'pending'): ?>
                    <span class="pill pending">Pending</span>
                  <?php endif; ?>
                </span>
              </div>

              <p class="muted">
                <?= e($dept) ?>
                <?= !empty($r['company']) ? ' · ' . e($r['company']) : '' ?>
                <?= !empty($r['graduation_year']) ? ' · Class of ' . e((string)$r['graduation_year']) : '' ?>
              </p>

              <div class="op-actions">
                <a class="button small outline" href="<?= url('profile', ['id' => $r['id']]) ?>"><?= $r['role'] === 'admin' ? 'Official profile' : 'View portfolio' ?></a>

                <?php if (!$viewerIsAdminNet && $r['role'] !== 'admin' && $u['status'] === 'active'): ?>
                  <span class="net-conn-actions">
                    <?php if (!$r['connection_id'] || in_array($r['connection_status'], ['cancelled', 'rejected'], true)): ?>
                      <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-conn-name="<?= e($r['name']) ?>">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="request">
                        <input type="hidden" name="target_id" value="<?= $r['id'] ?>">
                        <button class="button small">Connect</button>
                      </form>
                    <?php elseif ($r['connection_status'] === 'pending' && (int)$r['requester_id'] !== $uid): ?>
                      <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-conn-name="<?= e($r['name']) ?>">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="accept">
                        <input type="hidden" name="id" value="<?= $r['connection_id'] ?>">
                        <button class="button small">Accept</button>
                      </form>
                      <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-conn-name="<?= e($r['name']) ?>">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="reject">
                        <input type="hidden" name="id" value="<?= $r['connection_id'] ?>">
                        <button class="button small outline">Decline</button>
                      </form>
                    <?php elseif ($r['connection_status'] === 'pending'): ?>
                      <form method="post" action="<?= url('network') ?>" class="js-live-conn-form">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="cancel">
                        <input type="hidden" name="id" value="<?= $r['connection_id'] ?>">
                        <button class="button small outline">Withdraw</button>
                      </form>
                    <?php else: ?>
                      <form method="post" action="<?= url('messages') ?>">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="start_direct">
                        <input type="hidden" name="target_id" value="<?= $r['id'] ?>">
                        <button class="button small soft">Message</button>
                      </form>
                    <?php endif; ?>
                  </span>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </section>

        <?php if ($shown === 0): ?>
          <div class="panel empty">
            <span>◎</span>
            <h2>No matching members found</h2>
            <p>Try clearing your search filter or check back as more university members join.</p>
          </div>
        <?php endif;
        return true;
    }

    // -------------------------------------------------------------------------
    // DEDICATED CONNECTIONS LIST PAGE (PRIVACY-GATED)
    // -------------------------------------------------------------------------
    if ($p === 'connections') {
        require_once __DIR__ . '/connection-service.php';
        $viewerId = (int)$u['id'];
        $targetId = (int)($_GET['id'] ?? $viewerId);
        if ($targetId <= 0) {
            $targetId = $viewerId;
        }
        $isOwner = $targetId === $viewerId;

        $tStmt = db()->prepare("SELECT id, name, role, status, COALESCE(connections_visibility, 'connected_people') AS connections_visibility FROM users WHERE id = ? LIMIT 1");
        $tStmt->execute([$targetId]);
        $targetUser = $tStmt->fetch();
        if (!$targetUser || (!$isOwner && $targetUser['status'] !== 'active')) {
            echo '<section class="restricted"><h1>Connections unavailable</h1><p class="muted">This member could not be found.</p><a class="button" href="' . url('network') . '">Back to network</a></section>';
            return true;
        }
        if ($targetUser['role'] === 'admin' || $u['role'] === 'admin') {
            echo '<section class="restricted"><h1>Connections unavailable</h1><p class="muted">Administrator accounts are system staff and do not use personal connection lists.</p><a class="button" href="' . url($u['role'] === 'admin' ? 'admin' : 'feed') . '">Continue</a></section>';
            return true;
        }

        $connVis = (string)$targetUser['connections_visibility'];
        $canView = conn_can_view_connections($viewerId, $targetId, $connVis);
        $visLabel = UIU_CONN_VISIBILITY_OPTIONS[$connVis] ?? 'Connected people';

        if (!$canView) {
            $privacyMsg = match ($connVis) {
                'only_me' => e($targetUser['name']) . ' keeps their connections list private (Only me).',
                'connections_of_connections' => 'Only ' . e($targetUser['name']) . '\'s connections and mutual connections of connections can view this list.',
                default => 'Only people connected with ' . e($targetUser['name']) . ' can view this connections list.',
            };
            ?>
            <div class="up-strip">
              <a class="up-back" href="<?= url('profile', ['id' => $targetId]) ?>">← Back to <?= e($targetUser['name']) ?>'s profile</a>
            </div>
            <section class="restricted">
              <h1>Connections list is private</h1>
              <p class="muted"><?= $privacyMsg ?></p>
              <a class="button" href="<?= url('profile', ['id' => $targetId]) ?>">Back to profile</a>
            </section>
            <?php
            return true;
        }

        $search = trim((string)($_GET['q'] ?? ''));
        $rows = conn_list_for_user($targetId, $viewerId, $search);
        ?>
        <div class="up-strip">
          <a class="up-back" href="<?= url('profile', ['id' => $targetId]) ?>">← Back to <?= $isOwner ? 'your profile' : e($targetUser['name']) . '\'s profile' ?></a>
          <span class="pill pending">Visible to: <?= e($visLabel) ?></span>
        </div>

        <section class="page-head">
          <div>
            <span class="eyebrow">CONNECTIONS</span>
            <h1><?= $isOwner ? 'Your Connections' : e($targetUser['name']) . '\'s Connections' ?> (<?= count($rows) ?>)</h1>
            <p><?= $isOwner ? 'Manage who can watch your connection list from Edit Profile privacy settings.' : 'Verified UIU Connect members connected with ' . e($targetUser['name']) . '.' ?></p>
          </div>
          <?php if ($isOwner): ?>
            <div class="page-head-actions">
              <a class="button small outline" href="<?= url('profile', ['tab' => 'edit']) ?>">Connection Privacy</a>
            </div>
          <?php endif; ?>
        </section>

        <div class="toolbar">
          <form class="search-bar" method="get" action="index.php">
            <input type="hidden" name="page" value="connections">
            <input type="hidden" name="id" value="<?= $targetId ?>">
            <input name="q" value="<?= e($search) ?>" placeholder="Search connections by name, department, or company...">
            <button class="button small">Search</button>
          </form>
        </div>

        <?php if (!$rows): ?>
          <div class="panel empty">
            <span>◎</span>
            <h2><?= $search !== '' ? 'No matching connections' : 'No connections yet' ?></h2>
            <p><?= $search !== '' ? 'Try a different search keyword.' : 'Connect with students, alumni, and faculty in People to grow your network.' ?></p>
            <a class="button small" href="<?= url('network') ?>">Explore People</a>
          </div>
        <?php else: ?>
          <section class="card-grid">
            <?php foreach ($rows as $r):
                $dept = $r['department'] ?? $r['alumni_department'] ?? $r['faculty_department'] ?? 'University member';
                $sub = $r['program'] ?? $r['current_role'] ?? $r['designation'] ?? '';
                $isSelf = (int)$r['id'] === $viewerId;
                ?>
              <article class="panel opportunity" data-conn-card="1" data-user-id="<?= (int)$r['id'] ?>" data-user-name="<?= e($r['name']) ?>">
                <div class="opportunity-head">
                  <div class="post-author">
                    <span class="avatar md"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span>
                    <div>
                      <h2><a href="<?= url('profile', ['id' => $r['id']]) ?>"><?= e($r['name']) ?></a></h2>
                      <p class="org"><?= e(ucfirst($r['role'])) ?><?= $sub ? ' · ' . e($sub) : '' ?></p>
                    </div>
                  </div>
                  <span class="net-status-slot">
                    <?php if ($isSelf): ?>
                      <span class="pill active">You</span>
                    <?php elseif ($r['viewer_connection_status'] === 'accepted'): ?>
                      <span class="pill active">Connected</span>
                    <?php elseif ($r['viewer_connection_status'] === 'pending'): ?>
                      <span class="pill pending">Pending</span>
                    <?php endif; ?>
                  </span>
                </div>
                <p class="muted">
                  <?= e($dept) ?>
                  <?= !empty($r['company']) ? ' · ' . e($r['company']) : '' ?>
                  <?= !empty($r['graduation_year']) ? ' · Class of ' . e((string)$r['graduation_year']) : '' ?>
                </p>
                <div class="op-actions">
                  <a class="button small outline" href="<?= url('profile', ['id' => $r['id']]) ?>">View portfolio</a>
                  <?php if (!$isSelf && $u['status'] === 'active'): ?>
                    <span class="net-conn-actions">
                      <?php if ($r['viewer_connection_status'] === 'accepted'): ?>
                        <form method="post" action="<?= url('messages') ?>">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="start_direct">
                          <input type="hidden" name="target_id" value="<?= (int)$r['id'] ?>">
                          <button class="button small soft">Message</button>
                        </form>
                      <?php elseif (!$r['viewer_connection_id'] || in_array($r['viewer_connection_status'], ['cancelled', 'rejected'], true)): ?>
                        <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-conn-name="<?= e($r['name']) ?>">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="request">
                          <input type="hidden" name="target_id" value="<?= (int)$r['id'] ?>">
                          <button class="button small">Connect</button>
                        </form>
                      <?php elseif ($r['viewer_connection_status'] === 'pending' && (int)$r['viewer_requester_id'] !== $viewerId): ?>
                        <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-conn-name="<?= e($r['name']) ?>">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="accept">
                          <input type="hidden" name="id" value="<?= (int)$r['viewer_connection_id'] ?>">
                          <button class="button small">Accept</button>
                        </form>
                      <?php endif; ?>
                    </span>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </section>
        <?php endif;
        return true;
    }

    // -------------------------------------------------------------------------
    // PORTFOLIO PROFILE (STUDENT / ALUMNI / FACULTY) & DUAL ADMIN PROFILE
    // -------------------------------------------------------------------------
    if ($p === 'profile') {
        $viewerId = (int)$u['id'];
        $targetId = (int)($_GET['id'] ?? $viewerId);
        if ($targetId <= 0) {
            $targetId = $viewerId;
        }
        $roleChk = db()->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
        $roleChk->execute([$targetId]);
        $targetRole = $roleChk->fetchColumn();
        if ($targetRole === 'admin') {
            require_once __DIR__ . '/admin-profile-view.php';
            render_admin_profile_workspace($u, $targetId);
            return true;
        }
        if ($targetRole === 'alumni') {
            require_once __DIR__ . '/alumni-profile-view.php';
            render_alumni_profile($u, $targetId);
            return true;
        }
        if ($targetRole === 'faculty') {
            require_once __DIR__ . '/faculty-profile-view.php';
            render_faculty_profile($u, $targetId);
            return true;
        }
        require_once __DIR__ . '/harvard-cv.php';
        $isOwner = $targetId === $viewerId;

        $data = load_portfolio_data($targetId, $viewerId);
        if (!$data || (!$isOwner && $data['user']['status'] !== 'active')) {
            echo '<section class="restricted"><h1>Portfolio unavailable</h1><p class="muted">This member profile could not be found.</p><a class="button" href="' . url('network') . '">Back to network</a></section>';
            return true;
        }

        $connRow = null;
        if (!$isOwner) {
            $blk = db()->prepare('SELECT 1 FROM blocks WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?)');
            $blk->execute([$viewerId, $targetId, $targetId, $viewerId]);
            if ($blk->fetch()) {
                echo '<section class="restricted"><h1>Portfolio unavailable</h1><p class="muted">You cannot view this profile.</p><a class="button" href="' . url('network') . '">Back to network</a></section>';
                return true;
            }
            $cq = db()->prepare("SELECT id, status, requester_id FROM connections WHERE user_low_id=LEAST(CAST(? AS BIGINT),CAST(? AS BIGINT)) AND user_high_id=GREATEST(CAST(? AS BIGINT),CAST(? AS BIGINT))");
            $cq->execute([$viewerId, $targetId, $viewerId, $targetId]);
            $connRow = $cq->fetch() ?: null;

            if ($data['user']['role'] === 'student') {
                $vis = $data['profile']['visibility'] ?? 'signed_in_users';
                if ($vis === 'limited' || ($vis === 'connections_only' && ($connRow['status'] ?? '') !== 'accepted')) {
                    echo '<section class="restricted"><h1>Limited portfolio</h1><p class="muted">This student shares their full portfolio with accepted connections only.</p><a class="button" href="' . url('network') . '">Back to network</a></section>';
                    return true;
                }
            }
        }

        $owner = $data['user'];
        $prof = $data['profile'];
        $role = (string)$owner['role'];
        $rawTab = (string)($_GET['tab'] ?? 'activity');
        if ($rawTab === 'portfolio' || $rawTab === 'achievements') {
            $rawTab = 'about';
        } elseif ($rawTab === 'settings') {
            $rawTab = 'cv';
        }
        $allowedTabs = $isOwner ? ['activity', 'about', 'projects', 'cv', 'edit'] : ['activity', 'about', 'projects'];
        $activeTab = in_array($rawTab, $allowedTabs, true) ? $rawTab : 'activity';

        // Role-specific sidebar role box text
        if ($role === 'student') {
            $roleHeadline = trim(implode(' | ', array_filter([
                $prof['program'] ?? 'Student',
                $prof['department'] ?? '',
            ]))) ?: 'University Student';
            $availMap = [
                'available' => ['Open to Research & Internships', true],
                'limited' => ['Limited Research Availability', true],
                'unavailable' => ['Active Student Member', false],
            ];
            [$availLabel, $availOn] = $availMap[$prof['research_availability'] ?? 'unavailable'] ?? ['Active Student Member', false];
        } elseif ($role === 'alumni') {
            $roleHeadline = trim(implode(' · ', array_filter([
                $prof['current_role'] ?? 'Alumni Member',
                $prof['company'] ?? '',
            ]))) ?: 'University Alumni';
            $availLabel = !empty($prof['industry']) ? 'Industry: ' . $prof['industry'] : 'Verified University Alumni';
            $availOn = true;
        } elseif ($role === 'faculty') {
            $roleHeadline = trim(implode(' · ', array_filter([
                $prof['designation'] ?? 'Faculty Member',
                $prof['department'] ?? '',
            ]))) ?: 'University Faculty';
            $facMap = [
                'accepting' => ['Accepting Research Students', true],
                'limited' => ['Limited Supervision Openings', true],
                'not_accepting' => ['Faculty Researcher', false],
            ];
            [$availLabel, $availOn] = $facMap[$prof['research_availability'] ?? 'limited'] ?? ['Faculty Researcher', false];
        } elseif ($role === 'club') {
            $roleHeadline = 'Official UIU Campus Club';
            $availLabel = 'Verified Campus Organization';
            $availOn = true;
        } else {
            $roleHeadline = 'UIU Connect Administrator';
            $availLabel = 'Platform Administration';
            $availOn = true;
        }

        $deptText = trim(implode(' · ', array_filter([
            $prof['department'] ?? '',
            !empty($prof['graduation_year']) ? 'Class of ' . $prof['graduation_year'] : (!empty($prof['academic_year']) ? $prof['academic_year'] : ''),
        ]))) ?: ucfirst($role) . ' Member';

        $cvVisLabels = [
            'connections' => 'Verified Connections Only',
            'signed_in_users' => 'Signed-in Alumni & Faculty',
            'private' => 'Private (Only Me)',
        ];
        $cvAccessLabel = $cvVisLabels[$prof['cv_visibility'] ?? 'private'] ?? 'Private (Only Me)';
        $canVisitorDownloadCv = !$isOwner && $role === 'student' && !empty($prof['cv_path'])
            && in_array($u['role'], ['alumni', 'faculty'], true)
            && filter_var($prof['cv_download_allowed'] ?? false, FILTER_VALIDATE_BOOLEAN);

        require_once __DIR__ . '/connection-service.php';
        $workCount = count($data['projects']) + count($data['campus_projects']) + count($data['research_items']);
        $achTotalCount = count($data['achievements'] ?? []);
        $projTotalCount = count($data['projects'] ?? []) + count($data['campus_projects'] ?? []);
        $resTotalCount = count($data['research_items'] ?? []);
        $postsTotalCount = (int)($data['posts_count'] ?? 0);
        $connsTotalCount = (int)($data['connections_count'] ?? 0);
        $sidebarBioText = trim((string)($prof['bio'] ?? $prof['about'] ?? $prof['description'] ?? ''));
        $profileConnState = 'none';
        if ($connRow) {
            if ($connRow['status'] === 'pending') {
                $profileConnState = ((int)$connRow['requester_id'] === $viewerId) ? 'pending_outgoing' : 'pending_incoming';
            } else {
                $profileConnState = (string)$connRow['status'];
            }
        }
        ?>
        <div class="up-strip">
          <a class="up-back" href="<?= url('network') ?>">← Back to UIU Connect</a>
          <span class="up-member-id">Member ID #UN-<?= (int)$owner['id'] ?> · <?= $owner['status'] === 'active' ? 'Verified' : e(status_label($owner['status'])) ?> <?= e(ucfirst($role)) ?></span>
        </div>

        <div class="up-layout">
          <!-- Left Sticky Profile Sidebar -->
          <aside class="up-sidebar">
            <div class="up-portrait-wrap">
              <div class="up-portrait" aria-hidden="true">
                <span><?= e(mb_strtoupper(mb_substr($owner['name'], 0, 1))) ?></span>
              </div>
            </div>

            <div class="up-identity">
              <h1><?= e($owner['name']) ?></h1>
              <?php if ($isOwner): ?>
                <button type="button" data-tab-jump="edit" class="up-avail-edit" title="Edit Profile">Edit profile</button>
              <?php endif; ?>
              <div class="up-role-box">
                <p><?= e($roleHeadline) ?></p>
              </div>
              <div class="up-avail-wrap" id="profile-action-stack" data-profile-live="<?= !$isOwner ? '1' : '0' ?>" data-profile-id="<?= (int)$owner['id'] ?>" data-profile-name="<?= e($owner['name']) ?>" data-conn-id="<?= (int)($connRow['id'] ?? 0) ?>" data-conn-status="<?= e($profileConnState) ?>" data-csrf="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                <div class="up-avail <?= $availOn ? 'is-on' : 'is-off' ?>">
                  <span class="up-avail-dot"></span>
                  <span><?= e($availLabel) ?></span>
                </div>
                <?php if (!$isOwner && $u['role'] !== 'admin' && $u['status'] === 'active'): ?>
                  <div id="profile-conn-slot" class="up-conn-slot">
                    <?php if (!$connRow || in_array($connRow['status'], ['cancelled', 'rejected'], true)): ?>
                      <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="request">
                        <input type="hidden" name="target_id" value="<?= $owner['id'] ?>">
                        <input type="hidden" name="return_to" value="profile">
                        <input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                        <button class="up-conn-pill-btn is-primary">Connect</button>
                      </form>
                    <?php elseif ($connRow['status'] === 'accepted'): ?>
                      <div class="up-conn-menu-wrap" id="up-conn-menu-wrap">
                        <button type="button" class="up-conn-pill-btn up-conn-btn" id="up-conn-menu-btn" aria-haspopup="menu" aria-expanded="false" aria-controls="up-conn-menu">
                          <span>✓ Connected</span>
                          <span aria-hidden="true">▾</span>
                        </button>
                        <div class="up-conn-menu" id="up-conn-menu" role="menu" aria-label="Connection actions" hidden>
                          <form method="post" action="<?= url('network') ?>" class="js-confirm-action"
                                data-confirm-title="Disconnect from <?= e($owner['name']) ?>?"
                                data-confirm-message="You will be removed from each other's connections list. You can send a connection request again later."
                                data-confirm-ok="Disconnect"
                                data-confirm-tone="warn">
                            <?= csrf() ?>
                            <input type="hidden" name="op" value="disconnect">
                            <input type="hidden" name="id" value="<?= $connRow['id'] ?>">
                            <input type="hidden" name="return_to" value="profile">
                            <input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                            <button type="submit" role="menuitem" class="up-conn-menu-item">Disconnect</button>
                          </form>
                          <form method="post" action="<?= url('network') ?>" class="js-confirm-action"
                                data-confirm-title="Block <?= e($owner['name']) ?>?"
                                data-confirm-message="You will disconnect and neither of you will be able to view each other's profile or send messages."
                                data-confirm-ok="Block"
                                data-confirm-tone="danger">
                            <?= csrf() ?>
                            <input type="hidden" name="op" value="block">
                            <input type="hidden" name="target_id" value="<?= $owner['id'] ?>">
                            <input type="hidden" name="return_to" value="profile">
                            <input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                            <button type="submit" role="menuitem" class="up-conn-menu-item is-danger">Block</button>
                          </form>
                          <button type="button" role="menuitem" class="up-conn-menu-item is-warn" id="up-open-report-btn">Report</button>
                        </div>
                      </div>
                    <?php elseif ((int)$connRow['requester_id'] !== $viewerId): ?>
                      <div class="up-conn-split">
                        <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1" data-conn-name="<?= e($owner['name']) ?>">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="accept">
                          <input type="hidden" name="id" value="<?= $connRow['id'] ?>">
                          <input type="hidden" name="return_to" value="profile">
                          <input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                          <button class="up-conn-pill-btn is-primary">Accept</button>
                        </form>
                        <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="reject">
                          <input type="hidden" name="id" value="<?= $connRow['id'] ?>">
                          <input type="hidden" name="return_to" value="profile">
                          <input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                          <button class="up-conn-pill-btn">Decline</button>
                        </form>
                      </div>
                    <?php else: ?>
                      <div class="up-conn-split">
                        <span class="pill pending">Pending</span>
                        <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="cancel">
                          <input type="hidden" name="id" value="<?= $connRow['id'] ?>">
                          <input type="hidden" name="return_to" value="profile">
                          <input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                          <button class="up-conn-pill-btn">Withdraw</button>
                        </form>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <?php if ($sidebarBioText !== ''): ?>
              <p class="up-gh-bio"><?= e($sidebarBioText) ?></p>
            <?php endif; ?>

            <div class="up-gh-meta">
              <div class="up-gh-follow-row" aria-label="Connections and posts">
                <svg class="up-gh-ico" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M2 5.5a3.5 3.5 0 1 1 5.898 2.549 5.508 5.508 0 0 1 3.034 4.084.75.75 0 1 1-1.482.235 4 4 0 0 0-7.9 0 .75.75 0 0 1-1.482-.236A5.507 5.507 0 0 1 3.102 8.05 3.493 3.493 0 0 1 2 5.5ZM11 4a3.001 3.001 0 0 1 2.22 5.018 5.01 5.01 0 0 1 2.56 3.012.749.749 0 0 1-.885.954.752.752 0 0 1-.549-.514 3.507 3.507 0 0 0-2.522-2.372.75.75 0 0 1-.574-.73v-.352a.75.75 0 0 1 .416-.672A1.5 1.5 0 0 0 11 5.5.75.75 0 0 1 11 4Zm-5.5-.5a2 2 0 1 0-.001 3.999A2 2 0 0 0 5.5 3.5Z"/></svg>
                <a href="<?= url('connections', ['id' => $owner['id']]) ?>" class="up-gh-stat-link"><strong id="profile-conn-count"><?= $connsTotalCount ?></strong> <?= $connsTotalCount === 1 ? 'connection' : 'connections' ?></a>
                <span class="up-gh-dot" aria-hidden="true">·</span>
                <button type="button" data-tab-jump="activity" class="up-gh-stat-link"><strong><?= $postsTotalCount ?></strong> <?= $postsTotalCount === 1 ? 'post' : 'posts' ?></button>
              </div>

              <?php if ($achTotalCount > 0 || $projTotalCount > 0 || $resTotalCount > 0): ?>
                <div class="up-gh-work-list" aria-label="Academic and developer highlights">
                  <?php if ($achTotalCount > 0): ?>
                    <button type="button" data-tab-jump="about" class="up-gh-stat-link">
                      <svg class="up-gh-ico up-gh-ico-trophy" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                      <span><strong><?= $achTotalCount ?></strong> <?= $achTotalCount === 1 ? 'achievement' : 'achievements' ?></span>
                    </button>
                  <?php endif; ?>
                  <?php if ($projTotalCount > 0): ?>
                    <button type="button" data-tab-jump="projects" class="up-gh-stat-link">
                      <svg class="up-gh-ico up-gh-ico-proj" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"/></svg>
                      <span><strong><?= $projTotalCount ?></strong> <?= $projTotalCount === 1 ? 'project' : 'projects' ?></span>
                    </button>
                  <?php endif; ?>
                  <?php if ($resTotalCount > 0): ?>
                    <button type="button" data-tab-jump="projects" class="up-gh-stat-link">
                      <svg class="up-gh-ico up-gh-ico-res" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6"/><path d="M10 3v6l-4.5 7.5A2 2 0 0 0 7.2 20h9.6a2 2 0 0 0 1.7-3.5L14 9V3"/><path d="M7.5 15h9"/></svg>
                      <span><strong><?= $resTotalCount ?></strong> research</span>
                    </button>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>

            <div class="up-divider"></div>

            <div class="up-info-list">
              <div class="up-info-row">
                <span class="up-info-icon" aria-hidden="true">✉</span>
                <div class="up-info-body">
                  <span class="up-info-label">EMAIL</span>
                  <span class="up-info-val"><?= e($owner['email']) ?></span>
                </div>
              </div>

              <div class="up-info-row">
                <span class="up-info-icon" aria-hidden="true">🎓</span>
                <div class="up-info-body">
                  <span class="up-info-label"><?= $role === 'alumni' ? 'DEPARTMENT & BATCH' : 'DEPARTMENT' ?></span>
                  <span class="up-info-val"><?= e($deptText) ?></span>
                </div>
              </div>

              <?php if ($role === 'alumni' && (!empty($prof['company']) || !empty($prof['location']))): ?>
                <div class="up-info-row">
                  <span class="up-info-icon" aria-hidden="true">💼</span>
                  <div class="up-info-body">
                    <span class="up-info-label">ORGANIZATION</span>
                    <span class="up-info-val"><?= e(trim(implode(' · ', array_filter([$prof['company'] ?? '', $prof['location'] ?? ''])))) ?></span>
                  </div>
                </div>
              <?php endif; ?>

              <?php if ($role === 'faculty' && (!empty($prof['office_hours']) || !empty($prof['contact_preferences']))): ?>
                <div class="up-info-row">
                  <span class="up-info-icon" aria-hidden="true">🕒</span>
                  <div class="up-info-body">
                    <span class="up-info-label">OFFICE HOURS</span>
                    <span class="up-info-val"><?= e($prof['office_hours'] ?? $prof['contact_preferences'] ?? '') ?></span>
                  </div>
                </div>
              <?php endif; ?>

              <?php if ($role === 'student'): ?>
                <div class="up-info-row">
                  <span class="up-info-icon" aria-hidden="true">🔒</span>
                  <div class="up-info-body">
                    <span class="up-info-label">PRIVATE CV ACCESS</span>
                    <span id="left-cv-access" class="up-info-val"><?= e($cvAccessLabel) ?></span>
                  </div>
                </div>
              <?php endif; ?>
            </div>

            <div class="up-divider"></div>

            <?php
            $socialLinks = array_filter([
                'github' => [
                    'url' => (string)($prof['github_url'] ?? ''),
                    'label' => 'GitHub',
                    'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.57.11.78-.25.78-.55 0-.27-.01-1.17-.02-2.13-3.2.7-3.88-1.36-3.88-1.36-.52-1.33-1.28-1.68-1.28-1.68-1.05-.72.08-.71.08-.71 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.68 0-1.25.45-2.28 1.18-3.08-.12-.29-.51-1.46.11-3.04 0 0 .97-.31 3.16 1.18a10.9 10.9 0 0 1 5.76 0c2.19-1.49 3.16-1.18 3.16-1.18.62 1.58.23 2.75.11 3.04.74.8 1.18 1.83 1.18 3.08 0 4.41-2.69 5.39-5.25 5.67.41.36.78 1.06.78 2.15 0 1.55-.01 2.8-.01 3.18 0 .31.21.67.79.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z"/></svg>',
                ],
                'linkedin' => [
                    'url' => (string)($prof['linkedin_url'] ?? ''),
                    'label' => 'LinkedIn',
                    'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4.98 3.5C4.98 4.88 3.87 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1s2.48 1.12 2.48 2.5zM.5 8.5h4V23h-4V8.5zm7.5 0h3.8v2h.05c.53-1 1.83-2.05 3.77-2.05C19.65 8.45 21 11.1 21 14.55V23h-4v-7.45c0-1.78-.03-4.07-2.48-4.07-2.48 0-2.86 1.94-2.86 3.94V23H8V8.5z"/></svg>',
                ],
                'x' => [
                    'url' => (string)($prof['x_url'] ?? ''),
                    'label' => 'X',
                    'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2H21.5l-7.11 8.13L22.75 22h-6.55l-5.13-6.71L5.2 22H1.94l7.61-8.7L1.5 2h6.71l4.64 6.13L18.244 2zm-1.15 18h1.81L7.23 3.9H5.29L17.094 20z"/></svg>',
                ],
                'facebook' => [
                    'url' => (string)($prof['facebook_url'] ?? ''),
                    'label' => 'Facebook',
                    'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.87.24-1.46 1.5-1.46h1.6V4.95c-.28-.04-1.23-.12-2.34-.12-2.31 0-3.9 1.41-3.9 4v2.17H7.7v3h2.66v8h3.14z"/></svg>',
                ],
                'website' => [
                    'url' => (string)($prof['website_url'] ?? ''),
                    'label' => 'Website',
                    'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
                ],
            ], static fn (array $item): bool => $item['url'] !== '');
            ?>
            <?php if ($socialLinks || $isOwner): ?>
              <div class="up-social-strip" aria-label="Social links">
                <?php if ($socialLinks): ?>
                  <?php foreach ($socialLinks as $sl): ?>
                    <a class="up-social-btn" href="<?= e($sl['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($sl['label']) ?>" aria-label="<?= e($sl['label']) ?>">
                      <?= $sl['svg'] ?>
                    </a>
                  <?php endforeach; ?>
                <?php elseif ($isOwner): ?>
                  <button type="button" data-tab-jump="edit" class="up-social-btn up-social-add" title="Add social links in Edit Profile" aria-label="Add social links in Edit Profile">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                  </button>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <div class="up-action-stack">
              <?php if (!$isOwner): ?>
                <?php if ($u['status'] === 'active' && $u['role'] !== 'admin'): ?>
                  <form method="post" action="<?= url('messages') ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="start_direct">
                    <input type="hidden" name="target_id" value="<?= $owner['id'] ?>">
                    <button class="button full">Message <?= e(explode(' ', trim((string)$owner['name']))[0]) ?></button>
                  </form>

                  <div id="up-report-modal" class="up-report-modal" role="dialog" aria-modal="true" aria-labelledby="up-report-title" hidden>
                    <div class="up-report-card">
                      <div class="up-report-head">
                        <h3 id="up-report-title">Report <?= e($owner['name']) ?></h3>
                        <button type="button" class="up-report-close" id="up-report-close" aria-label="Close report dialog">✕</button>
                      </div>
                      <p class="muted">Select the UIU Connect guideline reason that applies. Reports are reviewed by campus administrators.</p>
                      <form method="post" action="<?= url('network') ?>" class="up-report-form">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="report_user">
                        <input type="hidden" name="target_id" value="<?= $owner['id'] ?>">
                        <input type="hidden" name="return_to" value="profile">
                        <input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                        <div class="up-report-reasons">
                          <?php foreach (UIU_REPORT_REASONS as $idx => $reasonOpt): ?>
                            <label class="up-report-option">
                              <input type="radio" name="reason" value="<?= e($reasonOpt) ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                              <span><?= e($reasonOpt) ?></span>
                            </label>
                          <?php endforeach; ?>
                        </div>
                        <label class="up-report-details">
                          <span>Additional details (optional)</span>
                          <textarea name="details" rows="3" maxlength="1000" placeholder="Add context, message or post details for moderation..."></textarea>
                        </label>
                        <div class="up-report-actions">
                          <button type="button" class="button outline small" id="up-report-cancel">Cancel</button>
                          <button type="submit" class="button small">Submit Report</button>
                        </div>
                      </form>
                    </div>
                  </div>
                <?php endif; ?>
                <?php if ($canVisitorDownloadCv): ?>
                  <a class="button outline full" href="<?= url('cv', ['id' => $owner['id']]) ?>">Download CV (PDF)</a>
                <?php endif; ?>
              <?php else: ?>
                <a class="button full" href="<?= url('cv') ?>">Generate CV</a>
                <button type="button" data-tab-jump="cv" class="button outline full">Manage CV &amp; Visibility</button>
                <button type="button" data-tab-jump="edit" class="button soft full">Edit Portfolio</button>
              <?php endif; ?>
            </div>
          </aside>

          <!-- Right Main Content Container -->
          <main class="up-main">
            <div class="up-topbar">
              <span class="up-topbar-role"><?= e(ucfirst($role)) ?> Portfolio</span>
              <nav aria-label="Profile sections" class="up-tabs">
                <button type="button" data-tab="activity" aria-selected="<?= $activeTab === 'activity' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'activity' ? 'is-active' : '' ?>">Activity</button>
                <button type="button" data-tab="about" aria-selected="<?= $activeTab === 'about' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'about' ? 'is-active' : '' ?>">About</button>
                <button type="button" data-tab="projects" aria-selected="<?= $activeTab === 'projects' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'projects' ? 'is-active' : '' ?>">Projects &amp; Research</button>
                <?php if ($isOwner): ?>
                  <button type="button" data-tab="cv" aria-selected="<?= $activeTab === 'cv' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'cv' ? 'is-active' : '' ?>">CV</button>
                <?php endif; ?>
              </nav>
            </div>

            <!-- TAB 1: Projects & Research -->
            <section id="panel-projects" class="up-panel" <?= $activeTab !== 'projects' ? 'hidden' : '' ?>>
              <header class="up-section-head">
                <div class="up-section-row">
                  <div>
                    <h2>Research &amp; Projects</h2>
                    <div class="up-underline"></div>
                  </div>
                  <div role="group" aria-label="Filter projects and research" class="up-filter-group">
                    <button type="button" data-work-filter="default" aria-pressed="true" class="up-filter-btn is-active">Default</button>
                    <button type="button" data-work-filter="project" aria-pressed="false" class="up-filter-btn">Projects</button>
                    <button type="button" data-work-filter="research" aria-pressed="false" class="up-filter-btn">Research</button>
                  </div>
                </div>
                <p class="up-lead">
                  <?= !empty($prof['bio']) ? content($prof['bio']) : e($roleHeadline . ' · ' . $deptText) ?>
                </p>
              </header>

              <?php if ($workCount === 0): ?>
                <div class="up-empty">
                  <p class="muted" style="margin:0 0 12px;">
                    <?= $isOwner ? 'No portfolio projects or research listings added yet.' : 'No projects or research listings published yet.' ?>
                  </p>
                  <?php if ($isOwner): ?>
                    <button type="button" data-tab-jump="edit" class="button small">＋ Add Project or Experience</button>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <?php foreach ($data['projects'] as $proj):
                  $bullets = cv_lines($proj['description'] ?? '');
                  $leadDesc = count($bullets) > 1 ? $bullets[0] : ($bullets[0] ?? '');
                  $extraBullets = count($bullets) > 1 ? array_slice($bullets, 1) : [];
                  ?>
                <article data-work-type="project" class="up-work-card">
                  <div class="up-work-meta">
                    <span class="up-work-badge">PORTFOLIO PROJECT</span>
                    <span class="muted">· <?= e($prof['department'] ?? ucfirst($role) . ' Showcase') ?> ·</span>
                  </div>
                  <h3><?= e($proj['title'] ?: 'Untitled Project') ?></h3>
                  <?php if ($leadDesc !== ''): ?>
                    <p class="up-work-desc"><?= e($leadDesc) ?></p>
                  <?php endif; ?>
                  <?php if ($extraBullets): ?>
                    <div class="up-callout">
                      <span class="up-callout-title">KEY CONTRIBUTIONS &amp; ARCHITECTURE</span>
                      <ul>
                        <?php foreach ($extraBullets as $b): ?><li><?= e($b) ?></li><?php endforeach; ?>
                      </ul>
                    </div>
                  <?php endif; ?>
                  <div class="up-work-foot">
                    <div class="up-chip-row">
                      <?php foreach (array_slice($data['skills'], 0, 5) as $sk): ?>
                        <span class="up-chip"><?= e($sk) ?></span>
                      <?php endforeach; ?>
                    </div>
                    <div class="inline-form">
                      <?php if (!empty($proj['url'])): ?>
                        <a class="button small outline" href="<?= e($proj['url']) ?>" target="_blank" rel="noopener noreferrer">&lt;/&gt; Repository ↗</a>
                      <?php endif; ?>
                      <?php if ($isOwner): ?>
                        <form method="post" action="<?= url('profile') ?>">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="item_delete">
                          <input type="hidden" name="kind" value="project">
                          <input type="hidden" name="id" value="<?= $proj['id'] ?>">
                          <button class="link-button">Remove</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>

              <?php foreach ($data['campus_projects'] as $cp):
                  $openSeats = max(0, (int)$cp['team_size'] - (int)$cp['members']);
                  $cpSkills = array_slice(array_filter(array_map('trim', explode(',', (string)($cp['skills_needed'] ?? '')))), 0, 5);
                  ?>
                <article data-work-type="project" class="up-work-card">
                  <div class="up-work-meta">
                    <span class="up-work-badge">COLLABORATION PROJECT</span>
                    <span class="muted">· <?= e($cp['category'] ?: ($prof['department'] ?? 'Campus Build')) ?> (<?= e(substr((string)$cp['created_at'], 0, 4)) ?>) ·</span>
                    <span class="up-work-accent"><?= $openSeats ?> Open <?= $openSeats === 1 ? 'Seat' : 'Seats' ?></span>
                  </div>
                  <h3><?= e($cp['title']) ?></h3>
                  <p class="up-work-desc"><?= content($cp['description']) ?></p>
                  <div class="up-work-foot">
                    <div class="up-chip-row">
                      <?php foreach ($cpSkills as $sk): ?><span class="up-chip"><?= e($sk) ?></span><?php endforeach; ?>
                    </div>
                    <a class="button small outline" href="<?= url('projects') ?>">View in Projects</a>
                  </div>
                </article>
              <?php endforeach; ?>

              <?php foreach ($data['research_items'] as $ri):
                  $rSkills = array_slice(array_filter(array_map('trim', explode(',', (string)($ri['required_skills'] ?? '')))), 0, 5);
                  $objBullets = cv_lines($ri['objectives'] ?? '');
                  ?>
                <article data-work-type="research" class="up-work-card">
                  <div class="up-work-meta">
                    <span class="up-work-badge"><?= strtoupper(e($role)) ?> RESEARCH</span>
                    <span class="muted">· <?= e($ri['organization'] ?: ($ri['area'] ?: 'University Lab')) ?> (<?= e(substr((string)$ri['created_at'], 0, 4)) ?>) ·</span>
                    <span class="up-work-accent"><?= e($ri['duration'] ?: status_label($ri['status'])) ?></span>
                  </div>
                  <h3><?= e($ri['title']) ?></h3>
                  <p class="up-work-desc"><?= content($ri['description']) ?></p>
                  <?php if ($objBullets): ?>
                    <div class="up-callout">
                      <span class="up-callout-title">KEY OBJECTIVES</span>
                      <ul>
                        <?php foreach ($objBullets as $b): ?><li><?= e($b) ?></li><?php endforeach; ?>
                      </ul>
                    </div>
                  <?php endif; ?>
                  <div class="up-work-foot">
                    <div class="up-chip-row">
                      <?php foreach ($rSkills as $sk): ?><span class="up-chip"><?= e($sk) ?></span><?php endforeach; ?>
                    </div>
                    <a class="button small outline" href="<?= url('research') ?>">View in Research Hub</a>
                  </div>
                </article>
              <?php endforeach; ?>
            </section>

            <!-- TAB: About (Bio -> Ordered Education Timeline -> Work History Timeline -> Skills) -->
            <section id="panel-about" class="up-panel" <?= $activeTab !== 'about' ? 'hidden' : '' ?>>
              <header class="up-section-head">
                <div class="up-section-row">
                  <div>
                    <h2>About</h2>
                    <div class="up-underline"></div>
                  </div>
                  <div class="inline-form">
                    <?php if ($isOwner): ?>
                      <button type="button" data-tab-jump="cv" class="button small outline">View Digital CV</button>
                      <a class="button small" href="<?= url('cv', ($role === 'student' && !empty($prof['cv_path'])) ? ['id' => $owner['id']] : ['format' => 'pdf']) ?>">Download CV</a>
                    <?php elseif ($canVisitorDownloadCv): ?>
                      <a class="button small" href="<?= url('cv', ['id' => $owner['id']]) ?>">Download CV</a>
                    <?php endif; ?>
                  </div>
                </div>
              </header>

              <!-- 1. User Bio (Editable by Owner) -->
              <div class="up-bio-card">
                <div class="up-bio-head">
                  <span class="up-callout-title">BIO</span>
                  <?php if ($isOwner): ?>
                    <button id="edit-bio-btn" type="button" class="button small outline">✎ Edit Bio</button>
                  <?php endif; ?>
                </div>
                <p id="bio-display" class="up-bio-text">
                  <?= !empty($prof['bio']) ? content($prof['bio']) : ($isOwner ? 'Tell visitors about yourself, your academic focus, and what you are building. Click "Edit Bio" to introduce yourself.' : 'No bio added yet.') ?>
                </p>
                <?php if ($isOwner): ?>
                  <form id="bio-editor" method="post" action="<?= url('profile') ?>" hidden class="stack">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="update_bio">
                    <textarea id="bio-textarea" name="bio" rows="3" maxlength="3000" aria-label="Edit your bio" placeholder="Tell the UIU Connect community about yourself, your studies or work, and your interests..."><?= e((string)($prof['bio'] ?? '')) ?></textarea>
                    <div class="inline-form" style="justify-content:flex-end;">
                      <button id="cancel-bio-btn" type="button" class="button small outline">Cancel</button>
                      <button type="submit" class="button small">Save Bio</button>
                    </div>
                  </form>
                <?php endif; ?>
                <?php if ($role === 'faculty' && (!empty($prof['qualifications']) || !empty($prof['office_hours']) || !empty($prof['contact_preferences']))): ?>
                  <div class="up-callout" style="margin-top:8px;">
                    <span class="up-callout-title">FACULTY CREDENTIALS &amp; SUPERVISION</span>
                    <ul>
                      <?php if (!empty($prof['qualifications'])): ?><li><strong>Qualifications:</strong> <?= e($prof['qualifications']) ?></li><?php endif; ?>
                      <?php if (!empty($prof['office_hours'])): ?><li><strong>Office Hours:</strong> <?= e($prof['office_hours']) ?></li><?php endif; ?>
                      <?php if (!empty($prof['contact_preferences'])): ?><li><strong>Contact:</strong> <?= e($prof['contact_preferences']) ?></li><?php endif; ?>
                    </ul>
                  </div>
                <?php endif; ?>
              </div>

              <!-- 2. Education History (Ordered Timeline with Connector Animation) -->
              <div class="up-timeline-block">
                <div class="up-section-row">
                  <div class="up-block-title">
                    <span class="up-info-icon" aria-hidden="true">📖</span>
                    <h3>Education</h3>
                  </div>
                  <?php if ($isOwner): ?>
                    <details class="up-inline-add">
                      <summary class="button small outline">+ Add Education</summary>
                      <form method="post" action="<?= url('profile') ?>" class="stack up-inline-drawer">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="item_add">
                        <input type="hidden" name="kind" value="education">
                        <input type="hidden" name="return_tab" value="about">
                        <?= field('Institution', 'institution', '', 'text', 'required placeholder="United International University"') ?>
                        <div class="form-grid">
                          <?= field('Program / Degree', 'program', '', 'text', 'required placeholder="B.Sc. in CSE · CGPA 3.88"') ?>
                          <?= field('Year / Range', 'year', '', 'text', 'required placeholder="2023 — 2027 (Expected)"') ?>
                        </div>
                        <label>Details (coursework, specialization, honors)
                          <textarea name="details" maxlength="3000" placeholder="Specializing in database internals, distributed systems, and software engineering."></textarea>
                        </label>
                        <button class="button small">Save Education</button>
                      </form>
                    </details>
                  <?php endif; ?>
                </div>

                <div class="up-timeline">
                  <div aria-hidden="true" class="up-timeline-line"></div>
                  <?php if ($data['education']): ?>
                    <?php foreach ($data['education'] as $ed): ?>
                      <div class="up-timeline-entry">
                        <span aria-hidden="true" class="up-timeline-dot"><span></span></span>
                        <div class="up-timeline-content">
                          <div class="form-end">
                            <h4><?= e($ed['institution']) ?></h4>
                            <?php if ($isOwner): ?>
                              <form method="post" action="<?= url('profile') ?>">
                                <?= csrf() ?>
                                <input type="hidden" name="op" value="item_delete">
                                <input type="hidden" name="kind" value="education">
                                <input type="hidden" name="return_tab" value="about">
                                <input type="hidden" name="id" value="<?= $ed['id'] ?>">
                                <button class="link-button">Remove</button>
                              </form>
                            <?php endif; ?>
                          </div>
                          <span class="up-mono-tag"><?= e($ed['year'] ?: 'Dates not specified') ?></span>
                          <?php if (!empty($ed['program'])): ?>
                            <p class="up-timeline-primary"><?= e($ed['program']) ?></p>
                          <?php endif; ?>
                          <?php if (!empty($ed['details'])): ?>
                            <p class="up-timeline-detail"><?= content($ed['details']) ?></p>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <div class="up-timeline-entry">
                      <span aria-hidden="true" class="up-timeline-dot"><span></span></span>
                      <div class="up-timeline-content">
                        <h4><?= e($prof['department'] ?? 'UIU Connect Member') ?></h4>
                        <span class="up-mono-tag"><?= !empty($prof['graduation_year']) ? 'Class of ' . e((string)$prof['graduation_year']) : e(ucfirst($role)) ?></span>
                        <p class="up-timeline-primary"><?= e($roleHeadline) ?></p>
                        <?php if ($isOwner): ?>
                          <p class="up-timeline-detail">Add your full education history (university, college, school) using "+ Add Education" above.</p>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- 3. Work History (Ordered Timeline with Connector Animation) -->
              <div class="up-timeline-block">
                <div class="up-section-row">
                  <div class="up-block-title">
                    <span class="up-info-icon" aria-hidden="true">💼</span>
                    <h3>Work History</h3>
                  </div>
                  <?php if ($isOwner): ?>
                    <details class="up-inline-add">
                      <summary class="button small outline">+ Add Work</summary>
                      <form method="post" action="<?= url('profile') ?>" class="stack up-inline-drawer">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="item_add">
                        <input type="hidden" name="kind" value="experience">
                        <input type="hidden" name="return_tab" value="about">
                        <div class="form-grid">
                          <?= field('Role / Title', 'title', '', 'text', 'required placeholder="Software Engineering Intern"') ?>
                          <?= field('Organization & Duration', 'organization', '', 'text', 'required placeholder="Campus Cloud Lab · Jun 2025 — Present"') ?>
                        </div>
                        <label>Responsibilities &amp; Impact
                          <textarea name="description" required maxlength="3000" placeholder="Describe what you built, led, or researched."></textarea>
                        </label>
                        <button class="button small">Save Work Entry</button>
                      </form>
                    </details>
                  <?php endif; ?>
                </div>

                <div class="up-timeline">
                  <div aria-hidden="true" class="up-timeline-line"></div>
                  <?php if ($data['experience']): ?>
                    <?php foreach ($data['experience'] as $exp): ?>
                      <div class="up-timeline-entry">
                        <span aria-hidden="true" class="up-timeline-dot"><span></span></span>
                        <div class="up-timeline-content">
                          <div class="form-end">
                            <h4><?= e($exp['title']) ?></h4>
                            <?php if ($isOwner): ?>
                              <form method="post" action="<?= url('profile') ?>">
                                <?= csrf() ?>
                                <input type="hidden" name="op" value="item_delete">
                                <input type="hidden" name="kind" value="experience">
                                <input type="hidden" name="return_tab" value="about">
                                <input type="hidden" name="id" value="<?= $exp['id'] ?>">
                                <button class="link-button">Remove</button>
                              </form>
                            <?php endif; ?>
                          </div>
                          <?php if (!empty($exp['organization'])): ?>
                            <span class="up-work-accent"><?= e($exp['organization']) ?></span>
                          <?php endif; ?>
                          <?php if (!empty($exp['description'])): ?>
                            <p class="up-timeline-detail"><?= content($exp['description']) ?></p>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <div class="up-timeline-entry">
                      <span aria-hidden="true" class="up-timeline-dot"><span></span></span>
                      <div class="up-timeline-content">
                        <h4><?= $role === 'alumni' && !empty($prof['current_role']) ? e($prof['current_role']) : ($role === 'faculty' && !empty($prof['designation']) ? e($prof['designation']) : 'Work & Lab Experience') ?></h4>
                        <span class="up-mono-tag"><?= !empty($prof['company']) ? e($prof['company']) : 'Timeline' ?></span>
                        <p class="up-timeline-detail"><?= $isOwner ? 'No work history entries added yet. Click "+ Add Work" to document internships, teaching, or industry roles.' : 'No work history listed yet.' ?></p>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- 4. Skills (Last Section in About) -->
              <div class="up-timeline-block">
                <div class="up-block-title">
                  <span class="up-info-icon" aria-hidden="true">⚙</span>
                  <h3>Skills</h3>
                </div>

                <div class="up-skills-stack">
                  <div class="up-meta-card">
                    <h3>Technical Skills &amp; Tools</h3>
                    <?php if ($data['skills']): ?>
                      <div class="tag-list" style="margin-bottom:<?= $isOwner ? '10px' : '0' ?>;">
                        <?php foreach ($data['skills'] as $sk): ?>
                          <?php if ($isOwner): ?>
                            <form method="post" action="<?= url('profile') ?>" style="margin:0;">
                              <?= csrf() ?>
                              <input type="hidden" name="op" value="item_delete">
                              <input type="hidden" name="kind" value="skill">
                              <input type="hidden" name="return_tab" value="about">
                              <input type="hidden" name="value" value="<?= e($sk) ?>">
                              <button class="tag"><?= e($sk) ?> ×</button>
                            </form>
                          <?php else: ?>
                            <span class="tag" style="cursor:default;"><?= e($sk) ?></span>
                          <?php endif; ?>
                        <?php endforeach; ?>
                      </div>
                    <?php else: ?>
                      <p class="muted small-text" style="margin-bottom:<?= $isOwner ? '10px' : '0' ?>;">No skills added yet.</p>
                    <?php endif; ?>
                    <?php if ($isOwner): ?>
                      <form method="post" action="<?= url('profile') ?>" class="inline-form">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="item_add">
                        <input type="hidden" name="kind" value="skill">
                        <input type="hidden" name="return_tab" value="about">
                        <input name="value" required maxlength="100" placeholder="PHP, PostgreSQL, JavaScript, Python...">
                        <button class="button small">Add skill</button>
                      </form>
                    <?php endif; ?>
                  </div>

                  <div class="up-meta-card">
                    <h3>Focus Areas &amp; Interests</h3>
                    <?php if ($data['interests']): ?>
                      <div class="tag-list" style="margin-bottom:<?= $isOwner ? '10px' : '0' ?>;">
                        <?php foreach ($data['interests'] as $in): ?>
                          <?php if ($isOwner): ?>
                            <form method="post" action="<?= url('profile') ?>" style="margin:0;">
                              <?= csrf() ?>
                              <input type="hidden" name="op" value="item_delete">
                              <input type="hidden" name="kind" value="interest">
                              <input type="hidden" name="return_tab" value="about">
                              <input type="hidden" name="value" value="<?= e($in) ?>">
                              <button class="tag interest-tag"><?= e($in) ?> ×</button>
                            </form>
                          <?php else: ?>
                            <span class="tag interest-tag" style="cursor:default;"><?= e($in) ?></span>
                          <?php endif; ?>
                        <?php endforeach; ?>
                      </div>
                    <?php else: ?>
                      <p class="muted small-text" style="margin-bottom:<?= $isOwner ? '10px' : '0' ?>;">No focus interests added yet.</p>
                    <?php endif; ?>
                    <?php if ($isOwner): ?>
                      <form method="post" action="<?= url('profile') ?>" class="inline-form">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="item_add">
                        <input type="hidden" name="kind" value="interest">
                        <input type="hidden" name="return_tab" value="about">
                        <input name="value" required maxlength="120" placeholder="Distributed Systems, AI, Web Security...">
                        <button class="button small">Add interest</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <!-- 5. Academic Achievements (inside About) -->
              <div class="up-timeline-block">
                <div class="up-section-row">
                  <div class="up-block-title">
                    <span class="up-info-icon" aria-hidden="true">🏆</span>
                    <h3>Achievements</h3>
                  </div>
                  <?php if ($isOwner): ?>
                    <details class="up-inline-add">
                      <summary class="button small outline">+ Add Achievement</summary>
                      <form method="post" action="<?= url('profile') ?>" class="stack up-inline-drawer">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="item_add">
                        <input type="hidden" name="kind" value="achievement">
                        <input type="hidden" name="return_tab" value="about">
                        <?= field('Achievement title', 'title', '', 'text', 'required placeholder="Dean\'s Honors List / Hackathon Winner"') ?>
                        <label>Details
                          <textarea name="description" required maxlength="3000" placeholder="Describe the honor, award, or recognition."></textarea>
                        </label>
                        <button class="button small">Save Achievement</button>
                      </form>
                    </details>
                  <?php endif; ?>
                </div>

                <?php if (!$data['achievements']): ?>
                  <div class="up-empty">
                    <p class="muted" style="margin:0;">
                      <?= $isOwner ? 'No achievements or honors added yet. Click "+ Add Achievement" above to highlight awards.' : 'No academic honors or awards listed yet.' ?>
                    </p>
                  </div>
                <?php else: ?>
                  <div class="stack">
                    <?php foreach ($data['achievements'] as $ach): ?>
                      <div class="up-meta-card">
                        <div class="form-end">
                          <span class="up-work-badge"><?= e($prof['department'] ?? ucfirst($role)) ?></span>
                          <?php if ($isOwner): ?>
                            <form method="post" action="<?= url('profile') ?>">
                              <?= csrf() ?>
                              <input type="hidden" name="op" value="item_delete">
                              <input type="hidden" name="kind" value="achievement">
                              <input type="hidden" name="return_tab" value="about">
                              <input type="hidden" name="id" value="<?= $ach['id'] ?>">
                              <button class="link-button">Remove</button>
                            </form>
                          <?php endif; ?>
                        </div>
                        <h3 style="margin-top:6px;"><?= e($ach['title']) ?></h3>
                        <?php if (!empty($ach['description'])): ?><p><?= content($ach['description']) ?></p><?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            </section>

            <!-- TAB: Activity (User Posts & Updates) -->
            <section id="panel-activity" class="up-panel" <?= $activeTab !== 'activity' ? 'hidden' : '' ?>>
              <header class="up-section-head">
                <div class="up-section-row">
                  <div>
                    <h2>Activity</h2>
                    <div class="up-underline"></div>
                  </div>
                  <span class="pill accent"><?= count($data['activity_posts']) ?> <?= count($data['activity_posts']) === 1 ? 'post' : 'posts' ?></span>
                </div>
                <p class="up-lead">Recent posts, project updates, milestones, and discussions shared by <?= e($owner['name']) ?>.</p>
              </header>

              <?php if ($isOwner && $u['status'] === 'active'): ?>
                <div class="up-meta-card">
                  <form method="post" enctype="multipart/form-data" action="<?= url('feed') ?>" class="stack">
                    <?= csrf() ?>
                    <input type="hidden" name="return_to" value="profile">
                    <textarea name="content" maxlength="4000" placeholder="Share a new post or update with UIU Connect..."></textarea>
                    <div class="composer-bar" style="border-top:0;padding-top:0;">
                      <div class="composer-inputs">
                        <select name="post_type" aria-label="Post category">
                          <option value="general">General update</option>
                          <option value="project_update">Project update</option>
                          <option value="achievement">Milestone / Achievement</option>
                          <option value="question">Question</option>
                          <option value="opportunity">Opportunity</option>
                        </select>
                        <select name="visibility" aria-label="Post privacy">
                          <option value="signed_in_users">🌐 Public</option>
                          <option value="connections_only">👥 Connections</option>
                          <option value="limited">🔒 Only me</option>
                        </select>
                        <label class="file-chip">
                          <span>Attach image</span>
                          <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                        </label>
                      </div>
                      <button class="button small">Publish update</button>
                    </div>
                  </form>
                </div>
              <?php endif; ?>

              <?php if (!$data['activity_posts']): ?>
                <div class="up-empty">
                  <p class="muted" style="margin:0 0 10px;">
                    <?= $isOwner ? 'You have not shared any posts or updates yet.' : e($owner['name']) . ' has not shared any posts yet.' ?>
                  </p>
                  <a class="button small outline" href="<?= url('feed') ?>">Explore Campus Feed</a>
                </div>
              <?php else: ?>
                <div class="stack">
                  <?php
                  $actTypeLabels = [
                      'general' => 'General update',
                      'project_update' => 'Project update',
                      'achievement' => 'Milestone',
                      'question' => 'Question',
                      'opportunity' => 'Opportunity',
                  ];
                  foreach ($data['activity_posts'] as $ap):
                      $apLabel = $actTypeLabels[$ap['post_type']] ?? status_label((string)$ap['post_type']);
                      $apVis = post_visibility_meta((string)($ap['visibility'] ?? 'signed_in_users'));
                      $apPayload = $ap + ['name' => $owner['name']];
                      ?>
                    <article class="up-work-card">
                      <div class="up-work-meta" style="justify-content:space-between;width:100%;align-items:center;">
                        <div class="inline-form">
                          <span class="up-work-badge"><?= e($apLabel) ?></span>
                          <span class="up-mono-tag"><?= e($ap['created_at']) ?> UTC · <?= $apVis['icon'] ?> <?= e($apVis['label']) ?></span>
                        </div>
                        <?php render_post_more_menu($apPayload, $viewerId, 'profile', (int)$owner['id']); ?>
                      </div>

                      <?php if (trim((string)$ap['content']) !== ''): ?>
                        <div class="post-body" style="margin:4px 0;"><?= content($ap['content']) ?></div>
                      <?php endif; ?>

                      <?php if (!empty($ap['image_path'])): ?>
                        <div class="post-media" style="margin:4px 0;">
                          <img src="<?= e(post_image_src((string)$ap['image_path'], (int)$ap['id'])) ?>" alt="Post by <?= e($owner['name']) ?>" loading="lazy">
                        </div>
                      <?php endif; ?>

                      <div class="up-work-foot">
                        <span class="small-text muted"><?= (int)$ap['like_count'] ?> reactions · <?= (int)$ap['comment_count'] ?> comments</span>
                        <a class="text-link" href="<?= url('feed') ?>">Open in Feed →</a>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </section>

            <!-- TAB 3: CV & Privacy Management (Owner Only) -->
            <?php if ($isOwner): ?>
              <section id="panel-cv" class="up-panel" <?= $activeTab !== 'cv' ? 'hidden' : '' ?>>
                <header class="up-section-head">
                  <h2><?= $role === 'student' ? 'Private CV &amp; Visibility Controls' : 'Harvard CV &amp; Account Security' ?></h2>
                  <div class="up-underline"></div>
                  <p class="up-lead">
                    <?= $role === 'student'
                        ? 'Generate a Harvard-style PDF in one click, upload a custom PDF/DOCX CV, manage download permissions, inspect audit logs, or request an alumni transition.'
                        : 'Generate a Harvard-style PDF from your saved profile or update your account password.' ?>
                  </p>
                </header>

                <div class="up-meta-grid">
                  <?php if ($role === 'student'): ?>
                    <div class="up-meta-card">
                      <div class="form-end" style="margin-bottom:8px;">
                        <h3 style="margin:0;">Active CV File</h3>
                        <span class="up-work-badge">PDF / DOCX</span>
                      </div>
                      <p class="up-mono-tag" style="margin-bottom:12px;">
                        <?= !empty($prof['cv_path']) ? 'Saved CV attached · ' . e(basename((string)$prof['cv_path'])) : 'No CV uploaded or generated yet' ?>
                      </p>

                      <div class="inline-form" style="margin-bottom:14px;">
                        <a class="button small" href="<?= url('cv') ?>">Generate CV</a>
                      </div>

                      <form method="post" action="<?= url('profile') ?>" class="stack" style="margin-bottom:14px;">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="cv_settings">
                        <label>CV Access Permission
                          <select id="cv-permission-select" name="cv_visibility">
                            <option value="connections" data-label="Verified Connections Only" <?= ($prof['cv_visibility'] ?? '') === 'connections' ? 'selected' : '' ?>>Verified Connections Only</option>
                            <option value="signed_in_users" data-label="Signed-in Alumni &amp; Faculty" <?= ($prof['cv_visibility'] ?? '') === 'signed_in_users' ? 'selected' : '' ?>>Signed-in Alumni &amp; Faculty</option>
                            <option value="private" data-label="Private (Only Me)" <?= ($prof['cv_visibility'] ?? '') === 'private' ? 'selected' : '' ?>>Private (Only Me)</option>
                          </select>
                        </label>
                        <label class="check-label">
                          <input type="checkbox" name="cv_download_allowed" value="1" <?= filter_var($prof['cv_download_allowed'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' ?>>
                          Allow eligible alumni &amp; faculty to download
                        </label>
                        <button class="button small outline">Save CV Privacy</button>
                      </form>

                      <form method="post" enctype="multipart/form-data" action="<?= url('profile') ?>" class="stack">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="cv_upload">
                        <label>Replace with custom PDF / DOCX<input type="file" name="cv" accept=".pdf,.docx" required></label>
                        <div class="inline-form">
                          <button class="button small soft">Upload / Replace CV</button>
                        </div>
                      </form>

                      <?php if (!empty($prof['cv_path'])): ?>
                        <form method="post" action="<?= url('profile') ?>" style="margin-top:10px;">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="cv_delete">
                          <button class="link-button" style="color:var(--danger);">Delete saved CV</button>
                        </form>
                      <?php endif; ?>
                    </div>

                    <div class="up-meta-card">
                      <h3>Recent CV Download Log</h3>
                      <?php if (!$data['cv_logs']): ?>
                        <p class="muted small-text">No external CV downloads recorded yet.</p>
                      <?php else: ?>
                        <div class="stack" style="gap:8px;margin-bottom:14px;">
                          <?php foreach ($data['cv_logs'] as $log): ?>
                            <div class="form-end" style="font-size:13.5px;">
                              <span><?= e($log['name']) ?> (<?= e(ucfirst($log['role'])) ?>)</span>
                              <span class="up-mono-tag"><?= e(substr((string)$log['created_at'], 0, 16)) ?> UTC</span>
                            </div>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>

                      <div class="up-divider" style="margin:12px 0;"></div>
                      <h3>Graduation Transition</h3>
                      <form method="post" action="<?= url('profile') ?>" class="stack">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="alumni_upgrade">
                        <?= field('Graduation year', 'graduation_year', '', 'number', 'min="1950" max="2100" required') ?>
                        <label>Proof note<textarea name="proof_note" required maxlength="1000" placeholder="Degree completion proof or registrar reference"></textarea></label>
                        <button class="button small outline">Request Alumni Status Transition</button>
                      </form>
                    </div>
                  <?php else: ?>
                    <div class="up-meta-card">
                      <h3>Generate CV</h3>
                      <p>Generate and download a formatted Harvard-style PDF CV directly from your saved portfolio, experience, projects, and academic credentials.</p>
                      <div class="inline-form" style="margin-top:12px;">
                        <a class="button small" href="<?= url('cv') ?>">Generate CV</a>
                      </div>
                    </div>
                  <?php endif; ?>

                  <div class="up-meta-card">
                    <h3>Account Security</h3>
                    <form method="post" action="<?= url('profile') ?>" class="stack">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="password_change">
                      <?= field('Current password', 'current_password', '', 'password', 'required autocomplete="current-password"') ?>
                      <?= field('New password', 'new_password', '', 'password', 'required autocomplete="new-password"') ?>
                      <?= field('Confirm new password', 'confirm_password', '', 'password', 'required autocomplete="new-password"') ?>
                      <button class="button small outline">Update Password</button>
                    </form>
                  </div>
                </div>
              </section>
            <?php endif; ?>

            <!-- TAB: Edit Portfolio (Owner Only, opened from sidebar Edit button) -->
            <?php if ($isOwner): ?>
              <section id="panel-edit" class="up-panel" <?= $activeTab !== 'edit' ? 'hidden' : '' ?>>
                <header class="up-section-head">
                  <h2>Edit <?= e(ucfirst($role)) ?> Portfolio</h2>
                  <div class="up-underline"></div>
                  <p class="up-lead">Everything you save here automatically powers your portfolio showcase and one-click Harvard CV.</p>
                </header>

                <div class="up-meta-grid">
                  <div class="up-meta-card">
                    <h3>Core <?= e(ucfirst($role)) ?> Details</h3>
                    <form method="post" class="stack" action="<?= url('profile') ?>">
                      <?= csrf() ?>
                      <?php if (in_array($role, ['student', 'alumni', 'faculty'], true)): ?>
                        <?= field('Department', 'department', (string)($prof['department'] ?? ''), 'text', 'placeholder="Computer Science & Engineering"') ?>
                      <?php endif; ?>
                      <?php if ($role === 'student'): ?>
                        <div class="form-grid">
                          <?= field('Degree / Program', 'program', (string)($prof['program'] ?? ''), 'text', 'placeholder="B.Sc. in Computer Science"') ?>
                          <?= field('Graduation year', 'graduation_year', (string)($prof['graduation_year'] ?? ''), 'number', 'min="1950" max="2100"') ?>
                          <?= field('Academic year', 'academic_year', (string)($prof['academic_year'] ?? ''), 'text', 'placeholder="Senior / 4th Year"') ?>
                          <?= field('Semester', 'semester', (string)($prof['semester'] ?? ''), 'text', 'placeholder="Fall 2026"') ?>
                        </div>
                        <div class="form-grid">
                          <label>Profile visibility
                            <select name="visibility">
                              <option value="signed_in_users" <?= ($prof['visibility'] ?? '') === 'signed_in_users' ? 'selected' : '' ?>>Signed-in university members</option>
                              <option value="connections_only" <?= ($prof['visibility'] ?? '') === 'connections_only' ? 'selected' : '' ?>>Connections only</option>
                              <option value="limited" <?= ($prof['visibility'] ?? '') === 'limited' ? 'selected' : '' ?>>Limited</option>
                            </select>
                          </label>
                          <label>Research availability
                            <select name="research_availability">
                              <option value="available" <?= ($prof['research_availability'] ?? '') === 'available' ? 'selected' : '' ?>>Available for research</option>
                              <option value="limited" <?= ($prof['research_availability'] ?? '') === 'limited' ? 'selected' : '' ?>>Limited availability</option>
                              <option value="unavailable" <?= ($prof['research_availability'] ?? '') === 'unavailable' ? 'selected' : '' ?>>Not currently looking</option>
                            </select>
                          </label>
                        </div>
                      <?php elseif ($role === 'alumni'): ?>
                        <div class="form-grid">
                          <?= field('Current role', 'current_role', (string)($prof['current_role'] ?? ''), 'text', 'placeholder="Software Engineer"') ?>
                          <?= field('Company', 'company', (string)($prof['company'] ?? ''), 'text', 'placeholder="Acme Corp"') ?>
                          <?= field('Industry', 'industry', (string)($prof['industry'] ?? ''), 'text', 'placeholder="Software & Cloud"') ?>
                          <?= field('Location', 'location', (string)($prof['location'] ?? ''), 'text', 'placeholder="Boston, MA"') ?>
                          <?= field('Graduation year', 'graduation_year', (string)($prof['graduation_year'] ?? ''), 'number', 'min="1950" max="2100"') ?>
                        </div>
                      <?php elseif ($role === 'alumni'): ?>
                <label>Who can view my email &amp; phone
                  <select name="contact_visibility">
                    <option value="signed_in_users" <?= ($prof['contact_visibility'] ?? '') === 'signed_in_users' ? 'selected' : '' ?>>Signed-in university members</option>
                    <option value="connections_only" <?= ($prof['contact_visibility'] ?? 'connections_only') === 'connections_only' ? 'selected' : '' ?>>Connected people only</option>
                    <option value="only_me" <?= ($prof['contact_visibility'] ?? '') === 'only_me' ? 'selected' : '' ?>>Only me (Private)</option>
                  </select>
                </label>
                <label>Profile posts visibility
                  <select name="posts_visibility">
                    <option value="signed_in_users" <?= ($prof['posts_visibility'] ?? 'signed_in_users') === 'signed_in_users' ? 'selected' : '' ?>>Follow per-post audience</option>
                    <option value="connections_only" <?= ($prof['posts_visibility'] ?? '') === 'connections_only' ? 'selected' : '' ?>>Connections only</option>
                    <option value="only_me" <?= ($prof['posts_visibility'] ?? '') === 'only_me' ? 'selected' : '' ?>>Only me (Private)</option>
                  </select>
                </label>
                <?= field('Phone (contact number)', 'phone', (string)($prof['phone'] ?? ''), 'text', 'maxlength="40" placeholder="+880 1XXX-XXXXXX"') ?>
              <?php elseif ($role === 'faculty'): ?>
                        <div class="form-grid">
                          <?= field('Designation', 'designation', (string)($prof['designation'] ?? ''), 'text', 'placeholder="Associate Professor"') ?>
                          <label>Research supervision
                            <select name="research_availability">
                              <option value="accepting" <?= ($prof['research_availability'] ?? '') === 'accepting' ? 'selected' : '' ?>>Accepting students</option>
                              <option value="limited" <?= ($prof['research_availability'] ?? '') === 'limited' ? 'selected' : '' ?>>Limited openings</option>
                              <option value="not_accepting" <?= ($prof['research_availability'] ?? '') === 'not_accepting' ? 'selected' : '' ?>>Not accepting</option>
                            </select>
                          </label>
                        </div>
                        <?= field('Qualifications', 'qualifications', (string)($prof['qualifications'] ?? ''), 'text', 'placeholder="Ph.D. in Distributed Systems"') ?>
                        <?= field('Office hours', 'office_hours', (string)($prof['office_hours'] ?? ''), 'text', 'placeholder="Tue & Thu 14:00-16:00 UTC"') ?>
                        <?= field('Contact preferences', 'contact_preferences', (string)($prof['contact_preferences'] ?? ''), 'text', 'placeholder="Email or campus messaging"') ?>
                      <?php endif; ?>
                      <?php $curConnVis = (string)($owner['connections_visibility'] ?? 'connected_people'); ?>
                      <label>Who can watch my connections
                        <select name="connections_visibility">
                          <?php foreach (UIU_CONN_VISIBILITY_OPTIONS as $cvKey => $cvLabel): ?>
                            <option value="<?= e($cvKey) ?>" <?= $curConnVis === $cvKey ? 'selected' : '' ?>><?= e($cvLabel) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                      <?php if (in_array($role, ['student', 'alumni', 'faculty'], true)): ?>
                        <div class="form-grid">
                          <?= field('GitHub URL', 'github_url', (string)($prof['github_url'] ?? ''), 'url', 'placeholder="https://github.com/username"') ?>
                          <?= field('LinkedIn URL', 'linkedin_url', (string)($prof['linkedin_url'] ?? ''), 'url', 'placeholder="https://linkedin.com/in/username"') ?>
                          <?= field('Website / Portfolio URL', 'website_url', (string)($prof['website_url'] ?? ''), 'url', 'placeholder="https://yoursite.dev"') ?>
                          <?= field('X (Twitter) URL', 'x_url', (string)($prof['x_url'] ?? ''), 'url', 'placeholder="https://x.com/username"') ?>
                        </div>
                        <?= field('Facebook URL', 'facebook_url', (string)($prof['facebook_url'] ?? ''), 'url', 'placeholder="https://facebook.com/username"') ?>
                        <label>Summary / Bio
                          <textarea name="bio" maxlength="3000" placeholder="Summarize your technical focus, research interests, and engineering experience."><?= e((string)($prof['bio'] ?? '')) ?></textarea>
                        </label>
                      <?php endif; ?>
                      <button class="button">Save Profile Details</button>
                    </form>
                  </div>

                  <div class="stack">
                    <div class="up-meta-card">
                      <h3>Add Portfolio Project</h3>
                      <form method="post" action="<?= url('profile') ?>" class="stack">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="item_add">
                        <input type="hidden" name="kind" value="project">
                        <?= field('Project title', 'title', '', 'text', 'required placeholder="Campus Telemetry API"') ?>
                        <?= field('Repository / Demo URL (optional)', 'url', '', 'url', 'placeholder="https://github.com/..."') ?>
                        <label>Overview &amp; Key Contributions (first line = summary, extra lines = bullets)
                          <textarea name="description" required maxlength="3000"></textarea>
                        </label>
                        <button class="button small">Add Project</button>
                      </form>
                    </div>

                    <div class="up-meta-card">
                      <h3>Add Experience</h3>
                      <form method="post" action="<?= url('profile') ?>" class="stack">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="item_add">
                        <input type="hidden" name="kind" value="experience">
                        <div class="form-grid">
                          <?= field('Role / Title', 'title', '', 'text', 'required') ?>
                          <?= field('Organization', 'organization', '', 'text', 'required') ?>
                        </div>
                        <label>Responsibilities &amp; Impact<textarea name="description" required maxlength="3000"></textarea></label>
                        <button class="button small">Add Experience</button>
                      </form>
                    </div>

                    <div class="up-meta-card">
                      <h3>Add Education</h3>
                      <form method="post" action="<?= url('profile') ?>" class="stack">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="item_add">
                        <input type="hidden" name="kind" value="education">
                        <input type="hidden" name="return_tab" value="about">
                        <?= field('Institution', 'institution', '', 'text', 'required') ?>
                        <div class="form-grid">
                          <?= field('Program / Degree', 'program', '', 'text', 'required') ?>
                          <?= field('Year / Range', 'year', '', 'text', 'required placeholder="2023 — 2027"') ?>
                        </div>
                        <label>Details (optional)<textarea name="details" maxlength="3000" placeholder="Coursework, GPA, focus areas, or honors"></textarea></label>
                        <button class="button small">Add Education</button>
                      </form>
                    </div>

                    <div class="up-meta-card">
                      <h3>Add Achievement</h3>
                      <form method="post" action="<?= url('profile') ?>" class="stack">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="item_add">
                        <input type="hidden" name="kind" value="achievement">
                        <input type="hidden" name="return_tab" value="about">
                        <?= field('Achievement title', 'title', '', 'text', 'required') ?>
                        <label>Details<textarea name="description" required maxlength="3000"></textarea></label>
                        <button class="button small">Add Achievement</button>
                      </form>
                    </div>
                  </div>
                </div>
              </section>
            <?php endif; ?>
          </main>
        </div>
        <?php
        render_post_modals();
        return true;
    }

    // -------------------------------------------------------------------------
    // HARVARD STYLE CV STUDIO (ONE-CLICK CREATE & START APPLICATION)
    // -------------------------------------------------------------------------
    if ($p === 'cv') {
        if ($u['role'] === 'admin') {
            echo '<section class="restricted"><h1>Member CV Studio</h1><p class="muted">Administrator accounts do not generate student or alumni CVs.</p><a class="button" href="' . url('admin') . '">Open Admin Console</a></section>';
            return true;
        }
        require_once __DIR__ . '/harvard-cv.php';
        $data = load_portfolio_data((int)$u['id']);
        $applyJob = (int)($_GET['apply_job'] ?? 0);
        $applyResearch = (int)($_GET['apply_research'] ?? 0);
        $applyProject = (int)($_GET['apply_project'] ?? 0);
        $next = (string)($_GET['next'] ?? 'jobs');
        if (!in_array($next, ['jobs', 'research', 'projects'], true)) {
            $next = 'jobs';
        }
        $targetLabel = 'Jobs & Internships';
        if ($applyJob > 0) {
            $targetLabel = 'Job Application #' . $applyJob;
        } elseif ($applyResearch > 0) {
            $targetLabel = 'Research Application #' . $applyResearch;
        } elseif ($applyProject > 0) {
            $targetLabel = 'Project Join Request #' . $applyProject;
        }

        $hasBio = !empty($data['profile']['bio']);
        $hasEdu = !empty($data['education']) || !empty($data['profile']['department']) || !empty($data['profile']['program']);
        $hasSkills = !empty($data['skills']);
        $hasExp = !empty($data['experience']);
        $hasProj = !empty($data['projects']);
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">HARVARD OCS FORMAT</span>
            <h1>Generate CV</h1>
            <p>Your saved portfolio information is automatically formatted into a clean Harvard-style CV. Download the PDF or jump straight into your application.</p>
          </div>
          <div class="page-head-actions">
            <a class="button outline small" href="<?= url('profile', ['tab' => 'edit']) ?>">Edit profile data</a>
            <button type="button" class="button outline small" onclick="window.print()">Print / Save PDF</button>
          </div>
        </section>

        <div class="cv-studio">
          <aside class="cv-controls">
            <section class="panel">
              <h2>Profile readiness</h2>
              <div class="cv-checklist">
                <div class="cv-check-row"><span>Summary / Bio</span><span class="pill <?= $hasBio ? 'active' : 'pending' ?>"><?= $hasBio ? 'Ready' : 'Optional' ?></span></div>
                <div class="cv-check-row"><span>Education</span><span class="pill <?= $hasEdu ? 'active' : 'pending' ?>"><?= $hasEdu ? 'Ready' : 'Add below' ?></span></div>
                <div class="cv-check-row"><span>Technical Skills</span><span class="pill <?= $hasSkills ? 'active' : 'pending' ?>"><?= $hasSkills ? count($data['skills']) . ' added' : 'Add below' ?></span></div>
                <div class="cv-check-row"><span>Projects</span><span class="pill <?= $hasProj ? 'active' : 'pending' ?>"><?= $hasProj ? count($data['projects']) . ' added' : 'Optional' ?></span></div>
                <div class="cv-check-row"><span>Experience</span><span class="pill <?= $hasExp ? 'active' : 'pending' ?>"><?= $hasExp ? count($data['experience']) . ' added' : 'Optional' ?></span></div>
              </div>

              <?php if ($u['status'] === 'active'): ?>
                <form method="post" action="<?= url('cv') ?>" class="stack">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="generate_harvard_cv">
                  <input type="hidden" name="apply_job" value="<?= $applyJob ?>">
                  <input type="hidden" name="apply_research" value="<?= $applyResearch ?>">
                  <input type="hidden" name="apply_project" value="<?= $applyProject ?>">
                  <input type="hidden" name="next" value="<?= e($next) ?>">

                  <?= field('Target headline (optional override)', 'target_role', '', 'text', 'placeholder="e.g. Software Engineering Intern"') ?>
                  <label>Tailored summary (optional override)
                    <textarea name="summary" maxlength="3000" placeholder="Leave blank to use your saved profile bio automatically."></textarea>
                  </label>

                  <button class="button full" name="intent" value="apply">
                    Create Harvard CV &amp; Start Application →
                  </button>
                  <div class="form-grid">
                    <button class="button small outline" name="intent" value="save">Save to Profile</button>
                    <button class="button small soft" name="intent" value="download">Download PDF</button>
                  </div>
                  <p class="form-note">Target flow: <strong><?= e($targetLabel) ?></strong><?= $u['role'] === 'student' ? ' · Generated PDF is saved to your profile and auto-attached to applications.' : '' ?></p>
                </form>
              <?php else: ?>
                <p class="form-note">Your account is pending verification. Once verified, you can save your Harvard CV PDF and start applications in one click. You can still print this preview now.</p>
              <?php endif; ?>
            </section>

            <section class="panel">
              <h3>Quick-add CV details</h3>
              <form method="post" action="<?= url('profile') ?>" class="inline-form" style="margin-bottom:12px;">
                <?= csrf() ?>
                <input type="hidden" name="op" value="item_add">
                <input type="hidden" name="kind" value="skill">
                <input type="hidden" name="return_to" value="cv">
                <input name="value" required maxlength="100" placeholder="Quick-add skill (e.g. React)">
                <button class="button small">Add</button>
              </form>
              <details>
                <summary class="text-link" style="cursor:pointer;">+ Quick-add Education</summary>
                <form method="post" action="<?= url('profile') ?>" class="stack" style="margin-top:10px;">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="item_add">
                  <input type="hidden" name="kind" value="education">
                  <input type="hidden" name="return_to" value="cv">
                  <?= field('Institution', 'institution', '', 'text', 'required') ?>
                  <?= field('Degree / Program', 'program', '', 'text', 'required') ?>
                  <?= field('Graduation Year', 'year', '', 'text', 'required') ?>
                  <button class="button small">Save education</button>
                </form>
              </details>
            </section>
          </aside>

          <section>
            <?= render_harvard_cv_html($data) ?>
          </section>
        </div>
        <?php
        return true;
    }

    // -------------------------------------------------------------------------
    // SETTINGS & PRIVACY HUB
    // -------------------------------------------------------------------------
    if ($p === 'settings') {
        if ($u['role'] === 'admin') {
            $prefs = notification_prefs((int)$u['id']);
            ?>
            <section class="page-head">
              <div>
                <span class="eyebrow">ADMINISTRATOR ACCOUNT</span>
                <h1>Settings &amp; Security</h1>
                <p>Manage your staff account password, notifications, and live platform configuration.</p>
              </div>
              <div class="page-head-actions">
                <a class="button small outline" href="<?= url('admin', ['tab' => 'controls']) . '#site-settings' ?>">Site Settings</a>
                <a class="button small outline" href="<?= url('profile') ?>">Work Hub</a>
              </div>
            </section>
            <div class="two-col">
              <section class="panel stack">
                <div><h2>Account Security &amp; Password</h2><p class="muted" style="margin:4px 0 0;">Signed in as <strong><?= e($u['email']) ?></strong> · Role: <strong>Administrator</strong></p></div>
                <form method="post" action="<?= url('settings') ?>" class="stack">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="password_change">
                  <input type="hidden" name="return_to" value="settings">
                  <?= field('Current password', 'current_password', '', 'password', 'required') ?>
                  <div class="form-grid">
                    <?= field('New password', 'new_password', '', 'password', 'required') ?>
                    <?= field('Confirm new password', 'confirm_password', '', 'password', 'required') ?>
                  </div>
                  <button class="button outline">Update Password</button>
                </form>
              </section>
              <section class="panel stack">
                <div><h2>Notification Preferences</h2><p class="muted" style="margin:4px 0 0;">Choose which alerts appear in your notification panel.</p></div>
                <form method="post" action="<?= url('settings') ?>" class="stack">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="save_notifications">
                  <label class="notif-toggle-row"><span>Post reactions</span><input type="checkbox" name="pref_post_likes" <?= !empty($prefs['post_likes']) ? 'checked' : '' ?>></label>
                  <label class="notif-toggle-row"><span>Comments &amp; mentions</span><input type="checkbox" name="pref_comments_mentions" <?= !empty($prefs['comments_mentions']) ? 'checked' : '' ?>></label>
                  <label class="notif-toggle-row"><span>Job &amp; research updates</span><input type="checkbox" name="pref_job_research" <?= !empty($prefs['job_research']) ? 'checked' : '' ?>></label>
                  <button class="button">Save Notification Settings</button>
                </form>
              </section>
            </div>
            <?php
            return true;
        }
        require_once __DIR__ . '/harvard-cv.php';
        require_once __DIR__ . '/connection-service.php';
        ensure_alumni_profile_columns(db());
        ensure_faculty_profile_columns(db());
        $uid = (int)$u['id'];
        $data = load_portfolio_data($uid);
        $owner = $data['user'];
        $prof = $data['profile'];
        $role = (string)$owner['role'];
        $prefs = notification_prefs($uid);

        $blkStmt = db()->prepare("SELECT b.blocked_id, b.created_at, u.name, u.role
            FROM blocks b
            JOIN users u ON u.id = b.blocked_id
            WHERE b.blocker_id = ?
            ORDER BY b.created_at DESC");
        $blkStmt->execute([$uid]);
        $blockedUsers = $blkStmt->fetchAll();

        $muteStmt = db()->prepare("SELECT m.target_user_id, m.created_at, u.name, u.role
            FROM user_feed_mutes m
            JOIN users u ON u.id = m.target_user_id
            WHERE m.user_id = ?
            ORDER BY m.created_at DESC");
        $muteStmt->execute([$uid]);
        $mutedFeedUsers = $muteStmt->fetchAll();

        $favStmt = db()->prepare("SELECT f.target_user_id, f.created_at, u.name, u.role
            FROM user_favorites f
            JOIN users u ON u.id = f.target_user_id
            WHERE f.user_id = ?
            ORDER BY f.created_at DESC");
        $favStmt->execute([$uid]);
        $favoriteUsers = $favStmt->fetchAll();

        $savedStmt = db()->prepare("SELECT s.post_id, s.created_at AS saved_at, p.content, p.post_type, p.user_id, u.name AS author_name
            FROM saved_posts s
            JOIN posts p ON p.id = s.post_id
            JOIN users u ON u.id = p.user_id
            WHERE s.user_id = ? AND p.status = 'published'
            ORDER BY s.created_at DESC
            LIMIT 25");
        $savedStmt->execute([$uid]);
        $savedPosts = $savedStmt->fetchAll();

        $archStmt = db()->prepare("SELECT id, content, post_type, created_at
            FROM posts
            WHERE user_id = ? AND status = 'archived'
            ORDER BY created_at DESC
            LIMIT 25");
        $archStmt->execute([$uid]);
        $archivedPosts = $archStmt->fetchAll();
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">ACCOUNT &amp; PRIVACY</span>
            <h1>Settings and privacy</h1>
            <p>Manage your UIU Connect privacy rules, connection visibility, CV permissions, blocked accounts, notifications, and security.</p>
          </div>
          <div class="page-head-actions">
            <a class="button small outline" href="<?= url('profile', ['tab' => 'edit']) ?>">Edit Profile Info</a>
            <a class="button small outline" href="<?= url('profile') ?>">View Profile</a>
          </div>
        </section>

        <div class="two-col">
          <section class="panel stack">
            <div>
              <h2>Privacy &amp; Visibility</h2>
              <p class="muted" style="margin:4px 0 0;">Control who can discover your profile, view your connections, and access your CV.</p>
            </div>
            <form method="post" action="<?= url('settings') ?>" class="stack">
              <?= csrf() ?>
              <input type="hidden" name="op" value="save_privacy">
              <?php $curConnVis = (string)($owner['connections_visibility'] ?? 'connected_people'); ?>
              <label>Who can watch my connections
                <select name="connections_visibility">
                  <?php foreach (UIU_CONN_VISIBILITY_OPTIONS as $cvKey => $cvLabel): ?>
                    <option value="<?= e($cvKey) ?>" <?= $curConnVis === $cvKey ? 'selected' : '' ?>><?= e($cvLabel) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>

              <?php if ($role === 'student'): ?>
                <label>Profile visibility
                  <select name="visibility">
                    <option value="signed_in_users" <?= ($prof['visibility'] ?? '') === 'signed_in_users' ? 'selected' : '' ?>>Signed-in university members</option>
                    <option value="connections_only" <?= ($prof['visibility'] ?? '') === 'connections_only' ? 'selected' : '' ?>>Connections only</option>
                    <option value="limited" <?= ($prof['visibility'] ?? '') === 'limited' ? 'selected' : '' ?>>Limited</option>
                  </select>
                </label>
                <label>Research availability
                  <select name="research_availability">
                    <option value="available" <?= ($prof['research_availability'] ?? '') === 'available' ? 'selected' : '' ?>>Open to Research &amp; Internships</option>
                    <option value="limited" <?= ($prof['research_availability'] ?? '') === 'limited' ? 'selected' : '' ?>>Limited Research Availability</option>
                    <option value="unavailable" <?= ($prof['research_availability'] ?? '') === 'unavailable' ? 'selected' : '' ?>>Active Student Member (not looking)</option>
                  </select>
                </label>
                <label>Private CV access
                  <select name="cv_visibility">
                    <option value="connections" <?= ($prof['cv_visibility'] ?? '') === 'connections' ? 'selected' : '' ?>>Verified Connections Only</option>
                    <option value="signed_in_users" <?= ($prof['cv_visibility'] ?? '') === 'signed_in_users' ? 'selected' : '' ?>>Signed-in Alumni &amp; Faculty</option>
                    <option value="private" <?= ($prof['cv_visibility'] ?? 'private') === 'private' ? 'selected' : '' ?>>Private (Only Me)</option>
                  </select>
                </label>
                <label class="notif-toggle-row">
                  <span>Allow verified alumni &amp; faculty to download my CV PDF</span>
                  <input type="checkbox" name="cv_download_allowed" <?= !empty($prof['cv_download_allowed']) ? 'checked' : '' ?>>
                </label>
              <?php elseif ($role === 'alumni'): ?>
                <label>Who can view my email &amp; phone
                  <select name="contact_visibility">
                    <option value="signed_in_users" <?= ($prof['contact_visibility'] ?? '') === 'signed_in_users' ? 'selected' : '' ?>>Signed-in university members</option>
                    <option value="connections_only" <?= ($prof['contact_visibility'] ?? 'connections_only') === 'connections_only' ? 'selected' : '' ?>>Connected people only</option>
                    <option value="only_me" <?= ($prof['contact_visibility'] ?? '') === 'only_me' ? 'selected' : '' ?>>Only me (Private)</option>
                  </select>
                </label>
                <label>Profile posts visibility
                  <select name="posts_visibility">
                    <option value="signed_in_users" <?= ($prof['posts_visibility'] ?? 'signed_in_users') === 'signed_in_users' ? 'selected' : '' ?>>Follow per-post audience</option>
                    <option value="connections_only" <?= ($prof['posts_visibility'] ?? '') === 'connections_only' ? 'selected' : '' ?>>Connections only</option>
                    <option value="only_me" <?= ($prof['posts_visibility'] ?? '') === 'only_me' ? 'selected' : '' ?>>Only me (Private)</option>
                  </select>
                </label>
                <?= field('Phone (contact number)', 'phone', (string)($prof['phone'] ?? ''), 'text', 'maxlength="40" placeholder="+880 1XXX-XXXXXX"') ?>
              <?php elseif ($role === 'faculty'): ?>
                <label>Research supervision status
                  <select name="research_availability">
                    <option value="accepting" <?= ($prof['research_availability'] ?? '') === 'accepting' ? 'selected' : '' ?>>Accepting Research Students</option>
                    <option value="limited" <?= ($prof['research_availability'] ?? 'limited') === 'limited' ? 'selected' : '' ?>>Limited Supervision Openings</option>
                    <option value="not_accepting" <?= ($prof['research_availability'] ?? '') === 'not_accepting' ? 'selected' : '' ?>>Not Currently Accepting</option>
                  </select>
                </label>
                <label>Who can view my email &amp; phone
                  <select name="contact_visibility">
                    <option value="signed_in_users" <?= ($prof['contact_visibility'] ?? '') === 'signed_in_users' ? 'selected' : '' ?>>Signed-in university members</option>
                    <option value="connections_only" <?= ($prof['contact_visibility'] ?? 'connections_only') === 'connections_only' ? 'selected' : '' ?>>Connected people only</option>
                    <option value="only_me" <?= ($prof['contact_visibility'] ?? '') === 'only_me' ? 'selected' : '' ?>>Only me (Private)</option>
                  </select>
                </label>
                <label>Profile posts visibility
                  <select name="posts_visibility">
                    <option value="signed_in_users" <?= ($prof['posts_visibility'] ?? 'signed_in_users') === 'signed_in_users' ? 'selected' : '' ?>>Follow per-post audience</option>
                    <option value="connections_only" <?= ($prof['posts_visibility'] ?? '') === 'connections_only' ? 'selected' : '' ?>>Connections only</option>
                    <option value="only_me" <?= ($prof['posts_visibility'] ?? '') === 'only_me' ? 'selected' : '' ?>>Only me (Private)</option>
                  </select>
                </label>
                <?= field('Phone (contact number)', 'phone', (string)($prof['phone'] ?? ''), 'text', 'maxlength="40" placeholder="+880 1XXX-XXXXXX"') ?>
              <?php endif; ?>

              <button class="button">Save Privacy Settings</button>
            </form>
          </section>

          <div class="stack">
            <section class="panel stack">
              <div>
                <h2>Notification Preferences</h2>
                <p class="muted" style="margin:4px 0 0;">Choose which real-time alerts appear in your notification panel.</p>
              </div>
              <form method="post" action="<?= url('settings') ?>" class="stack">
                <?= csrf() ?>
                <input type="hidden" name="op" value="save_notifications">
                <label class="notif-toggle-row">
                  <span>Connection requests &amp; accepts</span>
                  <input type="checkbox" name="pref_connection_requests" <?= !empty($prefs['connection_requests']) ? 'checked' : '' ?>>
                </label>
                <label class="notif-toggle-row">
                  <span>Post likes &amp; reactions</span>
                  <input type="checkbox" name="pref_post_likes" <?= !empty($prefs['post_likes']) ? 'checked' : '' ?>>
                </label>
                <label class="notif-toggle-row">
                  <span>Comments, replies &amp; mentions</span>
                  <input type="checkbox" name="pref_comments_mentions" <?= !empty($prefs['comments_mentions']) ? 'checked' : '' ?>>
                </label>
                <label class="notif-toggle-row">
                  <span>Job &amp; research opportunities</span>
                  <input type="checkbox" name="pref_job_research" <?= !empty($prefs['job_research']) ? 'checked' : '' ?>>
                </label>
                <label class="notif-toggle-row">
                  <span>Alumni &amp; faculty interactions</span>
                  <input type="checkbox" name="pref_alumni_faculty" <?= !empty($prefs['alumni_faculty']) ? 'checked' : '' ?>>
                </label>
                <button class="button">Save Notification Settings</button>
              </form>
            </section>

            <section class="panel stack">
              <div>
                <h2>Account Security &amp; Password</h2>
                <p class="muted" style="margin:4px 0 0;">Signed in as <strong><?= e($owner['email']) ?></strong> · Status: <strong><?= e(status_label($owner['status'])) ?></strong></p>
              </div>
              <form method="post" action="<?= url('settings') ?>" class="stack">
                <?= csrf() ?>
                <input type="hidden" name="op" value="password_change">
                <input type="hidden" name="return_to" value="settings">
                <?= field('Current password', 'current_password', '', 'password', 'required') ?>
                <div class="form-grid">
                  <?= field('New password', 'new_password', '', 'password', 'required') ?>
                  <?= field('Confirm new password', 'confirm_password', '', 'password', 'required') ?>
                </div>
                <button class="button outline">Update Password</button>
              </form>
            </section>
          </div>
        </div>

        <section class="panel stack" style="margin-top:18px;">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
              <h2>Blocked Accounts (<?= count($blockedUsers) ?>)</h2>
              <p class="muted" style="margin:4px 0 0;">Blocked users cannot view your profile, send connection requests, or message you.</p>
            </div>
            <?php if ($u['status'] !== 'active'): ?>
              <a class="button small" href="<?= url('verify') ?>">Complete Verification</a>
            <?php endif; ?>
          </div>
          <?php if (!$blockedUsers): ?>
            <p class="muted" style="margin:0;">You have not blocked any members.</p>
          <?php else: ?>
            <div class="stack">
              <?php foreach ($blockedUsers as $bu): ?>
                <div class="list-row">
                  <div>
                    <strong><?= e($bu['name']) ?></strong>
                    <small><?= e(ucfirst($bu['role'])) ?> · Blocked <?= e(substr((string)$bu['created_at'], 0, 10)) ?></small>
                  </div>
                  <form method="post" action="<?= url('network') ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="unblock">
                    <input type="hidden" name="target_id" value="<?= (int)$bu['blocked_id'] ?>">
                    <input type="hidden" name="return_to" value="settings">
                    <button class="button small outline">Unblock</button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <div class="two-col" style="margin-top:18px;">
          <section class="panel stack">
            <div>
              <h2>Feed Preferences &amp; Muted Users (<?= count($mutedFeedUsers) ?>)</h2>
              <p class="muted" style="margin:4px 0 0;">Members you chose "Stop seeing post from this user" remain hidden from your feed until you turn them back on here.</p>
            </div>
            <?php if (!$mutedFeedUsers): ?>
              <p class="muted" style="margin:0;">You have not hidden posts from any members.</p>
            <?php else: ?>
              <div class="stack">
                <?php foreach ($mutedFeedUsers as $mu): ?>
                  <div class="list-row">
                    <div>
                      <strong><a href="<?= url('profile', ['id' => $mu['target_user_id']]) ?>"><?= e($mu['name']) ?></a></strong>
                      <small><?= e(ucfirst($mu['role'])) ?> · Hidden <?= e(substr((string)$mu['created_at'], 0, 10)) ?></small>
                    </div>
                    <form method="post" action="<?= url('settings') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="unmute_user">
                      <input type="hidden" name="target_id" value="<?= (int)$mu['target_user_id'] ?>">
                      <button class="button small outline">Show posts again</button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div style="border-top:1px solid var(--line);padding-top:14px;">
              <h3>Favorite Members (<?= count($favoriteUsers) ?>)</h3>
              <p class="muted" style="margin:4px 0 10px;">Posts from favorite members are prioritized near the top of your feed.</p>
              <?php if (!$favoriteUsers): ?>
                <p class="muted" style="margin:0;">No favorite members yet.</p>
              <?php else: ?>
                <div class="stack">
                  <?php foreach ($favoriteUsers as $fu): ?>
                    <div class="list-row">
                      <div>
                        <strong><a href="<?= url('profile', ['id' => $fu['target_user_id']]) ?>"><?= e($fu['name']) ?></a></strong>
                        <small><?= e(ucfirst($fu['role'])) ?> · Added <?= e(substr((string)$fu['created_at'], 0, 10)) ?></small>
                      </div>
                      <form method="post" action="<?= url('settings') ?>">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="remove_favorite">
                        <input type="hidden" name="target_id" value="<?= (int)$fu['target_user_id'] ?>">
                        <button class="button small outline">Remove</button>
                      </form>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </section>

          <section class="panel stack">
            <div>
              <h2>Saved Posts (<?= count($savedPosts) ?>)</h2>
              <p class="muted" style="margin:4px 0 0;">Posts you bookmarked from your feed or member profiles.</p>
            </div>
            <?php if (!$savedPosts): ?>
              <p class="muted" style="margin:0;">No saved posts yet.</p>
            <?php else: ?>
              <div class="stack">
                <?php foreach ($savedPosts as $spItem):
                    $snip = trim((string)$spItem['content']);
                    if (mb_strlen($snip) > 95) {
                        $snip = mb_substr($snip, 0, 92) . '...';
                    }
                    ?>
                  <div class="list-row">
                    <div>
                      <strong><a href="<?= url('profile', ['id' => $spItem['user_id'], 'tab' => 'activity']) ?>"><?= e($spItem['author_name']) ?></a></strong>
                      <small><?= e($snip !== '' ? $snip : 'Image update') ?> · Saved <?= e(substr((string)$spItem['saved_at'], 0, 10)) ?></small>
                    </div>
                    <form method="post" action="<?= url('settings') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="unsave_post">
                      <input type="hidden" name="id" value="<?= (int)$spItem['post_id'] ?>">
                      <button class="button small outline">Unsave</button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div style="border-top:1px solid var(--line);padding-top:14px;">
              <h3>Archived Posts (<?= count($archivedPosts) ?>)</h3>
              <p class="muted" style="margin:4px 0 10px;">Posts you moved to archive are hidden from others and can be restored here.</p>
              <?php if (!$archivedPosts): ?>
                <p class="muted" style="margin:0;">No archived posts.</p>
              <?php else: ?>
                <div class="stack">
                  <?php foreach ($archivedPosts as $arItem):
                      $snip = trim((string)$arItem['content']);
                      if (mb_strlen($snip) > 95) {
                          $snip = mb_substr($snip, 0, 92) . '...';
                      }
                      ?>
                    <div class="list-row">
                      <div>
                        <strong><?= e(status_label((string)$arItem['post_type'])) ?></strong>
                        <small><?= e($snip !== '' ? $snip : 'Archived image post') ?> · <?= e(substr((string)$arItem['created_at'], 0, 10)) ?></small>
                      </div>
                      <form method="post" action="<?= url('settings') ?>">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="unarchive_post">
                        <input type="hidden" name="id" value="<?= (int)$arItem['id'] ?>">
                        <button class="button small outline">Restore</button>
                      </form>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </section>
        </div>
        <?php
        return true;
    }

    // -------------------------------------------------------------------------
    // HELP AND SUPPORT PAGE
    // -------------------------------------------------------------------------
    if ($p === 'help') {
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">SUPPORT CENTER</span>
            <h1>Help and Support</h1>
            <p>Guides, troubleshooting tips, and direct support tools for UIU Connect students, alumni, faculty, and clubs.</p>
          </div>
          <div class="page-head-actions">
            <button type="button" class="button small" data-open-problem-modal="1">Report a problem</button>
            <a class="button small outline" href="<?= url('settings') ?>">Settings &amp; Privacy</a>
          </div>
        </section>

        <div class="card-grid">
          <article class="panel stack">
            <span class="eyebrow">CONNECTIONS &amp; PRIVACY</span>
            <h2>Managing your network &amp; privacy</h2>
            <p class="muted">You can control who views your connection list in <strong>Settings and privacy</strong> using three levels: <em>Connections of connection</em>, <em>Connected people</em>, or <em>Only me</em>. You always retain access to your own connections.</p>
            <a class="text-link" href="<?= url('connections') ?>">Open my connections →</a>
          </article>

          <article class="panel stack">
            <span class="eyebrow">DEVELOPER PORTFOLIO &amp; CV</span>
            <h2>Building your Harvard CV</h2>
            <p class="muted">Add education, experience, projects, research, skills, and achievements in your portfolio. Generate a clean Harvard-style PDF in one click from <strong>Generate CV</strong>.</p>
            <a class="text-link" href="<?= url('cv') ?>">Open Generate CV →</a>
          </article>

          <article class="panel stack">
            <span class="eyebrow">MESSAGING &amp; ALERTS</span>
            <h2>Real-time chat &amp; notifications</h2>
            <p class="muted">Accepted connections automatically appear in Messages search even before your first chat. Click any alert in the notification bell to jump straight to that post, request, or profile.</p>
            <a class="text-link" href="<?= url('messages') ?>">Open Messages →</a>
          </article>

          <article class="panel stack">
            <span class="eyebrow">VERIFICATION &amp; SAFETY</span>
            <h2>Account safety &amp; reporting</h2>
            <p class="muted">You can disconnect, block, or report a connected member from the <strong>✓ Connected ▾</strong> pill on their profile, or unblock members anytime inside Settings.</p>
            <a class="text-link" href="<?= url('verify') ?>">Check verification status →</a>
          </article>
        </div>
        <?php
        return true;
    }

    return false;
}
