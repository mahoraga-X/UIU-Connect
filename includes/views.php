<?php
require_once __DIR__ . '/feature-views.php';
require_once __DIR__ . '/feature-views-more.php';

if (feature_view($page, $user) || feature_view_more($page, $user)) {
    return;
}

if ($page === 'home') {
    $landingStats = [
        'members' => 0,
        'students' => 0,
        'alumni' => 0,
        'faculty' => 0,
        'clubs' => 0,
        'events' => 0,
        'jobs' => 0,
        'collabs' => 0,
    ];
    $featuredNotice = null;
    $featuredCollab = null;
    $featuredClubs = [];
    try {
        $statRow = db()->query(
            "SELECT
                (SELECT COUNT(*) FROM users WHERE status = 'active' AND role IN ('student','alumni','faculty')) AS members,
                (SELECT COUNT(*) FROM users WHERE status = 'active' AND role = 'student') AS students,
                (SELECT COUNT(*) FROM users WHERE status = 'active' AND role = 'alumni') AS alumni,
                (SELECT COUNT(*) FROM users WHERE status = 'active' AND role = 'faculty') AS faculty,
                (SELECT COUNT(*) FROM club_profiles WHERE status = 'active') AS clubs,
                (SELECT COUNT(*) FROM events WHERE status IN ('upcoming','ongoing')) AS events,
                (SELECT COUNT(*) FROM jobs WHERE status = 'open') AS jobs,
                ((SELECT COUNT(*) FROM research_opportunities WHERE status IN ('open','filled'))
                 + (SELECT COUNT(*) FROM projects WHERE status IN ('open','filled'))) AS collabs"
        )->fetch();
        if ($statRow) {
            foreach ($landingStats as $k => $_) {
                $landingStats[$k] = (int)($statRow[$k] ?? 0);
            }
        }
        $featuredNotice = db()->query(
            "SELECT id, title, category, published_at
             FROM university_notices
             WHERE published_at IS NOT NULL AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP)
             ORDER BY pinned DESC, urgent DESC, published_at DESC
             LIMIT 1"
        )->fetch() ?: null;
        $featuredCollab = db()->query(
            "SELECT r.title, r.area, r.organization, u.name AS owner_name, u.role AS owner_role
             FROM research_opportunities r
             JOIN users u ON u.id = r.owner_user_id
             WHERE r.status = 'open'
             ORDER BY r.created_at DESC
             LIMIT 1"
        )->fetch() ?: null;
        $featuredClubs = db()->query(
            "SELECT id, created_by_user_id, name, category
             FROM club_profiles
             WHERE status = 'active'
             ORDER BY id ASC
             LIMIT 6"
        )->fetchAll() ?: [];
    } catch (Throwable $e) {
        // Safe fallback if landing aggregates are unavailable
    }
    $ctaHref = url($user ? 'feed' : 'register');
    $ctaLabel = $user ? 'Open your feed' : 'Join with UIU email';
    ?>
  <div class="landing-page" id="landing-top">
    <!-- SECTION 1: HERO (Editorial Left Copy + Interactive Three.js/GSAP Particle Logo Right) -->
    <section class="hero landing-hero">
      <div class="hero-copy">
        <span class="eyebrow landing-badge-pill">
          <span class="landing-pulse-dot" aria-hidden="true"></span>
          <span>UNITED INTERNATIONAL UNIVERSITY · VERIFIED CAMPUS HUB</span>
        </span>
        <h1>Where UIU minds<br><em>connect, build &amp; launch.</em></h1>
        <p>The dedicated university network for students, alumni, faculty, and clubs—uniting campus updates, developer portfolios, one-click Harvard CVs, research labs, and real-time messaging.</p>
        <div class="hero-actions">
          <a class="button lime-glow-active" href="<?= $ctaHref ?>"><?= e($ctaLabel) ?> →</a>
          <a class="button outline" href="#platform">Explore platform</a>
          <a class="text-link" href="<?= url('notices') ?>">Campus notices</a>
        </div>
        <div class="trust-line">
          <span class="trust-icon">✓</span>
          <span>Built around an admin-verified student, alumni, faculty, and club community</span>
        </div>
        <nav class="landing-jump-nav" aria-label="Landing sections">
          <a href="#workspace">Live Workspace</a>
          <a href="#platform">Platform</a>
          <a href="#roles">Who It&#39;s For</a>
          <a href="#clubs">Clubs &amp; Reach</a>
          <a href="#verification">Verification</a>
        </nav>
      </div>
      <div class="hero-art">
        <div class="orbit orbit-one"></div>
        <div class="orbit orbit-two"></div>
        <div id="hero-particle-stage" class="hero-particle-stage" aria-hidden="true"></div>
        <div class="art-core uiu-hero-core">
          <svg class="uiu-hero-svg" viewBox="200 185 400 455" role="img" aria-label="UIU Connect: an open book inside a shield, two pages joined at the spine">
            <g transform="translate(0 -12)">
              <path class="uiu-shield-fill" d="M240 215 H560 V370 C560 450 490 505 400 545 C310 505 240 450 240 370 Z"/>
              <path class="uiu-shield" pathLength="1" d="M240 215 H560 V370 C560 450 490 505 400 545 C310 505 240 450 240 370 Z"/>
              <path class="uiu-glint" pathLength="1" aria-hidden="true" d="M240 215 H560 V370 C560 450 490 505 400 545 C310 505 240 450 240 370 Z"/>
              <path class="uiu-pl" d="M392 342 C372 324 335 318 300 328 V410 C335 400 372 406 392 424 Z"/>
              <path class="uiu-pr" d="M408 342 C428 324 465 318 500 328 V410 C465 400 428 406 408 424 Z"/>
              <circle class="uiu-node" cx="400" cy="296" r="8"/>
            </g>
            <text class="uiu-word" x="400" y="613" text-anchor="middle" letter-spacing="10"><tspan font-weight="700" fill="#f7931e">UIU</tspan><tspan font-weight="600" dx="12" fill="#737E91">CONNECT</tspan></text>
          </svg>
        </div>
        <div class="float-card card-top"><b>✳</b><span>Developer<br>Portfolios</span></div>
        <div class="float-card card-bottom"><b>↗</b><span>Generate<br>Harvard CV</span></div>
        <span class="hero-particle-hint" aria-hidden="true">Hover or click logo</span>
        <i class="dot dot-a"></i>
        <i class="dot dot-b"></i>
      </div>
    </section>

    <!-- SECTION 2: LIVE CAMPUS WORKSPACE PREVIEW -->
    <section id="workspace" class="landing-section landing-reveal">
      <div class="landing-workspace panel">
        <div class="landing-ws-bar">
          <div class="landing-ws-dots">
            <span></span><span></span><span></span>
            <small>UIU Connect · Live Campus Workspace</small>
          </div>
          <span class="landing-ws-status">
            <i aria-hidden="true"></i>
            <span><?= (int)$landingStats['members'] ?> Verified Members Online-Ready</span>
          </span>
        </div>

        <div class="landing-ws-grid">
          <!-- Left: Community Snapshot + Harvard CV -->
          <div class="landing-ws-card">
            <div class="landing-ws-profile">
              <span class="avatar md">U</span>
              <div>
                <b>Developer Portfolio &amp; CV</b>
                <small class="muted">Students · Alumni · Faculty</small>
              </div>
            </div>
            <span class="pill active">One-Click Harvard CV Studio</span>
            <div class="landing-ws-kpis">
              <div>
                <b><?= (int)$landingStats['students'] ?></b>
                <small>Students</small>
              </div>
              <div>
                <b><?= (int)$landingStats['alumni'] + (int)$landingStats['faculty'] ?></b>
                <small>Alumni &amp; Faculty</small>
              </div>
            </div>
          </div>

          <!-- Center: Live Highlight (Official Notice + Collaboration Call) -->
          <div class="landing-ws-card is-accent-card">
            <div class="landing-ws-head">
              <span class="eyebrow">LIVE CAMPUS PULSE</span>
              <span class="pill neutral"><?= $featuredCollab ? e(ucfirst($featuredCollab['owner_role'])) : 'Open Call' ?></span>
            </div>
            <?php if ($featuredCollab): ?>
              <h3><?= e($featuredCollab['title']) ?></h3>
              <p class="muted">Posted by <?= e($featuredCollab['owner_name']) ?><?= !empty($featuredCollab['area']) ? ' · ' . e($featuredCollab['area']) : '' ?></p>
            <?php else: ?>
              <h3>Research &amp; Capstone Collaboration</h3>
              <p class="muted">Connect with faculty labs, alumni engineers, and student project teams across departments.</p>
            <?php endif; ?>
            <?php if ($featuredNotice): ?>
              <div class="landing-ws-notice">
                <span class="pill accent"><?= e($featuredNotice['category'] ?: 'Notice') ?></span>
                <a href="<?= url('notices') ?>"><?= e($featuredNotice['title']) ?></a>
              </div>
            <?php endif; ?>
            <div class="landing-ws-foot">
              <span class="muted"><?= (int)$landingStats['jobs'] ?> open jobs · <?= (int)$landingStats['collabs'] ?> collabs</span>
              <a class="text-link" href="<?= url($user ? 'collaboration' : 'register') ?>"><?= $user ? 'Open Collaboration →' : 'Join to Apply →' ?></a>
            </div>
          </div>

          <!-- Right: Active UIU Clubs -->
          <div class="landing-ws-card">
            <span class="eyebrow">ACTIVE UIU CLUBS</span>
            <div class="landing-ws-club-list">
              <?php if ($featuredClubs): ?>
                <?php foreach (array_slice($featuredClubs, 0, 4) as $fc): ?>
                  <a href="<?= url($user ? 'profile' : 'clubs', $user ? ['id' => (int)$fc['created_by_user_id']] : []) ?>" class="landing-ws-club-row">
                    <span><?= e($fc['name']) ?></span>
                    <small>Explore →</small>
                  </a>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="landing-ws-club-row"><span>UIU Computer Club</span><small>Active</small></div>
                <div class="landing-ws-club-row"><span>UIU Robotics Club</span><small>Active</small></div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- SECTION 3: SIX CORE PLATFORM PILLARS (BENTO GRID) -->
    <section id="platform" class="landing-section landing-reveal">
      <div class="landing-sec-head">
        <div>
          <span class="eyebrow">PLATFORM ARCHITECTURE</span>
          <h2>Every campus workflow in one connected space.</h2>
        </div>
        <p class="muted">Built specifically around how UIU students, alumni, faculty, and official clubs collaborate every semester.</p>
      </div>

      <div class="landing-bento-grid">
        <a href="<?= url($user ? 'feed' : 'register') ?>" class="panel landing-bento-card">
          <div class="landing-bento-ico" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/></svg>
          </div>
          <h3>Campus Feed &amp; Official Notices</h3>
          <p class="muted">Follow verified connections, club milestones, and pinned university announcements in a focused campus stream.</p>
          <div class="landing-tags"><span>Feed</span><span>Saved Posts</span><span>Notices</span></div>
        </a>

        <a href="<?= url($user ? 'network' : 'register') ?>" class="panel landing-bento-card">
          <div class="landing-bento-ico" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <h3>People &amp; Developer Portfolios</h3>
          <p class="muted">Discover peers, alumni, and faculty. Present projects, research, education timelines, work history, and tech stacks.</p>
          <div class="landing-tags"><span>Portfolios</span><span>Education</span><span>Skills</span></div>
        </a>

        <a href="<?= url($user ? 'jobs' : 'register') ?>" class="panel landing-bento-card">
          <div class="landing-bento-ico" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M2 12h20"/></svg>
          </div>
          <h3>Jobs &amp; One-Click Harvard CV</h3>
          <p class="muted">Browse verified internships and engineering openings posted by alumni and faculty, and apply with a Harvard-format PDF CV.</p>
          <div class="landing-tags"><span>Harvard CV</span><span>Alumni Jobs</span><span>PDF Export</span></div>
        </a>

        <a href="<?= url($user ? 'collaboration' : 'register') ?>" class="panel landing-bento-card">
          <div class="landing-bento-ico" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="3"/><circle cx="5" cy="19" r="3"/><circle cx="19" cy="19" r="3"/><line x1="10.5" y1="7.5" x2="6.5" y2="16.5"/><line x1="13.5" y1="7.5" x2="17.5" y2="16.5"/><line x1="8" y1="19" x2="16" y2="19"/></svg>
          </div>
          <h3>Research &amp; Project Collaboration</h3>
          <p class="muted">Recruit thesis co-researchers, FYDP teammates, or lab collaborators with multi-role and topic filters.</p>
          <div class="landing-tags"><span>Research Labs</span><span>Projects</span><span>Team Match</span></div>
        </a>

        <a href="<?= url($user ? 'clubs' : 'register') ?>" class="panel landing-bento-card">
          <div class="landing-bento-ico" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
          </div>
          <h3>Official UIU Clubs &amp; Events</h3>
          <p class="muted">Explore all <?= (int)$landingStats['clubs'] ?> verified clubs, follow club updates, message coordinators, and RSVP for campus events.</p>
          <div class="landing-tags"><span><?= (int)$landingStats['clubs'] ?> Clubs</span><span><?= (int)$landingStats['events'] ?> Events</span><span>Join &amp; Chat</span></div>
        </a>

        <a href="<?= url($user ? 'messages' : 'register') ?>" class="panel landing-bento-card">
          <div class="landing-bento-ico" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          </div>
          <h3>Real-Time Campus Messaging</h3>
          <p class="muted">Direct chats, moderated group chats, file &amp; photo sharing, reply/forward actions, and filtered message requests.</p>
          <div class="landing-tags"><span>Direct &amp; Groups</span><span>File Share</span><span>Live Presence</span></div>
        </a>
      </div>
    </section>

    <!-- SECTION 4: INTERACTIVE ROLE SWITCHER -->
    <section id="roles" class="landing-section landing-reveal">
      <div class="landing-sec-center">
        <span class="eyebrow">FOUR VERIFIED ROLES</span>
        <h2>Tailored for every member of UIU.</h2>
      </div>

      <div class="landing-role-tabs" role="tablist" aria-label="University roles"
           data-stat-students="<?= (int)$landingStats['students'] ?>"
           data-stat-alumni="<?= (int)$landingStats['alumni'] ?>"
           data-stat-faculty="<?= (int)$landingStats['faculty'] ?>"
           data-stat-clubs="<?= (int)$landingStats['clubs'] ?>"
           data-stat-jobs="<?= (int)$landingStats['jobs'] ?>"
           data-stat-collabs="<?= (int)$landingStats['collabs'] ?>"
           data-stat-events="<?= (int)$landingStats['events'] ?>">
        <button type="button" role="tab" aria-selected="true" data-role="students" class="landing-role-tab is-active">Students</button>
        <button type="button" role="tab" aria-selected="false" data-role="alumni" class="landing-role-tab">Alumni</button>
        <button type="button" role="tab" aria-selected="false" data-role="faculty" class="landing-role-tab">Faculty</button>
        <button type="button" role="tab" aria-selected="false" data-role="clubs" class="landing-role-tab">Clubs &amp; Forums</button>
      </div>

      <div class="panel landing-role-spotlight" id="landing-role-panel" role="tabpanel">
        <div class="landing-role-copy">
          <span id="landing-role-eyebrow" class="eyebrow">FOR UNDERGRADUATE &amp; GRADUATE STUDENTS</span>
          <h3 id="landing-role-title">Turn coursework and club builds into a career-ready portfolio.</h3>
          <p id="landing-role-desc" class="muted">Document your education and project timelines, team up on research or capstone builds, and apply to alumni-shared roles with a one-click Harvard CV.</p>
          <ul id="landing-role-bullets" class="landing-role-list">
            <li><span class="trust-icon">✓</span><span>Build a verified developer &amp; academic portfolio</span></li>
            <li><span class="trust-icon">✓</span><span>Generate and attach a Harvard-style PDF CV in one click</span></li>
            <li><span class="trust-icon">✓</span><span>Post project/research requests and join official UIU clubs</span></li>
          </ul>
        </div>
        <div class="landing-role-metrics">
          <div class="landing-role-metrics-head">
            <strong id="landing-role-card-label">Student Quick Highlights</strong>
            <span class="pill active">Active Role</span>
          </div>
          <div id="landing-role-metric-rows" class="landing-role-metric-rows">
            <div class="landing-metric-row"><span>Verified Student Profiles</span><b class="accent-val"><?= (int)$landingStats['students'] ?></b></div>
            <div class="landing-metric-row"><span>Open Career Circulars</span><b><?= (int)$landingStats['jobs'] ?> Open</b></div>
            <div class="landing-metric-row"><span>Research &amp; Project Calls</span><b><?= (int)$landingStats['collabs'] ?> Active</b></div>
          </div>
        </div>
      </div>
    </section>

    <!-- SECTION 5: REAL CAMPUS NUMBERS & FEATURED UIU CLUBS -->
    <section id="clubs" class="landing-section landing-reveal">
      <div class="landing-kpi-grid">
        <div class="panel landing-kpi-card">
          <b class="landing-countup" data-countup="<?= (int)$landingStats['members'] ?>"><?= (int)$landingStats['members'] ?></b>
          <small>Verified UIU Members</small>
        </div>
        <div class="panel landing-kpi-card">
          <b class="landing-countup" data-countup="<?= (int)$landingStats['clubs'] ?>"><?= (int)$landingStats['clubs'] ?></b>
          <small>Official Clubs &amp; Forums</small>
        </div>
        <div class="panel landing-kpi-card">
          <b class="landing-countup" data-countup="<?= (int)$landingStats['events'] ?>"><?= (int)$landingStats['events'] ?></b>
          <small>Upcoming Campus Events</small>
        </div>
        <div class="panel landing-kpi-card">
          <b class="landing-countup" data-countup="<?= (int)$landingStats['jobs'] + (int)$landingStats['collabs'] ?>"><?= (int)$landingStats['jobs'] + (int)$landingStats['collabs'] ?></b>
          <small>Open Jobs &amp; Collabs</small>
        </div>
      </div>

      <div class="panel landing-clubs-strip">
        <div>
          <strong>Featured UIU Clubs &amp; Societies</strong>
          <small class="muted" style="display:block;">Follow club updates, register for campus events, or message club officers directly.</small>
        </div>
        <div class="landing-club-chips">
          <?php foreach ($featuredClubs as $fc): ?>
            <a class="tag" href="<?= url($user ? 'profile' : 'clubs', $user ? ['id' => (int)$fc['created_by_user_id']] : []) ?>"><?= e($fc['name']) ?></a>
          <?php endforeach; ?>
          <a class="button small outline" href="<?= url($user ? 'clubs' : 'register') ?>">View all <?= (int)$landingStats['clubs'] ?> clubs →</a>
        </div>
      </div>
    </section>

    <!-- SECTION 6: 3-STEP VERIFICATION & FINAL CTA -->
    <section id="verification" class="landing-section landing-reveal">
      <div class="landing-sec-head">
        <div>
          <span class="eyebrow">TRUSTED CAMPUS ACCESS</span>
          <h2>Verified in three simple steps.</h2>
        </div>
        <p class="muted">Every profile, job circular, and research listing belongs to a verified member of United International University.</p>
      </div>

      <div class="landing-steps-wrap">
        <div class="landing-beam-track" aria-hidden="true">
          <span class="landing-beam-runner"></span>
        </div>
        <div class="landing-steps-grid">
          <article class="panel landing-step-card is-accent-card">
            <span class="eyebrow">01 / REGISTER</span>
            <h3>Sign up with your UIU details</h3>
            <p class="muted">Select your role—Student, Alumni, Faculty, or Club—and submit your university profile details.</p>
          </article>
          <article class="panel landing-step-card">
            <span class="eyebrow">02 / VERIFY</span>
            <h3>Campus affiliation check</h3>
            <p class="muted">University affiliation checks keep job circulars, club rosters, and research calls authentic.</p>
          </article>
          <article class="panel landing-step-card">
            <span class="eyebrow">03 / LAUNCH</span>
            <h3>Connect &amp; collaborate</h3>
            <p class="muted">Publish updates, generate your Harvard CV, join clubs, and message peers in real time.</p>
          </article>
        </div>
      </div>

      <div class="panel landing-cta-banner">
        <div>
          <h2>Ready to step into UIU Connect?</h2>
          <p class="muted">Build your developer portfolio, connect across UIU batches, and apply with a one-click Harvard CV.</p>
        </div>
        <div class="inline-form">
          <a class="button lime-glow-active" href="<?= $ctaHref ?>"><?= e($ctaLabel) ?> →</a>
          <?php if (!$user): ?>
            <a class="button outline" href="<?= url('login') ?>">Sign in</a>
          <?php else: ?>
            <a class="button outline" href="<?= url('cv') ?>">Generate CV</a>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </div>
