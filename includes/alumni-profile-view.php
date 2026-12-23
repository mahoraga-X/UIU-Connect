<?php
declare(strict_types=1);

require_once __DIR__ . '/connection-service.php';
require_once __DIR__ . '/alumni-profile-service.php';

/**
 * Dual-mode Alumni Profile view:
 *  - Own view: full career showcase + post composer/audience manager + connections & requests + job/mentorship tools + account/privacy.
 *  - Other users' view: public/privacy-gated showcase with live Connect/Message status and zero edit/account controls.
 *  - Admin view: no Connect/Message buttons, shows all posts except "Only me".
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
    $batch = !empty($prof['graduation_year']) ? 'Batch ' . (int)$prof['graduation_year'] : '';
    $jobTitle = trim((string)($prof['current_role'] ?? ''));
    $company = trim((string)($prof['company'] ?? ''));
    $headlineParts = array_filter([
        $jobTitle !== '' && $company !== '' ? ($jobTitle . ' at ' . $company) : ($jobTitle ?: $company),
        $dept,
        $batch,
    ]);
    $headline = $headlineParts ? implode(' · ', $headlineParts) : 'UIU Graduate & Alumni Member';

    $allowedTabs = $isOwner ? ['overview', 'posts', 'connections', 'opportunities', 'account'] : ['overview', 'posts'];
    $rawTab = (string)($_GET['tab'] ?? 'overview');
    if ($rawTab === 'activity') {
        $rawTab = 'posts';
    } elseif ($rawTab === 'about' || $rawTab === 'projects') {
        $rawTab = 'overview';
    } elseif ($rawTab === 'edit') {
        $rawTab = 'overview';
    }
    $activeTab = in_array($rawTab, $allowedTabs, true) ? $rawTab : 'overview';
    $openEditOnLoad = $isOwner && (($_GET['tab'] ?? '') === 'edit' || ($_GET['edit'] ?? '') === '1');

    $profileConnState = 'none';
    if ($connRow) {
        if ($connRow['status'] === 'pending') {
            $profileConnState = ((int)$connRow['requester_id'] === $viewerId) ? 'pending_outgoing' : 'pending_incoming';
        } else {
            $profileConnState = (string)$connRow['status'];
        }
    }

    $socialLinks = array_filter([
        'linkedin' => ['url' => (string)($prof['linkedin_url'] ?? ''), 'label' => 'LinkedIn', 'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4.98 3.5C4.98 4.88 3.87 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1s2.48 1.12 2.48 2.5zM.5 8.5h4V23h-4V8.5zm7.5 0h3.8v2h.05c.53-1 1.83-2.05 3.77-2.05C19.65 8.45 21 11.1 21 14.55V23h-4v-7.45c0-1.78-.03-4.07-2.48-4.07-2.48 0-2.86 1.94-2.86 3.94V23H8V8.5z"/></svg>'],
        'github' => ['url' => (string)($prof['github_url'] ?? ''), 'label' => 'GitHub', 'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.57.11.78-.25.78-.55 0-.27-.01-1.17-.02-2.13-3.2.7-3.88-1.36-3.88-1.36-.52-1.33-1.28-1.68-1.28-1.68-1.05-.72.08-.71.08-.71 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.68 0-1.25.45-2.28 1.18-3.08-.12-.29-.51-1.46.11-3.04 0 0 .97-.31 3.16 1.18a10.9 10.9 0 0 1 5.76 0c2.19-1.49 3.16-1.18 3.16-1.18.62 1.58.23 2.75.11 3.04.74.8 1.18 1.83 1.18 3.08 0 4.41-2.69 5.39-5.25 5.67.41.36.78 1.06.78 2.15 0 1.55-.01 2.8-.01 3.18 0 .31.21.67.79.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z"/></svg>'],
        'website' => ['url' => (string)($prof['website_url'] ?? ''), 'label' => 'Website', 'svg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>'],
        'x' => ['url' => (string)($prof['x_url'] ?? ''), 'label' => 'X', 'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2H21.5l-7.11 8.13L22.75 22h-6.55l-5.13-6.71L5.2 22H1.94l7.61-8.7L1.5 2h6.71l4.64 6.13L18.244 2z"/></svg>'],
        'facebook' => ['url' => (string)($prof['facebook_url'] ?? ''), 'label' => 'Facebook', 'svg' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.87.24-1.46 1.5-1.46h1.6V4.95c-.28-.04-1.23-.12-2.34-.12-2.31 0-3.9 1.41-3.9 4v2.17H7.7v3h2.66v8h3.14z"/></svg>'],
    ], static fn (array $item): bool => $item['url'] !== '');

    $postTypeLabels = [
        'general' => 'General update',
        'project_update' => 'Project update',
        'achievement' => 'Milestone',
        'question' => 'Question',
        'opportunity' => 'Opportunity',
    ];
    ?>
    <div class="up-strip">
      <a class="up-back" href="<?= url($viewerIsAdmin ? 'feed' : 'network') ?>">← Back to <?= $viewerIsAdmin ? 'Feed' : 'Network' ?></a>
      <span class="up-member-id">UIU Alumni · <?= $owner['status'] === 'active' ? 'Verified Graduate' : e(status_label($owner['status'])) ?></span>
    </div>

    <div class="al-shell">
      <!-- Alumni Hero Header -->
      <header class="panel al-hero-card">
        <div class="al-cover <?= $coverUrl !== '' ? 'has-cover' : '' ?>">
          <?php if ($coverUrl !== ''): ?>
            <img src="<?= e($coverUrl) ?>" alt="<?= e($owner['name']) ?> cover" class="al-cover-img">
          <?php endif; ?>
          <div class="al-cover-scrim" aria-hidden="true"></div>
        </div>

        <div class="al-hero-body">
          <div class="al-avatar-ring">
            <?php if ($photoUrl !== ''): ?>
              <img src="<?= e($photoUrl) ?>" alt="<?= e($owner['name']) ?>" class="al-avatar-img">
            <?php else: ?>
              <span><?= e($initial) ?></span>
            <?php endif; ?>
          </div>

          <div class="al-hero-main">
            <div class="al-hero-top">
              <div class="al-identity-block">
                <div class="al-name-row">
                  <h1><?= e($owner['name']) ?></h1>
                  <span class="al-badge">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                    <span>Alumni</span>
                  </span>
                </div>
                <p class="al-headline"><?= e($headline) ?></p>
                <div class="al-meta-chips">
                  <?php if ($dept !== ''): ?><span class="al-meta-chip">🎓 <?= e($dept) ?></span><?php endif; ?>
                  <?php if ($batch !== ''): ?><span class="al-meta-chip">📅 <?= e($batch) ?></span><?php endif; ?>
                  <?php if ($jobTitle !== '' || $company !== ''): ?>
                    <span class="al-meta-chip">💼 <?= e(trim(implode(' · ', array_filter([$jobTitle, $company])))) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($prof['location'])): ?><span class="al-meta-chip">📍 <?= e($prof['location']) ?></span><?php endif; ?>
                </div>
              </div>

              <div class="al-hero-actions" id="profile-action-stack" data-profile-live="<?= (!$isOwner && !$viewerIsAdmin) ? '1' : '0' ?>" data-profile-id="<?= (int)$owner['id'] ?>" data-profile-name="<?= e($owner['name']) ?>" data-conn-id="<?= (int)($connRow['id'] ?? 0) ?>" data-conn-status="<?= e($profileConnState) ?>" data-csrf="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                <?php if ($isOwner): ?>
                  <button type="button" class="button small outline" onclick="var d=document.getElementById('al-edit-drawer'); if(d){ d.open = !d.open; if(d.open) d.scrollIntoView({behavior:'smooth', block:'nearest'}); }">✎ Edit Profile</button>
                  <a class="button small" href="<?= url('jobs') ?>">Post a Job</a>
                <?php elseif ($viewerIsAdmin): ?>
                  <span class="pill active">✓ Connected · Admin</span>
                <?php elseif ($viewer['status'] === 'active'): ?>
                  <div id="profile-conn-slot" class="al-conn-actions">
                    <?php if (!$connRow || in_array($connRow['status'], ['cancelled', 'rejected'], true)): ?>
                      <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1" data-conn-name="<?= e($owner['name']) ?>">
                        <?= csrf() ?><input type="hidden" name="op" value="request"><input type="hidden" name="target_id" value="<?= $owner['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                        <button class="button small">Connect</button>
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
                      <div class="inline-form">
                        <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1" data-conn-name="<?= e($owner['name']) ?>">
                          <?= csrf() ?><input type="hidden" name="op" value="accept"><input type="hidden" name="id" value="<?= (int)$connRow['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                          <button class="button small">Accept</button>
                        </form>
                        <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1">
                          <?= csrf() ?><input type="hidden" name="op" value="reject"><input type="hidden" name="id" value="<?= (int)$connRow['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                          <button class="button small outline">Decline</button>
                        </form>
                      </div>
                    <?php else: ?>
                      <div class="inline-form">
                        <span class="pill pending">Pending</span>
                        <form method="post" action="<?= url('network') ?>" class="js-live-conn-form" data-profile-conn="1">
                          <?= csrf() ?><input type="hidden" name="op" value="cancel"><input type="hidden" name="id" value="<?= (int)$connRow['id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= $owner['id'] ?>">
                          <button class="button small outline">Withdraw</button>
                        </form>
                      </div>
                    <?php endif; ?>
                  </div>
                  <form method="post" action="<?= url('messages') ?>" style="margin:0;">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="start_direct">
                    <input type="hidden" name="target_id" value="<?= $owner['id'] ?>">
                    <button class="button small soft"><?= $bundle['is_connected'] ? 'Message' : 'Message request' ?></button>
                  </form>
                <?php endif; ?>
              </div>
            </div>

            <div class="al-hero-stats">
              <?php if ($bundle['can_view_connections']): ?>
                <a class="al-stat-pill" href="<?= url('connections', ['id' => $owner['id']]) ?>">
                  <strong id="profile-conn-count"><?= (int)$bundle['connections_count'] ?></strong>
                  <span><?= (int)$bundle['connections_count'] === 1 ? 'connection' : 'connections' ?></span>
                </a>
              <?php else: ?>
                <span class="al-stat-pill muted">
                  <strong id="profile-conn-count"><?= (int)$bundle['connections_count'] ?></strong>
                  <span>connections</span>
                </span>
              <?php endif; ?>
              <button type="button" class="al-stat-pill" data-al-tab-jump="posts">
                <strong><?= count($bundle['posts']) ?></strong>
                <span><?= count($bundle['posts']) === 1 ? 'post' : 'posts' ?></span>
              </button>
              <?php if ($isOwner && count($bundle['pending_incoming']) > 0): ?>
                <button type="button" class="al-stat-pill is-highlight" data-al-tab-jump="connections">
                  <strong><?= count($bundle['pending_incoming']) ?></strong>
                  <span>pending <?= count($bundle['pending_incoming']) === 1 ? 'request' : 'requests' ?></span>
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </header>

      <?php if ($isOwner): ?>
        <!-- Owner Edit Profile Drawer (Cover, Photo, Batch, Role, Company, Phone, Socials) -->
        <details id="al-edit-drawer" class="panel al-edit-drawer" <?= $openEditOnLoad ? 'open' : '' ?>>
          <summary>Edit Alumni Profile, Photo &amp; Cover</summary>
          <form method="post" enctype="multipart/form-data" action="<?= url('profile') ?>" class="stack" style="margin-top:12px;">
            <?= csrf() ?>
            <div class="form-grid">
              <?= field('Full name', 'name', $owner['name'], 'text', 'required maxlength="120"') ?>
              <?= field('Department', 'department', $dept, 'text', 'maxlength="160" placeholder="Computer Science & Engineering"') ?>
              <?= field('Batch / Graduation year', 'graduation_year', (string)($prof['graduation_year'] ?? ''), 'number', 'min="1950" max="2100" placeholder="2023"') ?>
              <?= field('Current job / role', 'current_role', $jobTitle, 'text', 'maxlength="160" placeholder="Senior Software Engineer"') ?>
              <?= field('Company / Organization', 'company', $company, 'text', 'maxlength="160" placeholder="Brain Station 23"') ?>
              <?= field('Industry', 'industry', (string)($prof['industry'] ?? ''), 'text', 'maxlength="120" placeholder="Software & Cloud"') ?>
              <?= field('Location', 'location', (string)($prof['location'] ?? ''), 'text', 'maxlength="160" placeholder="Dhaka, Bangladesh"') ?>
              <?= field('Phone', 'phone', (string)($prof['phone'] ?? ''), 'text', 'maxlength="40" placeholder="+880 1XXX-XXXXXX"') ?>
            </div>
            <div class="form-grid">
              <label>Profile photo (JPG, PNG, WebP under 5 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
              <label>Cover banner image (JPG, PNG, WebP under 5 MB)<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
            </div>
            <div class="form-grid">
              <?= field('LinkedIn URL', 'linkedin_url', (string)($prof['linkedin_url'] ?? ''), 'url', 'placeholder="https://linkedin.com/in/username"') ?>
              <?= field('GitHub URL', 'github_url', (string)($prof['github_url'] ?? ''), 'url', 'placeholder="https://github.com/username"') ?>
              <?= field('Personal Website URL', 'website_url', (string)($prof['website_url'] ?? ''), 'url', 'placeholder="https://yoursite.dev"') ?>
              <?= field('X / Twitter URL', 'x_url', (string)($prof['x_url'] ?? ''), 'url', 'placeholder="https://x.com/username"') ?>
            </div>
            <?= field('Facebook URL', 'facebook_url', (string)($prof['facebook_url'] ?? ''), 'url', 'placeholder="https://facebook.com/username"') ?>
            <label>About / Bio
              <textarea name="bio" rows="3" maxlength="3000" placeholder="Share your UIU journey, engineering background, and how students or alumni can collaborate with you..."><?= e((string)($prof['bio'] ?? '')) ?></textarea>
            </label>
            <input type="hidden" name="connections_visibility" value="<?= e((string)($owner['connections_visibility'] ?? 'connected_people')) ?>">
            <input type="hidden" name="contact_visibility" value="<?= e((string)($prof['contact_visibility'] ?? 'connections_only')) ?>">
            <input type="hidden" name="posts_visibility" value="<?= e((string)($prof['posts_visibility'] ?? 'signed_in_users')) ?>">
            <div><button class="button small">Save Alumni Profile</button></div>
          </form>
        </details>
      <?php endif; ?>

      <!-- Section Tabs -->
      <nav class="al-tabs" aria-label="Alumni profile sections">
        <button type="button" class="al-tab <?= $activeTab === 'overview' ? 'is-active' : '' ?>" data-al-tab="overview">Overview &amp; Career</button>
        <button type="button" class="al-tab <?= $activeTab === 'posts' ? 'is-active' : '' ?>" data-al-tab="posts"><?= $isOwner ? 'My Posts' : 'Posts' ?> <span class="al-tab-count"><?= count($bundle['posts']) ?></span></button>
        <?php if ($isOwner): ?>
          <button type="button" class="al-tab <?= $activeTab === 'connections' ? 'is-active' : '' ?>" data-al-tab="connections">Connections &amp; Requests <span class="al-tab-count"><?= count($bundle['pending_incoming']) > 0 ? count($bundle['pending_incoming']) : $bundle['connections_count'] ?></span></button>
          <button type="button" class="al-tab <?= $activeTab === 'opportunities' ? 'is-active' : '' ?>" data-al-tab="opportunities">Jobs &amp; Mentorship</button>
          <button type="button" class="al-tab <?= $activeTab === 'account' ? 'is-active' : '' ?>" data-al-tab="account">Account &amp; Privacy</button>
        <?php endif; ?>
      </nav>

      <div class="al-grid">
        <!-- Left Rail: About, Contact (when permitted), Skills, Social Links -->
        <aside class="al-rail">
          <section class="panel al-side-card">
            <div class="al-card-head">
              <h2>About</h2>
              <?php if ($isOwner): ?>
                <button id="edit-bio-btn" type="button" class="link-button" data-empty-rewrite="1">Edit</button>
              <?php endif; ?>
            </div>
            <p id="bio-display" class="up-bio-text">
              <?= !empty($prof['bio']) ? content($prof['bio']) : ($isOwner ? 'Add a summary about your career after UIU, specialization, and mentoring interests.' : 'No bio added yet.') ?>
            </p>
            <?php if ($isOwner): ?>
              <form id="bio-editor" method="post" action="<?= url('profile') ?>" hidden class="stack">
                <?= csrf() ?>
                <input type="hidden" name="op" value="update_bio">
                <textarea id="bio-textarea" name="bio" rows="3" maxlength="3000" placeholder="Write a new bio..."></textarea>
                <div class="inline-form">
                  <button id="cancel-bio-btn" type="button" class="button small outline">Cancel</button>
                  <button type="submit" class="button small">Save</button>
                </div>
              </form>
            <?php endif; ?>
          </section>

          <section class="panel al-side-card">
            <div class="al-card-head">
              <h2>Contact &amp; Links</h2>
              <?php if ($isOwner): ?>
                <span class="pill neutral"><?= e(match ($prof['contact_visibility'] ?? 'connections_only') { 'signed_in_users' => 'Signed-in', 'only_me' => 'Only me', default => 'Connections' }) ?></span>
              <?php endif; ?>
            </div>

            <?php if ($bundle['can_view_contact']): ?>
              <div class="up-info-list">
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
                <?php elseif ($isOwner): ?>
                  <div class="up-info-row">
                    <span class="up-info-icon" aria-hidden="true">☎</span>
                    <div class="up-info-body">
                      <span class="up-info-label">PHONE</span>
                      <span class="up-info-val muted">Not set (add in Edit Profile)</span>
                    </div>
                  </div>
                <?php endif; ?>
                <?php if (!empty($prof['industry'])): ?>
                  <div class="up-info-row">
                    <span class="up-info-icon" aria-hidden="true">🏢</span>
                    <div class="up-info-body">
                      <span class="up-info-label">INDUSTRY</span>
                      <span class="up-info-val"><?= e($prof['industry']) ?></span>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            <?php else: ?>
              <p class="muted small-text" style="margin:0 0 8px;">Contact details are private according to this alumnus's privacy settings.</p>
            <?php endif; ?>

            <?php if ($socialLinks): ?>
              <div class="up-social-strip" style="margin-top:12px;" aria-label="Social links">
                <?php foreach ($socialLinks as $sl): ?>
                  <a class="up-social-btn" href="<?= e($sl['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($sl['label']) ?>" aria-label="<?= e($sl['label']) ?>"><?= $sl['svg'] ?></a>
                <?php endforeach; ?>
              </div>
            <?php elseif ($isOwner): ?>
              <p class="muted small-text" style="margin:8px 0 0;">Add LinkedIn, GitHub, or portfolio links in Edit Profile.</p>
            <?php endif; ?>
          </section>

          <section class="panel al-side-card">
            <div class="al-card-head">
              <h2>Skills</h2>
            </div>
            <?php if ($bundle['skills']): ?>
              <div class="tag-list" style="margin-bottom:<?= $isOwner ? '10px' : '0' ?>;">
                <?php foreach ($bundle['skills'] as $sk): ?>
                  <?php if ($isOwner): ?>
                    <form method="post" action="<?= url('profile') ?>" style="margin:0;">
                      <?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="skill"><input type="hidden" name="return_tab" value="overview"><input type="hidden" name="value" value="<?= e($sk) ?>">
                      <button class="tag"><?= e($sk) ?> ×</button>
                    </form>
                  <?php else: ?>
                    <span class="tag" style="cursor:default;"><?= e($sk) ?></span>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p class="muted small-text" style="margin:0 0 <?= $isOwner ? '10px' : '0' ?>;">No skills added yet.</p>
            <?php endif; ?>
            <?php if ($isOwner): ?>
              <form method="post" action="<?= url('profile') ?>" class="inline-form">
                <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="skill"><input type="hidden" name="return_tab" value="overview">
                <input name="value" required maxlength="100" placeholder="System Design, Go, Cloud...">
                <button class="button small">Add</button>
              </form>
            <?php endif; ?>
          </section>
        </aside>

        <!-- Main Column -->
        <div class="al-main">
          <!-- TAB 1: Overview (Experience Timeline + Education Timeline) -->
          <section id="al-panel-overview" class="al-panel" <?= $activeTab !== 'overview' ? 'hidden' : '' ?>>
            <section class="panel al-section">
              <div class="al-section-head">
                <div>
                  <span class="eyebrow">CAREER JOURNEY</span>
                  <h2>Work Experience</h2>
                </div>
                <?php if ($isOwner): ?>
                  <details class="up-inline-add">
                    <summary class="button small outline">+ Add Work</summary>
                    <form method="post" action="<?= url('profile') ?>" class="stack up-inline-drawer">
                      <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="experience"><input type="hidden" name="return_tab" value="overview">
                      <div class="form-grid">
                        <?= field('Role / Title', 'title', '', 'text', 'required placeholder="Senior Backend Engineer"') ?>
                        <?= field('Company & Dates', 'organization', '', 'text', 'required placeholder="Acme Cloud · 2023 — Present"') ?>
                      </div>
                      <label>Responsibilities &amp; Impact<textarea name="description" required maxlength="3000" placeholder="Key architecture, leadership, or engineering outcomes..."></textarea></label>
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
                            <form method="post" action="<?= url('profile') ?>">
                              <?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="experience"><input type="hidden" name="return_tab" value="overview"><input type="hidden" name="id" value="<?= (int)$ex['id'] ?>">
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
                      <h4><?= e($jobTitle !== '' ? $jobTitle : 'Current Career Role') ?></h4>
                      <p class="up-timeline-primary"><?= e($company !== '' ? $company : 'UIU Alumni Network') ?></p>
                      <?php if ($isOwner): ?><p class="up-timeline-detail">Add your full work history using "+ Add Work" above.</p><?php endif; ?>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </section>

            <section class="panel al-section">
              <div class="al-section-head">
                <div>
                  <span class="eyebrow">ACADEMIC FOUNDATION</span>
                  <h2>Education</h2>
                </div>
                <?php if ($isOwner): ?>
                  <details class="up-inline-add">
                    <summary class="button small outline">+ Add Education</summary>
                    <form method="post" action="<?= url('profile') ?>" class="stack up-inline-drawer">
                      <?= csrf() ?><input type="hidden" name="op" value="item_add"><input type="hidden" name="kind" value="education"><input type="hidden" name="return_tab" value="overview">
                      <?= field('Institution', 'institution', '', 'text', 'required placeholder="United International University"') ?>
                      <div class="form-grid">
                        <?= field('Program / Degree', 'program', '', 'text', 'required placeholder="B.Sc. in Computer Science & Engineering"') ?>
                        <?= field('Year / Batch', 'year', '', 'text', 'required placeholder="2019 — 2023"') ?>
                      </div>
                      <label>Details (honors, thesis, specialization)<textarea name="details" maxlength="3000"></textarea></label>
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
                              <?= csrf() ?><input type="hidden" name="op" value="item_delete"><input type="hidden" name="kind" value="education"><input type="hidden" name="return_tab" value="overview"><input type="hidden" name="id" value="<?= (int)$ed['id'] ?>">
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
            </section>

            <?php if (!$isOwner && ($bundle['jobs_posted'] || $bundle['research_posted'])): ?>
              <section class="panel al-section">
                <div class="al-section-head">
                  <div>
                    <span class="eyebrow">OPEN OPPORTUNITIES FROM <?= strtoupper(e($owner['name'])) ?></span>
                    <h2>Jobs &amp; Research</h2>
                  </div>
                </div>
                <div class="stack" style="gap:10px;">
                  <?php foreach ($bundle['jobs_posted'] as $jp): ?>
                    <div class="list-row">
                      <div>
                        <b><?= e($jp['title']) ?> · <?= e($jp['organization']) ?></b>
                        <small><?= e(status_label($jp['work_mode'])) ?><?= !empty($jp['location']) ? ' · ' . e($jp['location']) : '' ?> · Job circular</small>
                      </div>
                      <?php if (!$viewerIsAdmin): ?>
                        <a class="button small outline" href="<?= url('jobs', ['apply_id' => (int)$jp['id']]) ?>">View &amp; Apply</a>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                  <?php foreach ($bundle['research_posted'] as $rp): ?>
                    <div class="list-row">
                      <div>
                        <b><?= e($rp['title']) ?></b>
                        <small><?= e($rp['area'] ?: 'Research') ?><?= !empty($rp['duration']) ? ' · ' . e($rp['duration']) : '' ?></small>
                      </div>
                      <?php if (!$viewerIsAdmin): ?>
                        <a class="button small outline" href="<?= url('research', ['apply_id' => (int)$rp['id']]) ?>">Open</a>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              </section>
            <?php endif; ?>
          </section>

          <!-- TAB 2: Posts (Owner: compose + per-post audience controls; Other: filtered posts; Admin: all non-'Only me') -->
          <section id="al-panel-posts" class="al-panel" <?= $activeTab !== 'posts' ? 'hidden' : '' ?>>
            <?php if ($isOwner && $owner['status'] === 'active'): ?>
              <section class="panel al-section">
                <div class="al-section-head">
                  <div>
                    <span class="eyebrow">SHARE WITH UIU</span>
                    <h2>Write a post</h2>
                  </div>
                </div>
                <form method="post" enctype="multipart/form-data" action="<?= url('feed') ?>" class="stack">
                  <?= csrf() ?>
                  <input type="hidden" name="return_to" value="profile">
                  <textarea name="content" rows="3" maxlength="4000" placeholder="Share career lessons, hiring updates, tech insights, or alumni advice..."></textarea>
                  <div class="composer-bar" style="border-top:0;padding-top:0;">
                    <div class="composer-inputs">
                      <select name="post_type" aria-label="Post category">
                        <option value="general">General update</option>
                        <option value="opportunity">Job / Opportunity</option>
                        <option value="achievement">Milestone</option>
                        <option value="project_update">Project insight</option>
                        <option value="question">Question</option>
                      </select>
                      <select name="visibility" aria-label="Post audience">
                        <option value="signed_in_users">🌐 Public</option>
                        <option value="connections_only">👥 Connections only</option>
                        <option value="limited">🔒 Only me</option>
                      </select>
                      <label class="file-chip">
                        <span>Attach image</span>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                      </label>
                    </div>
                    <button class="button small">Publish post</button>
                  </div>
                </form>
              </section>
            <?php endif; ?>

            <section class="panel al-section">
              <div class="al-section-head">
                <div>
                  <span class="eyebrow"><?= $isOwner ? 'POSTS & AUDIENCE SETTINGS' : 'RECENT UPDATES' ?></span>
                  <h2><?= $isOwner ? 'My Posts' : e($owner['name']) . '\'s Posts' ?></h2>
                </div>
                <?php if ($isOwner && $bundle['archived_posts_count'] > 0): ?>
                  <a class="text-link" href="<?= url('settings') ?>">Archived posts (<?= (int)$bundle['archived_posts_count'] ?>) →</a>
                <?php endif; ?>
              </div>

              <?php if (!$bundle['posts']): ?>
                <div class="up-empty">
                  <p class="muted" style="margin:0;">
                    <?= $isOwner ? 'You have not published any posts yet.' : 'No posts are visible based on current privacy or connection settings.' ?>
                  </p>
                </div>
              <?php else: ?>
                <div class="stack">
                  <?php foreach ($bundle['posts'] as $ap):
                      $visMeta = post_visibility_meta((string)($ap['visibility'] ?? 'signed_in_users'));
                      $apPayload = $ap + ['name' => $owner['name']];
                      ?>
                    <article class="up-work-card">
                      <div class="al-post-top">
                        <div class="inline-form">
                          <span class="up-work-badge"><?= e($postTypeLabels[$ap['post_type']] ?? status_label((string)$ap['post_type'])) ?></span>
                          <span class="up-mono-tag"><?= e($ap['created_at']) ?> UTC · <?= $visMeta['icon'] ?> <?= e($visMeta['label']) ?></span>
                        </div>
                        <?php render_post_more_menu($apPayload, $viewerId, 'profile', (int)$owner['id']); ?>
                      </div>

                      <?php if (trim((string)$ap['content']) !== ''): ?>
                        <div class="post-body"><?= content($ap['content']) ?></div>
                      <?php endif; ?>

                      <?php if (!empty($ap['image_path'])): ?>
                        <div class="post-media">
                          <img src="<?= e(post_image_src((string)$ap['image_path'], (int)$ap['id'])) ?>" alt="Post by <?= e($owner['name']) ?>" loading="lazy">
                        </div>
                      <?php endif; ?>

                      <div class="al-post-foot">
                        <span class="small-text muted"><?= (int)$ap['like_count'] ?> reactions · <?= (int)$ap['comment_count'] ?> comments</span>
                        <?php if ($isOwner): ?>
                          <form method="post" action="<?= url('feed') ?>" class="inline-form">
                            <?= csrf() ?>
                            <input type="hidden" name="op" value="edit_privacy">
                            <input type="hidden" name="id" value="<?= (int)$ap['id'] ?>">
                            <input type="hidden" name="return_to" value="profile">
                            <input type="hidden" name="profile_id" value="<?= (int)$owner['id'] ?>">
                            <select name="visibility" aria-label="Change audience" class="al-aud-select">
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
          </section>

          <?php if ($isOwner): ?>
            <!-- TAB 3: Connections & Incoming Requests -->
            <section id="al-panel-connections" class="al-panel" <?= $activeTab !== 'connections' ? 'hidden' : '' ?>>
              <section class="panel al-section">
                <div class="al-section-head">
                  <div>
                    <span class="eyebrow">PENDING REQUESTS</span>
                    <h2>Connection Requests (<?= count($bundle['pending_incoming']) ?>)</h2>
                  </div>
                  <a class="text-link" href="<?= url('network') ?>">Discover members →</a>
                </div>
                <?php if (!$bundle['pending_incoming']): ?>
                  <p class="muted" style="margin:0;">No pending connection requests right now.</p>
                <?php else: ?>
                  <div class="stack" style="gap:10px;">
                    <?php foreach ($bundle['pending_incoming'] as $ir): ?>
                      <div class="list-row">
                        <div>
                          <b><a class="text-link" href="<?= url('profile', ['id' => (int)$ir['requester_id']]) ?>"><?= e($ir['requester_name']) ?></a></b>
                          <small><?= e(ucfirst($ir['requester_role'])) ?><?= $ir['subtitle'] !== '' ? ' · ' . e($ir['subtitle']) : '' ?> · <?= e($ir['department']) ?></small>
                        </div>
                        <div class="inline-form">
                          <form method="post" action="<?= url('network') ?>">
                            <?= csrf() ?><input type="hidden" name="op" value="accept"><input type="hidden" name="id" value="<?= (int)$ir['connection_id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= (int)$owner['id'] ?>">
                            <button class="button small">Accept</button>
                          </form>
                          <form method="post" action="<?= url('network') ?>">
                            <?= csrf() ?><input type="hidden" name="op" value="reject"><input type="hidden" name="id" value="<?= (int)$ir['connection_id'] ?>"><input type="hidden" name="return_to" value="profile"><input type="hidden" name="profile_id" value="<?= (int)$owner['id'] ?>">
                            <button class="button small outline">Decline</button>
                          </form>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </section>

              <section class="panel al-section">
                <div class="al-section-head">
                  <div>
                    <span class="eyebrow">YOUR NETWORK</span>
                    <h2>Connections (<?= (int)$bundle['connections_count'] ?>)</h2>
                  </div>
                  <a class="button small outline" href="<?= url('connections', ['id' => (int)$owner['id']]) ?>">View All Connections</a>
                </div>
                <?php if (!$bundle['connections_list']): ?>
                  <p class="muted" style="margin:0;">You have no connections yet. Explore students, faculty, and fellow alumni in Network.</p>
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
              </section>
            </section>

            <!-- TAB 4: Alumni Features (Jobs & Mentorship) -->
            <section id="al-panel-opportunities" class="al-panel" <?= $activeTab !== 'opportunities' ? 'hidden' : '' ?>>
              <section class="panel al-section">
                <div class="al-section-head">
                  <div>
                    <span class="eyebrow">CAREER PIPELINE</span>
                    <h2>Job Postings (<?= count($bundle['jobs_posted']) ?>)</h2>
                  </div>
                  <div class="inline-form">
                    <a class="button small" href="<?= url('jobs') ?>">＋ Post a Job</a>
                    <a class="button small outline" href="<?= url('applications') ?>">Review Applicants</a>
                  </div>
                </div>
                <?php if (!$bundle['jobs_posted']): ?>
                  <p class="muted" style="margin:0;">Share internships or full-time openings with UIU students and fellow graduates.</p>
                <?php else: ?>
                  <div class="stack" style="gap:10px;">
                    <?php foreach ($bundle['jobs_posted'] as $jp): ?>
                      <div class="list-row">
                        <div>
                          <b><?= e($jp['title']) ?> · <?= e($jp['organization']) ?></b>
                          <small><?= e(status_label($jp['work_mode'])) ?> · <?= (int)$jp['applicant_count'] ?> applicants · <span class="pill <?= $jp['status'] === 'open' ? 'active' : 'neutral' ?>"><?= e(status_label($jp['status'])) ?></span></small>
                        </div>
                        <a class="button small outline" href="<?= url('applications') ?>">Manage</a>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </section>

              <section class="panel al-section">
                <div class="al-section-head">
                  <div>
                    <span class="eyebrow">MENTORSHIP &amp; RESEARCH</span>
                    <h2>Project Mentorship &amp; Research Offers</h2>
                  </div>
                  <a class="button small outline" href="<?= url('research') ?>">Open Research Hub</a>
                </div>
                <?php if ($bundle['mentor_invites']): ?>
                  <h3 style="margin:0 0 8px;">Pending Mentorship Invitations</h3>
                  <div class="stack" style="gap:8px;margin-bottom:14px;">
                    <?php foreach ($bundle['mentor_invites'] as $mi): ?>
                      <div class="list-row">
                        <div>
                          <b><?= e($mi['project_title']) ?></b>
                          <small>Invited by <a class="text-link" href="<?= url('profile', ['id' => (int)$mi['inviter_id']]) ?>"><?= e($mi['inviter_name']) ?></a><?= !empty($mi['message']) ? ' · "' . e($mi['message']) . '"' : '' ?></small>
                        </div>
                        <div class="inline-form">
                          <form method="post" action="<?= url('profile') ?>">
                            <?= csrf() ?><input type="hidden" name="op" value="mentor_decision"><input type="hidden" name="id" value="<?= (int)$mi['id'] ?>"><input type="hidden" name="decision" value="accepted">
                            <button class="button small">Accept</button>
                          </form>
                          <form method="post" action="<?= url('profile') ?>">
                            <?= csrf() ?><input type="hidden" name="op" value="mentor_decision"><input type="hidden" name="id" value="<?= (int)$mi['id'] ?>"><input type="hidden" name="decision" value="declined">
                            <button class="button small outline">Decline</button>
                          </form>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <?php if ($bundle['mentored_projects']): ?>
                  <h3 style="margin:0 0 8px;">Active Mentored Student Projects (<?= count($bundle['mentored_projects']) ?>)</h3>
                  <div class="stack" style="gap:8px;margin-bottom:14px;">
                    <?php foreach ($bundle['mentored_projects'] as $mp): ?>
                      <div class="list-row">
                        <div>
                          <b><?= e($mp['title']) ?></b>
                          <small>Led by <a class="text-link" href="<?= url('profile', ['id' => (int)$mp['owner_id']]) ?>"><?= e($mp['owner_name']) ?></a> · <?= e($mp['category'] ?: 'Project') ?></small>
                        </div>
                        <a class="button small outline" href="<?= url('projects') ?>">View project</a>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <?php if ($bundle['research_posted']): ?>
                  <h3 style="margin:0 0 8px;">Your Research Opportunities (<?= count($bundle['research_posted']) ?>)</h3>
                  <div class="stack" style="gap:8px;">
                    <?php foreach ($bundle['research_posted'] as $rp): ?>
                      <div class="list-row">
                        <div>
                          <b><?= e($rp['title']) ?></b>
                          <small><?= e($rp['area'] ?: 'Research') ?> · <?= (int)$rp['applicant_count'] ?> applicants</small>
                        </div>
                        <a class="button small outline" href="<?= url('applications') ?>">Applicants</a>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php elseif (!$bundle['mentor_invites'] && !$bundle['mentored_projects']): ?>
                  <p class="muted" style="margin:0;">You can mentor student capstone projects (via invitations) or post research collaborations from the Research Hub.</p>
                <?php endif; ?>
              </section>
            </section>

            <!-- TAB 5: Account (Email, Phone, Privacy, Password Change, Logout) -->
            <section id="al-panel-account" class="al-panel" <?= $activeTab !== 'account' ? 'hidden' : '' ?>>
              <section class="panel al-section">
                <div class="al-section-head">
                  <div>
                    <span class="eyebrow">PRIVACY &amp; ACCESS</span>
                    <h2>Privacy Settings</h2>
                  </div>
                  <a class="text-link" href="<?= url('settings') ?>">Full Settings &amp; Mutes →</a>
                </div>
                <form method="post" action="<?= url('profile') ?>" class="stack">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="alumni_privacy">
                  <div class="form-grid">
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
                  </div>
                  <div><button class="button small">Save Privacy Preferences</button></div>
                </form>
              </section>

              <div class="two-col">
                <section class="panel al-section">
                  <div class="al-section-head">
                    <div>
                      <span class="eyebrow">CONTACT DETAILS</span>
                      <h2>Account</h2>
                    </div>
                    <form method="post" action="<?= url('logout') ?>" style="margin:0;">
                      <?= csrf() ?>
                      <button type="submit" class="button small danger-outline">Log out</button>
                    </form>
                  </div>
                  <div class="up-info-list">
                    <div class="up-info-row">
                      <span class="up-info-icon" aria-hidden="true">✉</span>
                      <div class="up-info-body">
                        <span class="up-info-label">EMAIL</span>
                        <span class="up-info-val"><?= e($owner['email']) ?></span>
                      </div>
                    </div>
                    <div class="up-info-row">
                      <span class="up-info-icon" aria-hidden="true">☎</span>
                      <div class="up-info-body">
                        <span class="up-info-label">PHONE</span>
                        <span class="up-info-val"><?= e(!empty($prof['phone']) ? $prof['phone'] : 'Not set — add in Edit Profile') ?></span>
                      </div>
                    </div>
                  </div>
                </section>

                <section class="panel al-section">
                  <div class="al-section-head">
                    <div>
                      <span class="eyebrow">SECURITY</span>
                      <h2>Change password</h2>
                    </div>
                  </div>
                  <form method="post" action="<?= url('profile') ?>" class="stack">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="password_change">
                    <input type="hidden" name="return_tab" value="account">
                    <?= field('Current password', 'current_password', '', 'password', 'required autocomplete="current-password"') ?>
                    <div class="form-grid">
                      <?= field('New password', 'new_password', '', 'password', 'required autocomplete="new-password"') ?>
                      <?= field('Confirm new password', 'confirm_password', '', 'password', 'required autocomplete="new-password"') ?>
                    </div>
                    <button class="button small outline">Update Password</button>
                  </form>
                </section>
              </div>
            </section>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if (!$isOwner && !$viewerIsAdmin && $viewer['status'] === 'active'): ?>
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
              <textarea name="details" rows="3" maxlength="1000"></textarea>
            </label>
            <div class="up-report-actions">
              <button type="button" class="button outline small" id="up-report-cancel">Cancel</button>
              <button type="submit" class="button small">Submit Report</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <script>
    (function () {
      var tabs = document.querySelectorAll('[data-al-tab]');
      var panels = {
        overview: document.getElementById('al-panel-overview'),
        posts: document.getElementById('al-panel-posts'),
        connections: document.getElementById('al-panel-connections'),
        opportunities: document.getElementById('al-panel-opportunities'),
        account: document.getElementById('al-panel-account')
      };
      function activate(name) {
        if (!panels[name]) return;
        tabs.forEach(function (btn) {
          btn.classList.toggle('is-active', btn.getAttribute('data-al-tab') === name);
        });
        Object.keys(panels).forEach(function (k) {
          if (panels[k]) panels[k].hidden = (k !== name);
        });
      }
      tabs.forEach(function (btn) {
        btn.addEventListener('click', function () { activate(btn.getAttribute('data-al-tab')); });
      });
      document.querySelectorAll('[data-al-tab-jump]').forEach(function (btn) {
        btn.addEventListener('click', function () { activate(btn.getAttribute('data-al-tab-jump')); });
      });
    })();
    </script>
    <?php
    if (function_exists('render_post_modals')) {
        render_post_modals();
    }
}
