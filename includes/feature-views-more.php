<?php
declare(strict_types=1);

function feature_view_more(string $p, ?array $u): bool {
    // -------------------------------------------------------------------------
    // UNIVERSITY NOTICES (PUBLIC & SIGNED IN)
    // -------------------------------------------------------------------------
    if ($p === 'notices') {
        $rows = db()->query("SELECT n.*, u.name FROM university_notices n JOIN users u ON u.id = n.author_user_id WHERE n.published_at IS NOT NULL AND (n.expires_at IS NULL OR n.expires_at > CURRENT_TIMESTAMP) ORDER BY n.pinned DESC, n.urgent DESC, n.published_at DESC LIMIT 50")->fetchAll();
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">OFFICIAL UNIVERSITY UPDATES</span>
            <h1>Notices &amp; announcements</h1>
            <p>Verified campus notices, academic deadlines, and administrative updates.</p>
          </div>
        </section>

        <?php if (!$rows): ?>
          <div class="panel empty">
            <span>✳</span>
            <h2>No active notices</h2>
            <p>Official updates published by university administrators will appear here.</p>
          </div>
        <?php else: ?>
          <div class="card-grid">
            <?php foreach ($rows as $r):
                $isPinned = filter_var($r['pinned'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $isUrgent = filter_var($r['urgent'] ?? false, FILTER_VALIDATE_BOOLEAN);
                ?>
              <article class="panel opportunity">
                <div class="opportunity-head">
                  <div class="inline-form">
                    <span class="pill accent"><?= e($r['category'] ?: 'Notice') ?></span>
                    <?php if ($isPinned): ?><span class="pill neutral">Pinned</span><?php endif; ?>
                    <?php if ($isUrgent): ?><span class="pill urgent">Urgent</span><?php endif; ?>
                  </div>
                  <span class="pill neutral"><?= e(status_label((string)($r['audience'] ?? 'all'))) ?></span>
                </div>
                <h2><?= e($r['title']) ?></h2>
                <p><?= content($r['content']) ?></p>
                <div class="opportunity-meta">
                  <span>Published by <?= e($r['name']) ?></span>
                  <span><?= e($r['published_at']) ?> UTC</span>
                  <?php if (!empty($r['expires_at'])): ?><span>Expires <?= e($r['expires_at']) ?> UTC</span><?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif;
        return true;
    }

    if (!$u) {
        return false;
    }
    $uid = (int)$u['id'];

    // -------------------------------------------------------------------------
    // JOBS & INTERNSHIPS (WITH ONE-CLICK HARVARD CV APPLY)
    // -------------------------------------------------------------------------
    if ($p === 'jobs') {
        $filter = trim((string)($_GET['q'] ?? ''));
        $modeFilter = (string)($_GET['mode'] ?? 'all');
        if (!in_array($modeFilter, ['all', 'onsite', 'hybrid', 'remote'], true)) {
            $modeFilter = 'all';
        }
        $applyId = (int)($_GET['apply_id'] ?? 0);

        $hasStudentCv = false;
        if ($u['role'] === 'student') {
            $cvq = db()->prepare('SELECT cv_path FROM student_profiles WHERE user_id = ?');
            $cvq->execute([$uid]);
            $hasStudentCv = (bool)$cvq->fetchColumn();
        }

        $sql = "SELECT j.*, u.name AS poster,
                    (SELECT status FROM job_applications a WHERE a.job_id = j.id AND a.user_id = ?) AS my_application,
                    (SELECT 1 FROM saved_jobs s WHERE s.job_id = j.id AND s.user_id = ?) AS saved
                FROM jobs j
                JOIN users u ON u.id = j.poster_user_id
                WHERE j.status IN ('open', 'paused')
                  AND (j.deadline IS NULL OR j.deadline >= (CURRENT_TIMESTAMP AT TIME ZONE 'UTC')::date)";
        $params = [$uid, $uid];
        if ($modeFilter !== 'all') {
            $sql .= ' AND j.work_mode = ?';
            $params[] = $modeFilter;
        }
        if ($filter !== '') {
            $sql .= ' AND (j.title ILIKE ? OR j.organization ILIKE ? OR j.description ILIKE ? OR COALESCE(j.required_skills, \'\') ILIKE ?)';
            $like = '%' . $filter . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $sql .= ' ORDER BY j.created_at DESC LIMIT 100';
        $q = db()->prepare($sql);
        $q->execute($params);
        $rows = $q->fetchAll();
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">CAREER OPPORTUNITIES</span>
            <h1>Jobs &amp; internships</h1>
            <p>Explore roles shared across the university network and apply with your one-click Harvard CV.</p>
          </div>
          <div class="page-head-actions">
            <a class="button small soft" href="<?= url('cv', ['next' => 'jobs']) ?>">Generate CV</a>
          </div>
        </section>

        <div class="toolbar">
          <form class="search-bar" method="get">
            <input type="hidden" name="page" value="jobs">
            <?php if ($modeFilter !== 'all'): ?><input type="hidden" name="mode" value="<?= e($modeFilter) ?>"><?php endif; ?>
            <input name="q" value="<?= e($filter) ?>" placeholder="Search roles, companies, or skills...">
            <button class="button small">Search</button>
          </form>
          <div class="filter-tabs">
            <?php foreach (['all' => 'All modes', 'onsite' => 'On-site', 'hybrid' => 'Hybrid', 'remote' => 'Remote'] as $mk => $ml): ?>
              <a class="filter-tab <?= $modeFilter === $mk ? 'active' : '' ?>" href="<?= url('jobs', array_filter(['mode' => $mk === 'all' ? null : $mk, 'q' => $filter ?: null])) ?>"><?= e($ml) ?></a>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if ($u['status'] === 'active' && in_array($u['role'], ['alumni', 'faculty'], true)): ?>
          <details class="panel create-box">
            <summary>＋ Post a job or internship</summary>
            <form method="post" class="stack" action="<?= url('jobs') ?>">
              <?= csrf() ?>
              <div class="form-grid">
                <?= field('Role title', 'title', '', 'text', 'required placeholder="Software Engineering Intern"') ?>
                <?= field('Company / Organization', 'organization', '', 'text', 'required placeholder="Campus Tech Labs"') ?>
                <?= field('Category', 'category', 'internship') ?>
                <?= field('Location', 'location', '', 'text', 'placeholder="Boston / Remote"') ?>
                <label>Work arrangement
                  <select name="work_mode">
                    <option value="onsite">On-site</option>
                    <option value="hybrid" selected>Hybrid</option>
                    <option value="remote">Remote</option>
                  </select>
                </label>
                <?= field('Deadline (UTC)', 'deadline', '', 'date') ?>
              </div>
              <?= field('Required skills (comma-separated)', 'required_skills', '', 'text', 'placeholder="PHP, PostgreSQL, TypeScript"') ?>
              <label>Description<textarea name="description" maxlength="5000" required></textarea></label>
              <button class="button">Publish job</button>
            </form>
          </details>
        <?php endif; ?>

        <?php if (!$rows): ?>
          <div class="panel empty">
            <span>↗</span>
            <h2>No matching openings</h2>
            <p><?= in_array($u['role'], ['alumni', 'faculty'], true) ? 'Try broadening your search or post a new role for the campus community.' : 'Try broadening your search or check back soon for new openings from alumni and faculty.' ?></p>
          </div>
        <?php else: ?>
          <div class="card-grid">
            <?php foreach ($rows as $r):
                $isApplyTarget = $applyId > 0 && (int)$r['id'] === $applyId;
                ?>
              <article class="panel opportunity">
                <div class="opportunity-head">
                  <div class="inline-form">
                    <span class="pill accent"><?= e(status_label($r['category'])) ?></span>
                    <span class="pill neutral"><?= e(status_label($r['work_mode'])) ?></span>
                  </div>
                  <span class="pill <?= $r['status'] === 'open' ? 'active' : 'paused' ?>"><?= e(status_label($r['status'])) ?></span>
                </div>

                <div>
                  <h2><?= e($r['title']) ?></h2>
                  <p class="org"><?= e($r['organization']) ?> · <?= e($r['location'] ?: 'Location flexible') ?></p>
                </div>

                <p><?= content($r['description']) ?></p>

                <?php if (!empty($r['required_skills'])): ?>
                  <div class="tag-list" style="margin-bottom:0;">
                    <?php foreach (array_slice(array_filter(array_map('trim', explode(',', (string)$r['required_skills']))), 0, 6) as $sk): ?>
                      <span class="tag" style="cursor:default;"><?= e($sk) ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <div class="opportunity-meta">
                  <span>Posted by <a class="text-link" href="<?= url('profile', ['id' => $r['poster_user_id']]) ?>"><?= e($r['poster']) ?></a></span>
                  <span>Deadline: <?= e($r['deadline'] ?: 'Rolling') ?><?= $r['deadline'] ? ' UTC' : '' ?></span>
                </div>

                <div class="op-actions">
                  <?php if ((int)$r['poster_user_id'] === $uid): ?>
                    <a class="button small outline" href="<?= url('applications') ?>">Review applicants</a>
                    <?php if ($r['status'] === 'open'): ?>
                      <form method="post" action="<?= url('jobs') ?>">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="close">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <button class="button small danger-outline">Close role</button>
                      </form>
                    <?php endif; ?>
                  <?php elseif ($u['status'] !== 'active'): ?>
                    <span class="pill pending">Verify account to apply</span>
                  <?php elseif (!$r['my_application']): ?>
                    <form method="post" action="<?= url('jobs') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="<?= $r['saved'] ? 'unsave' : 'save' ?>">
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <button class="button outline small"><?= $r['saved'] ? '★ Saved' : '☆ Save' ?></button>
                    </form>
                    <details style="flex:1;" <?= $isApplyTarget ? 'open' : '' ?>>
                      <summary class="button small" style="display:inline-flex;">Apply now</summary>
                      <form method="post" action="<?= url('jobs') ?>" class="stack" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--line);">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="apply">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <label>Cover note
                          <textarea name="message" maxlength="1500" placeholder="Briefly explain why you are a great fit for this role..."></textarea>
                        </label>
                        <?php if ($u['role'] === 'student'): ?>
                          <?php if ($hasStudentCv): ?>
                            <label class="check-label">
                              <input type="checkbox" name="attach_cv" value="1" checked>
                              Attach my saved Harvard/Profile CV
                            </label>
                          <?php else: ?>
                            <p class="form-note">No CV saved yet — <a class="text-link" href="<?= url('cv', ['apply_job' => $r['id']]) ?>">Create 1-click Harvard CV &amp; apply →</a></p>
                          <?php endif; ?>
                        <?php endif; ?>
                        <button class="button small">Submit application</button>
                      </form>
                    </details>
                    <?php if ($u['role'] === 'student' && !$hasStudentCv): ?>
                      <a class="button small soft" href="<?= url('cv', ['apply_job' => $r['id']]) ?>">1-Click CV &amp; Apply</a>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="pill active">Applied · <?= e(status_label($r['my_application'])) ?></span>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif;
        return true;
    }

    // -------------------------------------------------------------------------
    // COLLABORATION HUB (Research + Project Proposals)
    // -------------------------------------------------------------------------
    if ($p === 'collaboration') {
        $search = trim((string)($_GET['q'] ?? ''));
        $rawFilters = $_GET['filters'] ?? [];
        if (!is_array($rawFilters)) {
            $rawFilters = $rawFilters !== '' ? explode(',', (string)$rawFilters) : [];
        }
        $legacyType = (string)($_GET['type'] ?? '');
        if ($legacyType === 'research') {
            $rawFilters[] = 'research';
        } elseif ($legacyType === 'projects') {
            $rawFilters[] = 'project';
        }
        $allowedCollabFilters = ['research', 'project', 'alumni', 'faculty', 'student'];
        $selectedFilters = array_values(array_unique(array_intersect(
            array_map('strval', $rawFilters),
            $allowedCollabFilters
        )));
        $selectedTypes = array_values(array_intersect($selectedFilters, ['research', 'project']));
        $selectedRoles = array_values(array_intersect($selectedFilters, ['alumni', 'faculty', 'student']));

        $wantResearch = !$selectedTypes || in_array('research', $selectedTypes, true);
        $wantProjects = !$selectedTypes || in_array('project', $selectedTypes, true);

        $researchRows = [];
        if ($wantResearch) {
            $resSql = "SELECT r.*, u.name AS owner, u.role,
                            (SELECT status FROM research_applications ra WHERE ra.opportunity_id = r.id AND ra.user_id = ?) AS my_application
                       FROM research_opportunities r
                       JOIN users u ON u.id = r.owner_user_id
                       WHERE r.status IN ('open', 'filled')";
            $resParams = [$uid];
            if ($selectedRoles) {
                $placeholders = implode(',', array_fill(0, count($selectedRoles), '?'));
                $resSql .= " AND u.role IN ($placeholders)";
                $resParams = array_merge($resParams, $selectedRoles);
            }
            if ($search !== '') {
                $resSql .= " AND (r.title ILIKE ? OR COALESCE(r.area,'') ILIKE ? OR r.description ILIKE ?)";
                $like = '%' . $search . '%';
                array_push($resParams, $like, $like, $like);
            }
            $resSql .= ' ORDER BY r.created_at DESC LIMIT 40';
            $resQ = db()->prepare($resSql);
            $resQ->execute($resParams);
            $researchRows = $resQ->fetchAll();
        }

        $projectRows = [];
        if ($wantProjects) {
            $projSql = "SELECT p.*, u.name AS owner, u.role,
                            (SELECT COUNT(*) FROM project_members m WHERE m.project_id = p.id) AS members,
                            (SELECT status FROM project_applications a WHERE a.project_id = p.id AND a.user_id = ?) AS my_status
                        FROM projects p
                        JOIN users u ON u.id = p.owner_user_id
                        WHERE p.status IN ('open', 'filled')";
            $projParams = [$uid];
            if ($selectedRoles) {
                $placeholders = implode(',', array_fill(0, count($selectedRoles), '?'));
                $projSql .= " AND u.role IN ($placeholders)";
                $projParams = array_merge($projParams, $selectedRoles);
            }
            if ($search !== '') {
                $projSql .= " AND (p.title ILIKE ? OR COALESCE(p.category,'') ILIKE ? OR COALESCE(p.skills_needed,'') ILIKE ? OR p.description ILIKE ?)";
                $like = '%' . $search . '%';
                array_push($projParams, $like, $like, $like, $like);
            }
            $projSql .= ' ORDER BY p.created_at DESC LIMIT 40';
            $projQ = db()->prepare($projSql);
            $projQ->execute($projParams);
            $projectRows = $projQ->fetchAll();
        }
        $filterCount = count($selectedFilters);
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">COLLABORATION HUB</span>
            <h1>Research &amp; Project Proposals</h1>
            <p>Find faculty labs, alumni research topics, and multidisciplinary student project teams.</p>
          </div>
          <div class="page-head-actions collab-filter-wrap" id="collab-filter-wrap">
            <button type="button" class="button small outline collab-filter-btn" id="collab-filter-btn" aria-haspopup="menu" aria-expanded="false" aria-controls="collab-filter-menu">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
              <span>Filter</span>
              <?php if ($filterCount > 0): ?>
                <span class="collab-filter-badge"><?= $filterCount ?></span>
              <?php endif; ?>
              <span aria-hidden="true">▾</span>
            </button>
            <div class="collab-filter-menu" id="collab-filter-menu" role="menu" aria-label="Filter research and projects" hidden>
              <form method="get" action="index.php" class="collab-filter-form">
                <input type="hidden" name="page" value="collaboration">
                <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
                <div class="collab-filter-group">
                  <span class="collab-filter-label">Opportunity Type</span>
                  <label class="collab-check-row">
                    <input type="checkbox" name="filters[]" value="research" <?= in_array('research', $selectedFilters, true) ? 'checked' : '' ?>>
                    <span>Research</span>
                  </label>
                  <label class="collab-check-row">
                    <input type="checkbox" name="filters[]" value="project" <?= in_array('project', $selectedFilters, true) ? 'checked' : '' ?>>
                    <span>Project</span>
                  </label>
                </div>
                <div class="collab-filter-group">
                  <span class="collab-filter-label">Posted By Role</span>
                  <label class="collab-check-row">
                    <input type="checkbox" name="filters[]" value="alumni" <?= in_array('alumni', $selectedFilters, true) ? 'checked' : '' ?>>
                    <span>Alumni</span>
                  </label>
                  <label class="collab-check-row">
                    <input type="checkbox" name="filters[]" value="faculty" <?= in_array('faculty', $selectedFilters, true) ? 'checked' : '' ?>>
                    <span>Faculty</span>
                  </label>
                  <label class="collab-check-row">
                    <input type="checkbox" name="filters[]" value="student" <?= in_array('student', $selectedFilters, true) ? 'checked' : '' ?>>
                    <span>Student</span>
                  </label>
                </div>
                <div class="collab-filter-foot">
                  <a class="button small outline" href="<?= url('collaboration', $search !== '' ? ['q' => $search] : []) ?>">Clear</a>
                  <button type="submit" class="button small">Apply Filter</button>
                </div>
              </form>
            </div>
          </div>
        </section>

        <div class="toolbar">
          <form class="search-bar" method="get" action="index.php">
            <input type="hidden" name="page" value="collaboration">
            <?php foreach ($selectedFilters as $sf): ?>
              <input type="hidden" name="filters[]" value="<?= e($sf) ?>">
            <?php endforeach; ?>
            <input name="q" value="<?= e($search) ?>" placeholder="Search research topics, labs, project skills...">
            <button class="button small">Search</button>
          </form>
          <?php if ($selectedFilters): ?>
            <div class="collab-active-chips">
              <?php foreach ($selectedFilters as $sf): ?>
                <span class="pill active"><?= e(ucfirst($sf)) ?></span>
              <?php endforeach; ?>
              <a class="text-link" href="<?= url('collaboration', $search !== '' ? ['q' => $search] : []) ?>">Reset</a>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($u['status'] === 'active'): ?>
          <div class="two-col" style="margin-bottom: 18px;">
            <details class="panel create-box" style="margin-bottom:0;">
              <summary>＋ Post a project proposal</summary>
              <form method="post" class="stack" action="<?= url('projects') ?>">
                <?= csrf() ?>
                <input type="hidden" name="op" value="create">
                <div class="form-grid">
                  <?= field('Project title', 'title', '', 'text', 'required') ?>
                  <?= field('Category', 'category', '', 'text', 'placeholder="Web App, AI, Hardware..."') ?>
                  <?= field('Team size', 'team_size', '5', 'number', 'min="2" max="50"') ?>
                  <?= field('Deadline (UTC)', 'deadline', '', 'date') ?>
                </div>
                <?= field('Skills needed', 'skills_needed', '', 'text', 'placeholder="React, Python, UI Design"') ?>
                <label>Proposal description<textarea name="description" required maxlength="5000"></textarea></label>
                <button class="button">Publish project proposal</button>
              </form>
            </details>

            <?php if (in_array($u['role'], ['faculty', 'alumni', 'admin'], true)): ?>
              <details class="panel create-box" style="margin-bottom:0;">
                <summary>＋ Post a research opportunity</summary>
                <form method="post" class="stack" action="<?= url('research') ?>">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="create">
                  <div class="form-grid">
                    <?= field('Title', 'title', '', 'text', 'required') ?>
                    <?= field('Research area', 'category', '', 'text', 'placeholder="Machine Learning, Systems, Bio..."') ?>
                    <?= field('Lab / Organization', 'organization') ?>
                    <?= field('Duration', 'duration', '', 'text', 'placeholder="1 Semester / Summer"') ?>
                    <?= field('Required skills', 'required_skills') ?>
                    <?= field('Deadline (UTC)', 'deadline', '', 'date') ?>
                  </div>
                  <label>Research description<textarea name="description" required maxlength="5000"></textarea></label>
                  <button class="button">Publish research</button>
                </form>
              </details>
            <?php else: ?>
              <div class="panel" style="margin-bottom:0;display:flex;flex-direction:column;justify-content:center;">
                <span class="eyebrow">STUDENT COLLABORATION</span>
                <h3 style="margin-top:6px;">Looking for research?</h3>
                <p class="muted" style="margin:0 0 12px;">Apply directly to open faculty or alumni labs below, or start a student project proposal to recruit teammates.</p>
                <a class="text-link" style="align-self:flex-start;" href="<?= url('cv') ?>">Open Generate CV →</a>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if (!$researchRows && !$projectRows): ?>
          <div class="panel empty">
            <span>⌘</span>
            <h2>No matching collaboration posts</h2>
            <p>Try a different search keyword or publish a new project proposal above.</p>
          </div>
        <?php else: ?>
          <?php if ($researchRows): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;margin:8px 0 12px;">
              <h2 style="margin:0;">Research Opportunities</h2>
              <a class="text-link" href="<?= url('research') ?>">Open full research board</a>
            </div>
            <div class="card-grid" style="margin-bottom:26px;">
              <?php foreach ($researchRows as $r): ?>
                <article class="panel opportunity">
                  <div class="opportunity-head">
                    <span class="pill accent">Research · <?= e($r['area'] ?: 'Lab') ?></span>
                    <span class="pill <?= $r['status'] === 'open' ? 'active' : 'neutral' ?>"><?= e(status_label($r['status'])) ?></span>
                  </div>
                  <div>
                    <h2><?= e($r['title']) ?></h2>
                    <p class="org">
                      <a href="<?= url('profile', ['id' => $r['owner_user_id']]) ?>"><?= e($r['owner']) ?></a>
                      <?= !empty($r['organization']) ? ' · ' . e($r['organization']) : '' ?>
                    </p>
                  </div>
                  <p><?= content($r['description']) ?></p>
                  <div class="opportunity-meta">
                    <?php if (!empty($r['duration'])): ?><span>Duration: <?= e($r['duration']) ?></span><?php endif; ?>
                    <?php if (!empty($r['deadline'])): ?><span>Deadline: <?= e($r['deadline']) ?> UTC</span><?php endif; ?>
                  </div>
                  <div class="op-actions">
                    <?php if ((int)$r['owner_user_id'] === $uid): ?>
                      <a class="button small outline" href="<?= url('applications') ?>">Review applicants</a>
                    <?php elseif (!$r['my_application'] && $r['status'] === 'open' && $u['status'] === 'active'): ?>
                      <a class="button small" href="<?= url('research', ['apply_id' => $r['id']]) ?>">Apply for research</a>
                    <?php elseif ($r['my_application']): ?>
                      <span class="pill active">Applied · <?= e(status_label($r['my_application'])) ?></span>
                    <?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if ($projectRows): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;margin:8px 0 12px;">
              <h2 style="margin:0;">Project Proposals</h2>
              <a class="text-link" href="<?= url('projects') ?>">Open full project board</a>
            </div>
            <div class="card-grid">
              <?php foreach ($projectRows as $r):
                  $members = (int)$r['members'];
                  $teamSize = max(1, (int)$r['team_size']);
                  $pct = min(100, (int)round(($members / $teamSize) * 100));
                  ?>
                <article class="panel opportunity">
                  <div class="opportunity-head">
                    <span class="pill accent">Project · <?= e($r['category'] ?: 'Build') ?></span>
                    <span class="pill <?= $r['status'] === 'open' ? 'active' : 'neutral' ?>"><?= e(status_label($r['status'])) ?></span>
                  </div>
                  <div>
                    <h2><?= e($r['title']) ?></h2>
                    <p class="org">Led by <a href="<?= url('profile', ['id' => $r['owner_user_id']]) ?>"><?= e($r['owner']) ?></a></p>
                  </div>
                  <p><?= content($r['description']) ?></p>
                  <div>
                    <div class="opportunity-meta" style="margin-bottom:6px;">
                      <span>Team capacity: <b><?= $members ?> / <?= $teamSize ?></b></span>
                      <?php if (!empty($r['deadline'])): ?><span>Deadline: <?= e($r['deadline']) ?> UTC</span><?php endif; ?>
                    </div>
                    <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;"></div></div>
                  </div>
                  <div class="op-actions">
                    <?php if ((int)$r['owner_user_id'] === $uid): ?>
                      <a class="button small outline" href="<?= url('applications') ?>">Manage join requests</a>
                    <?php elseif (!$r['my_status'] && $r['status'] === 'open' && $u['status'] === 'active'): ?>
                      <a class="button small" href="<?= url('projects', ['apply_id' => $r['id']]) ?>">Request to join</a>
                    <?php elseif ($r['my_status']): ?>
                      <span class="pill active">Status · <?= e(status_label($r['my_status'])) ?></span>
                    <?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        <?php endif;
        return true;
    }

    // -------------------------------------------------------------------------
    // RESEARCH HUB
    // -------------------------------------------------------------------------
    if ($p === 'research') {
        $search = trim((string)($_GET['q'] ?? ''));
        $applyId = (int)($_GET['apply_id'] ?? 0);
        $hasStudentCv = false;
        if ($u['role'] === 'student') {
            $cvq = db()->prepare('SELECT cv_path FROM student_profiles WHERE user_id = ?');
            $cvq->execute([$uid]);
            $hasStudentCv = (bool)$cvq->fetchColumn();
        }

        $sql = "SELECT r.*, u.name AS owner, u.role,
                    (SELECT status FROM research_applications ra WHERE ra.opportunity_id = r.id AND ra.user_id = ?) AS my_application
                FROM research_opportunities r
                JOIN users u ON u.id = r.owner_user_id
                WHERE r.status IN ('open', 'filled')";
        $params = [$uid];
        if ($search !== '') {
            $sql .= " AND (r.title ILIKE ? OR COALESCE(r.area,'') ILIKE ? OR r.description ILIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        $sql .= ' ORDER BY r.created_at DESC LIMIT 80';
        $q = db()->prepare($sql);
        $q->execute($params);
        $rows = $q->fetchAll();
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">RESEARCH HUB</span>
            <h1>Research opportunities</h1>
            <p>Collaborate with faculty labs and alumni researchers across departments.</p>
          </div>
          <?php if ($u['role'] === 'student'): ?>
            <div class="page-head-actions">
              <a class="button small soft" href="<?= url('cv', ['next' => 'research']) ?>">Generate CV</a>
            </div>
          <?php endif; ?>
        </section>

        <div class="toolbar">
          <form class="search-bar" method="get">
            <input type="hidden" name="page" value="research">
            <input name="q" value="<?= e($search) ?>" placeholder="Search labs, research areas, or topics...">
            <button class="button small">Search</button>
          </form>
        </div>

        <?php if ($u['status'] === 'active' && in_array($u['role'], ['faculty', 'alumni', 'admin'], true)): ?>
          <details class="panel create-box">
            <summary>＋ Post a research opportunity</summary>
            <form method="post" class="stack" action="<?= url('research') ?>">
              <?= csrf() ?>
              <input type="hidden" name="op" value="create">
              <div class="form-grid">
                <?= field('Title', 'title', '', 'text', 'required') ?>
                <?= field('Research area', 'category', '', 'text', 'placeholder="Machine Learning, Systems, Bio..."') ?>
                <?= field('Lab / Organization', 'organization') ?>
                <?= field('Duration', 'duration', '', 'text', 'placeholder="1 Semester / Summer"') ?>
                <?= field('Required skills', 'required_skills') ?>
                <?= field('Deadline (UTC)', 'deadline', '', 'date') ?>
              </div>
              <label>Project description<textarea name="description" required maxlength="5000"></textarea></label>
              <button class="button">Publish opportunity</button>
            </form>
          </details>
        <?php endif; ?>

        <?php if (!$rows): ?>
          <div class="panel empty">
            <span>✳</span>
            <h2>No research listings yet</h2>
            <p>Opportunities published by faculty and alumni will appear here.</p>
          </div>
        <?php else: ?>
          <div class="card-grid">
            <?php foreach ($rows as $r):
                $isApplyTarget = $applyId > 0 && (int)$r['id'] === $applyId;
                ?>
              <article class="panel opportunity">
                <div class="opportunity-head">
                  <span class="pill accent"><?= e($r['area'] ?: 'Research') ?></span>
                  <span class="pill <?= $r['status'] === 'open' ? 'active' : 'neutral' ?>"><?= e(status_label($r['status'])) ?></span>
                </div>
                <div>
                  <h2><?= e($r['title']) ?></h2>
                  <p class="org">
                    <a href="<?= url('profile', ['id' => $r['owner_user_id']]) ?>"><?= e($r['owner']) ?></a>
                    (<?= e(ucfirst($r['role'])) ?>)<?= !empty($r['organization']) ? ' · ' . e($r['organization']) : '' ?>
                  </p>
                </div>
                <p><?= content($r['description']) ?></p>
                <div class="opportunity-meta">
                  <?php if (!empty($r['duration'])): ?><span>Duration: <?= e($r['duration']) ?></span><?php endif; ?>
                  <?php if (!empty($r['deadline'])): ?><span>Deadline: <?= e($r['deadline']) ?> UTC</span><?php endif; ?>
                </div>
                <div class="op-actions">
                  <?php if ((int)$r['owner_user_id'] === $uid): ?>
                    <a class="button small outline" href="<?= url('applications') ?>">Review applicants</a>
                  <?php elseif ($u['role'] === 'student' && $u['status'] === 'active'): ?>
                    <?php if ($r['my_application']): ?>
                      <span class="pill active">Applied · <?= e(status_label($r['my_application'])) ?></span>
                    <?php else: ?>
                      <details style="flex:1;" <?= $isApplyTarget ? 'open' : '' ?>>
                        <summary class="button small" style="display:inline-flex;">Apply for research</summary>
                        <form method="post" action="<?= url('research') ?>" class="stack" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--line);">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="apply">
                          <input type="hidden" name="id" value="<?= $r['id'] ?>">
                          <label>Statement of interest
                            <textarea name="message" required maxlength="3000" placeholder="Share your relevant coursework, skills, and interest..."></textarea>
                          </label>
                          <?php if ($hasStudentCv): ?>
                            <label class="check-label"><input type="checkbox" name="attach_cv" value="1" checked> Attach my saved Harvard/Profile CV</label>
                          <?php else: ?>
                            <p class="form-note">No CV saved yet — <a class="text-link" href="<?= url('cv', ['apply_research' => $r['id']]) ?>">Create 1-click Harvard CV &amp; apply →</a></p>
                          <?php endif; ?>
                          <button class="button small">Submit application</button>
                        </form>
                      </details>
                      <?php if (!$hasStudentCv): ?>
                        <a class="button small soft" href="<?= url('cv', ['apply_research' => $r['id']]) ?>">1-Click CV &amp; Apply</a>
                      <?php endif; ?>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif;
        return true;
    }

    // -------------------------------------------------------------------------
    // COLLABORATION PROJECTS
    // -------------------------------------------------------------------------
    if ($p === 'projects') {
        $applyId = (int)($_GET['apply_id'] ?? 0);
        $rows = db()->query("SELECT p.*, u.name AS owner,
                (SELECT COUNT(*) FROM project_members m WHERE m.project_id = p.id) AS members,
                (SELECT status FROM project_applications a WHERE a.project_id = p.id AND a.user_id = $uid) AS my_status
            FROM projects p
            JOIN users u ON u.id = p.owner_user_id
            WHERE p.status IN ('open', 'filled')
            ORDER BY p.created_at DESC LIMIT 80")->fetchAll();
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">BUILD TOGETHER</span>
            <h1>Collaboration projects</h1>
            <p>Form multidisciplinary teams, build portfolio-worthy software, and ship together.</p>
          </div>
        </section>

        <?php if ($u['status'] === 'active'): ?>
          <details class="panel create-box">
            <summary>＋ Start a collaboration project</summary>
            <form method="post" class="stack" action="<?= url('projects') ?>">
              <?= csrf() ?>
              <input type="hidden" name="op" value="create">
              <div class="form-grid">
                <?= field('Project title', 'title', '', 'text', 'required') ?>
                <?= field('Category', 'category', '', 'text', 'placeholder="Web App, AI, Hardware..."') ?>
                <?= field('Team size', 'team_size', '5', 'number', 'min="2" max="50"') ?>
                <?= field('Deadline (UTC)', 'deadline', '', 'date') ?>
              </div>
              <?= field('Skills needed', 'skills_needed', '', 'text', 'placeholder="React, Go, UI Design"') ?>
              <label>Description<textarea name="description" required maxlength="5000"></textarea></label>
              <button class="button">Create project</button>
            </form>
          </details>
        <?php endif; ?>

        <?php if (!$rows): ?>
          <div class="panel empty">
            <span>⌘</span>
            <h2>No active projects yet</h2>
            <p>Start a new collaboration project above and invite teammates.</p>
          </div>
        <?php else: ?>
          <div class="card-grid">
            <?php foreach ($rows as $r):
                $members = (int)$r['members'];
                $teamSize = max(1, (int)$r['team_size']);
                $pct = min(100, (int)round(($members / $teamSize) * 100));
                $isApplyTarget = $applyId > 0 && (int)$r['id'] === $applyId;
                ?>
              <article class="panel opportunity">
                <div class="opportunity-head">
                  <span class="pill accent"><?= e($r['category'] ?: 'Project') ?></span>
                  <span class="pill <?= $r['status'] === 'open' ? 'active' : 'neutral' ?>"><?= e(status_label($r['status'])) ?></span>
                </div>
                <div>
                  <h2><?= e($r['title']) ?></h2>
                  <p class="org">Led by <a href="<?= url('profile', ['id' => $r['owner_user_id']]) ?>"><?= e($r['owner']) ?></a></p>
                </div>
                <p><?= content($r['description']) ?></p>

                <?php if (!empty($r['skills_needed'])): ?>
                  <div class="tag-list" style="margin-bottom:0;">
                    <?php foreach (array_slice(array_filter(array_map('trim', explode(',', (string)$r['skills_needed']))), 0, 5) as $sk): ?>
                      <span class="tag" style="cursor:default;"><?= e($sk) ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <div>
                  <div class="opportunity-meta" style="margin-bottom:6px;">
                    <span>Team capacity: <b><?= $members ?> / <?= $teamSize ?></b></span>
                    <?php if (!empty($r['deadline'])): ?><span>Deadline: <?= e($r['deadline']) ?> UTC</span><?php endif; ?>
                  </div>
                  <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;"></div></div>
                </div>

                <div class="op-actions">
                  <?php if ((int)$r['owner_user_id'] === $uid): ?>
                    <a class="button small outline" href="<?= url('applications') ?>">Manage join requests</a>
                  <?php elseif (!$r['my_status'] && $r['status'] === 'open' && $u['status'] === 'active'): ?>
                    <details style="flex:1;" <?= $isApplyTarget ? 'open' : '' ?>>
                      <summary class="button small" style="display:inline-flex;">Request to join</summary>
                      <form method="post" class="inline-form" action="<?= url('projects') ?>" style="margin-top:10px;">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="apply">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <input name="message" maxlength="2000" placeholder="Introduce your skills & role interest">
                        <button class="button small">Send request</button>
                      </form>
                    </details>
                  <?php else: ?>
                    <span class="pill pending"><?= e(status_label($r['my_status'] ?? $r['status'])) ?></span>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif;
        return true;
    }

    // -------------------------------------------------------------------------
    // CLUBS & COMMUNITIES
    // -------------------------------------------------------------------------
    if ($p === 'clubs') {
        $clubQ = db()->prepare("SELECT c.*, u.name AS owner,
                (SELECT COUNT(*) FROM club_members cm WHERE cm.club_id = c.id) AS member_count,
                EXISTS(SELECT 1 FROM club_members cm2 WHERE cm2.club_id = c.id AND cm2.user_id = ?) AS is_member,
                (SELECT cr2.role FROM club_representatives cr2 WHERE cr2.club_id = c.id AND cr2.user_id = ? LIMIT 1) AS rep_role
            FROM club_profiles c
            JOIN users u ON u.id = c.created_by_user_id
            WHERE c.status = 'active'
               OR c.created_by_user_id = ?
               OR EXISTS(SELECT 1 FROM club_representatives cr WHERE cr.club_id = c.id AND cr.user_id = ?)
            ORDER BY c.name");
        $clubQ->execute([$uid, $uid, $uid, $uid]);
        $rows = $clubQ->fetchAll();
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">CAMPUS ORGANIZATIONS</span>
            <h1>Clubs &amp; societies</h1>
            <p>Join student communities, message club officers, or propose a new campus organization.</p>
          </div>
        </section>

        <?php if ($u['status'] === 'active'): ?>
          <details class="panel create-box">
            <summary>＋ Propose a new club</summary>
            <form method="post" action="<?= url('clubs') ?>" class="stack">
              <?= csrf() ?>
              <input type="hidden" name="op" value="create">
              <div class="form-grid">
                <?= field('Club name', 'title', '', 'text', 'required') ?>
                <?= field('Category', 'category', '', 'text', 'placeholder="Computing, Robotics, Arts..."') ?>
              </div>
              <label>Description<textarea name="description" required maxlength="5000"></textarea></label>
              <p class="form-note">New club proposals stay pending until approved by an administrator.</p>
              <button class="button">Submit proposal</button>
            </form>
          </details>
        <?php endif; ?>

        <?php if (!$rows): ?>
          <div class="panel empty">
            <span>✳</span>
            <h2>No clubs listed yet</h2>
            <p>Propose a campus club above to get started.</p>
          </div>
        <?php else: ?>
          <div class="card-grid">
            <?php foreach ($rows as $r):
                $isMember = filter_var($r['is_member'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $repRole = $r['rep_role'] ?? null;
                ?>
              <article class="panel opportunity">
                <div class="opportunity-head">
                  <span class="pill accent"><?= e($r['category'] ?: 'Organization') ?></span>
                  <span class="pill <?= $r['status'] === 'active' ? 'active' : 'pending' ?>"><?= e(status_label($r['status'])) ?></span>
                </div>
                <div>
                  <h2><a href="<?= url('profile', ['id' => (int)$r['created_by_user_id']]) ?>"><?= e($r['name']) ?></a></h2>
                  <p class="org">Managed by <?= e($r['owner']) ?> · <?= (int)$r['member_count'] ?> members</p>
                </div>
                <p><?= content($r['description'] ?? '') ?></p>

                <div class="op-actions">
                  <a class="button small outline" href="<?= url('profile', ['id' => (int)$r['created_by_user_id']]) ?>">View profile</a>
                  <?php if ($r['status'] === 'pending' && $u['role'] === 'admin'): ?>
                    <form method="post" action="<?= url('clubs') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="approve_club">
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <button class="button small">Approve club</button>
                    </form>
                  <?php endif; ?>

                  <?php if ($r['status'] === 'active' && $u['status'] === 'active'): ?>
                    <form method="post" action="<?= url('clubs') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <input type="hidden" name="op" value="<?= $isMember ? 'leave' : 'join' ?>">
                      <button class="button small <?= $isMember ? 'outline' : '' ?>"><?= $isMember ? 'Leave club' : 'Join club' ?></button>
                    </form>
                    <details style="flex:1;">
                      <summary class="button small soft" style="display:inline-flex;">Message club</summary>
                      <form method="post" action="<?= url('messages') ?>" class="inline-form" style="margin-top:10px;">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="club_inquiry">
                        <input type="hidden" name="club_id" value="<?= $r['id'] ?>">
                        <input name="body" required maxlength="2000" placeholder="Write an inquiry to club officers">
                        <button class="button small">Send</button>
                      </form>
                    </details>
                  <?php endif; ?>
                </div>

                <?php if ($repRole === 'primary_admin' || $u['role'] === 'admin'): ?>
                  <details style="margin-top:6px;">
                    <summary class="link-button">Manage officers &amp; ownership</summary>
                    <div class="stack" style="margin-top:10px;padding-top:10px;border-top:1px solid var(--line);">
                      <form method="post" action="<?= url('clubs') ?>" class="inline-form">
                        <?= csrf() ?>
                        <input type="hidden" name="club_id" value="<?= $r['id'] ?>">
                        <input type="hidden" name="op" value="add_officer">
                        <input name="target_id" type="number" required placeholder="Active user ID">
                        <button class="button small">Add officer</button>
                      </form>
                      <form method="post" action="<?= url('clubs') ?>" class="inline-form">
                        <?= csrf() ?>
                        <input type="hidden" name="club_id" value="<?= $r['id'] ?>">
                        <input type="hidden" name="op" value="handover">
                        <input name="target_id" type="number" required placeholder="Officer user ID">
                        <button class="button small outline">Transfer primary role</button>
                      </form>
                    </div>
                  </details>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif;
        return true;
    }

    // -------------------------------------------------------------------------
    // CAMPUS EVENTS
    // -------------------------------------------------------------------------
    if ($p === 'events') {
        $rows = db()->query("SELECT e.*, u.name AS organizer, c.name AS club,
                (SELECT status FROM event_registrations r WHERE r.event_id = e.id AND r.user_id = $uid) AS my_status,
                (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS attendees
            FROM events e
            JOIN users u ON u.id = e.created_by_user_id
            LEFT JOIN club_profiles c ON c.id = e.club_id
            WHERE e.status IN ('upcoming', 'ongoing')
            ORDER BY e.event_at ASC NULLS LAST LIMIT 100")->fetchAll();
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">CAMPUS CALENDAR</span>
            <h1>Events &amp; gatherings</h1>
            <p>Workshops, hackathons, tech talks, and campus meetups.</p>
          </div>
        </section>

        <?php if ($u['status'] === 'active'): ?>
          <details class="panel create-box">
            <summary>＋ Host an event</summary>
            <form method="post" action="<?= url('events') ?>" class="stack">
              <?= csrf() ?>
              <input type="hidden" name="op" value="create">
              <div class="form-grid">
                <?= field('Event title', 'title', '', 'text', 'required') ?>
                <?= field('Category', 'category', '', 'text', 'placeholder="Workshop, Talk, Meetup"') ?>
                <?= field('Date and time (UTC)', 'event_at', '', 'datetime-local', 'required') ?>
                <?= field('Venue', 'venue', '', 'text', 'placeholder="Auditorium A / Zoom"') ?>
                <?= field('Capacity (optional)', 'capacity', '', 'number', 'min="1"') ?>
              </div>
              <label>Description<textarea name="description" required maxlength="5000"></textarea></label>
              <button class="button">Publish event</button>
            </form>
          </details>
        <?php endif; ?>

        <?php if (!$rows): ?>
          <div class="panel empty">
            <span>✳</span>
            <h2>No upcoming events</h2>
            <p>Host a workshop or campus meetup above.</p>
          </div>
        <?php else: ?>
          <div class="card-grid">
            <?php foreach ($rows as $r):
                $attendees = (int)$r['attendees'];
                $cap = $r['capacity'] ? (int)$r['capacity'] : null;
                $pct = $cap ? min(100, (int)round(($attendees / max(1, $cap)) * 100)) : 0;
                ?>
              <article class="panel opportunity">
                <div class="opportunity-head">
                  <span class="pill accent"><?= e($r['category'] ?: 'Event') ?></span>
                  <span class="pill <?= $r['status'] === 'upcoming' ? 'active' : 'neutral' ?>"><?= e(status_label($r['status'])) ?></span>
                </div>
                <div>
                  <h2><?= e($r['title']) ?></h2>
                  <p class="org">Hosted by <?= e($r['club'] ?: $r['organizer']) ?></p>
                </div>
                <p><?= content($r['description']) ?></p>
                <div class="opportunity-meta">
                  <span>When: <?= e($r['event_at'] ?: 'TBA') ?><?= $r['event_at'] ? ' UTC' : '' ?></span>
                  <span>Venue: <?= e($r['venue'] ?: 'TBA') ?></span>
                  <span><?= $attendees ?><?= $cap ? ' / ' . $cap : '' ?> registered</span>
                </div>
                <?php if ($cap): ?>
                  <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;"></div></div>
                <?php endif; ?>

                <div class="op-actions">
                  <?php if ($u['status'] === 'active' && !$r['my_status']): ?>
                    <form method="post" action="<?= url('events') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="register">
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <button class="button small">Register</button>
                    </form>
                  <?php elseif ($r['my_status'] === 'registered' || $r['my_status'] === 'waitlisted'): ?>
                    <span class="pill <?= $r['my_status'] === 'registered' ? 'active' : 'pending' ?>"><?= e(status_label($r['my_status'])) ?></span>
                    <form method="post" action="<?= url('events') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="cancel_registration">
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <button class="button outline small">Cancel registration</button>
                    </form>
                  <?php elseif ($r['my_status']): ?>
                    <span class="pill neutral"><?= e(status_label($r['my_status'])) ?></span>
                  <?php endif; ?>

                  <?php if ((int)$r['created_by_user_id'] === $uid || $u['role'] === 'admin'): ?>
                    <form method="post" action="<?= url('events') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="cancel_event">
                      <input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <button class="button danger-outline small">Cancel event</button>
                    </form>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif;
        return true;
    }

    // -------------------------------------------------------------------------
    // WHATSAPP-STYLE MESSAGES INBOX
    // -------------------------------------------------------------------------
    if ($p === 'messages') {
        $cid = (int)($_GET['conversation_id'] ?? 0);
        if ($cid > 0) {
            db()->prepare('INSERT INTO conversation_participants(conversation_id,user_id,last_read_at) VALUES(?,?,CURRENT_TIMESTAMP) ON CONFLICT (conversation_id,user_id) DO UPDATE SET last_read_at=CURRENT_TIMESTAMP')
                ->execute([$cid, $uid]);
        }

        $q = db()->prepare("SELECT c.id, c.type, c.club_id,
                COALESCE(c.require_member_approval, TRUE) AS require_member_approval,
                cp.role AS my_group_role,
                COALESCE(cp.is_muted, FALSE) AS is_muted,
                COALESCE(cp.request_status, 'accepted') AS request_status,
                peer.id AS peer_id,
                CASE
                    WHEN c.type = 'group' THEN COALESCE(NULLIF(c.title, ''), 'Group chat')
                    WHEN c.type = 'club_inquiry' THEN COALESCE(cl.name, 'Club inbox')
                    ELSE COALESCE(peer.name, 'UIU Connect member')
                END AS peer_name,
                peer.role AS peer_role,
                (peer.id IS NOT NULL AND peer.last_active_at IS NOT NULL AND peer.last_active_at >= CURRENT_TIMESTAMP - INTERVAL '90 seconds') AS peer_is_online,
                (c.type = 'group' AND c.avatar_path IS NOT NULL AND c.avatar_path <> '') AS has_group_avatar,
                (SELECT COUNT(*) FROM conversation_participants cp_cnt WHERE cp_cnt.conversation_id = c.id) AS member_count,
                (SELECT COUNT(*) FROM conversation_participants cp_on JOIN users u_on ON u_on.id = cp_on.user_id WHERE cp_on.conversation_id = c.id AND u_on.last_active_at IS NOT NULL AND u_on.last_active_at >= CURRENT_TIMESTAMP - INTERVAL '90 seconds') AS group_online_count,
                (SELECT body FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_body,
                (SELECT attachment_mime FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_att_mime,
                (SELECT attachment_name FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_att_name,
                (SELECT (attachment_path IS NOT NULL AND attachment_path <> '') FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_has_image,
                (SELECT created_at FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_at,
                (SELECT sender_user_id FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL ORDER BY m.id DESC LIMIT 1) AS last_sender_id,
                (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.deleted_at IS NULL AND m.sender_user_id <> ? AND (cp.last_read_at IS NULL OR m.created_at > cp.last_read_at)) AS unread_count
            FROM conversations c
            LEFT JOIN conversation_participants cp ON cp.conversation_id = c.id AND cp.user_id = ?
            LEFT JOIN club_representatives cr ON cr.club_id = c.club_id AND cr.user_id = ? AND cr.role IN ('primary_admin', 'officer')
            LEFT JOIN LATERAL (
                SELECT u2.id, u2.name, u2.role, u2.last_active_at
                FROM conversation_participants cp2
                JOIN users u2 ON u2.id = cp2.user_id
                WHERE c.type = 'direct' AND cp2.conversation_id = c.id AND cp2.user_id <> ?
                ORDER BY cp2.user_id ASC
                LIMIT 1
            ) peer ON TRUE
            LEFT JOIN club_profiles cl ON cl.id = c.club_id
            WHERE (cp.user_id IS NOT NULL OR cr.user_id IS NOT NULL)
              AND COALESCE(cp.request_status, 'accepted') <> 'declined'
            ORDER BY last_at DESC NULLS LAST, c.id DESC");
        $q->execute([$uid, $uid, $uid, $uid]);
        $convs = $q->fetchAll();

        $msgRequestCount = 0;
        foreach ($convs as $c) {
            if (($c['type'] ?? '') === 'direct' && ($c['request_status'] ?? 'accepted') === 'pending') {
                $msgRequestCount++;
            }
        }

        $contactsQ = db()->prepare("SELECT u.id, u.name, u.role,
                (u.last_active_at IS NOT NULL AND u.last_active_at >= CURRENT_TIMESTAMP - INTERVAL '90 seconds') AS is_online,
                EXISTS(
                    SELECT 1 FROM connections c
                    WHERE c.user_low_id = LEAST(CAST(? AS BIGINT), u.id)
                      AND c.user_high_id = GREATEST(CAST(? AS BIGINT), u.id)
                      AND c.status = 'accepted'
                ) AS is_connected
            FROM users u
            WHERE u.status = 'active' AND u.id <> ?
              AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=? AND b.blocked_id=u.id) OR (b.blocker_id=u.id AND b.blocked_id=?))
            ORDER BY is_connected DESC,
                     is_online DESC,
                     CASE u.role WHEN 'faculty' THEN 1 WHEN 'alumni' THEN 2 WHEN 'student' THEN 3 WHEN 'club' THEN 4 ELSE 5 END,
                     u.name ASC
            LIMIT 150");
        $contactsQ->execute([$uid, $uid, $uid, $uid, $uid]);
        $contacts = $contactsQ->fetchAll();

        $connectedContacts = array_values(array_filter(
            $contacts,
            static fn (array $ct): bool => filter_var($ct['is_connected'] ?? false, FILTER_VALIDATE_BOOLEAN)
        ));

        $existingDirectPeerIds = [];
        foreach ($convs as $c) {
            if (($c['type'] ?? 'direct') === 'direct' && !empty($c['peer_id'])) {
                $existingDirectPeerIds[(int)$c['peer_id']] = true;
            }
        }
        $connectedNewContacts = array_values(array_filter(
            $connectedContacts,
            static fn (array $ct): bool => !isset($existingDirectPeerIds[(int)$ct['id']])
        ));

        $activeConv = null;
        foreach ($convs as $c) {
            if ((int)$c['id'] === $cid) {
                $activeConv = $c;
                break;
            }
        }

        $waShortTime = static function (?string $ts): string {
            if (!$ts) {
                return '';
            }
            $t = strtotime($ts . ' UTC');
            if ($t === false) {
                return '';
            }
            $ymd = gmdate('Y-m-d', $t);
            $today = gmdate('Y-m-d');
            $yest = gmdate('Y-m-d', strtotime('-1 day'));
            if ($ymd === $today) {
                return gmdate('H:i', $t);
            }
            if ($ymd === $yest) {
                return 'Yesterday';
            }
            return gmdate('d/m/y', $t);
        };
        $waDayLabel = static function (?string $ts): string {
            if (!$ts) {
                return '';
            }
            $t = strtotime($ts . ' UTC');
            if ($t === false) {
                return '';
            }
            $ymd = gmdate('Y-m-d', $t);
            $today = gmdate('Y-m-d');
            $yest = gmdate('Y-m-d', strtotime('-1 day'));
            if ($ymd === $today) {
                return 'Today';
            }
            if ($ymd === $yest) {
                return 'Yesterday';
            }
            return gmdate('M j, Y', $t);
        };
        $waMsgTime = static function (?string $ts): string {
            if (!$ts) {
                return '';
            }
            $t = strtotime($ts . ' UTC');
            return $t !== false ? gmdate('H:i', $t) : '';
        };
        ?>
        <div class="wa-shell <?= $activeConv ? 'has-active-chat' : '' ?>" id="wa-shell" data-uid="<?= $uid ?>" data-csrf="<?= e($_SESSION['csrf_token'] ?? '') ?>">
          <!-- Left Sidebar: Chats List & New Chat / New Group Drawers -->
          <aside class="wa-sidebar" aria-label="Chats">
            <header class="wa-side-head">
              <div class="wa-side-user">
                <span class="wa-avatar sm"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
                <h1>Chats</h1>
              </div>
              <div class="wa-head-actions">
                <button type="button" id="wa-new-group-btn" class="wa-icon-btn" title="New group chat" aria-label="Create group chat" aria-expanded="false" aria-controls="wa-new-group-drawer">
                  <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                </button>
                <button type="button" id="wa-new-chat-btn" class="wa-icon-btn" title="New chat" aria-label="Start new chat" aria-expanded="false" aria-controls="wa-new-chat-drawer">
                  <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                </button>
              </div>
            </header>

            <div class="wa-search-box">
              <div class="wa-search-inner">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input id="wa-chat-search" type="search" placeholder="Search or start new chat" aria-label="Search chats">
              </div>
              <div class="wa-filter-pills" role="tablist" aria-label="Filter chats">
                <button type="button" class="wa-pill is-active" data-wa-filter="all" aria-selected="true">All</button>
                <button type="button" class="wa-pill" data-wa-filter="unread" aria-selected="false">Unread</button>
                <button type="button" class="wa-pill" data-wa-filter="groups" aria-selected="false">Groups</button>
                <button type="button" class="wa-pill" data-wa-filter="requests" aria-selected="false">
                  Requests<?php if ($msgRequestCount > 0): ?><span class="wa-pill-badge"><?= $msgRequestCount ?></span><?php endif; ?>
                </button>
                <button type="button" class="wa-pill" data-wa-filter="clubs" aria-selected="false">Clubs</button>
              </div>
            </div>

            <!-- Inline New Chat Contact Picker Drawer -->
            <div id="wa-new-chat-drawer" class="wa-new-drawer" hidden>
              <div class="wa-drawer-head">
                <button type="button" id="wa-close-drawer-btn" class="wa-icon-btn" aria-label="Back to chats">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                </button>
                <strong>New chat</strong>
              </div>
              <div class="wa-drawer-search">
                <input id="wa-contact-search" type="search" placeholder="Search students, alumni, faculty, clubs..." aria-label="Search contacts">
              </div>
              <button type="button" id="wa-drawer-open-group" class="wa-group-shortcut">
                <span class="wa-avatar sm">👥</span>
                <span class="wa-contact-meta">
                  <b>New group chat</b>
                  <small>Create a group with your connected people</small>
                </span>
              </button>
              <div id="wa-contact-list" class="wa-contact-list">
                <?php foreach ($contacts as $ct):
                    $ctOnline = filter_var($ct['is_online'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    ?>
                  <form method="post" action="<?= url('messages') ?>" class="wa-contact-form" data-contact-name="<?= e(strtolower($ct['name'] . ' ' . $ct['role'])) ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="start_direct">
                    <input type="hidden" name="target_id" value="<?= (int)$ct['id'] ?>">
                    <button type="submit" class="wa-contact-btn">
                      <span class="wa-avatar sm">
                        <?= e(mb_strtoupper(mb_substr($ct['name'], 0, 1))) ?>
                        <span class="wa-presence-dot <?= $ctOnline ? 'is-online' : 'is-offline' ?>" title="<?= $ctOnline ? 'Online' : 'Offline' ?>" aria-hidden="true"></span>
                      </span>
                      <span class="wa-contact-meta">
                        <b><?= e($ct['name']) ?></b>
                        <small><?= e(ucfirst($ct['role'])) ?> · <?= $ctOnline ? 'online' : 'offline' ?></small>
                      </span>
                    </button>
                  </form>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Inline Create Group Chat Drawer (Connected Users Only) -->
            <div id="wa-new-group-drawer" class="wa-new-drawer" hidden>
              <div class="wa-drawer-head">
                <button type="button" id="wa-close-group-drawer-btn" class="wa-icon-btn" aria-label="Back to chats">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                </button>
                <strong>New group chat</strong>
              </div>
              <form method="post" enctype="multipart/form-data" action="<?= url('messages') ?>" id="wa-create-group-form" class="wa-group-form">
                <?= csrf() ?>
                <input type="hidden" name="op" value="create_group">
                <div class="wa-group-setup">
                  <label class="wa-group-photo-picker" title="Add group picture">
                    <img id="wa-group-photo-preview" src="" alt="Group picture preview" hidden>
                    <span id="wa-group-photo-placeholder" class="wa-group-photo-placeholder">📷<small>Photo</small></span>
                    <input type="file" id="wa-group-photo-input" name="group_photo" accept="image/jpeg,image/png,image/webp" hidden>
                  </label>
                  <div class="wa-group-title-box">
                    <input type="text" name="title" id="wa-group-title-input" required maxlength="120" placeholder="Group name (e.g. CSE 410 Project Team)">
                    <label class="wa-approval-check">
                      <input type="checkbox" name="require_member_approval" value="1" checked>
                      <span>Admin must approve new members</span>
                    </label>
                    <small class="muted" id="wa-group-selected-count">Select connected people below (0 selected)</small>
                  </div>
                </div>
                <div class="wa-drawer-search">
                  <input id="wa-group-member-search" type="search" placeholder="Filter connected members..." aria-label="Filter connected members">
                </div>
                <div id="wa-group-member-list" class="wa-contact-list">
                  <?php if (!$connectedContacts): ?>
                    <div class="wa-side-empty">
                      <p>No connections yet</p>
                      <small>Connect with students, alumni, or faculty in <a class="text-link" href="<?= url('network') ?>">Network</a> before adding them to a group chat.</small>
                    </div>
                  <?php else: ?>
                    <?php foreach ($connectedContacts as $cc):
                        $ccOnline = filter_var($cc['is_online'] ?? false, FILTER_VALIDATE_BOOLEAN);
                        ?>
                      <label class="wa-group-member-row" data-member-name="<?= e(strtolower($cc['name'] . ' ' . $cc['role'])) ?>">
                        <input type="checkbox" name="member_ids[]" value="<?= (int)$cc['id'] ?>" class="wa-group-member-cb">
                        <span class="wa-avatar sm">
                          <?= e(mb_strtoupper(mb_substr($cc['name'], 0, 1))) ?>
                          <span class="wa-presence-dot <?= $ccOnline ? 'is-online' : 'is-offline' ?>" aria-hidden="true"></span>
                        </span>
                        <span class="wa-contact-meta">
                          <b><?= e($cc['name']) ?></b>
                          <small><?= e(ucfirst($cc['role'])) ?> · <?= $ccOnline ? 'online' : 'offline' ?></small>
                        </span>
                      </label>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
                <div class="wa-group-submit-bar">
                  <button type="submit" id="wa-group-create-submit" class="button full" <?= !$connectedContacts ? 'disabled' : '' ?>>Create group chat</button>
                </div>
              </form>
            </div>

            <div class="wa-chat-list" id="wa-chat-list">
              <?php if ($msgRequestCount > 0): ?>
                <button type="button" id="wa-open-requests-banner" class="wa-req-banner">
                  <span class="wa-avatar sm">📩</span>
                  <span class="wa-chat-meta">
                    <span class="wa-chat-top">
                      <b>Message requests</b>
                      <span class="wa-unread-pill"><?= $msgRequestCount ?></span>
                    </span>
                    <small class="wa-chat-preview">Messages from non-connected people</small>
                  </span>
                </button>
              <?php endif; ?>
              <?php if (!$convs && !$connectedNewContacts): ?>
                <div class="wa-side-empty">
                  <p>No chats yet</p>
                  <small>Click the compose or group icon above to message any UIU member or connected group.</small>
                </div>
              <?php else: ?>
                <?php foreach ($convs as $c):
                    $isActive = (int)$c['id'] === $cid;
                    $unread = $isActive ? 0 : (int)$c['unread_count'];
                    $isMineLast = (int)($c['last_sender_id'] ?? 0) === $uid;
                    $ctype = (string)($c['type'] ?? 'direct');
                    $isGroup = $ctype === 'group';
                    $isClub = $ctype === 'club_inquiry' || ($c['peer_role'] ?? '') === 'club';
                    $isMsgRequest = ($ctype === 'direct' && ($c['request_status'] ?? 'accepted') === 'pending');
                    $isMutedChat = filter_var($c['is_muted'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $peerOnline = filter_var($c['peer_is_online'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $hasGrpAvatar = filter_var($c['has_group_avatar'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $lastHasImage = filter_var($c['last_has_image'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $lastAttMime = trim((string)($c['last_att_mime'] ?? ''));
                    $lastAttName = trim((string)($c['last_att_name'] ?? ''));
                    $lastAttIsImg = $lastHasImage && ($lastAttMime === '' || str_starts_with(strtolower($lastAttMime), 'image/'));
                    $lastBody = trim((string)($c['last_body'] ?? ''));
                    if ($lastHasImage && $lastAttIsImg && $lastBody !== '') {
                        $previewText = '📷 ' . $lastBody;
                    } elseif ($lastHasImage && $lastAttIsImg) {
                        $previewText = '📷 Photo';
                    } elseif ($lastHasImage && $lastBody !== '') {
                        $previewText = '📎 ' . $lastBody;
                    } elseif ($lastHasImage) {
                        $previewText = '📎 ' . ($lastAttName !== '' ? $lastAttName : 'File');
                    } elseif ($lastBody !== '') {
                        $previewText = $lastBody;
                    } else {
                        $previewText = 'Tap to start chatting';
                    }
                    ?>
                  <a class="wa-chat-item <?= $isActive ? 'is-active' : '' ?>"
                     href="<?= url('messages', ['conversation_id' => $c['id']]) ?>"
                     data-conv-id="<?= (int)$c['id'] ?>"
                     data-conv-type="<?= e($ctype) ?>"
                     data-peer-id="<?= (int)($c['peer_id'] ?? 0) ?>"
                     data-search="<?= e(strtolower((string)$c['peer_name'] . ' ' . ($c['peer_role'] ?? '') . ' ' . $lastBody)) ?>"
                     data-unread="<?= $unread > 0 ? '1' : '0' ?>"
                     data-group="<?= $isGroup ? '1' : '0' ?>"
                     data-request="<?= $isMsgRequest ? '1' : '0' ?>"
                     data-muted="<?= $isMutedChat ? '1' : '0' ?>"
                     data-club="<?= $isClub ? '1' : '0' ?>"
                     <?= $isMsgRequest ? 'hidden' : '' ?>>
                    <span class="wa-avatar <?= ($isGroup && $hasGrpAvatar) ? 'has-avatar-img' : '' ?>">
                      <?php if ($isGroup && $hasGrpAvatar): ?>
                        <img class="wa-avatar-img" src="<?= e(conv_avatar_src('1', (int)$c['id'])) ?>" alt="<?= e($c['peer_name']) ?>">
                      <?php else: ?>
                        <?= e($isGroup ? '👥' : mb_strtoupper(mb_substr((string)$c['peer_name'], 0, 1))) ?>
                      <?php endif; ?>
                      <?php if ($ctype === 'direct'): ?>
                        <span class="wa-presence-dot <?= $peerOnline ? 'is-online' : 'is-offline' ?>" title="<?= $peerOnline ? 'Online' : 'Offline' ?>" aria-hidden="true"></span>
                      <?php endif; ?>
                    </span>
                    <span class="wa-chat-meta">
                      <span class="wa-chat-top">
                        <b><?= e($c['peer_name']) ?><?php if ($isMutedChat): ?> <span class="wa-muted-ico" title="Muted" aria-label="Muted">🔇</span><?php endif; ?></b>
                        <small class="wa-chat-time"><?= e($waShortTime($c['last_at'] ?? null)) ?></small>
                      </span>
                      <span class="wa-chat-bottom">
                        <span class="wa-chat-preview">
                          <?php if ($isMineLast): ?>
                            <span class="wa-preview-ticks" aria-hidden="true">✓✓</span>
                          <?php endif; ?>
                          <?= e($previewText) ?>
                        </span>
                        <?php if ($unread > 0): ?>
                          <span class="wa-unread-pill <?= $isMutedChat ? 'is-muted' : '' ?>"><?= $unread ?></span>
                        <?php endif; ?>
                      </span>
                    </span>
                  </a>
                <?php endforeach; ?>

                <div class="wa-side-empty" id="wa-empty-requests" hidden>
                  <p>No message requests</p>
                  <small>Messages from people you are not connected with will appear here.</small>
                </div>

                <?php if ($connectedNewContacts): ?>
                  <div class="wa-list-subhead" id="wa-connected-subhead">Connected · Start chatting</div>
                  <?php foreach ($connectedNewContacts as $cnc):
                      $cncOnline = filter_var($cnc['is_online'] ?? false, FILTER_VALIDATE_BOOLEAN);
                      ?>
                    <form method="post" action="<?= url('messages') ?>"
                          class="wa-chat-item wa-connected-item"
                          data-peer-id="<?= (int)$cnc['id'] ?>"
                          data-search="<?= e(strtolower($cnc['name'] . ' ' . $cnc['role'] . ' connected')) ?>"
                          data-unread="0"
                          data-group="0"
                          data-club="<?= $cnc['role'] === 'club' ? '1' : '0' ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="start_direct">
                      <input type="hidden" name="target_id" value="<?= (int)$cnc['id'] ?>">
                      <button type="submit" class="wa-chat-btn-row">
                        <span class="wa-avatar">
                          <?= e(mb_strtoupper(mb_substr($cnc['name'], 0, 1))) ?>
                          <span class="wa-presence-dot <?= $cncOnline ? 'is-online' : 'is-offline' ?>" title="<?= $cncOnline ? 'Online' : 'Offline' ?>" aria-hidden="true"></span>
                        </span>
                        <span class="wa-chat-meta">
                          <span class="wa-chat-top">
                            <b><?= e($cnc['name']) ?></b>
                            <small class="wa-chat-time"><?= $cncOnline ? 'online' : 'offline' ?></small>
                          </span>
                          <span class="wa-chat-bottom">
                            <span class="wa-chat-preview"><?= e(ucfirst($cnc['role'])) ?> · Tap to start chat</span>
                          </span>
                        </span>
                      </button>
                    </form>
                  <?php endforeach; ?>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </aside>

          <!-- Right Panel: Active WhatsApp Conversation -->
          <section class="wa-main" aria-label="Conversation">
            <?php if ($activeConv):
                $activeType = (string)($activeConv['type'] ?? 'direct');
                $prStmt = db()->prepare('SELECT MAX(last_read_at) FROM conversation_participants WHERE conversation_id=? AND user_id<>?');
                $prStmt->execute([$cid, $uid]);
                $peerLastRead = $prStmt->fetchColumn() ?: null;
                $peerReadTs = $peerLastRead ? (strtotime((string)$peerLastRead . ' UTC') ?: 0) : 0;

                $m = db()->prepare("SELECT m.*, u.name,
                        rm.body AS reply_body, rm.attachment_name AS reply_att_name, rm.attachment_mime AS reply_att_mime,
                        (rm.attachment_path IS NOT NULL AND rm.attachment_path <> '') AS reply_has_att,
                        rm.deleted_at AS reply_deleted_at, ru.name AS reply_sender_name
                    FROM messages m
                    JOIN users u ON u.id = m.sender_user_id
                    LEFT JOIN messages rm ON rm.id = m.reply_to_message_id
                    LEFT JOIN users ru ON ru.id = rm.sender_user_id
                    WHERE m.conversation_id = ? AND m.deleted_at IS NULL AND u.status = 'active'
                    ORDER BY m.id ASC LIMIT 250");
                $m->execute([$cid]);
                $msgs = $m->fetchAll();

                $groupMembers = [];
                $pendingJoinReqs = [];
                $eligibleAddMembers = [];
                $isGroupAdmin = false;
                $requireApproval = filter_var($activeConv['require_member_approval'] ?? true, FILTER_VALIDATE_BOOLEAN);
                $isActiveMuted = filter_var($activeConv['is_muted'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $isActiveMsgRequest = ($activeType === 'direct' && ($activeConv['request_status'] ?? 'accepted') === 'pending');
                if ($activeType === 'group') {
                    $gmQ = db()->prepare("SELECT u.id, u.name, u.role, cp.role AS group_role,
                            (u.last_active_at IS NOT NULL AND u.last_active_at >= CURRENT_TIMESTAMP - INTERVAL '90 seconds') AS is_online
                        FROM conversation_participants cp
                        JOIN users u ON u.id = cp.user_id
                        WHERE cp.conversation_id = ?
                        ORDER BY CASE WHEN cp.role = 'admin' THEN 0 ELSE 1 END, is_online DESC, u.name ASC");
                    $gmQ->execute([$cid]);
                    $groupMembers = $gmQ->fetchAll();

                    $inGroupIds = [];
                    foreach ($groupMembers as $gmRow) {
                        $inGroupIds[(int)$gmRow['id']] = true;
                        if ((int)$gmRow['id'] === $uid && ($gmRow['group_role'] ?? 'member') === 'admin') {
                            $isGroupAdmin = true;
                        }
                    }

                    $jrQ = db()->prepare("SELECT r.id, r.target_user_id, r.invited_by_user_id, r.created_at,
                            tu.name AS target_name, tu.role AS target_role, iu.name AS inviter_name
                        FROM group_join_requests r
                        JOIN users tu ON tu.id = r.target_user_id
                        JOIN users iu ON iu.id = r.invited_by_user_id
                        WHERE r.conversation_id = ? AND r.status = 'pending'
                        ORDER BY r.created_at ASC");
                    $jrQ->execute([$cid]);
                    $pendingJoinReqs = $jrQ->fetchAll();

                    $pendingTargetIds = [];
                    foreach ($pendingJoinReqs as $pjr) {
                        $pendingTargetIds[(int)$pjr['target_user_id']] = true;
                    }
                    $eligibleAddMembers = array_values(array_filter(
                        $connectedContacts,
                        static fn (array $cc): bool => !isset($inGroupIds[(int)$cc['id']]) && !isset($pendingTargetIds[(int)$cc['id']])
                    ));
                }

                $activePeerOnline = filter_var($activeConv['peer_is_online'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $activeGrpAvatar = filter_var($activeConv['has_group_avatar'] ?? false, FILTER_VALIDATE_BOOLEAN);
                ?>
              <header class="wa-chat-head">
                <div class="wa-chat-head-left">
                  <a href="<?= url('messages') ?>" class="wa-icon-btn wa-back-mobile" aria-label="Back to all chats">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                  </a>
                  <span class="wa-avatar <?= ($activeType === 'group' && $activeGrpAvatar) ? 'has-avatar-img' : '' ?>">
                    <?php if ($activeType === 'group' && $activeGrpAvatar): ?>
                      <img class="wa-avatar-img" src="<?= e(conv_avatar_src('1', $cid)) ?>" alt="<?= e($activeConv['peer_name']) ?>">
                    <?php else: ?>
                      <?= e($activeType === 'group' ? '👥' : mb_strtoupper(mb_substr((string)$activeConv['peer_name'], 0, 1))) ?>
                    <?php endif; ?>
                    <?php if ($activeType === 'direct'): ?>
                      <span id="wa-head-presence-dot" class="wa-presence-dot <?= $activePeerOnline ? 'is-online' : 'is-offline' ?>" aria-hidden="true"></span>
                    <?php endif; ?>
                  </span>
                  <div class="wa-peer-info">
                    <h2><?= e($activeConv['peer_name']) ?><?php if ($isActiveMuted): ?> <span class="wa-muted-pill" title="Notifications muted">🔇 Muted</span><?php endif; ?></h2>
                    <small id="wa-peer-status" data-conv-type="<?= e($activeType) ?>" data-peer-role="<?= e(ucfirst((string)($activeConv['peer_role'] ?? ''))) ?>">
                      <?php if ($activeType === 'club_inquiry'): ?>
                        Club official inquiry
                      <?php elseif ($activeType === 'group'): ?>
                        <?= (int)$activeConv['member_count'] ?> members · <?= (int)$activeConv['group_online_count'] ?> online
                      <?php else: ?>
                        <span class="wa-status-inline <?= $activePeerOnline ? 'is-online' : 'is-offline' ?>">
                          <?= e(!empty($activeConv['peer_role']) ? ucfirst((string)$activeConv['peer_role']) . ' · ' : '') ?><?= $activePeerOnline ? 'online' : 'offline' ?>
                        </span>
                      <?php endif; ?>
                    </small>
                  </div>
                </div>
                <div class="wa-head-actions">
                  <form method="post" action="<?= url('messages') ?>" style="margin:0;">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="toggle_mute">
                    <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                    <button type="submit" class="wa-icon-btn <?= $isActiveMuted ? 'is-muted-active' : '' ?>" title="<?= $isActiveMuted ? 'Unmute notifications' : 'Mute notifications' ?>" aria-label="<?= $isActiveMuted ? 'Unmute notifications' : 'Mute notifications' ?>">
                      <?php if ($isActiveMuted): ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13.73 21a2 2 0 0 1-3.46 0"/><path d="M18.63 13A17.89 17.89 0 0 1 18 8"/><path d="M6.26 6.26A5.86 5.86 0 0 0 6 8c0 7-3 9-3 9h14"/><path d="M18 8a6 6 0 0 0-9.33-5"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                      <?php else: ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                      <?php endif; ?>
                    </button>
                  </form>
                  <button type="button" id="wa-inchat-search-btn" class="wa-icon-btn" title="Search in chat" aria-label="Search in chat" aria-expanded="false">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  </button>
                  <?php if ($activeType === 'group'): ?>
                    <button type="button" id="wa-group-info-btn" class="wa-icon-btn wa-info-btn" title="Group info, admins &amp; approvals" aria-label="Group info and settings">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                      <?php if ($isGroupAdmin && $pendingJoinReqs): ?>
                        <span class="wa-req-dot"><?= count($pendingJoinReqs) ?></span>
                      <?php endif; ?>
                    </button>
                  <?php elseif ($activeType === 'direct' && !empty($activeConv['peer_id'])): ?>
                    <a class="wa-icon-btn" href="<?= url('profile', ['id' => (int)$activeConv['peer_id']]) ?>" title="View profile" aria-label="View profile">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </a>
                  <?php endif; ?>
                </div>
              </header>

              <?php if ($activeType === 'group'): ?>
                <div id="wa-group-info-modal" class="up-report-modal" role="dialog" aria-modal="true" aria-labelledby="wa-group-info-title" hidden>
                  <div class="up-report-card wa-group-modal-card">
                    <div class="up-report-head">
                      <h3 id="wa-group-info-title">Group details &amp; settings (<?= count($groupMembers) ?>)</h3>
                      <button type="button" class="up-report-close" id="wa-group-info-close" aria-label="Close group info">✕</button>
                    </div>

                    <form method="post" enctype="multipart/form-data" action="<?= url('messages') ?>" class="up-report-form" style="margin-bottom:14px;">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="update_group">
                      <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                      <label class="up-report-details">Group name
                        <input type="text" name="title" required maxlength="120" value="<?= e($activeConv['peer_name']) ?>">
                      </label>
                      <label class="up-report-details">Change group picture (optional)
                        <input type="file" name="group_photo" accept="image/jpeg,image/png,image/webp">
                      </label>
                      <div class="up-report-actions">
                        <button type="submit" class="button small">Save group info</button>
                      </div>
                    </form>

                    <div class="wa-group-toggles">
                      <div class="list-row">
                        <div>
                          <strong>Notifications</strong>
                          <small><?= $isActiveMuted ? 'Muted (hidden from unread alert badge)' : 'Unmuted (active alerts)' ?></small>
                        </div>
                        <form method="post" action="<?= url('messages') ?>">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="toggle_mute">
                          <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                          <button type="submit" class="button small outline"><?= $isActiveMuted ? '🔔 Unmute' : '🔇 Mute' ?></button>
                        </form>
                      </div>

                      <div class="list-row">
                        <div>
                          <strong>Member approval</strong>
                          <small><?= $requireApproval ? 'ON — Admins must approve members added by non-admins' : 'OFF — Any member can add connected people' ?></small>
                        </div>
                        <?php if ($isGroupAdmin): ?>
                          <form method="post" action="<?= url('messages') ?>">
                            <?= csrf() ?>
                            <input type="hidden" name="op" value="toggle_group_approval">
                            <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                            <button type="submit" class="button small <?= $requireApproval ? 'outline' : '' ?>"><?= $requireApproval ? 'Turn OFF' : 'Turn ON' ?></button>
                          </form>
                        <?php else: ?>
                          <span class="pill <?= $requireApproval ? 'active' : '' ?>"><?= $requireApproval ? 'Required' : 'Open' ?></span>
                        <?php endif; ?>
                      </div>
                    </div>

                    <?php if ($isGroupAdmin && $pendingJoinReqs): ?>
                      <div class="wa-group-members-panel" style="margin-top:12px;">
                        <span class="eyebrow">PENDING MEMBER APPROVALS (<?= count($pendingJoinReqs) ?>)</span>
                        <div class="stack" style="margin-top:8px;">
                          <?php foreach ($pendingJoinReqs as $pjr): ?>
                            <div class="list-row">
                              <div>
                                <strong><a href="<?= url('profile', ['id' => $pjr['target_user_id']]) ?>"><?= e($pjr['target_name']) ?></a></strong>
                                <small><?= e(ucfirst($pjr['target_role'])) ?> · Invited by <?= e($pjr['inviter_name']) ?></small>
                              </div>
                              <div class="inline-form">
                                <form method="post" action="<?= url('messages') ?>">
                                  <?= csrf() ?>
                                  <input type="hidden" name="op" value="approve_group_member">
                                  <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                                  <input type="hidden" name="target_id" value="<?= (int)$pjr['target_user_id'] ?>">
                                  <button type="submit" class="button small">Approve</button>
                                </form>
                                <form method="post" action="<?= url('messages') ?>">
                                  <?= csrf() ?>
                                  <input type="hidden" name="op" value="reject_group_member">
                                  <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                                  <input type="hidden" name="target_id" value="<?= (int)$pjr['target_user_id'] ?>">
                                  <button type="submit" class="button small outline">Decline</button>
                                </form>
                              </div>
                            </div>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    <?php endif; ?>

                    <?php if ($eligibleAddMembers): ?>
                      <details class="wa-group-add-box" style="margin-top:12px;">
                        <summary class="button small outline">+ Add connected members</summary>
                        <form method="post" action="<?= url('messages') ?>" class="stack" style="margin-top:10px;">
                          <?= csrf() ?>
                          <input type="hidden" name="op" value="add_group_members">
                          <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                          <input type="search" id="wa-add-member-search" placeholder="Search connected members..." aria-label="Search connected members to add">
                          <div class="wa-add-member-list">
                            <?php foreach ($eligibleAddMembers as $eam): ?>
                              <label class="wa-group-member-row wa-add-member-row" data-member-name="<?= e(strtolower($eam['name'] . ' ' . $eam['role'])) ?>">
                                <input type="checkbox" name="member_ids[]" value="<?= (int)$eam['id'] ?>">
                                <span><?= e($eam['name']) ?> <small class="muted">(<?= e(ucfirst($eam['role'])) ?>)</small></span>
                              </label>
                            <?php endforeach; ?>
                          </div>
                          <button type="submit" class="button small">
                            <?= ($requireApproval && !$isGroupAdmin) ? 'Submit for admin approval' : 'Add selected members' ?>
                          </button>
                        </form>
                      </details>
                    <?php endif; ?>

                    <div class="wa-group-members-panel" style="margin-top:12px;">
                      <span class="eyebrow">MEMBERS (<?= count($groupMembers) ?>)</span>
                      <div class="stack" style="margin-top:8px;">
                        <?php foreach ($groupMembers as $gm):
                            $gmId = (int)$gm['id'];
                            $gmOnline = ($gmId === $uid) || filter_var($gm['is_online'] ?? false, FILTER_VALIDATE_BOOLEAN);
                            $gmIsAdmin = ($gm['group_role'] ?? 'member') === 'admin';
                            ?>
                          <div class="list-row" data-gm-id="<?= $gmId ?>" data-gm-role="<?= e(ucfirst($gm['role'])) ?>">
                            <div class="wa-chat-head-left">
                              <span class="wa-avatar sm">
                                <?= e(mb_strtoupper(mb_substr($gm['name'], 0, 1))) ?>
                                <span class="wa-presence-dot <?= $gmOnline ? 'is-online' : 'is-offline' ?>" aria-hidden="true"></span>
                              </span>
                              <div>
                                <strong>
                                  <a href="<?= url('profile', ['id' => $gmId]) ?>"><?= e($gm['name']) ?><?= $gmId === $uid ? ' (You)' : '' ?></a>
                                  <?php if ($gmIsAdmin): ?><span class="pill accent" style="margin-left:6px;">Admin</span><?php endif; ?>
                                </strong>
                                <small class="gm-sub"><?= e(ucfirst($gm['role'])) ?> · <?= $gmOnline ? 'online' : 'offline' ?></small>
                              </div>
                            </div>
                            <div class="inline-form">
                              <span class="pill <?= $gmOnline ? 'active' : '' ?> gm-pill"><?= $gmOnline ? 'Online' : 'Offline' ?></span>
                              <?php if ($isGroupAdmin && $gmId !== $uid): ?>
                                <form method="post" action="<?= url('messages') ?>">
                                  <?= csrf() ?>
                                  <input type="hidden" name="op" value="set_group_member_role">
                                  <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                                  <input type="hidden" name="target_id" value="<?= $gmId ?>">
                                  <input type="hidden" name="member_role" value="<?= $gmIsAdmin ? 'member' : 'admin' ?>">
                                  <button type="submit" class="button small outline" title="<?= $gmIsAdmin ? 'Remove admin' : 'Make admin' ?>"><?= $gmIsAdmin ? 'Demote' : 'Make admin' ?></button>
                                </form>
                                <form method="post" action="<?= url('messages') ?>" class="js-confirm-action"
                                      data-confirm-title="Remove <?= e($gm['name']) ?>?"
                                      data-confirm-message="They will be removed from <?= e($activeConv['peer_name']) ?> and will no longer see new messages."
                                      data-confirm-ok="Remove"
                                      data-confirm-tone="danger">
                                  <?= csrf() ?>
                                  <input type="hidden" name="op" value="remove_group_member">
                                  <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                                  <input type="hidden" name="target_id" value="<?= $gmId ?>">
                                  <button type="submit" class="button small danger-outline">Remove</button>
                                </form>
                              <?php endif; ?>
                            </div>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    </div>

                    <div class="wa-group-leave-bar">
                      <form method="post" action="<?= url('messages') ?>" class="js-confirm-action"
                            data-confirm-title="Leave <?= e($activeConv['peer_name']) ?>?"
                            data-confirm-message="You will leave this group chat and stop receiving its messages."
                            data-confirm-ok="Leave group"
                            data-confirm-tone="danger">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="leave_group">
                        <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                        <button type="submit" class="button small danger-outline full">Leave group</button>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endif; ?>

              <?php if ($isActiveMsgRequest): ?>
                <div class="wa-req-bar">
                  <div>
                    <strong>Message request from <?= e($activeConv['peer_name']) ?></strong>
                    <small class="muted" style="display:block;">You are not connected on UIU Connect. Accept to move this chat to Chats, or delete it.</small>
                  </div>
                  <div class="inline-form">
                    <form method="post" action="<?= url('messages') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="accept_request">
                      <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                      <button type="submit" class="button small">Accept</button>
                    </form>
                    <form method="post" action="<?= url('messages') ?>">
                      <?= csrf() ?>
                      <input type="hidden" name="op" value="delete_request">
                      <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                      <button type="submit" class="button small outline">Delete</button>
                    </form>
                    <?php if (!empty($activeConv['peer_id'])): ?>
                      <form method="post" action="<?= url('network') ?>" class="js-confirm-action"
                            data-confirm-title="Block <?= e($activeConv['peer_name']) ?>?"
                            data-confirm-message="They will not be able to message you or view your profile."
                            data-confirm-ok="Block"
                            data-confirm-tone="danger">
                        <?= csrf() ?>
                        <input type="hidden" name="op" value="block">
                        <input type="hidden" name="target_id" value="<?= (int)$activeConv['peer_id'] ?>">
                        <input type="hidden" name="return_to" value="feed">
                        <button type="submit" class="button small danger-outline">Block</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>

              <div id="wa-inchat-search-bar" class="wa-inchat-search" hidden>
                <input id="wa-inchat-search-input" type="search" placeholder="Search messages in this chat..." aria-label="Search messages">
                <button type="button" id="wa-inchat-clear" class="wa-icon-btn" aria-label="Close message search">✕</button>
              </div>

              <div class="wa-feed" id="message-feed" data-conversation="<?= $cid ?>" data-uid="<?= $uid ?>">
                <?php if (!$msgs): ?>
                  <div class="wa-date-pill"><span>Today</span></div>
                  <div class="wa-sys-notice">Messages stay inside UIU Connect. Say hi or share a picture to start chatting!</div>
                <?php else:
                    $prevDay = '';
                    $prevSender = 0;
                    foreach ($msgs as $msg):
                        $dayLabel = $waDayLabel($msg['created_at']);
                        if ($dayLabel !== $prevDay):
                            $prevDay = $dayLabel;
                            $prevSender = 0;
                            ?>
                      <div class="wa-date-pill" data-date-label="<?= e($dayLabel) ?>"><span><?= e($dayLabel) ?></span></div>
                    <?php endif;
                        $isMine = (int)$msg['sender_user_id'] === $uid;
                        $grouped = $prevSender === (int)$msg['sender_user_id'];
                        $prevSender = (int)$msg['sender_user_id'];
                        $msgTs = strtotime((string)$msg['created_at'] . ' UTC') ?: 0;
                        $isRead = $peerReadTs > 0 && $msgTs <= $peerReadTs;
                        $attUrl = chat_image_src($msg['attachment_path'] ?? '', (int)$msg['id']);
                        $attMime = trim((string)($msg['attachment_mime'] ?? ''));
                        $attName = trim((string)($msg['attachment_name'] ?? ''));
                        $attSize = (int)($msg['attachment_size'] ?? 0);
                        $isAttImage = $attUrl !== '' && ($attMime === '' || str_starts_with(strtolower($attMime), 'image/'));
                        $attExt = $attName !== '' ? strtoupper(pathinfo($attName, PATHINFO_EXTENSION) ?: 'FILE') : 'FILE';
                        $bodyStr = trim((string)($msg['body'] ?? ''));
                        $isFwd = filter_var($msg['is_forwarded'] ?? false, FILTER_VALIDATE_BOOLEAN);
                        $replyQuote = format_reply_quote($msg);
                        ?>
                    <div class="wa-msg-row <?= $isMine ? 'mine' : 'theirs' ?> <?= $grouped ? 'is-grouped' : 'is-first' ?>">
                      <button type="button" class="wa-msg-more-btn" aria-label="Message options" title="More options">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
                      </button>
                      <div class="wa-msg <?= $isMine ? 'mine' : 'theirs' ?> <?= $grouped ? 'is-grouped' : 'is-first' ?> <?= $isAttImage ? 'has-photo' : '' ?>"
                           data-message-id="<?= (int)$msg['id'] ?>"
                           data-created-ts="<?= $msgTs ?>"
                           data-sender-name="<?= e($isMine ? 'You' : $msg['name']) ?>"
                           data-is-mine="<?= $isMine ? '1' : '0' ?>"
                           data-msg-raw="<?= e($bodyStr) ?>"
                           data-att-url="<?= e($attUrl) ?>"
                           data-is-image="<?= $isAttImage ? '1' : '0' ?>"
                           data-att-name="<?= e($attName) ?>"
                           data-msg-text="<?= e(strtolower($bodyStr . ' ' . $attName)) ?>">
                      <?php if ($isFwd): ?>
                        <span class="wa-forwarded-tag">↪ Forwarded</span>
                      <?php endif; ?>
                      <?php if (!$isMine && !$grouped && in_array($activeType, ['club_inquiry', 'group'], true)): ?>
                        <b class="wa-sender-tag"><?= e($msg['name']) ?></b>
                      <?php endif; ?>
                      <?php if ($replyQuote): ?>
                        <button type="button" class="wa-reply-quote <?= !empty($replyQuote['is_deleted']) ? 'is-deleted' : '' ?>" data-jump-msg-id="<?= (int)$replyQuote['id'] ?>">
                          <b><?= e($replyQuote['sender_name']) ?></b>
                          <span><?= e($replyQuote['snippet']) ?></span>
                        </button>
                      <?php endif; ?>
                      <?php if ($isAttImage): ?>
                        <a href="<?= e($attUrl) ?>" target="_blank" rel="noopener noreferrer" class="wa-msg-photo-link">
                          <img src="<?= e($attUrl) ?>" alt="Shared photo in chat" class="wa-msg-img" loading="lazy">
                        </a>
                      <?php elseif ($attUrl !== ''): ?>
                        <a href="<?= e($attUrl) ?>" class="wa-file-card" download>
                          <span class="wa-file-badge"><?= e($attExt) ?></span>
                          <span class="wa-file-meta">
                            <b><?= e($attName !== '' ? $attName : 'Shared file') ?></b>
                            <?php if ($attSize > 0): ?><small><?= e(format_bytes_short($attSize)) ?> · Click to download</small><?php else: ?><small>Click to download</small><?php endif; ?>
                          </span>
                          <span class="wa-file-dl" aria-hidden="true">⬇</span>
                        </a>
                      <?php endif; ?>
                      <div class="wa-msg-content">
                        <?php if ($bodyStr !== ''): ?>
                          <span class="wa-msg-text"><?= content($bodyStr) ?></span>
                        <?php endif; ?>
                        <span class="wa-msg-meta">
                          <small><?= e($waMsgTime($msg['created_at'])) ?></small>
                          <?php if ($isMine): ?>
                            <span class="wa-ticks <?= $isRead ? 'is-read' : '' ?>" title="<?= $isRead ? 'Read' : 'Delivered' ?>" aria-label="<?= $isRead ? 'Read' : 'Delivered' ?>">
                              <svg viewBox="0 0 18 11" width="16" height="10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 5.5 4.5 9 11 1.5"/><polyline points="6.5 5.5 10 9 16.5 1.5"/></svg>
                            </span>
                          <?php endif; ?>
                        </span>
                      </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>

              <div class="wa-composer-wrap">
                <div id="wa-reply-preview" class="wa-reply-preview" hidden>
                  <div class="wa-reply-preview-bar">
                    <small>Replying to <strong id="wa-reply-preview-name">Member</strong></small>
                    <span id="wa-reply-preview-text" class="muted"></span>
                  </div>
                  <button type="button" id="wa-reply-preview-close" class="wa-icon-btn" aria-label="Cancel reply">✕</button>
                </div>
                <div id="wa-img-preview" class="wa-img-preview" hidden>
                  <img id="wa-img-preview-thumb" src="" alt="Selected picture" hidden>
                  <span id="wa-file-preview-badge" class="wa-file-badge" hidden>FILE</span>
                  <div class="wa-img-preview-info">
                    <strong id="wa-img-preview-name">Selected file</strong>
                    <small class="muted" id="wa-img-preview-sub">Ready to send</small>
                  </div>
                  <button type="button" id="wa-img-preview-remove" class="wa-icon-btn" aria-label="Remove selected attachment">✕</button>
                </div>
                <div id="wa-emoji-pop" class="wa-emoji-pop" hidden>
                  <?php foreach (['👍', '❤️', '😂', '🎉', '🔥', '👏', '😊', '🤔', '🙌', '✅', '🚀', '🎓'] as $emo): ?>
                    <button type="button" class="wa-emoji-choice" data-emoji="<?= $emo ?>"><?= $emo ?></button>
                  <?php endforeach; ?>
                </div>
                <form method="post" enctype="multipart/form-data" action="<?= url('messages') ?>" id="wa-send-form" class="wa-composer">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="send">
                  <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                  <input type="hidden" name="reply_to_message_id" id="wa-reply-to-input" value="0">
                  <input type="file" id="wa-msg-image" name="attachment" accept="image/jpeg,image/png,image/webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip" hidden>
                  <button type="button" id="wa-emoji-btn" class="wa-icon-btn" title="Insert emoji" aria-label="Insert emoji" aria-expanded="false">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
                  </button>
                  <button type="button" id="wa-attach-btn" class="wa-icon-btn" title="Share picture or file (PDF, DOCX, etc.)" aria-label="Share picture or file">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                  </button>
                  <div class="wa-input-pill">
                    <textarea id="wa-msg-input" name="body" rows="1" maxlength="2000" placeholder="Type a message" aria-label="Type a message"></textarea>
                  </div>
                  <button type="submit" id="wa-send-btn" class="wa-send-btn" title="Send message" aria-label="Send message">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                  </button>
                </form>
              </div>
            <?php elseif ($cid > 0): ?>
              <div class="wa-empty-stage">
                <div class="wa-empty-card">
                  <span class="wa-empty-icon">🔒</span>
                  <h2>Conversation unavailable</h2>
                  <p>You do not have access to this conversation.</p>
                </div>
              </div>
            <?php else: ?>
              <div class="wa-empty-stage">
                <div class="wa-empty-card">
                  <span class="wa-empty-icon" aria-hidden="true">
                    <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                  </span>
                  <h2>UIU Connect Messages</h2>
                  <p>Send and receive real-time direct messages with students, alumni, faculty, and campus clubs. Select a chat on the left or start a new one.</p>
                </div>
              </div>
            <?php endif; ?>
          </section>
        </div>

        <!-- Floating Context Menu / Mobile Long-Hold Action Sheet for Messages -->
        <div id="wa-msg-ctx-backdrop" class="wa-ctx-backdrop" hidden></div>
        <div id="wa-msg-ctx-menu" class="wa-ctx-menu" role="menu" aria-label="Message actions" hidden>
          <button type="button" role="menuitem" class="wa-ctx-item" data-ctx-action="reply">
            <span class="wa-ctx-ico" aria-hidden="true">↩️</span>
            <span>Reply</span>
          </button>
          <button type="button" role="menuitem" class="wa-ctx-item" data-ctx-action="copy" id="wa-ctx-copy">
            <span class="wa-ctx-ico" aria-hidden="true">📋</span>
            <span>Copy</span>
          </button>
          <button type="button" role="menuitem" class="wa-ctx-item" data-ctx-action="forward">
            <span class="wa-ctx-ico" aria-hidden="true">↪️</span>
            <span>Forward</span>
          </button>
          <a role="menuitem" class="wa-ctx-item" data-ctx-action="save" id="wa-ctx-save" href="#" download hidden>
            <span class="wa-ctx-ico" aria-hidden="true">💾</span>
            <span id="wa-ctx-save-label">Save picture</span>
          </a>
          <button type="button" role="menuitem" class="wa-ctx-item is-danger" data-ctx-action="delete" id="wa-ctx-delete" hidden>
            <span class="wa-ctx-ico" aria-hidden="true">🗑️</span>
            <span>Delete</span>
          </button>
        </div>
        <div id="wa-toast" class="wa-toast" role="status" aria-live="polite" hidden></div>

        <!-- Forward Message Modal -->
        <div id="wa-forward-modal" class="up-report-modal" role="dialog" aria-modal="true" aria-labelledby="wa-forward-title" hidden>
          <div class="up-report-card wa-group-modal-card">
            <div class="up-report-head">
              <h3 id="wa-forward-title">Forward message</h3>
              <button type="button" class="up-report-close" id="wa-forward-close" aria-label="Close forward dialog">✕</button>
            </div>
            <p class="muted" id="wa-forward-preview" style="margin:4px 0 10px;"></p>
            <form method="post" action="<?= url('messages') ?>" id="wa-forward-form" class="stack">
              <?= csrf() ?>
              <input type="hidden" name="op" value="forward_message">
              <input type="hidden" name="conversation_id" value="<?= $cid ?>">
              <input type="hidden" name="message_id" id="wa-forward-msg-id" value="0">
              <input type="search" id="wa-forward-search" placeholder="Search chats or people..." aria-label="Search forward targets">
              <div class="wa-add-member-list" style="max-height:250px;">
                <?php foreach ($convs as $fc):
                    if (($fc['request_status'] ?? 'accepted') === 'declined') continue;
                    ?>
                  <label class="wa-group-member-row wa-fwd-row" data-fwd-name="<?= e(strtolower((string)$fc['peer_name'] . ' ' . ($fc['type'] ?? ''))) ?>">
                    <input type="checkbox" name="conversation_ids[]" value="<?= (int)$fc['id'] ?>" class="wa-fwd-cb">
                    <span><?= e($fc['peer_name']) ?> <small class="muted">(<?= ($fc['type'] ?? '') === 'group' ? 'Group' : 'Chat' ?>)</small></span>
                  </label>
                <?php endforeach; ?>
                <?php foreach ($connectedNewContacts as $fCt): ?>
                  <label class="wa-group-member-row wa-fwd-row" data-fwd-name="<?= e(strtolower($fCt['name'] . ' ' . $fCt['role'])) ?>">
                    <input type="checkbox" name="user_ids[]" value="<?= (int)$fCt['id'] ?>" class="wa-fwd-cb">
                    <span><?= e($fCt['name']) ?> <small class="muted">(<?= e(ucfirst($fCt['role'])) ?>)</small></span>
                  </label>
                <?php endforeach; ?>
              </div>
              <div class="up-report-actions">
                <button type="button" class="button outline small" id="wa-forward-cancel">Cancel</button>
                <button type="submit" class="button small" id="wa-forward-submit">Send forward</button>
              </div>
            </form>
          </div>
        </div>
        <?php
        if (function_exists('render_post_modals')) {
            render_post_modals();
        }
        return true;
    }

    // -------------------------------------------------------------------------
    // NOTIFICATIONS
    // -------------------------------------------------------------------------
    if ($p === 'notifications') {
        $q = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
        $q->execute([$uid]);
        $rows = $q->fetchAll();
        $targetPageMap = [
            'user' => 'network',
            'post' => 'feed',
            'job' => 'applications',
            'research' => 'applications',
            'project' => 'applications',
            'event' => 'events',
        ];
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">ACTIVITY ALERTS</span>
            <h1>Notifications</h1>
            <p>Stay updated on connection requests, comments, applications, and event waitlists.</p>
          </div>
          <form method="post" action="<?= url('notifications') ?>">
            <?= csrf() ?>
            <input type="hidden" name="op" value="read_all">
            <button class="button outline small">Mark all read</button>
          </form>
        </section>

        <section class="panel">
          <?php if (!$rows): ?>
            <p class="muted" style="margin:0;">You are all caught up.</p>
          <?php endif; ?>
          <?php foreach ($rows as $r):
              $linkPage = $targetPageMap[$r['target_type'] ?? ''] ?? null;
              ?>
            <div class="list-row">
              <div>
                <b><?= e($r['body'] ?? $r['kind']) ?></b>
                <small><?= e($r['created_at']) ?> UTC</small>
              </div>
              <div class="inline-form">
                <?php if ($linkPage): ?>
                  <a class="text-link" href="<?= url($linkPage) ?>">Open</a>
                <?php endif; ?>
                <span class="pill <?= $r['status'] === 'unread' ? 'pending' : 'neutral' ?>"><?= e(status_label($r['status'])) ?></span>
                <?php if ($r['status'] === 'unread'): ?>
                  <form method="post" action="<?= url('notifications') ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="read">
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button class="button small">Mark read</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </section>
        <?php
        return true;
    }

    // -------------------------------------------------------------------------
    // APPLICATIONS & INCOMING REVIEW QUEUES
    // -------------------------------------------------------------------------
    if ($p === 'applications') {
        $jobsQ = db()->prepare('SELECT a.*, j.title, j.organization, j.poster_user_id, u.name AS applicant_name, u.id AS applicant_id FROM job_applications a JOIN jobs j ON j.id = a.job_id JOIN users u ON u.id = a.user_id WHERE a.user_id = ? OR j.poster_user_id = ? ORDER BY a.created_at DESC');
        $jobsQ->execute([$uid, $uid]);
        $jobs = $jobsQ->fetchAll();

        $rappsQ = db()->prepare('SELECT a.*, r.title, r.owner_user_id, u.name AS applicant_name, u.id AS applicant_id FROM research_applications a JOIN research_opportunities r ON r.id = a.opportunity_id JOIN users u ON u.id = a.user_id WHERE a.user_id = ? OR r.owner_user_id = ? ORDER BY a.created_at DESC');
        $rappsQ->execute([$uid, $uid]);
        $rapps = $rappsQ->fetchAll();

        $pappsQ = db()->prepare('SELECT a.*, p.title, p.owner_user_id, p.id AS project_id, u.name AS applicant_name, u.id AS applicant_id FROM project_applications a JOIN projects p ON p.id = a.project_id JOIN users u ON u.id = a.user_id WHERE a.user_id = ? OR p.owner_user_id = ? ORDER BY a.created_at DESC');
        $pappsQ->execute([$uid, $uid]);
        $papps = $pappsQ->fetchAll();
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">APPLICATIONS &amp; REVIEWS</span>
            <h1>Applications &amp; requests</h1>
            <p>Track applications you submitted and review incoming candidates for your postings.</p>
          </div>
          <div class="page-head-actions">
            <a class="button small soft" href="<?= url('cv', ['next' => 'jobs']) ?>">Generate CV</a>
          </div>
        </section>

        <div class="kpi-grid">
          <div class="kpi-card"><b><?= count($jobs) ?></b><small>Job applications</small></div>
          <div class="kpi-card"><b><?= count($rapps) ?></b><small>Research applications</small></div>
          <div class="kpi-card"><b><?= count($papps) ?></b><small>Project requests</small></div>
        </div>

        <section class="panel">
          <h2>Job applications</h2>
          <?php if (!$jobs): ?><p class="muted">No job applications yet. <a class="text-link" href="<?= url('jobs') ?>">Browse open jobs →</a></p><?php endif; ?>
          <?php foreach ($jobs as $r):
              $isReviewer = (int)$r['poster_user_id'] === $uid;
              ?>
            <div class="list-row">
              <div>
                <b><?= e($r['title']) ?> · <?= e($r['organization']) ?></b>
                <small>
                  <?= $isReviewer ? 'Applicant: <a class="text-link" href="' . url('profile', ['id' => $r['applicant_id']]) . '">' . e($r['applicant_name']) . '</a>' : 'Submitted by you' ?>
                  · <?= e($r['created_at']) ?> UTC
                  <?= !empty($r['attachment_path']) ? ' · CV attached' : '' ?>
                  <?= !empty($r['message']) ? ' · "' . e(mb_substr((string)$r['message'], 0, 140)) . '"' : '' ?>
                </small>
              </div>
              <div class="inline-form">
                <?php if ($isReviewer && !empty($r['attachment_path']) && in_array($u['role'], ['alumni', 'faculty'], true)): ?>
                  <a class="text-link" href="<?= url('cv', ['id' => $r['applicant_id']]) ?>">View CV</a>
                <?php endif; ?>
                <span class="pill <?= $r['status'] === 'accepted' ? 'active' : ($r['status'] === 'rejected' ? 'rejected' : 'pending') ?>"><?= e(status_label($r['status'])) ?></span>
                <?php if ($isReviewer): ?>
                  <form method="post" action="<?= url('jobs') ?>" class="inline-form">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="review">
                    <input type="hidden" name="application_id" value="<?= $r['id'] ?>">
                    <select name="status">
                      <option value="reviewed">Reviewed</option>
                      <option value="shortlisted">Shortlist</option>
                      <option value="accepted">Accept</option>
                      <option value="rejected">Reject</option>
                    </select>
                    <button class="button small">Update</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </section>

        <section class="panel">
          <h2>Research applications</h2>
          <?php if (!$rapps): ?><p class="muted">No research applications yet.</p><?php endif; ?>
          <?php foreach ($rapps as $r):
              $isReviewer = (int)$r['owner_user_id'] === $uid;
              ?>
            <div class="list-row">
              <div>
                <b><?= e($r['title']) ?></b>
                <small>
                  <?= $isReviewer ? 'Applicant: <a class="text-link" href="' . url('profile', ['id' => $r['applicant_id']]) . '">' . e($r['applicant_name']) . '</a> · ' : '' ?>
                  <?= e($r['message'] ?? '') ?>
                </small>
              </div>
              <div class="inline-form">
                <span class="pill <?= $r['status'] === 'accepted' ? 'active' : ($r['status'] === 'rejected' ? 'rejected' : 'pending') ?>"><?= e(status_label($r['status'])) ?></span>
                <?php if ($isReviewer): ?>
                  <form method="post" action="<?= url('research') ?>" class="inline-form">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="review">
                    <input type="hidden" name="application_id" value="<?= $r['id'] ?>">
                    <select name="status">
                      <option value="reviewed">Reviewed</option>
                      <option value="accepted">Accept</option>
                      <option value="rejected">Reject</option>
                    </select>
                    <button class="button small">Update</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </section>

        <section class="panel">
          <h2>Project join requests</h2>
          <?php if (!$papps): ?><p class="muted">No project join requests yet.</p><?php endif; ?>
          <?php foreach ($papps as $r):
              $isReviewer = (int)$r['owner_user_id'] === $uid;
              ?>
            <div class="list-row">
              <div>
                <b><?= e($r['title']) ?></b>
                <small>
                  <?= $isReviewer ? 'Requester: <a class="text-link" href="' . url('profile', ['id' => $r['applicant_id']]) . '">' . e($r['applicant_name']) . '</a> · ' : '' ?>
                  <?= e($r['message'] ?? '') ?>
                </small>
              </div>
              <div class="inline-form">
                <span class="pill <?= $r['status'] === 'accepted' ? 'active' : ($r['status'] === 'rejected' ? 'rejected' : 'pending') ?>"><?= e(status_label($r['status'])) ?></span>
                <?php if ($isReviewer): ?>
                  <form method="post" action="<?= url('projects') ?>" class="inline-form">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="decision">
                    <input type="hidden" name="application_id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="id" value="<?= $r['project_id'] ?>">
                    <select name="status">
                      <option value="accepted">Accept</option>
                      <option value="rejected">Reject</option>
                    </select>
                    <button class="button small">Decide</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </section>
        <?php
        return true;
    }

    // -------------------------------------------------------------------------
    // ADMIN CONSOLE
    // -------------------------------------------------------------------------
    if ($p === 'admin') {
        require_admin();
        $pendingClubs = db()->query("SELECT id, name, category FROM club_profiles WHERE status='pending' ORDER BY created_at")->fetchAll();
        $pending = db()->query("SELECT u.id, u.name, u.email, u.role, v.university_id, v.institutional_email, v.proof_note FROM users u LEFT JOIN user_verifications v ON v.user_id = u.id AND v.kind='initial' AND v.status='pending' WHERE u.status='pending_verification' ORDER BY u.created_at")->fetchAll();
        $upgrades = db()->query("SELECT v.id, v.user_id, v.graduation_year AS proof, v.proof_note, u.name, u.email FROM user_verifications v JOIN users u ON u.id=v.user_id WHERE v.kind='alumni_upgrade' AND v.status='pending' ORDER BY v.created_at")->fetchAll();
        $reports = db()->query("SELECT r.id, r.reason, r.post_id, p.content FROM post_reports r JOIN posts p ON p.id=r.post_id WHERE r.status IN ('open','under_review') ORDER BY r.created_at")->fetchAll();
        $people = db()->query('SELECT id, name, email, role, status FROM users ORDER BY id DESC LIMIT 100')->fetchAll();
        $countJobs = (int)db()->query("SELECT COUNT(*) FROM jobs WHERE status='open'")->fetchColumn();
        ?>
        <section class="page-head">
          <div>
            <span class="eyebrow">TRUST &amp; SAFETY</span>
            <h1>Admin console</h1>
            <p>Review verifications, approve clubs, moderate reports, and publish official notices.</p>
          </div>
        </section>

        <div class="kpi-grid">
          <div class="kpi-card"><b><?= count($pending) ?></b><small>Pending verifications</small></div>
          <div class="kpi-card"><b><?= count($pendingClubs) ?></b><small>Pending clubs</small></div>
          <div class="kpi-card"><b><?= count($upgrades) ?></b><small>Alumni transitions</small></div>
          <div class="kpi-card"><b><?= count($reports) ?></b><small>Open content reports</small></div>
          <div class="kpi-card"><b><?= $countJobs ?></b><small>Open jobs</small></div>
        </div>

        <div class="two-col">
          <section class="panel">
            <h2>Verification queue</h2>
            <?php if (!$pending): ?><p class="muted">No accounts waiting for verification.</p><?php endif; ?>
            <?php foreach ($pending as $r): ?>
              <div class="list-row">
                <div>
                  <b><?= e($r['name']) ?></b>
                  <small><?= e($r['email']) ?> · <?= e(ucfirst($r['role'])) ?><?= !empty($r['university_id']) ? ' · ID: ' . e($r['university_id']) : '' ?></small>
                  <?php if (!empty($r['proof_note'])): ?><small><?= e($r['proof_note']) ?></small><?php endif; ?>
                </div>
                <div class="inline-form">
                  <form method="post" action="<?= url('admin') ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="verify">
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button class="button small">Verify</button>
                  </form>
                  <form method="post" action="<?= url('admin') ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="op" value="reject_verification">
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button class="button small danger-outline">Reject</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </section>

          <section class="panel">
            <h2>Publish official notice</h2>
            <form method="post" action="<?= url('admin') ?>" class="stack">
              <?= csrf() ?>
              <input type="hidden" name="op" value="notice">
              <div class="form-grid">
                <?= field('Title', 'title', '', 'text', 'required') ?>
                <?= field('Category', 'category', 'Notice') ?>
              </div>
              <label>Notice<textarea name="content" required maxlength="5000"></textarea></label>
              <button class="button">Publish notice</button>
            </form>
          </section>
        </div>

        <div class="two-col">
          <section class="panel">
            <h2>Pending club proposals</h2>
            <?php if (!$pendingClubs): ?><p class="muted">No pending clubs.</p><?php endif; ?>
            <?php foreach ($pendingClubs as $club): ?>
              <div class="list-row">
                <div>
                  <b><?= e($club['name']) ?></b>
                  <small><?= e($club['category'] ?: 'Organization') ?></small>
                </div>
                <form method="post" action="<?= url('clubs') ?>">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="approve_club">
                  <input type="hidden" name="id" value="<?= $club['id'] ?>">
                  <button class="button small">Approve club</button>
                </form>
              </div>
            <?php endforeach; ?>
          </section>

          <section class="panel">
            <h2>Graduation transitions</h2>
            <?php if (!$upgrades): ?><p class="muted">No pending alumni transition requests.</p><?php endif; ?>
            <?php foreach ($upgrades as $r): ?>
              <div class="list-row">
                <div>
                  <b><?= e($r['name']) ?></b>
                  <small><?= e($r['email']) ?> · Class of <?= e((string)$r['proof']) ?> · <?= e($r['proof_note']) ?></small>
                </div>
                <form method="post" action="<?= url('admin') ?>">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="approve_upgrade">
                  <input type="hidden" name="id" value="<?= $r['id'] ?>">
                  <button class="button small">Approve transition</button>
                </form>
              </div>
            <?php endforeach; ?>
          </section>
        </div>

        <section class="panel">
          <h2>Content reports</h2>
          <?php if (!$reports): ?><p class="muted">No open reports.</p><?php endif; ?>
          <?php foreach ($reports as $r): ?>
            <div class="list-row">
              <div>
                <b><?= e($r['reason']) ?></b>
                <small><?= e(mb_substr((string)$r['content'], 0, 220)) ?></small>
              </div>
              <div class="inline-form">
                <form method="post" action="<?= url('admin') ?>">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="moderate_report">
                  <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                  <input type="hidden" name="decision" value="resolved_action_taken">
                  <button class="button danger small">Hide post</button>
                </form>
                <form method="post" action="<?= url('admin') ?>">
                  <?= csrf() ?>
                  <input type="hidden" name="op" value="moderate_report">
                  <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                  <input type="hidden" name="decision" value="dismissed">
                  <button class="button outline small">Dismiss</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </section>

        <section class="panel">
          <h2>Member accounts</h2>
          <?php foreach ($people as $r): ?>
            <div class="list-row">
              <div>
                <b><?= e($r['name']) ?></b>
                <small><?= e($r['email']) ?> · <?= e(ucfirst($r['role'])) ?> · ID #<?= $r['id'] ?></small>
              </div>
              <div class="inline-form">
                <span class="pill <?= $r['status'] === 'active' ? 'active' : ($r['status'] === 'suspended' ? 'suspended' : 'pending') ?>"><?= e(status_label($r['status'])) ?></span>
                <?php if ($r['role'] !== 'admin' && $r['status'] !== 'suspended'): ?>
                  <form method="post" action="<?= url('admin') ?>" class="inline-form">
                    <?= csrf() ?>
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="op" value="suspend">
                    <input name="reason" required maxlength="1000" placeholder="Suspension reason" style="max-width:190px;">
                    <button class="button danger-outline small">Suspend</button>
                  </form>
                <?php elseif ($r['role'] !== 'admin' && $r['status'] === 'suspended'): ?>
                  <form method="post" action="<?= url('admin') ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="op" value="restore">
                    <button class="button small soft">Restore</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </section>
        <?php
        return true;
    }

    return false;
}
