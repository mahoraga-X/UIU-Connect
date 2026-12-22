<?php
declare(strict_types=1);

/** Helper to preserve query parameters when sorting/paginating admin tables. */
function admin_tab_url(string $tab, array $overrides = []): string {
    $params = $_GET;
    unset($params['page']);
    $params['tab'] = $tab;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return url('admin', $params);
}

function render_admin_pagination(string $tab, string $pageParam, int $curPage, int $totalRows, int $perPage): void {
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    if ($totalPages <= 1) {
        return;
    }
    ?>
    <div class="adm-pager">
      <small class="muted">Page <?= $curPage ?> of <?= $totalPages ?> (<?= $totalRows ?> total)</small>
      <div class="inline-form">
        <?php if ($curPage > 1): ?>
          <a class="button small outline" href="<?= admin_tab_url($tab, [$pageParam => $curPage - 1]) ?>">← Prev</a>
        <?php endif; ?>
        <?php if ($curPage < $totalPages): ?>
          <a class="button small outline" href="<?= admin_tab_url($tab, [$pageParam => $curPage + 1]) ?>">Next →</a>
        <?php endif; ?>
      </div>
    </div>
    <?php
}

function render_admin_workspace(array $u): void {
    $pdo = db();
    $uid = (int)$u['id'];
    $tab = (string)($_GET['tab'] ?? 'overview');
    if (!in_array($tab, ['overview', 'users', 'content', 'controls', 'audit'], true)) {
        $tab = 'overview';
    }

    // Core counts & role distribution
    $stats = $pdo->query("SELECT
        (SELECT COUNT(*) FROM users) AS total_users,
        (SELECT COUNT(*) FROM users WHERE status='active') AS active_users,
        (SELECT COUNT(*) FROM users WHERE status='pending_verification') AS pending_users,
        (SELECT COUNT(*) FROM users WHERE status='suspended') AS suspended_users,
        (SELECT COUNT(*) FROM posts WHERE status='published') AS posts_live,
        (SELECT COUNT(*) FROM posts) AS posts_all,
        (SELECT COUNT(*) FROM jobs WHERE status='open') AS jobs_open,
        (SELECT COUNT(*) FROM research_opportunities WHERE status='open') AS res_open,
        (SELECT COUNT(*) FROM projects WHERE status='open') AS proj_open,
        (SELECT COUNT(*) FROM club_profiles WHERE status='active') AS clubs_active,
        (SELECT COUNT(*) FROM club_profiles WHERE status='pending') AS clubs_pending,
        (SELECT COUNT(*) FROM events WHERE status IN ('upcoming','ongoing')) AS events_up,
        (SELECT COUNT(*) FROM university_notices WHERE published_at IS NOT NULL) AS notices_pub,
        (SELECT COUNT(*) FROM post_reports WHERE status IN ('open','under_review')) AS post_reports_open,
        (SELECT COUNT(*) FROM user_reports WHERE status='open') AS user_reports_open,
        (SELECT COUNT(*) FROM problem_reports WHERE status='open') AS prob_reports_open,
        (SELECT COUNT(*) FROM user_verifications WHERE kind='alumni_upgrade' AND status='pending') AS upgrades_pending
    ")->fetch() ?: [];

    $roleCounts = $pdo->query("SELECT role, COUNT(*) AS cnt FROM users GROUP BY role ORDER BY cnt DESC")->fetchAll();
    $totalUsersAll = max(1, (int)($stats['total_users'] ?? 0));
    $pendingTotal = (int)($stats['pending_users'] ?? 0) + (int)($stats['clubs_pending'] ?? 0)
        + (int)($stats['upgrades_pending'] ?? 0) + (int)($stats['post_reports_open'] ?? 0)
        + (int)($stats['user_reports_open'] ?? 0) + (int)($stats['prob_reports_open'] ?? 0);
    ?>
    <section class="page-head">
      <div>
        <span class="eyebrow">PLATFORM GOVERNANCE · LIVE DATABASE</span>
        <h1>Admin Workspace</h1>
        <p>Monitor community activity, verify members, moderate every content type, and control live site settings.</p>
      </div>
      <div class="page-head-actions">
        <a class="button small outline" href="<?= url('admin', ['tab' => 'controls']) ?>">Site Controls</a>
        <a class="button small" href="<?= url('admin', ['tab' => 'users', 'ustatus' => 'pending_verification']) ?>">Pending Queue (<?= $pendingTotal ?>)</a>
      </div>
    </section>

    <nav class="adm-tabs" aria-label="Admin workspace sections">
      <a class="adm-tab <?= $tab === 'overview' ? 'is-active' : '' ?>" href="<?= url('admin', ['tab' => 'overview']) ?>">Dashboard</a>
      <a class="adm-tab <?= $tab === 'users' ? 'is-active' : '' ?>" href="<?= url('admin', ['tab' => 'users']) ?>">Users (<?= (int)$stats['total_users'] ?>)</a>
      <a class="adm-tab <?= $tab === 'content' ? 'is-active' : '' ?>" href="<?= url('admin', ['tab' => 'content']) ?>">Content Hub</a>
      <a class="adm-tab <?= $tab === 'controls' ? 'is-active' : '' ?>" href="<?= url('admin', ['tab' => 'controls']) ?>">Controls &amp; Notices</a>
      <a class="adm-tab <?= $tab === 'audit' ? 'is-active' : '' ?>" href="<?= url('admin', ['tab' => 'audit']) ?>">Reports &amp; Audit<?php $rc = (int)$stats['post_reports_open'] + (int)$stats['user_reports_open'] + (int)$stats['prob_reports_open']; if ($rc > 0): ?> <span class="wa-pill-badge"><?= $rc ?></span><?php endif; ?></a>
    </nav>

    <?php if ($tab === 'overview'):
        // Daily signup + post activity trends over recent 7 days with activity
        $trends = $pdo->query("
            WITH days AS (
                SELECT generate_series(
                    (CURRENT_TIMESTAMP AT TIME ZONE 'UTC')::date - INTERVAL '13 days',
                    (CURRENT_TIMESTAMP AT TIME ZONE 'UTC')::date,
                    INTERVAL '1 day'
                )::date AS d
            )
            SELECT to_char(d.d, 'MM-DD') AS day_lbl,
                (SELECT COUNT(*) FROM users u WHERE (u.created_at AT TIME ZONE 'UTC')::date = d.d) AS signups,
                (SELECT COUNT(*) FROM posts p WHERE (p.created_at AT TIME ZONE 'UTC')::date = d.d) AS posts,
                (SELECT COUNT(*) FROM jobs j WHERE (j.created_at AT TIME ZONE 'UTC')::date = d.d) AS jobs
            FROM days d
            ORDER BY d.d ASC
        ")->fetchAll();
        $maxTrend = 1;
        foreach ($trends as $tr) {
            $maxTrend = max($maxTrend, (int)$tr['signups'] + (int)$tr['posts'] + (int)$tr['jobs']);
        }
        $pendingVerifs = $pdo->query("SELECT u.id, u.name, u.email, u.role, v.university_id, v.proof_note FROM users u LEFT JOIN user_verifications v ON v.user_id=u.id AND v.kind='initial' AND v.status='pending' WHERE u.status='pending_verification' ORDER BY u.created_at DESC LIMIT 8")->fetchAll();
        $pendingClubs = $pdo->query("SELECT id, name, category FROM club_profiles WHERE status='pending' ORDER BY created_at DESC LIMIT 8")->fetchAll();
        $upgrades = $pdo->query("SELECT v.id, v.user_id, v.graduation_year, v.proof_note, u.name, u.email FROM user_verifications v JOIN users u ON u.id=v.user_id WHERE v.kind='alumni_upgrade' AND v.status='pending' ORDER BY v.created_at DESC LIMIT 8")->fetchAll();
        $recentLogs = $pdo->query("SELECT a.id, a.action, a.entity_type, a.entity_id, a.created_at, u.name AS actor FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_user_id ORDER BY a.id DESC LIMIT 8")->fetchAll();
        ?>
      <div class="kpi-grid">
        <div class="kpi-card"><b><?= (int)$stats['active_users'] ?></b><small>Active accounts</small></div>
        <div class="kpi-card"><b><?= (int)$stats['pending_users'] ?></b><small>Pending verification</small></div>
        <div class="kpi-card"><b><?= (int)$stats['posts_live'] ?></b><small>Published posts</small></div>
        <div class="kpi-card"><b><?= (int)$stats['jobs_open'] ?></b><small>Open jobs</small></div>
        <div class="kpi-card"><b><?= (int)$stats['res_open'] + (int)$stats['proj_open'] ?></b><small>Open collabs</small></div>
        <div class="kpi-card"><b><?= (int)$stats['clubs_active'] ?></b><small>Active clubs</small></div>
        <div class="kpi-card"><b><?= (int)$stats['events_up'] ?></b><small>Upcoming events</small></div>
        <div class="kpi-card"><b><?= (int)$stats['notices_pub'] ?></b><small>Published notices</small></div>
      </div>

      <div class="two-col">
        <section class="panel">
          <div class="form-end" style="margin-bottom:14px;">
            <h2 style="margin:0;">User-role distribution</h2>
            <small class="muted"><?= (int)$stats['total_users'] ?> total members</small>
          </div>
          <div class="adm-role-bars">
            <?php foreach ($roleCounts as $rcRow):
                $cnt = (int)$rcRow['cnt'];
                $pct = (int)round(($cnt / $totalUsersAll) * 100);
                ?>
              <div class="adm-role-row">
                <div class="form-end">
                  <b><?= e(ucfirst((string)$rcRow['role'])) ?></b>
                  <small class="muted"><?= $cnt ?> (<?= $pct ?>%)</small>
                </div>
                <div class="progress-track"><div class="progress-fill" style="width:<?= max(3, $pct) ?>%;"></div></div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="panel">
          <div class="form-end" style="margin-bottom:14px;">
            <h2 style="margin:0;">14-day signup &amp; activity trend</h2>
            <small class="muted">Signups · Posts · Jobs</small>
          </div>
          <div class="adm-trend-chart" role="img" aria-label="14-day signup and activity bar chart">
            <?php foreach ($trends as $tr):
                $tot = (int)$tr['signups'] + (int)$tr['posts'] + (int)$tr['jobs'];
                $hPct = (int)round(($tot / $maxTrend) * 100);
                ?>
              <div class="adm-trend-col" title="<?= e($tr['day_lbl']) ?>: <?= (int)$tr['signups'] ?> signups, <?= (int)$tr['posts'] ?> posts, <?= (int)$tr['jobs'] ?> jobs">
                <span class="adm-trend-val"><?= $tot > 0 ? $tot : '' ?></span>
                <div class="adm-trend-bar-wrap">
                  <div class="adm-trend-bar" style="height:<?= max(4, $hPct) ?>%;"></div>
                </div>
                <small><?= e(substr($tr['day_lbl'], 3)) ?></small>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      </div>

      <div class="two-col" id="pending-queue">
            <a class="text-link" href="<?= url('admin', ['tab' => 'users', 'ustatus' => 'pending_verification']) ?>">All users →</a>
          </div>
          <?php if (!$pendingVerifs && !$pendingClubs && !$upgrades): ?>
            <p class="muted" style="margin:0;">All verification, club, and graduation requests are cleared.</p>
          <?php endif; ?>
          <?php foreach ($pendingVerifs as $pv): ?>
            <div class="list-row">
              <div>
                <b><?= e($pv['name']) ?> <span class="pill pending">User</span></b>
                <small><?= e($pv['email']) ?> · <?= e(ucfirst($pv['role'])) ?></small>
              </div>
              <div class="inline-form">
                <form method="post" action="<?= url('admin') ?>">
                  <?= csrf() ?><input type="hidden" name="op" value="verify"><input type="hidden" name="id" value="<?= (int)$pv['id'] ?>"><input type="hidden" name="return_tab" value="overview">
                  <button class="button small">Verify</button>
                </form>
                <form method="post" action="<?= url('admin') ?>" class="js-confirm-action" data-confirm-title="Reject <?= e($pv['name']) ?>?" data-confirm-message="This verification request will be marked rejected." data-confirm-ok="Reject" data-confirm-tone="danger">
                  <?= csrf() ?><input type="hidden" name="op" value="reject_verification"><input type="hidden" name="id" value="<?= (int)$pv['id'] ?>"><input type="hidden" name="return_tab" value="overview">
                  <button class="button small danger-outline">Reject</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
          <?php foreach ($pendingClubs as $pc): ?>
            <div class="list-row">
              <div><b><?= e($pc['name']) ?> <span class="pill pending">Club</span></b><small><?= e($pc['category'] ?: 'Organization') ?></small></div>
              <form method="post" action="<?= url('admin') ?>">
                <?= csrf() ?><input type="hidden" name="op" value="approve_club"><input type="hidden" name="id" value="<?= (int)$pc['id'] ?>"><input type="hidden" name="return_tab" value="overview">
                <button class="button small">Approve</button>
              </form>
            </div>
          <?php endforeach; ?>
          <?php foreach ($upgrades as $ug): ?>
            <div class="list-row">
              <div><b><?= e($ug['name']) ?> <span class="pill pending">Alumni Upgrade</span></b><small><?= e($ug['email']) ?> · Class of <?= e((string)$ug['graduation_year']) ?></small></div>
              <form method="post" action="<?= url('admin') ?>">
                <?= csrf() ?><input type="hidden" name="op" value="approve_upgrade"><input type="hidden" name="id" value="<?= (int)$ug['id'] ?>"><input type="hidden" name="return_tab" value="overview">
                <button class="button small">Approve</button>
              </form>
            </div>
          <?php endforeach; ?>
        </section>

        <section class="panel">
          <div class="form-end" style="margin-bottom:10px;">
            <h2 style="margin:0;">Recent admin actions</h2>
            <a class="text-link" href="<?= url('admin', ['tab' => 'audit']) ?>">Full log →</a>
          </div>
          <?php if (!$recentLogs): ?>
            <p class="muted" style="margin:0;">No admin actions logged yet.</p>
          <?php endif; ?>
          <?php foreach ($recentLogs as $lg): ?>
            <div class="list-row">
              <div>
                <b><?= e(status_label((string)$lg['action'])) ?></b>
                <small><?= e($lg['actor'] ?: 'System') ?><?= !empty($lg['entity_type']) ? ' · ' . e($lg['entity_type']) . ($lg['entity_id'] ? ' #' . (int)$lg['entity_id'] : '') : '' ?></small>
              </div>
              <small class="muted"><?= e(substr((string)$lg['created_at'], 0, 16)) ?> UTC</small>
            </div>
          <?php endforeach; ?>
        </section>
      </div>

    <?php elseif ($tab === 'users'):
        $uq = trim((string)($_GET['uq'] ?? ''));
        $urole = (string)($_GET['urole'] ?? 'all');
        $ustatus = (string)($_GET['ustatus'] ?? ($_GET['status'] ?? 'all'));
        $usort = (string)($_GET['usort'] ?? 'newest');
        $upage = max(1, (int)($_GET['upage'] ?? 1));
        $perPage = 12;

        $where = ['1=1'];
        if ($ctype === 'post') {
            $where[] = "t.visibility <> 'limited'";
        }
        $params = [];
        if ($uq !== '') {
            $where[] = '(u.name ILIKE ? OR u.email ILIKE ? OR CAST(u.id AS TEXT) = ?)';
            $like = '%' . $uq . '%';
            array_push($params, $like, $like, $uq);
        }
        if (in_array($urole, ['student', 'alumni', 'faculty', 'club', 'admin'], true)) {
            $where[] = 'u.role = ?';
            $params[] = $urole;
        }
        if (in_array($ustatus, ['active', 'pending_verification', 'suspended', 'rejected'], true)) {
            $where[] = 'u.status = ?';
            $params[] = $ustatus;
        }
        $orderSql = match ($usort) {
            'oldest' => 'u.id ASC',
            'name_asc' => 'u.name ASC',
            'role' => 'u.role ASC, u.name ASC',
            default => 'u.id DESC',
        };
        $wSql = implode(' AND ', $where);
        $cntQ = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $wSql");
        $cntQ->execute($params);
        $uTotal = (int)$cntQ->fetchColumn();
        $offset = ($upage - 1) * $perPage;
        $uQ = $pdo->prepare("SELECT u.id, u.name, u.email, u.role, u.status, u.created_at,
                (SELECT COUNT(*) FROM posts p WHERE p.user_id=u.id) AS post_cnt,
                (SELECT COUNT(*) FROM connections c WHERE (c.user_low_id=u.id OR c.user_high_id=u.id) AND c.status='accepted') AS conn_cnt
            FROM users u WHERE $wSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset");
        $uQ->execute($params);
        $uRows = $uQ->fetchAll();
        ?>
      <section class="panel">
        <div class="adm-toolbar">
          <form method="get" action="index.php" class="adm-filter-form">
            <input type="hidden" name="page" value="admin"><input type="hidden" name="tab" value="users">
            <input name="uq" value="<?= e($uq) ?>" placeholder="Search name, email, or #ID..." aria-label="Search users">
            <select name="urole" aria-label="Filter role">
              <option value="all">All roles</option>
              <?php foreach (['student', 'alumni', 'faculty', 'club', 'admin'] as $ro): ?>
                <option value="<?= $ro ?>" <?= $urole === $ro ? 'selected' : '' ?>><?= ucfirst($ro) ?></option>
              <?php endforeach; ?>
            </select>
            <select name="ustatus" aria-label="Filter status">
              <option value="all">All statuses</option>
              <?php foreach (['active', 'pending_verification', 'suspended', 'rejected'] as $stOpt): ?>
                <option value="<?= $stOpt ?>" <?= $ustatus === $stOpt ? 'selected' : '' ?>><?= e(status_label($stOpt)) ?></option>
              <?php endforeach; ?>
            </select>
            <select name="usort" aria-label="Sort users">
              <option value="newest" <?= $usort === 'newest' ? 'selected' : '' ?>>Newest ID</option>
              <option value="oldest" <?= $usort === 'oldest' ? 'selected' : '' ?>>Oldest ID</option>
              <option value="name_asc" <?= $usort === 'name_asc' ? 'selected' : '' ?>>Name A–Z</option>
              <option value="role" <?= $usort === 'role' ? 'selected' : '' ?>>Role</option>
            </select>
            <button class="button small">Apply</button>
            <a class="button small outline" href="<?= url('admin', ['tab' => 'users']) ?>">Reset</a>
          </form>
        </div>

        <?php if (!$uRows): ?>
          <p class="muted" style="margin:14px 0 0;">No member accounts match these filters.</p>
        <?php else: ?>
          <div class="adm-table-wrap">
            <table class="adm-table">
              <thead>
                <tr>
                  <th>Member</th><th>Role</th><th>Status</th><th>Activity</th><th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($uRows as $r):
                    $rid = (int)$r['id'];
                    ?>
                  <tr>
                    <td>
                      <b><a class="text-link" href="<?= url('profile', ['id' => $rid]) ?>"><?= e($r['name']) ?></a></b>
                      <small class="muted" style="display:block;"><?= e($r['email']) ?> · #<?= $rid ?></small>
                    </td>
                    <td>
                      <form method="post" action="<?= url('admin') ?>" class="inline-form">
                        <?= csrf() ?><input type="hidden" name="op" value="change_role"><input type="hidden" name="id" value="<?= $rid ?>"><input type="hidden" name="return_tab" value="users">
                        <select name="role" aria-label="Role for <?= e($r['name']) ?>">
                          <?php foreach (['student', 'alumni', 'faculty', 'club', 'admin'] as $ro): ?>
                            <option value="<?= $ro ?>" <?= $r['role'] === $ro ? 'selected' : '' ?>><?= ucfirst($ro) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button class="button small outline">Save</button>
                      </form>
                    </td>
                    <td>
                      <span class="pill <?= $r['status'] === 'active' ? 'active' : ($r['status'] === 'suspended' ? 'suspended' : 'pending') ?>"><?= e(status_label($r['status'])) ?></span>
                    </td>
                    <td><small class="muted"><?= (int)$r['post_cnt'] ?> posts · <?= (int)$r['conn_cnt'] ?> conns</small></td>
                    <td>
                      <div class="inline-form">
                        <a class="button small outline" href="<?= url('profile', ['id' => $rid]) ?>">View</a>
                        <?php if ($r['status'] === 'pending_verification'): ?>
                          <form method="post" action="<?= url('admin') ?>">
                            <?= csrf() ?><input type="hidden" name="op" value="verify"><input type="hidden" name="id" value="<?= $rid ?>"><input type="hidden" name="return_tab" value="users">
                            <button class="button small">Verify</button>
                          </form>
                        <?php elseif ($r['status'] === 'suspended'): ?>
                          <form method="post" action="<?= url('admin') ?>">
                            <?= csrf() ?><input type="hidden" name="op" value="restore"><input type="hidden" name="id" value="<?= $rid ?>"><input type="hidden" name="return_tab" value="users">
                            <button class="button small soft">Restore</button>
                          </form>
                        <?php elseif ($rid !== $uid): ?>
                          <form method="post" action="<?= url('admin') ?>" class="js-confirm-action" data-confirm-title="Suspend <?= e($r['name']) ?>?" data-confirm-message="This account will be locked out and its open listings paused." data-confirm-ok="Suspend" data-confirm-tone="warn">
                            <?= csrf() ?><input type="hidden" name="op" value="suspend"><input type="hidden" name="id" value="<?= $rid ?>"><input type="hidden" name="return_tab" value="users"><input type="hidden" name="reason" value="Suspended by admin">
                            <button class="button small outline">Suspend</button>
                          </form>
                        <?php endif; ?>
                        <?php if ($rid !== $uid): ?>
                          <form method="post" action="<?= url('admin') ?>" class="js-confirm-action" data-confirm-title="Delete <?= e($r['name']) ?>?" data-confirm-message="Permanently deletes this account and its authored items. The last active admin is protected." data-confirm-ok="Delete" data-confirm-tone="danger">
                            <?= csrf() ?><input type="hidden" name="op" value="delete_user"><input type="hidden" name="id" value="<?= $rid ?>"><input type="hidden" name="return_tab" value="users">
                            <button class="button small danger-outline">Delete</button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php render_admin_pagination('users', 'upage', $upage, $uTotal, $perPage); ?>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === 'content'):
        $ctype = (string)($_GET['ctype'] ?? 'post');
        if (!in_array($ctype, ['post', 'job', 'research', 'project', 'club', 'event'], true)) $ctype = 'post';
        $cq = trim((string)($_GET['cq'] ?? ''));
        $cstatus = (string)($_GET['cstatus'] ?? 'all');
        $csort = (string)($_GET['csort'] ?? 'newest');
        $cpage = max(1, (int)($_GET['cpage'] ?? 1));
        $perPage = 12;

        $meta = [
            'post' => ['tbl' => 'posts t', 'join' => 'JOIN users u ON u.id=t.user_id', 'title' => 'LEFT(t.content, 90)', 'full_title' => 't.content', 'sub' => 't.post_type', 'body' => 't.content', 'extra' => "''", 'search' => '(t.content ILIKE ? OR u.name ILIKE ?)', 'statuses' => ['published', 'hidden', 'archived']],
            'job' => ['tbl' => 'jobs t', 'join' => 'JOIN users u ON u.id=t.poster_user_id', 'title' => 't.title', 'full_title' => 't.title', 'sub' => 't.organization', 'body' => 't.description', 'extra' => 't.location', 'search' => '(t.title ILIKE ? OR t.organization ILIKE ? OR u.name ILIKE ?)', 'statuses' => ['open', 'closed', 'paused']],
            'research' => ['tbl' => 'research_opportunities t', 'join' => 'JOIN users u ON u.id=t.owner_user_id', 'title' => 't.title', 'full_title' => 't.title', 'sub' => 't.area', 'body' => 't.description', 'extra' => 't.organization', 'search' => '(t.title ILIKE ? OR COALESCE(t.area,\'\') ILIKE ? OR u.name ILIKE ?)', 'statuses' => ['open', 'closed', 'paused', 'filled']],
            'project' => ['tbl' => 'projects t', 'join' => 'JOIN users u ON u.id=t.owner_user_id', 'title' => 't.title', 'full_title' => 't.title', 'sub' => 't.category', 'body' => 't.description', 'extra' => 't.skills_needed', 'search' => '(t.title ILIKE ? OR COALESCE(t.category,\'\') ILIKE ? OR u.name ILIKE ?)', 'statuses' => ['open', 'closed', 'paused', 'filled']],
            'club' => ['tbl' => 'club_profiles t', 'join' => 'JOIN users u ON u.id=t.created_by_user_id', 'title' => 't.name', 'full_title' => 't.name', 'sub' => 't.category', 'body' => 't.description', 'extra' => "''", 'search' => '(t.name ILIKE ? OR COALESCE(t.category,\'\') ILIKE ? OR u.name ILIKE ?)', 'statuses' => ['active', 'pending', 'suspended']],
            'event' => ['tbl' => 'events t', 'join' => 'JOIN users u ON u.id=t.created_by_user_id', 'title' => 't.title', 'full_title' => 't.title', 'sub' => 't.category', 'body' => 't.description', 'extra' => 't.venue', 'search' => '(t.title ILIKE ? OR COALESCE(t.venue,\'\') ILIKE ? OR u.name ILIKE ?)', 'statuses' => ['upcoming', 'ongoing', 'completed', 'cancelled']],
        ][$ctype];

        $where = ['1=1'];
        if ($ctype === 'post') {
            $where[] = "t.visibility <> 'limited'";
        }
        $params = [];
        if ($cq !== '') {
            $where[] = $meta['search'];
            $like = '%' . $cq . '%';
            $cntQMarks = substr_count($meta['search'], '?');
            for ($k = 0; $k < $cntQMarks; $k++) $params[] = $like;
        }
        if ($cstatus !== 'all' && in_array($cstatus, $meta['statuses'], true)) {
            $where[] = 't.status = ?';
            $params[] = $cstatus;
        }
        $orderSql = $csort === 'oldest' ? 't.id ASC' : ($csort === 'title' ? "{$meta['title']} ASC" : 't.id DESC');
        $wSql = implode(' AND ', $where);
        $cntQ = $pdo->prepare("SELECT COUNT(*) FROM {$meta['tbl']} {$meta['join']} WHERE $wSql");
        $cntQ->execute($params);
        $cTotal = (int)$cntQ->fetchColumn();
        $offset = ($cpage - 1) * $perPage;
        $cQ = $pdo->prepare("SELECT t.id, {$meta['title']} AS short_title, {$meta['full_title']} AS item_title, COALESCE({$meta['sub']}, '') AS sub_label, COALESCE({$meta['body']}, '') AS item_body, COALESCE({$meta['extra']}, '') AS item_extra, t.status, t.created_at, u.name AS author_name FROM {$meta['tbl']} {$meta['join']} WHERE $wSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset");
        $cQ->execute($params);
        $cRows = $cQ->fetchAll();
        ?>
      <details class="panel create-box">
        <summary>＋ Create new <?= e($ctype) ?></summary>
        <form method="post" action="<?= url('admin') ?>" class="stack">
          <?= csrf() ?><input type="hidden" name="op" value="content_create"><input type="hidden" name="ctype" value="<?= e($ctype) ?>"><input type="hidden" name="return_tab" value="content">
          <?php if ($ctype === 'post'): ?>
            <div class="form-grid">
              <label>Post category<select name="post_type"><option value="general">General</option><option value="opportunity">Opportunity</option><option value="achievement">Milestone</option><option value="project_update">Project update</option></select></label>
              <label>Visibility<select name="visibility"><option value="signed_in_users">Public</option><option value="connections_only">Connections</option></select></label>
            </div>
            <label>Post content<textarea name="content" required maxlength="4000"></textarea></label>
          <?php else: ?>
            <div class="form-grid">
              <?= field($ctype === 'club' ? 'Club name' : 'Title', 'title', '', 'text', 'required') ?>
              <?= field($ctype === 'job' ? 'Organization' : 'Category / Area', $ctype === 'job' ? 'organization' : 'category', '', 'text', $ctype === 'job' ? 'required' : '') ?>
              <?php if ($ctype === 'job' || $ctype === 'event'): ?><?= field($ctype === 'job' ? 'Location' : 'Venue', 'location') ?><?php endif; ?>
              <?php if ($ctype === 'job'): ?><label>Work mode<select name="work_mode"><option value="hybrid">Hybrid</option><option value="onsite">On-site</option><option value="remote">Remote</option></select></label><?php endif; ?>
              <?php if ($ctype === 'event'): ?><?= field('Event date (UTC)', 'event_at', gmdate('Y-m-d\TH:i', strtotime('+7 days')), 'datetime-local') ?><?php endif; ?>
            </div>
            <label>Description<textarea name="description" required maxlength="5000"></textarea></label>
          <?php endif; ?>
          <button class="button">Publish <?= e($ctype) ?></button>
        </form>
      </details>

      <section class="panel">
        <div class="adm-type-pills" style="margin-bottom:14px;">
          <?php foreach (['post' => 'Posts', 'job' => 'Jobs', 'research' => 'Research', 'project' => 'Projects', 'club' => 'Clubs', 'event' => 'Events'] as $tk => $tl): ?>
            <a class="filter-tab <?= $ctype === $tk ? 'active' : '' ?>" href="<?= url('admin', ['tab' => 'content', 'ctype' => $tk]) ?>"><?= e($tl) ?></a>
          <?php endforeach; ?>
        </div>

        <form method="get" action="index.php" class="adm-filter-form" style="margin-bottom:14px;">
          <input type="hidden" name="page" value="admin"><input type="hidden" name="tab" value="content"><input type="hidden" name="ctype" value="<?= e($ctype) ?>">
          <input name="cq" value="<?= e($cq) ?>" placeholder="Search <?= e($ctype) ?>..." aria-label="Search content">
          <select name="cstatus" aria-label="Filter content status">
            <option value="all">All statuses</option>
            <?php foreach ($meta['statuses'] as $so): ?>
              <option value="<?= $so ?>" <?= $cstatus === $so ? 'selected' : '' ?>><?= e(status_label($so)) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="csort" aria-label="Sort content">
            <option value="newest" <?= $csort === 'newest' ? 'selected' : '' ?>>Newest</option>
            <option value="oldest" <?= $csort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
            <option value="title" <?= $csort === 'title' ? 'selected' : '' ?>>Title A–Z</option>
          </select>
          <button class="button small">Apply</button>
        </form>

        <?php if (!$cRows): ?>
          <p class="muted" style="margin:0;">No <?= e($ctype) ?> entries found.</p>
        <?php else: ?>
          <div class="stack">
            <?php foreach ($cRows as $cr):
                $cid = (int)$cr['id'];
                $pubState = in_array($ctype, ['post'], true) ? ($cr['status'] === 'published' ? 'hidden' : 'published')
                    : (in_array($ctype, ['club'], true) ? ($cr['status'] === 'active' ? 'suspended' : 'active')
                    : (in_array($ctype, ['event'], true) ? ($cr['status'] === 'upcoming' ? 'cancelled' : 'upcoming')
                    : ($cr['status'] === 'open' ? 'closed' : 'open')));
                $toggleLabel = in_array($cr['status'], ['published', 'active', 'open', 'upcoming'], true) ? 'Hide / Close' : 'Publish / Open';
                ?>
              <div class="list-row" style="align-items:flex-start;">
                <div style="min-width:0;flex:1;">
                  <b><?= e($cr['short_title'] ?: '(Untitled)') ?></b>
                  <small>By <?= e($cr['author_name']) ?><?= $cr['sub_label'] !== '' ? ' · ' . e($cr['sub_label']) : '' ?> · <?= e(substr((string)$cr['created_at'], 0, 10)) ?> · #<?= $cid ?></small>
                  <details style="margin-top:6px;">
                    <summary class="link-button">Edit</summary>
                    <form method="post" action="<?= url('admin') ?>" class="stack" style="margin-top:8px;">
                      <?= csrf() ?><input type="hidden" name="op" value="content_edit"><input type="hidden" name="ctype" value="<?= e($ctype) ?>"><input type="hidden" name="id" value="<?= $cid ?>"><input type="hidden" name="return_tab" value="content">
                      <?php if ($ctype === 'post'): ?>
                        <textarea name="content" required maxlength="4000"><?= e($cr['item_body']) ?></textarea>
                      <?php else: ?>
                        <div class="form-grid">
                          <?= field('Title', 'title', $cr['item_title'], 'text', 'required') ?>
                          <?= field($ctype === 'job' ? 'Organization' : 'Category / Area', $ctype === 'job' ? 'organization' : 'category', $cr['sub_label']) ?>
                          <?php if ($ctype === 'event'): ?><?= field('Venue', 'location', $cr['item_extra']) ?><?php endif; ?>
                        </div>
                        <textarea name="description" required maxlength="5000"><?= e($cr['item_body']) ?></textarea>
                      <?php endif; ?>
                      <div class="inline-form">
                        <select name="status">
                          <?php foreach ($meta['statuses'] as $so): ?>
                            <option value="<?= $so ?>" <?= $cr['status'] === $so ? 'selected' : '' ?>><?= e(status_label($so)) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button class="button small">Save changes</button>
                      </div>
                    </form>
                  </details>
                </div>
                <div class="inline-form">
                  <span class="pill <?= in_array($cr['status'], ['published', 'active', 'open', 'upcoming'], true) ? 'active' : 'paused' ?>"><?= e(status_label($cr['status'])) ?></span>
                  <form method="post" action="<?= url('admin') ?>">
                    <?= csrf() ?><input type="hidden" name="op" value="content_toggle"><input type="hidden" name="ctype" value="<?= e($ctype) ?>"><input type="hidden" name="id" value="<?= $cid ?>"><input type="hidden" name="next_status" value="<?= e($pubState) ?>"><input type="hidden" name="return_tab" value="content">
                    <button class="button small outline"><?= e($toggleLabel) ?></button>
                  </form>
                  <form method="post" action="<?= url('admin') ?>" class="js-confirm-action" data-confirm-title="Delete <?= e($ctype) ?> #<?= $cid ?>?" data-confirm-message="This permanently removes the selected <?= e($ctype) ?>." data-confirm-ok="Delete" data-confirm-tone="danger">
                    <?= csrf() ?><input type="hidden" name="op" value="content_delete"><input type="hidden" name="ctype" value="<?= e($ctype) ?>"><input type="hidden" name="id" value="<?= $cid ?>"><input type="hidden" name="return_tab" value="content">
                    <button class="button small danger-outline">Delete</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <?php render_admin_pagination('content', 'cpage', $cpage, $cTotal, $perPage); ?>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === 'controls'):
        $settings = uiu_site_settings();
        $nq = trim((string)($_GET['nq'] ?? ''));
        $nsort = (string)($_GET['nsort'] ?? 'newest');
        $npage = max(1, (int)($_GET['npage'] ?? 1));
        $perPage = 10;
        $nWhere = $nq !== '' ? 'WHERE title ILIKE ? OR content ILIKE ? OR COALESCE(category,\'\') ILIKE ?' : '';
        $nParams = $nq !== '' ? ['%' . $nq . '%', '%' . $nq . '%', '%' . $nq . '%'] : [];
        $nOrder = $nsort === 'oldest' ? 'id ASC' : ($nsort === 'title' ? 'title ASC' : 'pinned DESC, id DESC');
        $nCntQ = $pdo->prepare("SELECT COUNT(*) FROM university_notices $nWhere");
        $nCntQ->execute($nParams);
        $nTotal = (int)$nCntQ->fetchColumn();
        $nOff = ($npage - 1) * $perPage;
        $nQ = $pdo->prepare("SELECT * FROM university_notices $nWhere ORDER BY $nOrder LIMIT $perPage OFFSET $nOff");
        $nQ->execute($nParams);
        $notices = $nQ->fetchAll();
        ?>
      <div class="two-col">
        <section class="panel" id="site-settings">
          <h2>Live site settings</h2>
          <form method="post" action="<?= url('admin') ?>" class="stack">
            <?= csrf() ?><input type="hidden" name="op" value="save_settings"><input type="hidden" name="return_tab" value="controls">
            <label class="collab-check-row">
              <input type="checkbox" name="allow_registration" value="1" <?= $settings['allow_registration'] === '1' ? 'checked' : '' ?>>
              <span>Allow new member registrations</span>
            </label>
            <label class="collab-check-row">
              <input type="checkbox" name="cv_downloads_enabled" value="1" <?= $settings['cv_downloads_enabled'] === '1' ? 'checked' : '' ?>>
              <span>Enable Harvard CV PDF generation &amp; downloads</span>
            </label>
            <?= field('Global top announcement banner (optional)', 'site_banner_text', $settings['site_banner_text'], 'text', 'maxlength="300" placeholder="Leave empty to hide top banner"') ?>
            <label>Default feed highlight note (optional)
              <textarea name="default_feed_notice" maxlength="500" placeholder="Optional campus reminder shown in sidebar..."><?= e($settings['default_feed_notice']) ?></textarea>
            </label>
            <button class="button">Save site settings</button>
          </form>
        </section>

        <section class="panel" id="announcements">
          <h2>Publish announcement</h2>
          <form method="post" action="<?= url('admin') ?>" class="stack">
            <?= csrf() ?><input type="hidden" name="op" value="notice"><input type="hidden" name="return_tab" value="controls">
            <div class="form-grid">
              <?= field('Title', 'title', '', 'text', 'required') ?>
              <?= field('Category', 'category', 'Notice') ?>
              <label>Audience<select name="audience"><option value="all">Everyone</option><option value="students">Students</option><option value="alumni">Alumni</option><option value="faculty">Faculty</option></select></label>
            </div>
            <div class="inline-form">
              <label class="collab-check-row"><input type="checkbox" name="pinned" value="1"><span>Pin to top</span></label>
              <label class="collab-check-row"><input type="checkbox" name="urgent" value="1"><span>Mark urgent</span></label>
            </div>
            <label>Content<textarea name="content" required maxlength="5000"></textarea></label>
            <button class="button">Publish announcement</button>
          </form>
        </section>
      </div>

      <section class="panel">
        <div class="form-end" style="margin-bottom:12px;">
          <h2 style="margin:0;">All announcements</h2>
          <form method="get" action="index.php" class="adm-filter-form">
            <input type="hidden" name="page" value="admin"><input type="hidden" name="tab" value="controls">
            <input name="nq" value="<?= e($nq) ?>" placeholder="Search announcements..." aria-label="Search announcements">
            <select name="nsort"><option value="newest" <?= $nsort === 'newest' ? 'selected' : '' ?>>Pinned / Newest</option><option value="oldest" <?= $nsort === 'oldest' ? 'selected' : '' ?>>Oldest</option><option value="title" <?= $nsort === 'title' ? 'selected' : '' ?>>Title A–Z</option></select>
            <button class="button small">Filter</button>
          </form>
        </div>
        <?php if (!$notices): ?>
          <p class="muted" style="margin:0;">No announcements match.</p>
        <?php endif; ?>
        <?php foreach ($notices as $nr):
            $nid = (int)$nr['id'];
            $isPinned = filter_var($nr['pinned'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $isUrgent = filter_var($nr['urgent'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $isPub = !empty($nr['published_at']);
            ?>
          <div class="list-row" style="align-items:flex-start;">
            <div style="flex:1;min-width:0;">
              <b><?= e($nr['title']) ?> <?php if ($isPinned): ?><span class="pill accent">Pinned</span><?php endif; ?> <?php if ($isUrgent): ?><span class="pill urgent">Urgent</span><?php endif; ?></b>
              <small><?= e($nr['category'] ?: 'Notice') ?> · <?= e(status_label((string)($nr['audience'] ?? 'all'))) ?> · <?= $isPub ? 'Published ' . e(substr((string)$nr['published_at'], 0, 10)) : 'Draft / Hidden' ?></small>
              <details style="margin-top:6px;">
                <summary class="link-button">Edit</summary>
                <form method="post" action="<?= url('admin') ?>" class="stack" style="margin-top:8px;">
                  <?= csrf() ?><input type="hidden" name="op" value="notice_edit"><input type="hidden" name="id" value="<?= $nid ?>"><input type="hidden" name="return_tab" value="controls">
                  <div class="form-grid">
                    <?= field('Title', 'title', $nr['title'], 'text', 'required') ?>
                    <?= field('Category', 'category', (string)($nr['category'] ?? 'Notice')) ?>
                    <label>Audience<select name="audience"><?php foreach (['all' => 'Everyone', 'students' => 'Students', 'alumni' => 'Alumni', 'faculty' => 'Faculty'] as $ak => $al): ?><option value="<?= $ak ?>" <?= ($nr['audience'] ?? 'all') === $ak ? 'selected' : '' ?>><?= $al ?></option><?php endforeach; ?></select></label>
                  </div>
                  <div class="inline-form">
                    <label class="collab-check-row"><input type="checkbox" name="pinned" value="1" <?= $isPinned ? 'checked' : '' ?>><span>Pinned</span></label>
                    <label class="collab-check-row"><input type="checkbox" name="urgent" value="1" <?= $isUrgent ? 'checked' : '' ?>><span>Urgent</span></label>
                    <label class="collab-check-row"><input type="checkbox" name="published" value="1" <?= $isPub ? 'checked' : '' ?>><span>Published</span></label>
                  </div>
                  <textarea name="content" required maxlength="5000"><?= e($nr['content']) ?></textarea>
                  <button class="button small">Save announcement</button>
                </form>
              </details>
            </div>
            <div class="inline-form">
              <form method="post" action="<?= url('admin') ?>"><?= csrf() ?><input type="hidden" name="op" value="notice_toggle"><input type="hidden" name="mode" value="pin"><input type="hidden" name="id" value="<?= $nid ?>"><input type="hidden" name="return_tab" value="controls"><button class="button small outline"><?= $isPinned ? 'Unpin' : 'Pin' ?></button></form>
              <form method="post" action="<?= url('admin') ?>"><?= csrf() ?><input type="hidden" name="op" value="notice_toggle"><input type="hidden" name="mode" value="publish"><input type="hidden" name="id" value="<?= $nid ?>"><input type="hidden" name="return_tab" value="controls"><button class="button small outline"><?= $isPub ? 'Hide' : 'Publish' ?></button></form>
              <form method="post" action="<?= url('admin') ?>" class="js-confirm-action" data-confirm-title="Delete announcement?" data-confirm-message="This notice will be permanently deleted." data-confirm-ok="Delete" data-confirm-tone="danger"><?= csrf() ?><input type="hidden" name="op" value="notice_delete"><input type="hidden" name="id" value="<?= $nid ?>"><input type="hidden" name="return_tab" value="controls"><button class="button small danger-outline">Delete</button></form>
            </div>
          </div>
        <?php endforeach; ?>
        <?php render_admin_pagination('controls', 'npage', $npage, $nTotal, $perPage); ?>
      </section>

    <?php elseif ($tab === 'audit'):
        $aq = trim((string)($_GET['aq'] ?? ''));
        $asort = (string)($_GET['asort'] ?? 'newest');
        $apage = max(1, (int)($_GET['apage'] ?? 1));
        $perPage = 15;
        $postReps = $pdo->query("SELECT r.id, r.reason, r.post_id, p.content FROM post_reports r JOIN posts p ON p.id=r.post_id WHERE r.status IN ('open','under_review') ORDER BY r.created_at DESC")->fetchAll();
        $userReps = $pdo->query("SELECT r.id, r.reason, r.details, u1.name AS reporter, u2.name AS target_name, r.target_user_id FROM user_reports r JOIN users u1 ON u1.id=r.reporter_id JOIN users u2 ON u2.id=r.target_user_id WHERE r.status='open' ORDER BY r.created_at DESC")->fetchAll();
        $probReps = $pdo->query("SELECT r.id, r.category, r.description, r.page_url, u.name AS reporter FROM problem_reports r JOIN users u ON u.id=r.user_id WHERE r.status='open' ORDER BY r.created_at DESC")->fetchAll();

        $aWhere = $aq !== '' ? 'WHERE a.action ILIKE ? OR COALESCE(a.entity_type,\'\') ILIKE ? OR COALESCE(u.name,\'\') ILIKE ?' : '';
        $aParams = $aq !== '' ? ['%' . $aq . '%', '%' . $aq . '%', '%' . $aq . '%'] : [];
        $aOrder = $asort === 'oldest' ? 'a.id ASC' : 'a.id DESC';
        $aCntQ = $pdo->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_user_id $aWhere");
        $aCntQ->execute($aParams);
        $aTotal = (int)$aCntQ->fetchColumn();
        $aOff = ($apage - 1) * $perPage;
        $aQ = $pdo->prepare("SELECT a.id, a.action, a.entity_type, a.entity_id, a.created_at, u.name AS actor FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_user_id $aWhere ORDER BY $aOrder LIMIT $perPage OFFSET $aOff");
        $aQ->execute($aParams);
        $aRows = $aQ->fetchAll();
        ?>
      <div class="two-col">
        <section class="panel" id="post-reports">
          <h2>Content &amp; user reports</h2>
          <?php if (!$postReps && !$userReps): ?>
            <p class="muted" style="margin:0;">No open content or member reports.</p>
          <?php endif; ?>
          <?php foreach ($postReps as $pr): ?>
            <div class="list-row">
              <div><b>Post report: <?= e($pr['reason']) ?></b><small><?= e(mb_substr((string)$pr['content'], 0, 180)) ?></small></div>
              <div class="inline-form">
                <form method="post" action="<?= url('admin') ?>" class="js-confirm-action" data-confirm-title="Hide reported post?" data-confirm-message="This post will be hidden from the campus feed." data-confirm-ok="Hide post" data-confirm-tone="danger">
                  <?= csrf() ?><input type="hidden" name="op" value="moderate_report"><input type="hidden" name="report_id" value="<?= (int)$pr['id'] ?>"><input type="hidden" name="decision" value="resolved_action_taken"><input type="hidden" name="return_tab" value="audit"><button class="button danger small">Hide post</button>
                </form>
                <form method="post" action="<?= url('admin') ?>"><?= csrf() ?><input type="hidden" name="op" value="moderate_report"><input type="hidden" name="report_id" value="<?= (int)$pr['id'] ?>"><input type="hidden" name="decision" value="dismissed"><input type="hidden" name="return_tab" value="audit"><button class="button outline small">Dismiss</button></form>
              </div>
            </div>
          <?php endforeach; ?>
          <div id="user-reports">
          <?php foreach ($userReps as $ur): ?>
            <div class="list-row">
              <div><b>User report: <a class="text-link" href="<?= url('profile', ['id' => (int)$ur['target_user_id']]) ?>"><?= e($ur['target_name']) ?></a></b><small>By <?= e($ur['reporter']) ?> · <?= e($ur['reason']) ?><?= !empty($ur['details']) ? ' — ' . e($ur['details']) : '' ?></small></div>
              <div class="inline-form">
                <form method="post" action="<?= url('admin') ?>"><?= csrf() ?><input type="hidden" name="op" value="resolve_user_report"><input type="hidden" name="id" value="<?= (int)$ur['id'] ?>"><input type="hidden" name="decision" value="resolved"><input type="hidden" name="return_tab" value="audit"><button class="button small">Resolve</button></form>
                <form method="post" action="<?= url('admin') ?>"><?= csrf() ?><input type="hidden" name="op" value="resolve_user_report"><input type="hidden" name="id" value="<?= (int)$ur['id'] ?>"><input type="hidden" name="decision" value="dismissed"><input type="hidden" name="return_tab" value="audit"><button class="button outline small">Dismiss</button></form>
              </div>
            </div>
          <?php endforeach; ?>
          </div>
        </section>

        <section class="panel" id="problem-reports">
          <h2>Problem reports</h2>
          <?php if (!$probReps): ?>
            <p class="muted" style="margin:0;">No open problem reports.</p>
          <?php endif; ?>
          <?php foreach ($probReps as $pbr): ?>
            <div class="list-row">
              <div><b><?= e($pbr['category']) ?></b><small><?= e($pbr['reporter']) ?> · <?= e($pbr['description']) ?></small></div>
              <div class="inline-form">
                <form method="post" action="<?= url('admin') ?>"><?= csrf() ?><input type="hidden" name="op" value="resolve_problem_report"><input type="hidden" name="id" value="<?= (int)$pbr['id'] ?>"><input type="hidden" name="decision" value="resolved"><input type="hidden" name="return_tab" value="audit"><button class="button small">Resolve</button></form>
              </div>
            </div>
          <?php endforeach; ?>
        </section>
      </div>

      <section class="panel">
        <div class="form-end" style="margin-bottom:12px;">
          <h2 style="margin:0;">Audit log</h2>
          <form method="get" action="index.php" class="adm-filter-form">
            <input type="hidden" name="page" value="admin"><input type="hidden" name="tab" value="audit">
            <input name="aq" value="<?= e($aq) ?>" placeholder="Search actions, entities, actors...">
            <select name="asort"><option value="newest" <?= $asort === 'newest' ? 'selected' : '' ?>>Newest</option><option value="oldest" <?= $asort === 'oldest' ? 'selected' : '' ?>>Oldest</option></select>
            <button class="button small">Apply</button>
          </form>
        </div>
        <?php if (!$aRows): ?>
          <p class="muted" style="margin:0;">No audit entries match.</p>
        <?php else: ?>
          <div class="adm-table-wrap">
            <table class="adm-table">
              <thead><tr><th>Action</th><th>Actor</th><th>Target</th><th>Timestamp</th></tr></thead>
              <tbody>
                <?php foreach ($aRows as $ar): ?>
                  <tr>
                    <td><b><?= e(status_label((string)$ar['action'])) ?></b></td>
                    <td><?= e($ar['actor'] ?: 'System') ?></td>
                    <td><small class="muted"><?= e($ar['entity_type'] ?: '-') ?><?= $ar['entity_id'] ? ' #' . (int)$ar['entity_id'] : '' ?></small></td>
                    <td><small class="muted"><?= e(substr((string)$ar['created_at'], 0, 19)) ?> UTC</small></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php render_admin_pagination('audit', 'apage', $apage, $aTotal, $perPage); ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>
    <?php
}
