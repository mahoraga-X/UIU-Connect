<?php
declare(strict_types=1);

require_once __DIR__ . '/connection-service.php';
require_once __DIR__ . '/alumni-profile-service.php';

/**
 * Dual-mode Alumni Profile aligned with UIU Connect's signature `.up-layout` portfolio design:
 *  - Uses the site's sticky left sidebar + tabbed main workspace so the interface stays cohesive,
 *    while adding an Alumni cover banner, batch/company metadata, post audience controls, and Jobs & Mentorship.
 *  - Account/privacy/password/logout controls live in Settings and privacy (`?page=settings`).
 *  - Alumni can generate & download their Harvard CV from the sidebar button and CV tab.
 */
function render_alumni_profile(array $viewer, int $targetId): void {
    $viewerId = (int)$viewer['id'];
    $bundle = load_alumni_profile_bundle($targetId, $viewer);
    if (!$bundle) {
        echo '<section class="restricted"><h1>Alumni profile unavailable</h1><p class="muted">This member profile could not be found.</p><a class="button" href="' . url('network') . '">Back to network</a></section>';
        return;
    }
    if (!empty($bundle['restricted'])) {
        echo '<section class="restricted"><h1>Profile unavailable</h1><p class="muted">You cannot view this profile.</p><a class="button" href="' . url('network') . '">Back to network</a></section>';
        return;
    }

    $isOwner = $bundle['is_owner'];
    $viewerIsAdmin = $bundle['viewer_is_admin'];
    $owner = $bundle['user'];
    $prof = $bundle['profile'];
    $connRow = $bundle['connection_row'];

    $photoUrl = alumni_media_src($prof['photo_path'] ?? null, $targetId, 'photo');
    $coverUrl = alumni_media_src($prof['cover_path'] ?? null, $targetId, 'cover');
    $initial = mb_strtoupper(mb_substr($owner['name'], 0, 1));

    $dept = trim((string)($prof['department'] ?? ''));
    $batch = !empty($prof['graduation_year']) ? 'Class of ' . (int)$prof['graduation_year'] : '';
    $jobTitle = trim((string)($prof['current_role'] ?? ''));
    $company = trim((string)($prof['company'] ?? ''));
    $industry = trim((string)($prof['industry'] ?? ''));
    $location = trim((string)($prof['location'] ?? ''));

    $roleHeadline = trim(implode(' · ', array_filter([
        $jobTitle !== '' && $company !== '' ? ($jobTitle . ' at ' . $company) : ($jobTitle ?: $company),
        $dept,
    ]))) ?: 'UIU Alumni Member';

    $deptBatchText = trim(implode(' · ', array_filter([$dept, $batch]))) ?: 'UIU Graduate';
    $sidebarBioText = trim((string)($prof['bio'] ?? ''));
    $availLabel = $batch !== '' ? 'Alumni · ' . $batch : ($industry !== '' ? 'Alumni · ' . $industry : 'Verified UIU Alumni');

    $allowedTabs = $isOwner
        ? ['posts', 'about', 'opportunities', 'connections', 'cv', 'edit']
        : ['posts', 'about'];
    $rawTab = (string)($_GET['tab'] ?? 'posts');
    if ($rawTab === 'activity' || $rawTab === 'overview') {
        $rawTab = $rawTab === 'overview' ? 'about' : 'posts';
    } elseif ($rawTab === 'account') {
        $rawTab = 'cv';
    }
    $activeTab = in_array($rawTab, $allowedTabs, true) ? $rawTab : 'posts';

    $profileConnState = 'none';
    if ($connRow) {
        if ($connRow['status'] === 'pending') {
            $profileConnState = ((int)$connRow['requester_id'] === $viewerId) ? 'pending_outgoing' : 'pending_incoming';
        } else {
            $profileConnState = (string)$connRow['status'];
        }
    }

    $socialLinks = array_filter([
        'github' => ['url' => (string)($prof['github_url'] ?? ''), 'label' => 'GitHub', 'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.57.11.78-.25.78-.55 0-.27-.01-1.17-.02-2.13-3.2.7-3.88-1.36-3.88-1.36-.52-1.33-1.28-1.68-1.28-1.68-1.05-.72.08-.71.08-.71 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.68 0-1.25.45-2.28 1.18-3.08-.12-.29-.51-1.46.11-3.04 0 0 .97-.31 3.16 1.18a10.9 10.9 0 0 1 5.76 0c2.19-1.49 3.16-1.18 3.16-1.18.62 1.58.23 2.75.11 3.04.74.8 1.18 1.83 1.18 3.08 0 4.41-2.69 5.39-5.25 5.67.41.36.78 1.06.78 2.15 0 1.55-.01 2.8-.01 3.18 0 .31.21.67.79.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z"/></svg>'],
        'linkedin' => ['url' => (string)($prof['linkedin_url'] ?? ''), 'label' => 'LinkedIn', 'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4.98 3.5C4.98 4.88 3.87 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1s2.48 1.12 2.48 2.5zM.5 8.5h4V23h-4V8.5zm7.5 0h3.8v2h.05c.53-1 1.83-2.05 3.77-2.05C19.65 8.45 21 11.1 21 14.55V23h-4v-7.45c0-1.78-.03-4.07-2.48-4.07-2.48 0-2.86 1.94-2.86 3.94V23H8V8.5z"/></svg>'],
        'x' => ['url' => (string)($prof['x_url'] ?? ''), 'label' => 'X', 'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2H21.5l-7.11 8.13L22.75 22h-6.55l-5.13-6.71L5.2 22H1.94l7.61-8.7L1.5 2h6.71l4.64 6.13L18.244 2zm-1.15 18h1.81L7.23 3.9H5.29L17.094 20z"/></svg>'],
        'facebook' => ['url' => (string)($prof['facebook_url'] ?? ''), 'label' => 'Facebook', 'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.87.24-1.46 1.5-1.46h1.6V4.95c-.28-.04-1.23-.12-2.34-.12-2.31 0-3.9 1.41-3.9 4v2.17H7.7v3h2.66v8h3.14z"/></svg>'],
        'website' => ['url' => (string)($prof['website_url'] ?? ''), 'label' => 'Website', 'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>'],
    ], static fn (array $item): bool => $item['url'] !== '');

    $postTypeLabels = [
        'general' => 'General update',
        'project_update' => 'Project update',
        'achievement' => 'Milestone',
        'question' => 'Question',
        'opportunity' => 'Opportunity',
    ];
    $postsCount = count($bundle['posts']);
    $connsCount = (int)$bundle['connections_count'];
    ?>
    <div class="up-strip">
      <a class="up-back" href="<?= url($viewerIsAdmin ? 'feed' : 'network') ?>">← Back to UIU Connect</a>
      <span class="up-member-id">Member ID #UN-<?= (int)$owner['id'] ?> · <?= $owner['status'] === 'active' ? 'Verified' : e(status_label($owner['status'])) ?> Alumni</span>
    </div>

    <div class="up-layout">
      <!-- Left Sticky Alumni Sidebar (Consistent with Site Portfolio Rhythm) -->
      <aside class="up-sidebar">
        <div class="up-portrait-wrap">
          <div class="up-portrait">
            <?php if ($photoUrl !== ''): ?>
              <img src="<?= e($photoUrl) ?>" alt="<?= e($owner['name']) ?>" class="al-sidebar-photo">
            <?php else: ?>
              <span><?= e($initial) ?></span>
            <?php endif; ?>
          </div>
        </div>

        <div class="up-identity">
          <div class="al-sidebar-name-row">
            <h1><?= e($owner['name']) ?></h1>
            <span class="al-badge" title="Verified UIU Graduate">Alumni</span>
          </div>
          <?php if ($isOwner): ?>
            <button type="button" data-tab-jump="edit" class="up-avail-edit" title="Edit Profile">Edit profile</button>
          <?php endif; ?>
          <div class="up-role-box">
            <p><?= e($roleHeadline) ?></p>
          </div>

          <div class="up-avail-wrap" id="profile-action-stack" data-profile-live="<?= (!$isOwner && !$viewerIsAdmin) ? '1' : '0' ?>" data-profile-id="<?= (int)$owner['id'] ?>" data-profile-name="<?= e($owner['name']) ?>" data-conn-id="<?= (int)($connRow['id'] ?? 0) ?>" data-conn-status="<?= e($profileConnState) ?>" data-csrf="<?= e($_SESSION['csrf_token'] ?? '') ?>">
            <div class="up-avail is-on">
              <span class="up-avail-dot"></span>
              <span><?= e($availLabel) ?></span>
            </div>

            <?php if ($viewerIsAdmin && !$isOwner): ?>
              <span class="pill active">✓ Connected · Admin</span>
            <?php elseif (!$isOwner && $viewer['status'] === 'active'): ?>
              <div id="profile-conn-slot" class="up-conn-slot">
                <?php if (!$connRow || in_array($connRow['status'], ['cancelled', 'rejected'], true)): ?>
                  <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1" data-conn-name="<?= e($owner['name']) ?>">
                    <?= csrf() ?><input type="hidden" name="op" value="request"><input type="hidden" name="target_id" value="<?= $owner['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                    <button class="up-conn-pill-btn is-primary">Connect</button>
                  </form>
                <?php elseif ($connRow['status'] === 'accepted'): ?>
                  <div class="up-conn-menu-wrap" id="up-conn-menu-wrap">
                    <button type="button" class="up-conn-pill-btn up-conn-btn" id="up-conn-menu-btn" aria-haspopup="menu" aria-expanded="false" aria-controls="up-conn-menu">
                      <span>✓ Connected</span><span aria-hidden="true">▾</span>
                    </button>
                    <div class="up-conn-menu" id="up-conn-menu" role="menu" aria-label="Connection actions" hidden>
                      <form method="post" action="<?= url('network') ?>" class="js-confirm-action" data-confirm-title="Disconnect from <?= e($owner['name']) ?>?" data-confirm-message="You will be removed from each other's connections list." data-confirm-ok="Disconnect" data-confirm-tone="warn">
                        <?= csrf() ?><input type="hidden" name="op" value="disconnect"><input type="hidden" name="id" value="<?= (int)$connRow['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                        <button type="submit" role="menuitem" class="up-conn-menu-item">Disconnect</button>
                      </form>
                      <form method="post" action="<?= url('network') ?>" class="js-confirm-action" data-confirm-title="Block <?= e($owner['name']) ?>?" data-confirm-message="You will disconnect and neither of you can view each other's profile or message." data-confirm-ok="Block" data-confirm-tone="danger">
                        <?= csrf() ?><input type="hidden" name="op" value="block"><input type="hidden" name="target_id" value="<?= $owner['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                        <button type="submit" role="menuitem" class="up-conn-menu-item is-danger">Block</button>
                      </form>
                      <button type="button" role="menuitem" class="up-conn-menu-item is-warn" id="up-open-report-btn">Report</button>
                    </div>
                  </div>
                <?php elseif ((int)$connRow['requester_id'] !== $viewerId): ?>
                  <div class="up-conn-split">
                    <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1" data-conn-name="<?= e($owner['name']) ?>">
                      <?= csrf() ?><input type="hidden" name="op" value="accept"><input type="hidden" name="id" value="<?= (int)$connRow['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                      <button class="up-conn-pill-btn is-primary">Accept</button>
                    </form>
                    <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1">
                      <?= csrf() ?><input type="hidden" name="op" value="reject"><input type="hidden" name="id" value="<?= (int)$connRow['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                      <button class="up-conn-pill-btn">Decline</button>
                    </form>
                  </div>
                <?php else: ?>
                  <div class="up-conn-split">
                    <span class="pill pending">Pending</span>
                    <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1">
                      <?= csrf() ?><input type="hidden" name="op" value="cancel"><input type="hidden" name="id" value="<?= (int)$connRow['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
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
            <?php if ($bundle['can_view_connections']): ?>
              <a href="<?= url('connections', ['id' => $owner['id']]) ?>" class="up-gh-stat-link"><strong id="profile-conn-count"><?= $connsCount ?></strong> <?= $connsCount === 1 ? 'connection' : 'connections' ?></a>
            <?php else: ?>
              <span class="up-gh-stat-link"><strong id="profile-conn-count"><?= $connsCount ?></strong> <?= $connsCount === 1 ? 'connection' : 'connections' ?></span>
            <?php endif; ?>
            <span class="up-gh-dot" aria-hidden="true">·</span>
            <button type="button" data-tab-jump="posts" class="up-gh-stat-link"><strong><?= $postsCount ?></strong> <?= $postsCount === 1 ? 'post' : 'posts' ?></button>
          </div>
          <?php if ($isOwner && count($bundle['pending_incoming']) > 0): ?>
            <div class="up-gh-work-list">
              <button type="button" data-tab-jump="connections" class="up-gh-stat-link">
                <span><strong><?= count($bundle['pending_incoming']) ?></strong> pending <?= count($bundle['pending_incoming']) === 1 ? 'request' : 'requests' ?></span>
              </button>
            </div>
          <?php endif; ?>
        </div>

        <div class="up-divider"></div>

        <div class="up-info-list">
          <div class="up-info-row">
            <span class="up-info-icon" aria-hidden="true">🎓</span>
            <div class="up-info-body">
              <span class="up-info-label">DEPARTMENT &amp; BATCH</span>
              <span class="up-info-val"><?= e($deptBatchText) ?></span>
            </div>
          </div>

          <?php if ($company !== '' || $location !== ''): ?>
            <div class="up-info-row">
              <span class="up-info-icon" aria-hidden="true">💼</span>
              <div class="up-info-body">
                <span class="up-info-label">ORGANIZATION</span>
                <span class="up-info-val"><?= e(trim(implode(' · ', array_filter([$company, $location])))) ?></span>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($bundle['can_view_contact']): ?>
            <?php if (!empty($owner['email'])): ?>
              <div class="up-info-row">
                <span class="up-info-icon" aria-hidden="true">✉</span>
                <div class="up-info-body">
                  <span class="up-info-label">EMAIL</span>
                  <span class="up-info-val"><?= e($owner['email']) ?></span>
                </div>
              </div>
            <?php endif; ?>
            <?php if (!empty($prof['phone'])): ?>
              <div class="up-info-row">
                <span class="up-info-icon" aria-hidden="true">☎</span>
                <div class="up-info-body">
                  <span class="up-info-label">PHONE</span>
                  <span class="up-info-val"><?= e($prof['phone']) ?></span>
                </div>
              </div>
            <?php endif; ?>
          <?php else: ?>
            <div class="up-info-row">
              <span class="up-info-icon" aria-hidden="true">🔒</span>
              <div class="up-info-body">
                <span class="up-info-label">CONTACT DETAILS</span>
                <span class="up-info-val">Restricted by privacy</span>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <div class="up-divider"></div>

        <?php if ($socialLinks || $isOwner): ?>
          <div class="up-social-strip" aria-label="Social links">
            <?php if ($socialLinks): ?>
              <?php foreach ($socialLinks as $sl): ?>
                <a class="up-social-btn" href="<?= e($sl['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($sl['label']) ?>" aria-label="<?= e($sl['label']) ?>"><?= $sl['svg'] ?></a>
              <?php endforeach; ?>
            <?php elseif ($isOwner): ?>
              <button type="button" data-tab-jump="edit" class="up-social-btn up-social-add" title="Add social links in Edit Profile" aria-label="Add social links in Edit Profile">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
              </button>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="up-action-stack">
          <?php if (!$isOwner && !$viewerIsAdmin && $viewer['status'] === 'active'): ?>
            <form method="post" action="<?= url('messages') ?>">
              <?= csrf() ?>
              <input type="hidden" name="op" value="start_direct">
              <input type="hidden" name="target_id" value="<?= $owner['id'] ?>">
              <button class="button full">Message <?= e(explode(' ', trim((string)$owner['name']))[0]) ?></button>
            </form>
          <?php elseif ($isOwner): ?>
            <a class="button full" href="<?= url('cv') ?>">Generate CV</a>
            <a class="button outline full" href="<?= url('jobs') ?>">Post a Job</a>
            <button type="button" data-tab-jump="edit" class="button soft full">Edit Profile</button>
          <?php endif; ?>
        </div>
      </aside>

      <!-- Right Main Container -->
      <main class="up-main">
        <!-- Alumni Cover Banner integrated cleanly into site's .up-main panel -->
        <div class="al-cover-banner <?= $coverUrl !== '' ? 'has-cover' : '' ?>">
          <?php if ($coverUrl !== ''): ?>
            <img src="<?= e($coverUrl) ?>" alt="<?= e($owner['name']) ?> cover banner" class="al-cover-img">
          <?php endif; ?>
          <div class="al-cover-scrim" aria-hidden="true"></div>
          <div class="al-cover-caption">
            <span class="al-badge">UIU ALUMNI</span>
            <span><?= e($deptBatchText) ?><?= $company !== '' ? ' · ' . e($company) : '' ?></span>
          </div>
        </div>

        <div class="up-topbar">
          <span class="up-topbar-role">Alumni Profile</span>
          <nav aria-label="Alumni profile sections" class="up-tabs">
            <button type="button" data-tab="posts" aria-selected="<?= $activeTab === 'posts' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'posts' ? 'is-active' : '' ?>"><?= $isOwner ? 'My Posts' : 'Posts' ?></button>
            <button type="button" data-tab="about" aria-selected="<?= $activeTab === 'about' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'about' ? 'is-active' : '' ?>">About</button>
            <?php if ($isOwner): ?>
              <button type="button" data-tab="opportunities" aria-selected="<?= $activeTab === 'opportunities' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'opportunities' ? 'is-active' : '' ?>">Jobs &amp; Mentorship</button>
              <button type="button" data-tab="connections" aria-selected="<?= $activeTab === 'connections' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'connections' ? 'is-active' : '' ?>">Connections</button>
              <button type="button" data-tab="cv" aria-selected="<?= $activeTab === 'cv' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'cv' ? 'is-active' : '' ?>">CV</button>
            <?php endif; ?>
          </nav>
        </div>

        <!-- TAB 1: Posts (with per-post audience controls for Owner) -->
        <section id="panel-posts" class="up-panel" <?= $activeTab !== 'posts' ? 'hidden' : '' ?>>
          <header class="up-section-head">
            <div class="up-section-row">
              <div>
                <h2><?= $isOwner ? 'My Posts' : 'Posts' ?></h2>
                <div class="up-underline"></div>
              </div>
              <span class="pill accent"><?= $postsCount ?> <?= $postsCount === 1 ? 'post' : 'posts' ?></span>
            </div>
            <p class="up-lead">
              <?= $isOwner ? 'Publish updates and control who sees each post.' : 'Updates shared by ' . e($owner['name']) . ' visible under privacy settings.' ?>
            </p>
          </header>

          <?php if ($isOwner && $owner['status'] === 'active'): ?>
            <div class="up-meta-card">
              <form method="post" enctype="multipart/form-data" action="<?= url('feed') ?>" class="stack">
                <?= csrf() ?>
                <input type="hidden" name="return_to" value="profile">
                <textarea name="content" maxlength="4000" placeholder="Share a career milestone, hiring circular, or insight with UIU Connect..."></textarea>
                <div class="composer-bar" style="border-top:0;padding-top:0;">
                  <div class="composer-inputs">
                    <select name="post_type" aria-label="Post category">
                      <option value="general">General update</option>
                      <option value="opportunity">Job / Opportunity</option>
                      <option value="achievement">Milestone</option>
                      <option value="project_update">Project update</option>
                      <option value="question">Question</option>
                    </select>
                    <select name="visibility" aria-label="Post audience">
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

          <?php if (!$bundle['posts']): ?>
            <div class="up-empty">
              <p class="muted" style="margin:0;">
                <?= $isOwner ? 'You have not shared any posts yet.' : 'No posts are visible under current privacy settings.' ?>
              </p>
            </div>
          <?php else: ?>
            <div class="stack">
              <?php foreach ($bundle['posts'] as $ap):
                  $apLabel = $postTypeLabels[$ap['post_type']] ?? status_label((string)$ap['post_type']);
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
                    <?php if ($isOwner): ?>
                      <form method="post" action="<?= url('feed') ?>" class="inline-form">
                        <?= csrf() ?><input type="hidden" name="op" value="edit_privacy"><input type="hidden" name="id" value="<?= (int)$ap['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= (int)$owner['id'] ?>">
                        <select name="visibility" aria-label="Post audience" class="al-aud-select">
                          <option value="signed_in_users" <?= ($ap['visibility'] ?? '') === 'signed_in_users' ? 'selected' : '' ?>>🌐 Public</option>
                          <option value="connections_only" <?= ($ap['visibility'] ?? '') === 'connections_only' ? 'selected' : '' ?>>👥 Connections</option>
                          <option value="limited" <?= ($ap['visibility'] ?? '') === 'limited' ? 'selected' : '' ?>>🔒 Only me</option>
                        </select>
                        <button class="button small outline">Update audience</button>
                      </form>
                    <?php else: ?>
                      <a class="text-link" href="<?= url('post', ['id' => (int)$ap['id']]) ?>">Open post →</a>
                    <?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <!-- TAB 2: About (Bio with clean empty rewrite box -> Work Experience -> Education -> Skills) -->
        <section id="panel-about" class="up-panel" <?= $activeTab !== 'about' ? 'hidden' : '' ?>>
          <header class="up-section-head">
            <div class="up-section-row">
              <div>
                <h2>About</h2>
                <div class="up-underline"></div>
              </div>
              <?php if ($isOwner): ?>
                <div class="inline-form">
                  <button type="button" data-tab-jump="cv" class="button small outline">View Digital CV</button>
                  <a class="button small" href="<?= url('cv', ['format' => 'pdf']) ?>">Download CV</a>
                </div>
              <?php endif; ?>
            </div>
          </header>

          <div class="up-bio-card">
            <div class="up-bio-head">
              <span class="up-callout-title">BIO</span>
              <?php if ($isOwner): ?>
                <button id="edit-bio-btn" type="button" class="button small outline" data-empty-rewrite="1">✎ Edit Bio</button>
              <?php endif; ?>
            </div>
            <p id="bio-display" class="up-bio-text">
              <?= $sidebarBioText !== '' ? content($sidebarBioText) : ($isOwner ? 'Tell visitors about your career after UIU, domain focus, and mentoring interests.' : 'No bio added yet.') ?>
            </p>
            <?php if ($isOwner): ?>
              <form id="bio-editor" method="post" action="<?= url('profile') ?>" hidden class="stack">
                <?= csrf() ?>
                <input type="hidden" name="op" value="update_bio">
                <textarea id="bio-textarea" name="bio" rows="3" maxlength="3000" aria-label="Edit your bio" placeholder="Write a new bio..."></textarea>
                <div class="inline-form" style="justify-content:flex-end;">
                  <button id="cancel-bio-btn" type="button" class="button small outline">Cancel</button>
                  <button type="submit" class="button small">Save Bio</button>
                </div>
              </form>
            <?php endif; ?>
          </div>

          <div class="up-timeline-block">
            <div class="up-section-row">
              <div class="up-block-title">
                <span class="up-info-icon" aria-hidden="true">💼</span>
                <h3>Work Experience</h3>
              </div>
              <?php if ($isOwner): ?>
                <details class="up-inline-add">
                  <summary class="button small outline">+ Add Work</summary>
                  <form method="post" action="<?= url('profile') ?>" class="stack up-inline-drawer">
                    <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="experience"><input type="hidden" name="return_tab" value="about">
                    <div class="form-grid">
                      <?= field('Role / Title', 'title', '', 'text', 'required placeholder="Senior Software Engineer"') ?>
                      <?= field('Company & Duration', 'organization', '', 'text', 'required placeholder="Cefalo · 2022 — Present"') ?>
                    </div>
                    <label>Responsibilities &amp; Impact<textarea name="description" required maxlength="3000"></textarea></label>
                    <button class="button small">Save Work</button>
                  </form>
                </details>
              <?php endif; ?>
            </div>

            <div class="up-timeline">
              <div aria-hidden="true" class="up-timeline-line"></div>
              <?php if ($bundle['experience']): ?>
                <?php foreach ($bundle['experience'] as $ex): ?>
                  <div class="up-timeline-entry">
                    <span aria-hidden="true" class="up-timeline-dot"><span></span></span>
                    <div class="up-timeline-content">
                      <div class="form-end">
                        <h4><?= e($ex['title']) ?></h4>
                        <?php if ($isOwner): ?>
                          <form method="post" action="<?= url('profile') ?>">
                            <?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="experience"><input type="hidden" name="return_tab" value="about"><input type="hidden" name="id" value="<?= (int)$ex['id'] ?>">
                            <button class="link-button">Remove</button>
                          </form>
                        <?php endif; ?>
                      </div>
                      <p class="up-timeline-primary"><?= e($ex['organization']) ?></p>
                      <?php if (!empty($ex['description'])): ?><p class="up-timeline-detail"><?= content($ex['description']) ?></p><?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="up-timeline-entry">
                  <span aria-hidden="true" class="up-timeline-dot"><span></span></span>
                  <div class="up-timeline-content">
                    <h4><?= e($jobTitle !== '' ? $jobTitle : 'Current Career Position') ?></h4>
                    <p class="up-timeline-primary"><?= e($company !== '' ? $company : 'UIU Alumni Network') ?></p>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>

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
                    <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="education"><input type="hidden" name="return_tab" value="about">
                    <?= field('Institution', 'institution', '', 'text', 'required placeholder="United International University"') ?>
                    <div class="form-grid">
                      <?= field('Program / Degree', 'program', '', 'text', 'required placeholder="B.Sc. in CSE"') ?>
                      <?= field('Year / Batch', 'year', '', 'text', 'required placeholder="2018 — 2022"') ?>
                    </div>
                    <label>Details<textarea name="details" maxlength="3000"></textarea></label>
                    <button class="button small">Save Education</button>
                  </form>
                </details>
              <?php endif; ?>
            </div>

            <div class="up-timeline">
              <div aria-hidden="true" class="up-timeline-line"></div>
              <?php if ($bundle['education']): ?>
                <?php foreach ($bundle['education'] as $ed): ?>
                  <div class="up-timeline-entry">
                    <span aria-hidden="true" class="up-timeline-dot"><span></span></span>
                    <div class="up-timeline-content">
                      <div class="form-end">
                        <h4><?= e($ed['institution']) ?></h4>
                        <?php if ($isOwner): ?>
                          <form method="post" action="<?= url('profile') ?>">
                            <?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="education"><input type="hidden" name="return_tab" value="about"><input type="hidden" name="id" value="<?= (int)$ed['id'] ?>">
                            <button class="link-button">Remove</button>
                          </form>
                        <?php endif; ?>
                      </div>
                      <span class="up-mono-tag"><?= e($ed['year'] ?: 'Dates not specified') ?></span>
                      <?php if (!empty($ed['program'])): ?><p class="up-timeline-primary"><?= e($ed['program']) ?></p><?php endif; ?>
                      <?php if (!empty($ed['details'])): ?><p class="up-timeline-detail"><?= content($ed['details']) ?></p><?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="up-timeline-entry">
                  <span aria-hidden="true" class="up-timeline-dot"><span></span></span>
                  <div class="up-timeline-content">
                    <h4>United International University</h4>
                    <span class="up-mono-tag"><?= e($batch !== '' ? $batch : 'UIU Graduate') ?></span>
                    <p class="up-timeline-primary"><?= e($dept !== '' ? $dept : 'UIU Alumni') ?></p>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="up-timeline-block">
            <div class="up-meta-grid">
              <div class="up-meta-card">
                <h3>Skills</h3>
                <?php if ($bundle['skills']): ?>
                  <div class="tag-list" style="margin-bottom:<?= $isOwner ? '10px' : '0' ?>;">
                    <?php foreach ($bundle['skills'] as $sk): ?>
                      <?php if ($isOwner): ?>
                        <form method="post" action="<?= url('profile') ?>" style="margin:0;">
                          <?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="skill"><input type="hidden" name="return_tab" value="about"><input type="hidden" name="value" value="<?= e($sk) ?>">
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
                    <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="skill"><input type="hidden" name="return_tab" value="about">
                    <input name="value" required maxlength="100" placeholder="System Design, Python, Cloud...">
                    <button class="button small">Add skill</button>
                  </form>
                <?php endif; ?>
              </div>

              <?php if (!$isOwner && ($bundle['jobs_posted'] || $bundle['research_posted'])): ?>
                <div class="up-meta-card">
                  <h3>Open Opportunities Shared</h3>
                  <div class="stack" style="gap:8px;">
                    <?php foreach (array_slice($bundle['jobs_posted'], 0, 4) as $jp): ?>
                      <div class="form-end">
                        <span><strong><?= e($jp['title']) ?></strong> · <?= e($jp['organization']) ?></span>
                        <?php if (!$viewerIsAdmin): ?><a class="text-link" href="<?= url('jobs', ['apply_id' => (int)$jp['id']]) ?>">Apply →</a><?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                    <?php foreach (array_slice($bundle['research_posted'], 0, 3) as $rp): ?>
                      <div class="form-end">
                        <span><strong><?= e($rp['title']) ?></strong></span>
                        <?php if (!$viewerIsAdmin): ?><a class="text-link" href="<?= url('research', ['apply_id' => (int)$rp['id']]) ?>">Open →</a><?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </section>

        <?php if ($isOwner): ?>
          <!-- TAB 3: Jobs & Mentorship (Alumni existing features) -->
          <section id="panel-opportunities" class="up-panel" <?= $activeTab !== 'opportunities' ? 'hidden' : '' ?>>
            <header class="up-section-head">
              <div class="up-section-row">
                <div>
                  <h2>Jobs &amp; Mentorship</h2>
                  <div class="up-underline"></div>
                </div>
                <div class="inline-form">
                  <a class="button small" href="<?= url('jobs') ?>">＋ Post a Job</a>
                  <a class="button small outline" href="<?= url('applications') ?>">Review Applicants</a>
                </div>
              </div>
              <p class="up-lead">Manage your job circulars, research collaborations, and student project mentorship invitations.</p>
            </header>

            <div class="up-meta-card" style="margin-bottom:16px;">
              <h3>Job Postings (<?= count($bundle['jobs_posted']) ?>)</h3>
              <?php if (!$bundle['jobs_posted']): ?>
                <p class="muted small-text" style="margin:0;">You have not posted any job openings yet. Share roles from the Jobs tab.</p>
              <?php else: ?>
                <div class="stack" style="gap:10px;">
                  <?php foreach ($bundle['jobs_posted'] as $jp): ?>
                    <div class="list-row">
                      <div>
                        <b><?= e($jp['title']) ?> · <?= e($jp['organization']) ?></b>
                        <small><?= e(status_label($jp['work_mode'])) ?> · <?= (int)$jp['applicant_count'] ?> applicants · <?= e(status_label($jp['status'])) ?></small>
                      </div>
                      <a class="button small outline" href="<?= url('applications') ?>">Applicants</a>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>

            <div class="up-meta-card">
              <div class="form-end" style="margin-bottom:10px;">
                <h3 style="margin:0;">Project Mentorship &amp; Research Offers</h3>
                <a class="text-link" href="<?= url('research') ?>">Research Hub →</a>
              </div>
              <?php if ($bundle['mentor_invites']): ?>
                <p class="up-mono-tag" style="margin-bottom:8px;">Pending Mentorship Invitations</p>
                <div class="stack" style="gap:8px;margin-bottom:14px;">
                  <?php foreach ($bundle['mentor_invites'] as $mi): ?>
                    <div class="list-row">
                      <div>
                        <b><?= e($mi['project_title']) ?></b>
                        <small>Invited by <a class="text-link" href="<?= url('profile', ['id' => (int)$mi['inviter_id']]) ?>"><?= e($mi['inviter_name']) ?></a><?= !empty($mi['message']) ? ' · "' . e($mi['message']) . '"' : '' ?></small>
                      </div>
                      <div class="inline-form">
                        <form method="post" action="<?= url('profile') ?>"><?= csrf() ?><input type="hidden" name="op" value="mentor_decision"><input type="hidden" name="id" value="<?= (int)$mi['id'] ?>"><input type="hidden" name="decision" value="accepted"><button class="button small">Accept</button></form>
                        <form method="post" action="<?= url('profile') ?>"><?= csrf() ?><input type="hidden" name="op" value="mentor_decision"><input type="hidden" name="id" value="<?= (int)$mi['id'] ?>"><input type="hidden" name="decision" value="declined"><button class="button small outline">Decline</button></form>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if ($bundle['mentored_projects']): ?>
                <p class="up-mono-tag" style="margin-bottom:8px;">Mentored Projects (<?= count($bundle['mentored_projects']) ?>)</p>
                <div class="stack" style="gap:8px;margin-bottom:14px;">
                  <?php foreach ($bundle['mentored_projects'] as $mp): ?>
                    <div class="list-row">
                      <div><b><?= e($mp['title']) ?></b><small>Led by <?= e($mp['owner_name']) ?></small></div>
                      <a class="button small outline" href="<?= url('projects') ?>">Open</a>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if ($bundle['research_posted']): ?>
                <p class="up-mono-tag" style="margin-bottom:8px;">Research Opportunities (<?= count($bundle['research_posted']) ?>)</p>
                <div class="stack" style="gap:8px;">
                  <?php foreach ($bundle['research_posted'] as $rp): ?>
                    <div class="list-row">
                      <div><b><?= e($rp['title']) ?></b><small><?= e($rp['area'] ?: 'Research') ?> · <?= (int)$rp['applicant_count'] ?> applicants</small></div>
                      <a class="button small outline" href="<?= url('applications') ?>">Applicants</a>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php elseif (!$bundle['mentor_invites'] && !$bundle['mentored_projects']): ?>
                <p class="muted small-text" style="margin:0;">Student project mentorship invitations and research offers you post appear here.</p>
              <?php endif; ?>
            </div>
          </section>

          <!-- TAB 4: Connections & Requests -->
          <section id="panel-connections" class="up-panel" <?= $activeTab !== 'connections' ? 'hidden' : '' ?>>
            <header class="up-section-head">
              <div class="up-section-row">
                <div>
                  <h2>Connections &amp; Requests</h2>
                  <div class="up-underline"></div>
                </div>
                <a class="button small outline" href="<?= url('connections', ['id' => (int)$owner['id']]) ?>">View All Connections</a>
              </div>
            </header>

            <div class="up-meta-card" style="margin-bottom:16px;">
              <h3>Incoming Requests (<?= count($bundle['pending_incoming']) ?>)</h3>
              <?php if (!$bundle['pending_incoming']): ?>
                <p class="muted small-text" style="margin:0;">No pending connection requests.</p>
              <?php else: ?>
                <div class="stack" style="gap:10px;">
                  <?php foreach ($bundle['pending_incoming'] as $ir): ?>
                    <div class="list-row">
                      <div>
                        <b><a class="text-link" href="<?= url('profile', ['id' => (int)$ir['requester_id']]) ?>"><?= e($ir['requester_name']) ?></a></b>
                        <small><?= e(ucfirst($ir['requester_role'])) ?><?= $ir['subtitle'] !== '' ? ' · ' . e($ir['subtitle']) : '' ?></small>
                      </div>
                      <div class="inline-form">
                        <form method="post" action="<?= url('network') ?>"><?= csrf() ?><input type="hidden" name="op" value="accept"><input type="hidden" name="id" value="<?= (int)$ir['connection_id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= (int)$owner['id'] ?>"><button class="button small">Accept</button></form>
                        <form method="post" action="<?= url('network') ?>"><?= csrf() ?><input type="hidden" name="op" value="reject"><input type="hidden" name="id" value="<?= (int)$ir['connection_id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= (int)$owner['id'] ?>"><button class="button small outline">Decline</button></form>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>

            <div class="up-meta-card">
              <h3>Your Network (<?= $connsCount ?>)</h3>
              <?php if (!$bundle['connections_list']): ?>
                <p class="muted small-text" style="margin:0;">No connections yet. <a class="text-link" href="<?= url('network') ?>">Discover UIU members →</a></p>
              <?php else: ?>
                <div class="stack" style="gap:8px;">
                  <?php foreach (array_slice($bundle['connections_list'], 0, 12) as $cMem): ?>
                    <div class="list-row">
                      <div>
                        <b><a class="text-link" href="<?= url('profile', ['id' => (int)$cMem['id']]) ?>"><?= e($cMem['name']) ?></a></b>
                        <small><?= e(ucfirst($cMem['role'])) ?> · <?= e($cMem['department'] ?? $cMem['alumni_department'] ?? $cMem['faculty_department'] ?? 'UIU') ?></small>
                      </div>
                      <form method="post" action="<?= url('messages') ?>" style="margin:0;">
                        <?= csrf() ?><input type="hidden" name="op" value="start_direct"><input type="hidden" name="target_id" value="<?= (int)$cMem['id'] ?>">
                        <button class="button small soft">Message</button>
                      </form>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </section>

          <!-- TAB 5: Harvard CV Generator (Account/Privacy moved to Settings and privacy) -->
          <section id="panel-cv" class="up-panel" <?= $activeTab !== 'cv' ? 'hidden' : '' ?>>
            <header class="up-section-head">
              <h2>Harvard CV Generator</h2>
              <div class="up-underline"></div>
              <p class="up-lead">Generate or download a formatted Harvard-style PDF CV directly from your saved alumni career details, experience, education, and skills.</p>
            </header>

            <div class="up-meta-grid">
              <div class="up-meta-card">
                <h3>Generate Alumni CV</h3>
                <p>Uses your verified UIU alumni role, company, work experience timeline, education history, and skills.</p>
                <div class="inline-form" style="margin-top:12px;">
                  <a class="button small" href="<?= url('cv') ?>">Open CV Studio</a>
                  <a class="button small outline" href="<?= url('cv', ['format' => 'pdf']) ?>">Download PDF</a>
                </div>
              </div>

              <div class="up-meta-card">
                <h3>Privacy &amp; Account Security</h3>
                <p class="muted small-text" style="margin-bottom:12px;">Manage who can view your contact details, posts, connections list, password, and notification preferences in Settings.</p>
                <a class="button small outline" href="<?= url('settings') ?>">Open Settings &amp; Privacy →</a>
              </div>
            </div>
          </section>

          <!-- TAB 6: Edit Profile (Opened via sidebar Edit button) -->
          <section id="panel-edit" class="up-panel" <?= $activeTab !== 'edit' ? 'hidden' : '' ?>>
            <header class="up-section-head">
              <h2>Edit Alumni Profile</h2>
              <div class="up-underline"></div>
              <p class="up-lead">Changes here update your alumni showcase and Harvard CV.</p>
            </header>

            <div class="up-meta-grid">
              <div class="up-meta-card">
                <h3>Core Alumni Details, Photo &amp; Cover</h3>
                <form method="post" enctype="multipart/form-data" class="stack" action="<?= url('profile') ?>">
                  <?= csrf() ?>
                  <div class="form-grid">
                    <?= field('Full name', 'name', $owner['name'], 'text', 'required maxlength="120"') ?>
                    <?= field('Department', 'department', $dept, 'text', 'placeholder="Computer Science & Engineering"') ?>
                    <?= field('Batch / Graduation year', 'graduation_year', (string)($prof['graduation_year'] ?? ''), 'number', 'min="1950" max="2100"') ?>
                    <?= field('Current role', 'current_role', $jobTitle, 'text', 'placeholder="Senior Software Engineer"') ?>
                    <?= field('Company', 'company', $company, 'text', 'placeholder="Cefalo Bangladesh"') ?>
                    <?= field('Industry', 'industry', $industry, 'text', 'placeholder="Software & Cloud"') ?>
                    <?= field('Location', 'location', $location, 'text', 'placeholder="Dhaka, Bangladesh"') ?>
                    <?= field('Phone', 'phone', (string)($prof['phone'] ?? ''), 'text', 'maxlength="40" placeholder="+880 1XXX-XXXXXX"') ?>
                  </div>
                  <div class="form-grid">
                    <label>Profile photo (JPG, PNG, WebP under 5 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
                    <label>Cover banner image (JPG, PNG, WebP under 5 MB)<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
                  </div>
                  <div class="form-grid">
                    <?= field('LinkedIn URL', 'linkedin_url', (string)($prof['linkedin_url'] ?? ''), 'url', 'placeholder="https://linkedin.com/in/username"') ?>
                    <?= field('GitHub URL', 'github_url', (string)($prof['github_url'] ?? ''), 'url', 'placeholder="https://github.com/username"') ?>
                    <?= field('Website URL', 'website_url', (string)($prof['website_url'] ?? ''), 'url', 'placeholder="https://yoursite.dev"') ?>
                    <?= field('X (Twitter) URL', 'x_url', (string)($prof['x_url'] ?? ''), 'url', 'placeholder="https://x.com/username"') ?>
                  </div>
                  <?= field('Facebook URL', 'facebook_url', (string)($prof['facebook_url'] ?? ''), 'url', 'placeholder="https://facebook.com/username"') ?>
                  <label>Summary / Bio<textarea name="bio" maxlength="3000"><?= e($sidebarBioText) ?></textarea></label>
                  <input type="hidden" name="connections_visibility" value="<?= e((string)($owner['connections_visibility'] ?? 'connected_people')) ?>">
                  <input type="hidden" name="contact_visibility" value="<?= e((string)($prof['contact_visibility'] ?? 'connections_only')) ?>">
                  <input type="hidden" name="posts_visibility" value="<?= e((string)($prof['posts_visibility'] ?? 'signed_in_users')) ?>">
                  <button class="button">Save Alumni Details</button>
                </form>
              </div>

              <div class="stack">
                <div class="up-meta-card">
                  <h3>Add Work Experience</h3>
                  <form method="post" action="<?= url('profile') ?>" class="stack">
                    <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="experience"><input type="hidden" name="return_tab" value="about">
                    <div class="form-grid">
                      <?= field('Role / Title', 'title', '', 'text', 'required') ?>
                      <?= field('Company & Dates', 'organization', '', 'text', 'required') ?>
                    </div>
                    <label>Responsibilities &amp; Impact<textarea name="description" required maxlength="3000"></textarea></label>
                    <button class="button small">Add Work</button>
                  </form>
                </div>
                <div class="up-meta-card">
                  <h3>Add Education</h3>
                  <form method="post" action="<?= url('profile') ?>" class="stack">
                    <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="education"><input type="hidden" name="return_tab" value="about">
                    <?= field('Institution', 'institution', '', 'text', 'required') ?>
                    <div class="form-grid">
                      <?= field('Program / Degree', 'program', '', 'text', 'required') ?>
                      <?= field('Year / Batch', 'year', '', 'text', 'required placeholder="2018 — 2022"') ?>
                    </div>
                    <label>Details (optional)<textarea name="details" maxlength="3000"></textarea></label>
                    <button class="button small">Add Education</button>
                  </form>
                </div>
              </div>
            </div>
          </section>
        <?php endif; ?>
      </main>
    </div>

    <?php if (!$isOwner && !$viewerIsAdmin && $viewer['status'] === 'active'): ?>
      <div id="up-report-modal" class="up-report-modal" role="dialog" aria-modal="true" aria-labelledby="up-report-title" hidden>
        <div class="up-report-card">
          <div class="up-report-head">
            <h3 id="up-report-title">Report <?= e($owner['name']) ?></h3>
            <button type="button" class="up-report-close" id="up-report-close" aria-label="Close report dialog">✕</button>
          </div>
          <p class="muted">Select the UIU Connect guideline reason that applies.</p>
          <form method="post" action="<?= url('network') ?>" class="up-report-form">
            <?= csrf() ?><input type="hidden" name="op" value="report_user"><input type="hidden" name="target_id" value="<?= $owner['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
            <div class="up-report-reasons">
              <?php foreach (UIU_REPORT_REASONS as $idx => $reasonOpt): ?>
                <label class="up-report-option"><input type="radio" name="reason" value="<?= e($reasonOpt) ?>" <?= $idx === 0 ? 'checked' : '' ?> required><span><?= e($reasonOpt) ?></span></label>
              <?php endforeach; ?>
            </div>
            <label class="up-report-details"><span>Additional details (optional)</span><textarea name="details" rows="3" maxlength="1000"></textarea></label>
            <div class="up-report-actions">
              <button type="button" class="button outline small" id="up-report-cancel">Cancel</button>
              <button type="submit" class="button small">Submit Report</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
    <?php
    if (function_exists('render_post_modals')) {
        render_post_modals();
    }
}
