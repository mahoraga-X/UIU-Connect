<?php
declare(strict_types=1);

/**
 * Dual-mode Administrator Profile view:
 *  1) Own view: authoritative staff work hub with shortcuts, pending queues, recent logs, and account controls.
 *  2) Other users' view: clean official university staff identity card with zero private data or user networking actions.
 */
function render_admin_profile_workspace(array $viewer, int $targetId): void {
    $isSelf = ((int)$viewer['id'] === $targetId && ($viewer['role'] ?? '') === 'admin');
    $bundle = load_admin_profile_data($targetId, $viewer);
    if (!$bundle) {
        echo '<section class="restricted"><h1>Administrator profile unavailable</h1><p class="muted">This staff profile could not be found.</p><a class="button" href="' . url('feed') . '">Back to feed</a></section>';
        return;
    }

    $admin = $bundle['user'];
    $prof = $bundle['profile'];
    $designation = trim((string)($prof['designation'] ?? '')) ?: 'Platform & Community Administrator';
    $department = trim((string)($prof['department'] ?? '')) ?: 'Office of Digital Campus Operations';
    $roleSummary = trim((string)($prof['role_summary'] ?? '')) ?: 'Official UIU Connect staff member overseeing campus verification, content moderation, official announcements, and platform governance.';
    $photoRaw = trim((string)($prof['photo_path'] ?? ''));
    $photoUrl = admin_photo_src($photoRaw, (int)$admin['id']);
    $initial = mb_strtoupper(mb_substr((string)$admin['name'], 0, 1));

    if (!$isSelf) {
        ?>
        <div class="up-strip">
          <a class="up-back" href="<?= url('feed') ?>">← Back to UIU Connect</a>
          <span class="pill accent">Official University Staff</span>
        </div>

        <section class="adm-official-wrap">
          <article class="panel adm-official-card">
            <div class="adm-official-glow" aria-hidden="true"></div>
            <div class="adm-official-top">
              <div class="adm-avatar-lg">
                <?php if ($photoUrl !== ''): ?>
                  <img src="<?= e($photoUrl) ?>" alt="<?= e($admin['name']) ?>" class="adm-avatar-img">
                <?php else: ?>
                  <span><?= e($initial) ?></span>
                <?php endif; ?>
              </div>
              <div class="adm-official-meta">
                <div class="adm-name-row">
                  <h1><?= e($admin['name']) ?></h1>
                  <span class="adm-role-badge">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>Administrator</span>
                  </span>
                </div>
                <p class="adm-designation"><?= e($designation) ?></p>
                <p class="adm-department">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/><path d="M9 18v.01"/></svg>
                  <span><?= e($department) ?></span>
                </p>
              </div>
            </div>

            <div class="adm-official-divider"></div>

            <div class="adm-official-role">
              <span class="eyebrow">ADMINISTRATIVE MANDATE</span>
              <p><?= e($roleSummary) ?></p>
            </div>
          </article>
        </section>
        <?php
        return;
    }

    // Admin's own view (Work Hub)
    $pending = $bundle['pending'];
    $logs = $bundle['recent_logs'];
    $phone = trim((string)($prof['phone'] ?? ''));

    $shortcuts = [
        [
            'label' => 'Dashboard',
            'desc' => 'KPI metrics, role breakdown & trends',
            'href' => url('admin', ['tab' => 'overview']),
            'ico' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>',
        ],
        [
            'label' => 'Manage Users',
            'desc' => 'Verify accounts, assign roles & suspend',
            'href' => url('admin', ['tab' => 'users']),
            'ico' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        ],
        [
            'label' => 'Manage Content',
            'desc' => 'Posts, jobs, research, projects, clubs & events',
            'href' => url('admin', ['tab' => 'content']),
            'ico' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
        ],
        [
            'label' => 'Announcements',
            'desc' => 'Publish, pin & update campus notices',
            'href' => url('admin', ['tab' => 'controls']) . '#announcements',
            'ico' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>',
        ],
        [
            'label' => 'Site Settings',
            'desc' => 'Registration, CV exports & top banner',
            'href' => url('admin', ['tab' => 'controls']) . '#site-settings',
            'ico' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.77 1 1.4 1H21a2 2 0 0 1 0 4h-.09c-.63 0-1.14.4-1.51 1z"/></svg>',
        ],
    ];

    $pendingTasks = [
        [
            'label' => 'Pending verifications',
            'count' => (int)($pending['verifications'] ?? 0),
            'href' => url('admin', ['tab' => 'users', 'ustatus' => 'pending_verification']),
        ],
        [
            'label' => 'Pending club proposals',
            'count' => (int)($pending['clubs'] ?? 0),
            'href' => url('admin', ['tab' => 'content', 'ctype' => 'club', 'cstatus' => 'pending']),
        ],
        [
            'label' => 'Alumni transitions',
            'count' => (int)($pending['upgrades'] ?? 0),
            'href' => url('admin', ['tab' => 'overview']) . '#pending-queue',
        ],
        [
            'label' => 'Open content reports',
            'count' => (int)($pending['post_reports'] ?? 0),
            'href' => url('admin', ['tab' => 'audit']) . '#post-reports',
        ],
        [
            'label' => 'Open user reports',
            'count' => (int)($pending['user_reports'] ?? 0),
            'href' => url('admin', ['tab' => 'audit']) . '#user-reports',
        ],
        [
            'label' => 'Problem reports',
            'count' => (int)($pending['problem_reports'] ?? 0),
            'href' => url('admin', ['tab' => 'audit']) . '#problem-reports',
        ],
    ];
    ?>
    <section class="adm-hub-shell">
      <header class="panel adm-hub-hero">
        <div class="adm-hub-identity">
          <div class="adm-avatar-lg">
            <?php if ($photoUrl !== ''): ?>
              <img src="<?= e($photoUrl) ?>" alt="<?= e($admin['name']) ?>" class="adm-avatar-img">
            <?php else: ?>
              <span><?= e($initial) ?></span>
            <?php endif; ?>
          </div>
          <div class="adm-official-meta">
            <span class="eyebrow">ADMINISTRATOR WORK HUB</span>
            <div class="adm-name-row">
              <h1><?= e($admin['name']) ?></h1>
              <span class="adm-role-badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>Administrator</span>
              </span>
            </div>
            <p class="adm-designation"><?= e($designation) ?></p>
            <p class="adm-department">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
              <span><?= e($department) ?></span>
            </p>
          </div>
        </div>
        <div class="adm-hub-hero-actions">
          <button type="button" class="button small outline" onclick="var d=document.getElementById('adm-edit-profile'); if(d){ d.open = !d.open; if(d.open) d.scrollIntoView({behavior:'smooth', block:'nearest'}); }">Edit Profile</button>
          <a class="button small" href="<?= url('admin', ['tab' => 'overview']) ?>">Open Admin Console →</a>
        </div>
      </header>

      <details id="adm-edit-profile" class="panel adm-edit-drawer">
        <summary>Edit Profile &amp; Official Staff Identity</summary>
        <form method="post" enctype="multipart/form-data" action="<?= url('profile') ?>" class="stack" style="margin-top:12px;">
          <?= csrf() ?>
          <div class="form-grid">
            <?= field('Full name', 'name', (string)$admin['name'], 'text', 'required maxlength="120"') ?>
            <?= field('Designation', 'designation', $designation, 'text', 'maxlength="160" placeholder="Director of Student Affairs"') ?>
            <?= field('Department', 'department', $department, 'text', 'maxlength="160" placeholder="Office of Digital Campus Operations"') ?>
            <?= field('Phone', 'phone', $phone, 'text', 'maxlength="40" placeholder="+880 1XXX-XXXXXX"') ?>
          </div>
          <label>Official role summary (visible to members)
            <input type="text" name="role_summary" value="<?= e($roleSummary) ?>" maxlength="400" placeholder="Concise overview of administrative responsibilities...">
          </label>
          <label>Staff profile photo (JPG, PNG, WebP under 5 MB)
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
          </label>
          <div class="inline-form">
            <button class="button small">Save Official Profile</button>
          </div>
        </form>
      </details>

      <section class="panel adm-section-card">
        <div class="adm-section-head">
          <div>
            <span class="eyebrow">QUICK WORKSPACE</span>
            <h2>Work shortcuts</h2>
          </div>
        </div>
        <div class="adm-shortcuts-grid">
          <?php foreach ($shortcuts as $sc): ?>
            <a class="adm-shortcut-card" href="<?= e($sc['href']) ?>">
              <span class="adm-shortcut-ico" aria-hidden="true"><?= $sc['ico'] ?></span>
              <span class="adm-shortcut-body">
                <strong><?= e($sc['label']) ?></strong>
                <small><?= e($sc['desc']) ?></small>
              </span>
              <span class="adm-shortcut-arrow" aria-hidden="true">→</span>
            </a>
          <?php endforeach; ?>
        </div>
      </section>

      <div class="two-col">
        <section class="panel adm-section-card">
          <div class="adm-section-head">
            <div>
              <span class="eyebrow">ATTENTION REQUIRED</span>
              <h2>Pending tasks</h2>
            </div>
            <span class="pill accent"><?= array_sum(array_column($pendingTasks, 'count')) ?> total</span>
          </div>
          <div class="adm-pending-grid">
            <?php foreach ($pendingTasks as $pt): ?>
              <a class="adm-pending-card <?= $pt['count'] > 0 ? 'has-items' : '' ?>" href="<?= e($pt['href']) ?>">
                <span class="adm-pending-label"><?= e($pt['label']) ?></span>
                <strong class="adm-pending-count"><?= (int)$pt['count'] ?></strong>
              </a>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="panel adm-section-card">
          <div class="adm-section-head">
            <div>
              <span class="eyebrow">AUDIT TRAIL</span>
              <h2>Recent admin actions</h2>
            </div>
            <a class="text-link" href="<?= url('admin', ['tab' => 'audit']) ?>">View all →</a>
          </div>
          <?php if (!$logs): ?>
            <p class="muted" style="margin:0;">No recent administrator actions recorded.</p>
          <?php else: ?>
            <div class="stack" style="gap:8px;">
              <?php foreach ($logs as $lg): ?>
                <div class="list-row">
                  <div>
                    <b><?= e(status_label((string)$lg['action'])) ?></b>
                    <small><?= e($lg['actor'] ?: $admin['name']) ?><?= !empty($lg['entity_type']) ? ' · ' . e($lg['entity_type']) . (!empty($lg['entity_id']) ? ' #' . (int)$lg['entity_id'] : '') : '' ?></small>
                  </div>
                  <small class="muted"><?= e(substr((string)$lg['created_at'], 0, 16)) ?> UTC</small>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>

      <section class="panel adm-section-card">
        <div class="adm-section-head">
          <div>
            <span class="eyebrow">STAFF CREDENTIALS</span>
            <h2>Account</h2>
          </div>
          <form method="post" action="<?= url('logout') ?>" style="margin:0;">
            <?= csrf() ?>
            <button type="submit" class="button small danger-outline">Log out</button>
          </form>
        </div>

        <div class="adm-account-grid">
          <div class="up-meta-card">
            <h3>Staff Contact</h3>
            <div class="up-info-list">
              <div class="up-info-row">
                <span class="up-info-icon" aria-hidden="true">✉</span>
                <div class="up-info-body">
                  <span class="up-info-label">OFFICIAL EMAIL</span>
                  <span class="up-info-val"><?= e($admin['email']) ?></span>
                </div>
              </div>
              <div class="up-info-row">
                <span class="up-info-icon" aria-hidden="true">☎</span>
                <div class="up-info-body">
                  <span class="up-info-label">PHONE</span>
                  <span class="up-info-val"><?= e($phone !== '' ? $phone : 'Not set — add in Edit Profile') ?></span>
                </div>
              </div>
            </div>
          </div>

          <div class="up-meta-card">
            <h3>Change password</h3>
            <form method="post" action="<?= url('profile') ?>" class="stack">
              <?= csrf() ?>
              <input type="hidden" name="op" value="password_change">
              <?= field('Current password', 'current_password', '', 'password', 'required autocomplete="current-password"') ?>
              <div class="form-grid">
                <?= field('New password', 'new_password', '', 'password', 'required autocomplete="new-password"') ?>
                <?= field('Confirm new password', 'confirm_password', '', 'password', 'required autocomplete="new-password"') ?>
              </div>
              <button class="button small outline">Update Password</button>
            </form>
          </div>
        </div>
      </section>
    </section>
    <?php
}