<?php return;
}

if ($page === 'login' || $page === 'register') { ?>
  <section class="auth-layout">
    <div class="auth-aside">
      <span class="eyebrow">A COMMUNITY THAT MOVES WITH YOU</span>
      <h1><?= $page === 'login' ? 'Welcome back.' : 'Find your people.' ?></h1>
      <p>Connect across developer portfolios, classes, research labs, clubs, and career opportunities.</p>
      <div class="auth-aside-mark">UIU</div>
    </div>
    <div class="auth-box">
      <span class="eyebrow"><?= $page === 'login' ? 'YOUR NETWORK IS WAITING' : 'GET STARTED' ?></span>
      <h2><?= $page === 'login' ? 'Sign in' : 'Create an account' ?></h2>
      <p class="muted"><?= $page === 'login' ? 'Continue where you left off.' : 'Join as a student, alumnus, or faculty member.' ?></p>
      <form method="post" action="<?= url($page) ?>" class="stack">
        <?= csrf() ?>
        <?php if ($page === 'register') echo field('Full name', 'name', '', 'text', 'required autocomplete="name" placeholder="Ada Lovelace"'); ?>
        <?= field('Email address', 'email', '', 'email', 'required autocomplete="email" placeholder="you@university.edu"') ?>
        <?= field('Password', 'password', '', 'password', 'required autocomplete="' . ($page === 'login' ? 'current-password' : 'new-password') . '"') ?>
        <?php if ($page === 'register'): ?>
          <label>Account type
            <select name="role" required>
              <option value="student">Student</option>
              <option value="alumni">Alumni</option>
              <option value="faculty">Faculty</option>
              <option value="club">Club</option>
            </select>
          </label>
          <p class="form-note">Testing quick codes: password <strong>999</strong> = Student (<code>*@bscse.uiu.ac.bd</code>), <strong>888</strong> = Alumni, <strong>777</strong> = Faculty, <strong>666</strong> = Club.</p>
        <?php endif; ?>
        <button class="button full"><?= $page === 'login' ? 'Sign in' : 'Create account' ?> →</button>
      </form>
      <p class="auth-switch">
        <?= $page === 'login' ? 'New to the network?' : 'Already have an account?' ?>
        <a href="<?= url($page === 'login' ? 'register' : 'login') ?>"><?= $page === 'login' ? 'Create an account' : 'Sign in' ?></a>
      </p>
    </div>
  </section>
<?php return;
}

