<?php
require_once __DIR__ . '/feature-views.php';
require_once __DIR__ . '/feature-views-more.php';

if (feature_view($page, $user) || feature_view_more($page, $user)) {
    return;
}

if ($page === 'home') { ?>
  <section class="hero">
    <div class="hero-copy">
      <span class="eyebrow">THE CAMPUS CONNECTION</span>
      <h1>Good things happen<br><em>when we connect.</em></h1>
      <p>A verified university community for developer portfolios, LinkedIn-style campus updates, one-click Harvard CVs, research, and career opportunities.</p>
      <div class="hero-actions">
        <a class="button" href="<?= url($user ? 'feed' : 'register') ?>"><?= $user ? 'Open your feed' : 'Join your community' ?> →</a>
        <a class="text-link" href="<?= url('jobs') ?>">Browse opportunities</a>
      </div>
      <div class="trust-line">
        <span class="trust-icon">✓</span>
        <span>Built around a verified student, alumni, and faculty network</span>
      </div>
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

  <section class="home-strip">
    <div>
      <span class="strip-icon">◎</span>
      <b>LinkedIn-style campus feed</b>
      <small>Share milestones, projects, and opportunities</small>
    </div>
    <div>
      <span class="strip-icon">⌘</span>
      <b>Developer portfolio profiles</b>
      <small>Showcase projects, tech stack, and experience</small>
    </div>
    <div>
      <span class="strip-icon">↗</span>
      <b>Generate CV</b>
      <small>Build a Harvard-style PDF from your profile and apply</small>
    </div>
  </section>

  <section class="home-bottom">
    <div>
      <span class="eyebrow">ONE COMMUNITY, MANY PATHS</span>
      <h2>Keep the connection.<br><em>Grow what comes next.</em></h2>
    </div>
    <p>Build a developer-grade academic portfolio, generate an authentic Harvard-style CV in one click, and apply directly to internships, research labs, and team projects.</p>
  </section>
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
