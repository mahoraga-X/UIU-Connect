<?php
declare(strict_types=1);

require_once __DIR__ . '/connection-service.php';
require_once __DIR__ . '/faculty-profile-service.php';

/**
 * Dual-mode Academic Faculty Profile aligned with UIU Connect's signature `.up-layout`:
 *  - Own view: academic header (cover, photo, Faculty badge, designation, department, Edit Profile),
 *    About/Education/Experience/Research Interests/Projects & Honors/Office Hours, My Posts (audience settings),
 *    Connections & Requests, Mentorship & Research features, and Account (email, phone, privacy, password, logout).
 *  - Other users' view: academic profile with live Connect/Message status, privacy-gated posts & personal contact details,
 *    and zero edit/account controls.
 *  - Admin view: no Connect/Message buttons, shows all posts except "Only me".
 */
function render_faculty_profile(array $viewer, int $targetId): void {
    $viewerId = (int)$viewer['id'];
    $bundle = load_faculty_profile_bundle($targetId, $viewer);
    if (!$bundle) {
        echo '<section class="restricted"><h1>Faculty profile unavailable</h1><p class="muted">This member profile could not be found.</p><a class="button" href="' . url('network') . '">Back to network</a></section>';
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

    $photoUrl = faculty_media_src($prof['photo_path'] ?? null, $targetId, 'photo');
    $coverUrl = faculty_media_src($prof['cover_path'] ?? null, $targetId, 'cover');
    $initial = mb_strtoupper(mb_substr($owner['name'], 0, 1));

    $dept = trim((string)($prof['department'] ?? ''));
    $designation = trim((string)($prof['designation'] ?? '')) ?: 'Faculty Member';
    $qualifications = trim((string)($prof['qualifications'] ?? ''));
    $officeHours = trim((string)($prof['office_hours'] ?? ''));
    $roleHeadline = trim(implode(' · ', array_filter([$designation, $dept]))) ?: 'University Faculty';
    $sidebarBioText = trim((string)($prof['bio'] ?? ''));

    $facMap = [
        'accepting' => ['Accepting Research Students', true],
        'limited' => ['Limited Supervision Openings', true],
        'not_accepting' => ['Faculty Researcher', false],
    ];
    [$availLabel, $availOn] = $facMap[$prof['research_availability'] ?? 'limited'] ?? ['Faculty Researcher', false];

    $allowedTabs = $isOwner
        ? ['posts', 'about', 'opportunities', 'connections', 'account', 'edit']
        : ['posts', 'about'];
    $rawTab = (string)($_GET['tab'] ?? 'posts');
    if ($rawTab === 'activity' || $rawTab === 'projects') {
        $rawTab = $rawTab === 'activity' ? 'posts' : 'about';
    } elseif ($rawTab === 'cv') {
        $rawTab = $isOwner ? 'account' : 'about';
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
        'general' => 'Academic update',
        'project_update' => 'Lab / Project',
        'achievement' => 'Milestone',
        'question' => 'Discussion',
        'opportunity' => 'Opportunity',
    ];
    $postsCount = count($bundle['posts']);
    $connsCount = (int)$bundle['connections_count'];
    $resCount = count($bundle['research_posted']) + count($bundle['projects']);
    $achCount = count($bundle['achievements']);
    ?>
    <div class="up-strip">
      <a class="up-back" href="<?= url($viewerIsAdmin ? 'feed' : 'network') ?>">← Back to UIU Connect</a>
      <span class="up-member-id">Member ID #UN-<?= (int)$owner['id'] ?> · <?= $owner['status'] === 'active' ? 'Verified' : e(status_label($owner['status'])) ?> Faculty</span>
    </div>

    <div class="up-layout">
      <!-- Left Sticky Academic Sidebar -->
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
            <span class="al-badge" title="Verified UIU Faculty">Faculty</span>
          </div>
          <?php if ($isOwner): ?>
            <button type="button" data-tab-jump="edit" class="up-avail-edit" title="Edit Profile">Edit profile</button>
          <?php endif; ?>
          <div class="up-role-box">
            <p><?= e($roleHeadline) ?></p>
          </div>

          <div class="up-avail-wrap" id="profile-action-stack" data-profile-live="<?= (!$isOwner && !$viewerIsAdmin) ? '1' : '0' ?>" data-profile-id="<?= (int)$owner['id'] ?>" data-profile-name="<?= e($owner['name']) ?>" data-conn-id="<?= (int)($connRow['id'] ?? 0) ?>" data-conn-status="<?= e($profileConnState) ?>" data-csrf="<?= e($_SESSION['csrf_token'] ?? '') ?>">
            <div class="up-avail <?= $availOn ? 'is-on' : 'is-off' ?>">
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
          <?php if ($resCount > 0 || $achCount > 0): ?>
            <div class="up-gh-work-list" aria-label="Academic highlights">
              <?php if ($resCount > 0): ?>
                <button type="button" data-tab-jump="about" class="up-gh-stat-link">
                  <svg class="up-gh-ico up-gh-ico-res" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6"/><path d="M10 3v6l-4.5 7.5A2 2 0 0 0 7.2 20h9.6a2 2 0 0 0 1.7-3.5L14 9V3"/><path d="M7.5 15h9"/></svg>
                  <span><strong><?= $resCount ?></strong> research &amp; lab projects</span>
                </button>
              <?php endif; ?>
              <?php if ($achCount > 0): ?>
                <button type="button" data-tab-jump="about" class="up-gh-stat-link">
                  <svg class="up-gh-ico up-gh-ico-trophy" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                  <span><strong><?= $achCount ?></strong> <?= $achCount === 1 ? 'academic honor' : 'academic honors' ?></span>
                </button>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="up-divider"></div>

        <div class="up-info-list">
          <div class="up-info-row">
            <span class="up-info-icon" aria-hidden="true">🎓</span>
            <div class="up-info-body">
              <span class="up-info-label">DEPARTMENT</span>
              <span class="up-info-val"><?= e($dept !== '' ? $dept : 'UIU Faculty') ?></span>
            </div>
          </div>

          <?php if ($officeHours !== ''): ?>
            <div class="up-info-row">
              <span class="up-info-icon" aria-hidden="true">🕒</span>
              <div class="up-info-body">
                <span class="up-info-label">OFFICE HOURS</span>
                <span class="up-info-val"><?= e($officeHours) ?></span>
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
          <div class="up-social-strip" aria-label="Academic & social links">
            <?php if ($socialLinks): ?>
              <?php foreach ($socialLinks as $sl): ?>
                <a class="up-social-btn" href="<?= e($sl['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($sl['label']) ?>" aria-label="<?= e($sl['label']) ?>"><?= $sl['svg'] ?></a>
              <?php endforeach; ?>
            <?php elseif ($isOwner): ?>
              <button type="button" data-tab-jump="edit" class="up-social-btn up-social-add" title="Add links in Edit Profile" aria-label="Add links in Edit Profile">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
              </button>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="up-action-stack">
          <?php if (!$isOwner && !$viewerIsAdmin && $viewer['status'] === 'active'): ?>
            <form method="post" action="<?= url('messages') ?>">
              <?= csrf() ?><input type="hidden" name="op" value="start_direct"><input type="hidden" name="target_id" value="<?= $owner['id'] ?>">
              <button class="button full">Message <?= e(explode(' ', trim((string)$owner['name']))[0]) ?></button>
            </form>
          <?php elseif ($isOwner): ?>
            <a class="button full" href="<?= url('research') ?>">Post Research Offer</a>
            <a class="button outline full" href="<?= url('cv') ?>">Generate CV</a>
            <button type="button" data-tab-jump="edit" class="button soft full">Edit Profile</button>
          <?php endif; ?>
        </div>
      </aside>

      <!-- Right Main Container -->
      <main class="up-main">
        <!-- Faculty Cover Banner -->
        <div class="al-cover-banner <?= $coverUrl !== '' ? 'has-cover' : '' ?>">
          <?php if ($coverUrl !== ''): ?>
            <img src="<?= e($coverUrl) ?>" alt="<?= e($owner['name']) ?> cover banner" class="al-cover-img">
          <?php endif; ?>
          <div class="al-cover-scrim" aria-hidden="true"></div>
          <div class="al-cover-caption">
            <span class="al-badge">UIU FACULTY</span>
            <span><?= e($designation) ?><?= $dept !== '' ? ' · ' . e($dept) : '' ?></span>
          </div>
        </div>

        <div class="up-topbar">
          <span class="up-topbar-role">Faculty Profile</span>
          <nav aria-label="Faculty profile sections" class="up-tabs">
            <button type="button" data-tab="posts" aria-selected="<?= $activeTab === 'posts' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'posts' ? 'is-active' : '' ?>"><?= $isOwner ? 'My Posts' : 'Posts' ?></button>
            <button type="button" data-tab="about" aria-selected="<?= $activeTab === 'about' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'about' ? 'is-active' : '' ?>">About &amp; Academic</button>
            <?php if ($isOwner): ?>
              <button type="button" data-tab="opportunities" aria-selected="<?= $activeTab === 'opportunities' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'opportunities' ? 'is-active' : '' ?>">Research &amp; Mentorship</button>
              <button type="button" data-tab="connections" aria-selected="<?= $activeTab === 'connections' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'connections' ? 'is-active' : '' ?>">Connections</button>
              <button type="button" data-tab="account" aria-selected="<?= $activeTab === 'account' ? 'true' : 'false' ?>" class="up-tab <?= $activeTab === 'account' ? 'is-active' : '' ?>">Account</button>
            <?php endif; ?>
          </nav>
        </div>

        <!-- TAB 1: Posts -->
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
              <?= $isOwner ? 'Share academic updates, lab openings, or course announcements with audience controls.' : 'Academic posts shared by ' . e($owner['name']) . ' visible under privacy settings.' ?>
            </p>
          </header>

          <?php if ($isOwner && $owner['status'] === 'active'): ?>
            <div class="up-meta-card">
              <form method="post" enctype="multipart/form-data" action="<?= url('feed') ?>" class="stack">
                <?= csrf() ?><input type="hidden" name="return_to" value="profile">
                <textarea name="content" maxlength="4000" placeholder="Share research milestones, seminar notes, or thesis openings with students and faculty..."></textarea>
                <div class="composer-bar" style="border-top:0;padding-top:0;">
                  <div class="composer-inputs">
                    <select name="post_type" aria-label="Post category">
                      <option value="general">Academic update</option>
                      <option value="opportunity">Research / Opportunity</option>
                      <option value="project_update">Lab update</option>
                      <option value="achievement">Publication / Milestone</option>
                      <option value="question">Discussion</option>
                    </select>
                    <select name="visibility" aria-label="Post audience">
                      <option value="signed_in_users">🌐 Public</option>
                      <option value="connections_only">👥 Connections</option>
                      <option value="limited">🔒 Only me</option>
                    </select>
                    <label class="file-chip"><span>Attach image</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
                  </div>
                  <button class="button small">Publish update</button>
                </div>
              </form>
            </div>
          <?php endif; ?>

          <?php if (!$bundle['posts']): ?>
            <div class="up-empty"><p class="muted" style="margin:0;"><?= $isOwner ? 'No posts published yet.' : 'No posts visible under current privacy settings.' ?></p></div>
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
                  <?php if (trim((string)$ap['content']) !== ''): ?><div class="post-body" style="margin:4px 0;"><?= content($ap['content']) ?></div><?php endif; ?>
                  <?php if (!empty($ap['image_path'])): ?><div class="post-media" style="margin:4px 0;"><img src="<?= e(post_image_src((string)$ap['image_path'], (int)$ap['id'])) ?>" alt="Post by <?= e($owner['name']) ?>" loading="lazy"></div><?php endif; ?>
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

        <!-- TAB 2: About & Academic (Bio, Qualifications, Office Hours, Education, Experience, Research Interests, Research & Lab Works) -->
        <section id="panel-about" class="up-panel" <?= $activeTab !== 'about' ? 'hidden' : '' ?>>
          <header class="up-section-head">
            <div class="up-section-row">
              <div>
                <h2>About &amp; Academic Profile</h2>
                <div class="up-underline"></div>
              </div>
              <?php if ($isOwner): ?>
                <div class="inline-form">
                  <a class="button small outline" href="<?= url('cv') ?>">Generate CV</a>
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
              <?= $sidebarBioText !== '' ? content($sidebarBioText) : ($isOwner ? 'Introduce your research focus, teaching areas, and thesis advising.' : 'No bio added yet.') ?>
            </p>
            <?php if ($isOwner): ?>
              <form id="bio-editor" method="post" action="<?= url('profile') ?>" hidden class="stack">
                <?= csrf() ?><input type="hidden" name="op" value="update_bio">
                <textarea id="bio-textarea" name="bio" rows="3" maxlength="3000" aria-label="Edit your bio" placeholder="Write a new bio..."></textarea>
                <div class="inline-form" style="justify-content:flex-end;">
                  <button id="cancel-bio-btn" type="button" class="button small outline">Cancel</button>
                  <button type="submit" class="button small">Save Bio</button>
                </div>
              </form>
            <?php endif; ?>

            <?php if ($qualifications !== '' || $officeHours !== '' || !empty($prof['contact_preferences'])): ?>
              <div class="up-callout" style="margin-top:10px;">
                <span class="up-callout-title">OFFICE HOURS &amp; QUALIFICATIONS</span>
                <ul>
                  <?php if ($qualifications !== ''): ?><li><strong>Qualifications:</strong> <?= e($qualifications) ?></li><?php endif; ?>
                  <?php if ($officeHours !== ''): ?><li><strong>Office Hours:</strong> <?= e($officeHours) ?></li><?php endif; ?>
                  <?php if (!empty($prof['contact_preferences'])): ?><li><strong>Contact Preference:</strong> <?= e($prof['contact_preferences']) ?></li><?php endif; ?>
                </ul>
              </div>
            <?php endif; ?>
          </div>

          <div class="up-timeline-block">
            <div class="up-section-row">
              <div class="up-block-title"><span class="up-info-icon" aria-hidden="true">📖</span><h3>Education</h3></div>
              <?php if ($isOwner): ?>
                <details class="up-inline-add">
                  <summary class="button small outline">+ Add Education</summary>
                  <form method="post" action="<?= url('profile') ?>" class="stack up-inline-drawer">
                    <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="education"><input type="hidden" name="return_tab" value="about">
                    <?= field('Institution', 'institution', '', 'text', 'required placeholder="BUET / UIU / University"') ?>
                    <div class="form-grid"><?= field('Degree / Program', 'program', '', 'text', 'required placeholder="Ph.D. in Computer Science"') ?><?= field('Year', 'year', '', 'text', 'required placeholder="2019 — 2023"') ?></div>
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
                          <form method="post" action="<?= url('profile') ?>"><?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="education"><input type="hidden" name="return_tab" value="about"><input type="hidden" name="id" value="<?= (int)$ed['id'] ?>"><button class="link-button">Remove</button></form>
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
                    <h4><?= e($dept !== '' ? $dept : 'UIU Faculty') ?></h4>
                    <?php if ($qualifications !== ''): ?><p class="up-timeline-primary"><?= e($qualifications) ?></p><?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="up-timeline-block">
            <div class="up-section-row">
              <div class="up-block-title"><span class="up-info-icon" aria-hidden="true">💼</span><h3>Academic &amp; Professional Experience</h3></div>
              <?php if ($isOwner): ?>
                <details class="up-inline-add">
                  <summary class="button small outline">+ Add Experience</summary>
                  <form method="post" action="<?= url('profile') ?>" class="stack up-inline-drawer">
                    <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="experience"><input type="hidden" name="return_tab" value="about">
                    <div class="form-grid"><?= field('Position', 'title', '', 'text', 'required placeholder="Assistant Professor"') ?><?= field('Institution & Dates', 'organization', '', 'text', 'required placeholder="UIU · 2021 — Present"') ?></div>
                    <label>Responsibilities &amp; Focus<textarea name="description" required maxlength="3000"></textarea></label>
                    <button class="button small">Save Experience</button>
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
                          <form method="post" action="<?= url('profile') ?>"><?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="experience"><input type="hidden" name="return_tab" value="about"><input type="hidden" name="id" value="<?= (int)$ex['id'] ?>"><button class="link-button">Remove</button></form>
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
                    <h4><?= e($designation) ?></h4>
                    <p class="up-timeline-primary"><?= e($dept !== '' ? $dept : 'United International University') ?></p>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="up-timeline-block">
            <div class="up-meta-grid">
              <div class="up-meta-card">
                <h3>Research Interests</h3>
                <?php if ($bundle['interests']): ?>
                  <div class="tag-list" style="margin-bottom:<?= $isOwner ? '10px' : '0' ?>;">
                    <?php foreach ($bundle['interests'] as $in): ?>
                      <?php if ($isOwner): ?>
                        <form method="post" action="<?= url('profile') ?>" style="margin:0;"><?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="interest"><input type="hidden" name="return_tab" value="about"><input type="hidden" name="value" value="<?= e($in) ?>"><button class="tag interest-tag"><?= e($in) ?> ×</button></form>
                      <?php else: ?>
                        <span class="tag interest-tag" style="cursor:default;"><?= e($in) ?></span>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <p class="muted small-text" style="margin-bottom:<?= $isOwner ? '10px' : '0' ?>;">No research interests listed yet.</p>
                <?php endif; ?>
                <?php if ($isOwner): ?>
                  <form method="post" action="<?= url('profile') ?>" class="inline-form">
                    <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="interest"><input type="hidden" name="return_tab" value="about">
                    <input name="value" required maxlength="120" placeholder="Machine Learning, NLP, Systems...">
                    <button class="button small">Add</button>
                  </form>
                <?php endif; ?>
              </div>

              <div class="up-meta-card">
                <h3>Technical Skills &amp; Methods</h3>
                <?php if ($bundle['skills']): ?>
                  <div class="tag-list" style="margin-bottom:<?= $isOwner ? '10px' : '0' ?>;">
                    <?php foreach ($bundle['skills'] as $sk): ?>
                      <?php if ($isOwner): ?>
                        <form method="post" action="<?= url('profile') ?>" style="margin:0;"><?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="skill"><input type="hidden" name="return_tab" value="about"><input type="hidden" name="value" value="<?= e($sk) ?>"><button class="tag"><?= e($sk) ?> ×</button></form>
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
                    <input name="value" required maxlength="100" placeholder="PyTorch, LaTeX, Formal Methods...">
                    <button class="button small">Add</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <?php if ($bundle['research_posted'] || $bundle['projects'] || $bundle['achievements'] || $isOwner): ?>
            <div class="up-timeline-block">
              <div class="up-section-row">
                <div class="up-block-title"><span class="up-info-icon" aria-hidden="true">🧪</span><h3>Research Opportunities &amp; Academic Projects</h3></div>
              </div>
              <div class="stack" style="gap:10px;">
                <?php foreach ($bundle['research_posted'] as $rp): ?>
                  <div class="up-work-card">
                    <div class="up-work-meta"><span class="up-work-badge">RESEARCH OPENING</span><span class="muted">· <?= e($rp['area'] ?: 'Lab') ?> · <?= e(status_label($rp['status'])) ?></span></div>
                    <h3><?= e($rp['title']) ?></h3>
                    <div class="up-work-foot">
                      <span class="small-text muted"><?= !empty($rp['duration']) ? e($rp['duration']) : 'UIU Lab' ?></span>
                      <?php if (!$viewerIsAdmin && !$isOwner): ?><a class="text-link" href="<?= url('research', ['apply_id' => (int)$rp['id']]) ?>">Apply for research →</a><?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
                <?php foreach ($bundle['projects'] as $pj): ?>
                  <div class="up-work-card">
                    <div class="up-work-meta"><span class="up-work-badge">ACADEMIC WORK</span></div>
                    <h3><?= e($pj['title']) ?></h3>
                    <?php if (!empty($pj['description'])): ?><p class="up-work-desc"><?= content($pj['description']) ?></p><?php endif; ?>
                    <?php if ($isOwner): ?>
                      <div class="up-work-foot"><form method="post" action="<?= url('profile') ?>"><?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="project"><input type="hidden" name="return_tab" value="about"><input type="hidden" name="id" value="<?= (int)$pj['id'] ?>"><button class="link-button">Remove</button></form></div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
                <?php foreach ($bundle['achievements'] as $ach): ?>
                  <div class="up-work-card">
                    <div class="up-work-meta"><span class="up-work-badge">HONOR / AWARD</span></div>
                    <h3><?= e($ach['title']) ?></h3>
                    <?php if (!empty($ach['description'])): ?><p class="up-work-desc"><?= content($ach['description']) ?></p><?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </section>

        <?php if ($isOwner): ?>
          <!-- TAB 3: Research & Mentorship (Existing Faculty Features) -->
          <section id="panel-opportunities" class="up-panel" <?= $activeTab !== 'opportunities' ? 'hidden' : '' ?>>
            <header class="up-section-head">
              <div class="up-section-row">
                <div>
                  <h2>Research &amp; Mentorship</h2>
                  <div class="up-underline"></div>
                </div>
                <div class="inline-form">
                  <a class="button small" href="<?= url('research') ?>">＋ Post Research Offer</a>
                  <a class="button small outline" href="<?= url('applications') ?>">Review Applicants</a>
                </div>
              </div>
              <p class="up-lead">Review student research applications, respond to project mentorship invitations, and manage posted openings.</p>
            </header>

            <div class="up-meta-card" style="margin-bottom:16px;">
              <h3>Posted Research Opportunities (<?= count($bundle['research_posted']) ?>)</h3>
              <?php if (!$bundle['research_posted']): ?>
                <p class="muted small-text" style="margin:0;">No research openings posted yet. Create one in the Research Hub.</p>
              <?php else: ?>
                <div class="stack" style="gap:10px;">
                  <?php foreach ($bundle['research_posted'] as $rp): ?>
                    <div class="list-row">
                      <div><b><?= e($rp['title']) ?></b><small><?= e($rp['area'] ?: 'Research') ?> · <?= (int)$rp['applicant_count'] ?> applicants · <?= e(status_label($rp['status'])) ?></small></div>
                      <a class="button small outline" href="<?= url('applications') ?>">Review</a>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>

            <div class="up-meta-card">
              <h3>Project Mentorship Invitations &amp; Active Groups</h3>
              <?php if ($bundle['mentor_invites']): ?>
                <div class="stack" style="gap:8px;margin-bottom:14px;">
                  <?php foreach ($bundle['mentor_invites'] as $mi): ?>
                    <div class="list-row">
                      <div><b><?= e($mi['project_title']) ?></b><small>Invited by <a class="text-link" href="<?= url('profile', ['id' => (int)$mi['inviter_id']]) ?>"><?= e($mi['inviter_name']) ?></a></small></div>
                      <div class="inline-form">
                        <form method="post" action="<?= url('profile') ?>"><?= csrf() ?><input type="hidden" name="op" value="mentor_decision"><input type="hidden" name="id" value="<?= (int)$mi['id'] ?>"><input type="hidden" name="decision" value="accepted"><button class="button small">Accept</button></form>
                        <form method="post" action="<?= url('profile') ?>"><?= csrf() ?><input type="hidden" name="op" value="mentor_decision"><input type="hidden" name="id" value="<?= (int)$mi['id'] ?>"><input type="hidden" name="decision" value="declined"><button class="button small outline">Decline</button></form>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if ($bundle['mentored_projects']): ?>
                <div class="stack" style="gap:8px;">
                  <?php foreach ($bundle['mentored_projects'] as $mp): ?>
                    <div class="list-row">
                      <div><b><?= e($mp['title']) ?></b><small>Led by <?= e($mp['owner_name']) ?></small></div>
                      <a class="button small outline" href="<?= url('projects') ?>">Open</a>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php elseif (!$bundle['mentor_invites']): ?>
                <p class="muted small-text" style="margin:0;">Student project mentorship invitations and mentored thesis groups appear here.</p>
              <?php endif; ?>
            </div>
          </section>

          <!-- TAB 4: Connections & Requests -->
          <section id="panel-connections" class="up-panel" <?= $activeTab !== 'connections' ? 'hidden' : '' ?>>
            <header class="up-section-head">
              <div class="up-section-row">
                <div><h2>Connections &amp; Requests</h2><div class="up-underline"></div></div>
                <a class="button small outline" href="<?= url('connections', ['id' => (int)$owner['id']]) ?>">View All Connections</a>
              </div>
            </header>
            <div class="up-meta-card" style="margin-bottom:16px;">
              <h3>Incoming Requests (<?= count($bundle['pending_incoming']) ?>)</h3>
              <?php if (!$bundle['pending_incoming']): ?><p class="muted small-text" style="margin:0;">No pending connection requests.</p><?php endif; ?>
              <div class="stack" style="gap:10px;">
                <?php foreach ($bundle['pending_incoming'] as $ir): ?>
                  <div class="list-row">
                    <div><b><a class="text-link" href="<?= url('profile', ['id' => (int)$ir['requester_id']]) ?>"><?= e($ir['requester_name']) ?></a></b><small><?= e(ucfirst($ir['requester_role'])) ?></small></div>
                    <div class="inline-form">
                      <form method="post" action="<?= url('network') ?>"><?= csrf() ?><input type="hidden" name="op" value="accept"><input type="hidden" name="id" value="<?= (int)$ir['connection_id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= (int)$owner['id'] ?>"><button class="button small">Accept</button></form>
                      <form method="post" action="<?= url('network') ?>"><?= csrf() ?><input type="hidden" name="op" value="reject"><input type="hidden" name="id" value="<?= (int)$ir['connection_id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= (int)$owner['id'] ?>"><button class="button small outline">Decline</button></form>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="up-meta-card">
              <h3>Your Network (<?= $connsCount ?>)</h3>
              <?php if (!$bundle['connections_list']): ?><p class="muted small-text" style="margin:0;">No connections yet.</p><?php endif; ?>
              <div class="stack" style="gap:8px;">
                <?php foreach (array_slice($bundle['connections_list'], 0, 12) as $cMem): ?>
                  <div class="list-row">
                    <div><b><a class="text-link" href="<?= url('profile', ['id' => (int)$cMem['id']]) ?>"><?= e($cMem['name']) ?></a></b><small><?= e(ucfirst($cMem['role'])) ?></small></div>
                    <form method="post" action="<?= url('messages') ?>" style="margin:0;"><?= csrf() ?><input type="hidden" name="op" value="start_direct"><input type="hidden" name="target_id" value="<?= (int)$cMem['id'] ?>"><button class="button small soft">Message</button></form>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </section>

          <!-- TAB 5: Account (Email, Phone, Privacy, Change Password, Logout) -->
          <section id="panel-account" class="up-panel" <?= $activeTab !== 'account' ? 'hidden' : '' ?>>
            <header class="up-section-head">
              <div class="up-section-row">
                <div><h2>Account &amp; Privacy</h2><div class="up-underline"></div></div>
                <form method="post" action="<?= url('logout') ?>" style="margin:0;"><?= csrf() ?><button type="submit" class="button small danger-outline">Log out</button></form>
              </div>
              <p class="up-lead">Manage contact visibility, posts privacy, password security, or open <a class="text-link" href="<?= url('settings') ?>">full Settings and privacy</a>.</p>
            </header>

            <div class="up-meta-grid">
              <div class="up-meta-card">
                <h3>Email, Phone &amp; Privacy</h3>
                <div class="up-info-list" style="margin-bottom:14px;">
                  <div class="up-info-row"><span class="up-info-icon" aria-hidden="true">✉</span><div class="up-info-body"><span class="up-info-label">EMAIL</span><span class="up-info-val"><?= e($owner['email']) ?></span></div></div>
                  <div class="up-info-row"><span class="up-info-icon" aria-hidden="true">☎</span><div class="up-info-body"><span class="up-info-label">PHONE</span><span class="up-info-val"><?= e(!empty($prof['phone']) ? $prof['phone'] : 'Not set — add in Edit Profile') ?></span></div></div>
                </div>
                <form method="post" action="<?= url('profile') ?>" class="stack">
                  <?= csrf() ?><input type="hidden" name="op" value="faculty_privacy">
                  <label>Who can view email &amp; phone
                    <select name="contact_visibility">
                      <option value="signed_in_users" <?= ($prof['contact_visibility'] ?? '') === 'signed_in_users' ? 'selected' : '' ?>>Signed-in UIU members</option>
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
                  <label>Who can watch my connections
                    <select name="connections_visibility">
                      <?php foreach (UIU_CONN_VISIBILITY_OPTIONS as $cvKey => $cvLabel): ?>
                        <option value="<?= e($cvKey) ?>" <?= ($owner['connections_visibility'] ?? 'connected_people') === $cvKey ? 'selected' : '' ?>><?= e($cvLabel) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                  <button class="button small">Save Privacy Settings</button>
                </form>
              </div>

              <div class="up-meta-card">
                <h3>Change password</h3>
                <form method="post" action="<?= url('profile') ?>" class="stack">
                  <?= csrf() ?><input type="hidden" name="op" value="password_change"><input type="hidden" name="return_tab" value="account">
                  <?= field('Current password', 'current_password', '', 'password', 'required autocomplete="current-password"') ?>
                  <?= field('New password', 'new_password', '', 'password', 'required autocomplete="new-password"') ?>
                  <?= field('Confirm new password', 'confirm_password', '', 'password', 'required autocomplete="new-password"') ?>
                  <button class="button small outline">Update Password</button>
                </form>
              </div>
            </div>
          </section>

          <!-- TAB 6: Edit Profile -->
          <section id="panel-edit" class="up-panel" <?= $activeTab !== 'edit' ? 'hidden' : '' ?>>
            <header class="up-section-head">
              <h2>Edit Faculty Profile</h2>
              <div class="up-underline"></div>
              <p class="up-lead">Update your photo, cover banner, designation, department, office hours, and academic links.</p>
            </header>
            <div class="up-meta-grid">
              <div class="up-meta-card">
                <h3>Faculty Details, Photo &amp; Cover</h3>
                <form method="post" enctype="multipart/form-data" class="stack" action="<?= url('profile') ?>">
                  <?= csrf() ?>
                  <div class="form-grid">
                    <?= field('Full name', 'name', $owner['name'], 'text', 'required maxlength="120"') ?>
                    <?= field('Designation', 'designation', $designation, 'text', 'placeholder="Assistant Professor"') ?>
                    <?= field('Department', 'department', $dept, 'text', 'placeholder="Computer Science & Engineering"') ?>
                    <?= field('Phone', 'phone', (string)($prof['phone'] ?? ''), 'text', 'maxlength="40" placeholder="+880 1XXX-XXXXXX"') ?>
                    <?= field('Office hours', 'office_hours', $officeHours, 'text', 'placeholder="Sun & Tue 11:30-13:30 (Room 428)"') ?>
                    <label>Research supervision
                      <select name="research_availability">
                        <option value="accepting" <?= ($prof['research_availability'] ?? '') === 'accepting' ? 'selected' : '' ?>>Accepting students</option>
                        <option value="limited" <?= ($prof['research_availability'] ?? 'limited') === 'limited' ? 'selected' : '' ?>>Limited openings</option>
                        <option value="not_accepting" <?= ($prof['research_availability'] ?? '') === 'not_accepting' ? 'selected' : '' ?>>Not accepting</option>
                      </select>
                    </label>
                  </div>
                  <?= field('Qualifications', 'qualifications', $qualifications, 'text', 'placeholder="Ph.D. / M.Sc. in Computer Science"') ?>
                  <?= field('Contact preferences', 'contact_preferences', (string)($prof['contact_preferences'] ?? ''), 'text', 'placeholder="UIU Connect Messages or Faculty Office Hours"') ?>
                  <div class="form-grid">
                    <label>Profile photo (JPG, PNG, WebP under 5 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
                    <label>Cover banner image (JPG, PNG, WebP under 5 MB)<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
                  </div>
                  <div class="form-grid">
                    <?= field('Website URL', 'website_url', (string)($prof['website_url'] ?? ''), 'url') ?>
                    <?= field('LinkedIn URL', 'linkedin_url', (string)($prof['linkedin_url'] ?? ''), 'url') ?>
                    <?= field('GitHub URL', 'github_url', (string)($prof['github_url'] ?? ''), 'url') ?>
                    <?= field('X URL', 'x_url', (string)($prof['x_url'] ?? ''), 'url') ?>
                  </div>
                  <?= field('Facebook URL', 'facebook_url', (string)($prof['facebook_url'] ?? ''), 'url') ?>
                  <label>Bio<textarea name="bio" maxlength="3000"><?= e($sidebarBioText) ?></textarea></label>
                  <input type="hidden" name="connections_visibility" value="<?= e((string)($owner['connections_visibility'] ?? 'connected_people')) ?>">
                  <input type="hidden" name="contact_visibility" value="<?= e((string)($prof['contact_visibility'] ?? 'connections_only')) ?>">
                  <input type="hidden" name="posts_visibility" value="<?= e((string)($prof['posts_visibility'] ?? 'signed_in_users')) ?>">
                  <button class="button">Save Faculty Profile</button>
                </form>
              </div>
              <div class="stack">
                <div class="up-meta-card">
                  <h3>Add Academic Project / Grant</h3>
                  <form method="post" action="<?= url('profile') ?>" class="stack">
                    <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="project"><input type="hidden" name="return_tab" value="about">
                    <?= field('Title', 'title', '', 'text', 'required') ?>
                    <?= field('URL (optional)', 'url', '', 'url') ?>
                    <label>Summary<textarea name="description" required maxlength="3000"></textarea></label>
                    <button class="button small">Add Academic Work</button>
                  </form>
                </div>
                <div class="up-meta-card">
                  <h3>Add Honor / Award</h3>
                  <form method="post" action="<?= url('profile') ?>" class="stack">
                    <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="achievement"><input type="hidden" name="return_tab" value="about">
                    <?= field('Honor / Award title', 'title', '', 'text', 'required') ?>
                    <label>Details<textarea name="description" required maxlength="3000"></textarea></label>
                    <button class="button small">Add Honor</button>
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
          <div class="up-report-head"><h3 id="up-report-title">Report <?= e($owner['name']) ?></h3><button type="button" class="up-report-close" id="up-report-close" aria-label="Close report dialog">✕</button></div>
          <p class="muted">Select the UIU Connect guideline reason that applies.</p>
          <form method="post" action="<?= url('network') ?>" class="up-report-form">
            <?= csrf() ?><input type="hidden" name="op" value="report_user"><input type="hidden" name="target_id" value="<?= $owner['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
            <div class="up-report-reasons"><?php foreach (UIU_REPORT_REASONS as $idx => $reasonOpt): ?><label class="up-report-option"><input type="radio" name="reason" value="<?= e($reasonOpt) ?>" <?= $idx === 0 ? 'checked' : '' ?> required><span><?= e($reasonOpt) ?></span></label><?php endforeach; ?></div>
            <label class="up-report-details"><span>Additional details (optional)</span><textarea name="details" rows="3" maxlength="1000"></textarea></label>
            <div class="up-report-actions"><button type="button" class="button outline small" id="up-report-cancel">Cancel</button><button type="submit" class="button small">Submit Report</button></div>
          </form>
        </div>
      </div>
    <?php endif; ?>
    <?php
    if (function_exists('render_post_modals')) {
        render_post_modals();
    }
}