if (!$user) { ?>
  <section class="restricted">
    <span class="eyebrow">MEMBER ACCESS</span>
    <h1>Sign in to explore <?= e($page) ?>.</h1>
    <p class="muted" style="margin:0 0 22px;">Verified students, alumni, and faculty can access the full campus network, portfolios, and opportunities.</p>
    <a class="button" href="<?= url('login') ?>">Sign in to continue →</a>
  </section>
<?php return;
}

if ($page === 'verify') {
    $s = db()->prepare('SELECT kind,university_id,institutional_email,status,decision_note,created_at FROM user_verifications WHERE user_id=? ORDER BY id DESC');
    $s->execute([$user['id']]);
    $reqs = $s->fetchAll();
    ?>
  <section class="page-head">
    <div>
      <span class="eyebrow">ACCOUNT STATUS</span>
      <h1>Affiliation verification</h1>
      <p>Verify your university status to unlock posting, messaging, connections, CV storage, and applications.</p>
    </div>
    <span class="pill <?= $user['status'] === 'active' ? 'active' : 'pending' ?>"><?= e(status_label($user['status'])) ?></span>
  </section>
  <div class="two-col">
    <section class="panel">
      <h2>Submit affiliation details</h2>
      <form method="post" class="stack">
        <?= csrf() ?>
        <?= field('University ID (private)', 'university_id', '', 'text', 'placeholder="e.g. 2026-CS-104"') ?>
        <?= field('Institutional email (optional)', 'institutional_email', '', 'email', 'placeholder="name@university.edu"') ?>
        <label>Verification note
          <textarea name="proof_note" required maxlength="1000" placeholder="Describe your department, batch, or faculty affiliation evidence for admin review."></textarea>
        </label>
        <button class="button">Submit for review →</button>
      </form>
    </section>
    <section class="panel">
      <h2>Request history</h2>
      <?php if (!$reqs): ?>
        <p class="muted">No verification requests submitted yet.</p>
      <?php endif; ?>
      <?php foreach ($reqs as $r): ?>
        <div class="list-row">
          <div>
            <b><?= e(status_label($r['kind'])) ?></b>
            <small><?= e($r['created_at']) ?> UTC<?= !empty($r['decision_note']) ? ' · Note: ' . e($r['decision_note']) : '' ?></small>
          </div>
          <span class="pill <?= e($r['status'] === 'approved' ? 'active' : ($r['status'] === 'rejected' ? 'rejected' : 'pending')) ?>"><?= e(status_label($r['status'])) ?></span>
        </div>
      <?php endforeach; ?>
      <p class="form-note" style="margin-top:14px;">Verification records are private and visible only to authorized administrators.</p>
    </section>
  </div>
<?php return;
}
