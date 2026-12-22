<?php
declare(strict_types=1);

/** Load all portfolio and CV sections for a given user ID. */
function load_portfolio_data(int $userId, int $viewerId = 0): ?array {
    $effViewer = $viewerId > 0 ? $viewerId : $userId;
    $stmt = db()->prepare(
        "SELECT
            u.id, u.name, u.email, u.role, u.status,
            COALESCE(u.connections_visibility, 'connected_people') AS connections_visibility,
            u.created_at,
            CASE u.role
                WHEN 'student' THEN (SELECT row_to_json(sp) FROM student_profiles sp WHERE sp.user_id = u.id LIMIT 1)
                WHEN 'alumni'  THEN (SELECT row_to_json(ap) FROM alumni_profiles ap WHERE ap.user_id = u.id LIMIT 1)
                WHEN 'faculty' THEN (SELECT row_to_json(fp) FROM faculty_profiles fp WHERE fp.user_id = u.id LIMIT 1)
                ELSE NULL
            END AS profile_json,
            COALESCE((SELECT json_agg(skill ORDER BY skill) FROM user_skills WHERE user_id = u.id), '[]'::json) AS skills_json,
            COALESCE((SELECT json_agg(interest ORDER BY interest) FROM user_interests WHERE user_id = u.id), '[]'::json) AS interests_json,
            COALESCE((SELECT json_agg(t ORDER BY t.id DESC) FROM (SELECT id, institution, program, year, details FROM profile_education WHERE user_id = u.id ORDER BY id DESC) t), '[]'::json) AS education_json,
            COALESCE((SELECT json_agg(t ORDER BY t.id DESC) FROM (SELECT id, title, organization, description FROM profile_experience WHERE user_id = u.id ORDER BY id DESC) t), '[]'::json) AS experience_json,
            COALESCE((SELECT json_agg(t ORDER BY t.id DESC) FROM (SELECT id, title, description, url FROM profile_projects WHERE user_id = u.id ORDER BY id DESC) t), '[]'::json) AS projects_json,
            COALESCE((SELECT json_agg(t ORDER BY t.id DESC) FROM (SELECT id, title, description FROM profile_achievements WHERE user_id = u.id ORDER BY id DESC) t), '[]'::json) AS achievements_json,
            (SELECT COUNT(*) FROM connections WHERE (user_low_id = u.id OR user_high_id = u.id) AND status = 'accepted') AS connections_count,
            (SELECT COUNT(*) FROM posts WHERE user_id = u.id AND status = 'published') AS posts_count,
            COALESCE((SELECT json_agg(t ORDER BY t.created_at DESC) FROM (
                SELECT p.id, p.user_id, p.content,
                       CASE
                           WHEN p.image_path IS NULL OR p.image_path = '' THEN ''
                           WHEN LEFT(p.image_path, 11) = 'data:image/' THEN 'api/media.php?post=' || p.id
                           ELSE p.image_path
                       END AS image_path,
                       p.post_type, p.visibility, p.created_at,
                       (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.id) AS like_count,
                       (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id AND c.status = 'visible') AS comment_count,
                       EXISTS(SELECT 1 FROM saved_posts spv WHERE spv.post_id = p.id AND spv.user_id = CAST(? AS BIGINT)) AS is_saved,
                       EXISTS(SELECT 1 FROM user_favorites ufv WHERE ufv.user_id = CAST(? AS BIGINT) AND ufv.target_user_id = p.user_id) AS is_favorited,
                       EXISTS(SELECT 1 FROM user_feed_mutes ufm WHERE ufm.user_id = CAST(? AS BIGINT) AND ufm.target_user_id = p.user_id) AS is_muted
                FROM posts p
                WHERE p.user_id = u.id AND p.status = 'published'
                  AND (
                    u.id = CAST(? AS BIGINT)
                    OR p.visibility = 'signed_in_users'
                    OR (
                      p.visibility = 'connections_only'
                      AND (
                        (SELECT vu.role FROM users vu WHERE vu.id = CAST(? AS BIGINT) LIMIT 1) = 'admin'
                        OR EXISTS(
                          SELECT 1 FROM connections cx
                          WHERE cx.user_low_id = LEAST(CAST(? AS BIGINT), u.id)
                            AND cx.user_high_id = GREATEST(CAST(? AS BIGINT), u.id)
                            AND cx.status = 'accepted'
                        )
                      )
                    )
                  )
                ORDER BY p.created_at DESC LIMIT 30
            ) t), '[]'::json) AS activity_json,
            COALESCE((SELECT json_agg(t ORDER BY t.created_at DESC) FROM (
                SELECT p.id, p.title, p.category, p.description, p.skills_needed, p.team_size, p.status, p.created_at,
                       (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id) AS members
                FROM projects p
                WHERE p.owner_user_id = u.id
                   OR EXISTS(SELECT 1 FROM project_members pm2 WHERE pm2.project_id = p.id AND pm2.user_id = u.id)
                ORDER BY p.created_at DESC LIMIT 20
            ) t), '[]'::json) AS campus_projects_json,
            COALESCE((SELECT json_agg(t ORDER BY t.created_at DESC) FROM (
                SELECT id, title, area, organization, description, objectives, required_skills, duration, status, created_at
                FROM research_opportunities
                WHERE owner_user_id = u.id
                ORDER BY created_at DESC LIMIT 20
            ) t), '[]'::json) AS research_json,
            CASE WHEN u.role = 'student' THEN
                COALESCE((SELECT json_agg(t ORDER BY t.created_at DESC) FROM (
                    SELECT l.created_at, du.name, du.role
                    FROM cv_download_logs l
                    JOIN users du ON du.id = l.downloaded_by
                    WHERE l.student_user_id = u.id
                    ORDER BY l.created_at DESC LIMIT 8
                ) t), '[]'::json)
            ELSE '[]'::json END AS cv_logs_json
         FROM users u
         WHERE u.id = ?
         LIMIT 1"
    );
    $stmt->execute([$effViewer, $effViewer, $effViewer, $effViewer, $effViewer, $effViewer, $effViewer, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    $user = [
        'id' => $row['id'],
        'name' => $row['name'],
        'email' => $row['email'],
        'role' => $row['role'],
        'status' => $row['status'],
        'connections_visibility' => $row['connections_visibility'],
        'created_at' => $row['created_at'],
    ];
    $decode = static fn (mixed $v): array => is_string($v) && $v !== '' ? (json_decode($v, true) ?: []) : [];
    $profile = $decode($row['profile_json']);
    $education = $decode($row['education_json']);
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

    return [
        'user' => $user,
        'profile' => $profile,
        'skills' => $decode($row['skills_json']),
        'interests' => $decode($row['interests_json']),
        'education' => $education,
        'experience' => $decode($row['experience_json']),
        'projects' => $decode($row['projects_json']),
        'campus_projects' => $decode($row['campus_projects_json']),
        'research_items' => $decode($row['research_json']),
        'achievements' => $decode($row['achievements_json']),
        'activity_posts' => $decode($row['activity_json']),
        'cv_logs' => $decode($row['cv_logs_json']),
        'connections_count' => (int)$row['connections_count'],
        'posts_count' => (int)$row['posts_count'],
    ];
}

/** Build normalized Harvard CV sections from portfolio data and optional overrides. */
function harvard_cv_sections(array $data, array $overrides = []): array {
    $u = $data['user'];
    $p = $data['profile'];
    $contactParts = array_filter([
        $u['email'] ?? '',
        $p['location'] ?? '',
        $p['department'] ?? '',
        $p['linkedin_url'] ?? '',
        $p['github_url'] ?? '',
        $p['website_url'] ?? '',
    ]);

    $summary = trim((string)($overrides['summary'] ?? ($p['bio'] ?? '')));
    $targetRole = trim((string)($overrides['target_role'] ?? ''));

    $education = $data['education'];
    if (!$education && (!empty($p['department']) || !empty($p['program']) || !empty($p['graduation_year']))) {
        $education = [[
            'institution' => 'UIU Connect Member Institution',
            'program' => trim(implode(' — ', array_filter([$p['program'] ?? '', $p['department'] ?? '']))),
            'year' => (string)($p['graduation_year'] ?? ($p['academic_year'] ?? 'Present')),
        ]];
    }

    return [
        'name' => (string)$u['name'],
        'headline' => $targetRole !== '' ? $targetRole : trim(implode(' · ', array_filter([
            ucfirst((string)$u['role']),
            $p['current_role'] ?? ($p['designation'] ?? ($p['program'] ?? '')),
            $p['company'] ?? ($p['department'] ?? ''),
        ]))),
        'contact' => implode('  |  ', $contactParts),
        'summary' => $summary,
        'education' => $education,
        'skills' => $data['skills'],
        'interests' => $data['interests'],
        'experience' => $data['experience'],
        'projects' => $data['projects'],
        'achievements' => $data['achievements'],
    ];
}

/** Split multi-line descriptions into clean bullet lines. */
function cv_lines(?string $text): array {
    $text = trim((string)$text);
    if ($text === '') {
        return [];
    }
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    $out = [];
    foreach ($lines as $line) {
        $clean = trim(ltrim($line, "-*• \t"));
        if ($clean !== '') {
            $out[] = $clean;
        }
    }
    return $out;
}

/** Render an authentic Harvard-style CV HTML sheet for live preview and browser print. */
function render_harvard_cv_html(array $data, array $overrides = []): string {
    $cv = harvard_cv_sections($data, $overrides);
    ob_start();
    ?>
    <article class="harvard-sheet" id="harvard-cv-sheet">
      <header class="harvard-header">
        <h1><?= e($cv['name']) ?></h1>
        <?php if ($cv['headline'] !== ''): ?>
          <p class="harvard-contact"><strong><?= e($cv['headline']) ?></strong></p>
        <?php endif; ?>
        <?php if ($cv['contact'] !== ''): ?>
          <p class="harvard-contact"><?= e($cv['contact']) ?></p>
        <?php endif; ?>
      </header>

      <?php if ($cv['summary'] !== ''): ?>
        <section class="harvard-section">
          <h2>Summary</h2>
          <p><?= nl2br(e($cv['summary'])) ?></p>
        </section>
      <?php endif; ?>

      <?php if ($cv['education']): ?>
        <section class="harvard-section">
          <h2>Education</h2>
          <?php foreach ($cv['education'] as $edu): ?>
            <div class="harvard-entry">
              <div class="harvard-entry-top">
                <span><?= e($edu['institution'] ?: 'University') ?></span>
                <span><?= e($edu['year'] ?? '') ?></span>
              </div>
              <?php if (!empty($edu['program'])): ?>
                <div class="harvard-entry-sub"><span><?= e($edu['program']) ?></span></div>
              <?php endif; ?>
              <?php $edBullets = cv_lines($edu['details'] ?? ''); if ($edBullets): ?>
                <p><?= e(implode(' ', $edBullets)) ?></p>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>

      <?php if ($cv['skills'] || $cv['interests']): ?>
        <section class="harvard-section">
          <h2>Technical Skills &amp; Interests</h2>
          <?php if ($cv['skills']): ?>
            <p><strong>Technical Skills:</strong> <?= e(implode(', ', $cv['skills'])) ?></p>
          <?php endif; ?>
          <?php if ($cv['interests']): ?>
            <p><strong>Areas of Interest:</strong> <?= e(implode(', ', $cv['interests'])) ?></p>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($cv['experience']): ?>
        <section class="harvard-section">
          <h2>Experience</h2>
          <?php foreach ($cv['experience'] as $exp): ?>
            <div class="harvard-entry">
              <div class="harvard-entry-top">
                <span><?= e($exp['organization'] ?: 'Organization') ?></span>
                <span><?= e($exp['title'] ?? '') ?></span>
              </div>
              <?php $bullets = cv_lines($exp['description'] ?? ''); if (count($bullets) > 1): ?>
                <ul class="harvard-bullets">
                  <?php foreach ($bullets as $b): ?><li><?= e($b) ?></li><?php endforeach; ?>
                </ul>
              <?php elseif ($bullets): ?>
                <p><?= e($bullets[0]) ?></p>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>

      <?php if ($cv['projects']): ?>
        <section class="harvard-section">
          <h2>Projects</h2>
          <?php foreach ($cv['projects'] as $proj): ?>
            <div class="harvard-entry">
              <div class="harvard-entry-top">
                <span><?= e($proj['title'] ?: 'Project') ?></span>
                <?php if (!empty($proj['url'])): ?>
                  <span style="font-weight:400;font-size:12.5px;"><?= e($proj['url']) ?></span>
                <?php endif; ?>
              </div>
              <?php $bullets = cv_lines($proj['description'] ?? ''); if (count($bullets) > 1): ?>
                <ul class="harvard-bullets">
                  <?php foreach ($bullets as $b): ?><li><?= e($b) ?></li><?php endforeach; ?>
                </ul>
              <?php elseif ($bullets): ?>
                <p><?= e($bullets[0]) ?></p>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>

      <?php if ($cv['achievements']): ?>
        <section class="harvard-section">
          <h2>Achievements &amp; Honors</h2>
          <?php foreach ($cv['achievements'] as $ach): ?>
            <div class="harvard-entry">
              <div class="harvard-entry-top">
                <span><?= e($ach['title'] ?: 'Achievement') ?></span>
              </div>
              <?php $bullets = cv_lines($ach['description'] ?? ''); if ($bullets): ?>
                <p><?= e(implode(' ', $bullets)) ?></p>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>

      <?php if (!$cv['summary'] && !$cv['education'] && !$cv['skills'] && !$cv['experience'] && !$cv['projects'] && !$cv['achievements']): ?>
        <section class="harvard-section">
          <h2>Profile Information</h2>
          <p>Add your department, education, technical skills, projects, and experience in your Developer Portfolio to automatically populate your Harvard-style CV.</p>
        </section>
      <?php endif; ?>
    </article>
    <?php
    return (string)ob_get_clean();
}

/** Normalize UTF-8 text to WinAnsi-safe ASCII for standard PDF Type1 fonts. */
function pdf_safe_text(string $text): string {
    $map = [
        "\u{2018}" => "'", "\u{2019}" => "'", "\u{201C}" => '"', "\u{201D}" => '"',
        "\u{2013}" => '-', "\u{2014}" => '--', "\u{2022}" => '-', "\u{00B7}" => '|',
        "\u{2026}" => '...', "\u{00A0}" => ' ',
    ];
    $text = strtr($text, $map);
    $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
    $clean = $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', ' ', $text);
    $clean = preg_replace('/[\x00-\x1F\x7F]/', ' ', (string)$clean);
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string)$clean);
}

/** Word-wrap a line based on approximate Type1 character width. */
function pdf_wrap_lines(string $text, float $maxWidth, float $fontSize): array {
    $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
    if ($text === '') {
        return [];
    }
    $avgChar = $fontSize * 0.48;
    $maxChars = max(20, (int)floor($maxWidth / $avgChar));
    return explode("\n", wordwrap($text, $maxChars, "\n", true));
}

/** Build a complete, valid PDF 1.4 binary string in Harvard CV layout. */
function build_harvard_cv_pdf(array $data, array $overrides = []): string {
    $cv = harvard_cv_sections($data, $overrides);
    $pageWidth = 612.0;
    $pageHeight = 792.0;
    $marginX = 46.0;
    $contentWidth = $pageWidth - 2 * $marginX;
    $topY = 746.0;
    $bottomY = 48.0;

    $pages = [''];
    $pageIdx = 0;
    $y = $topY;

    $ensureSpace = function (float $needed) use (&$pages, &$pageIdx, &$y, $topY, $bottomY): void {
        if ($y - $needed < $bottomY) {
            $pageIdx++;
            $pages[$pageIdx] = '';
            $y = $topY;
        }
    };

    $drawText = function (float $x, float $yy, string $font, float $size, string $text) use (&$pages, &$pageIdx): void {
        $escaped = pdf_safe_text($text);
        $pages[$pageIdx] .= sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $font, $size, $x, $yy, $escaped);
    };

    $drawCentered = function (float $yy, string $font, float $size, string $text) use ($pageWidth, $drawText): void {
        $clean = trim($text);
        $estWidth = strlen($clean) * ($size * 0.46);
        $x = max(46.0, ($pageWidth - $estWidth) / 2.0);
        $drawText($x, $yy, $font, $size, $clean);
    };

    $drawSection = function (string $title) use (&$pages, &$pageIdx, &$y, $marginX, $contentWidth, $ensureSpace, $drawText): void {
        $ensureSpace(34.0);
        $y -= 8.0;
        $drawText($marginX, $y, 'F1', 10.5, strtoupper($title));
        $y -= 4.0;
        $pages[$pageIdx] .= sprintf("0.75 w %.2F %.2F m %.2F %.2F l S\n", $marginX, $y, $marginX + $contentWidth, $y);
        $y -= 13.0;
    };

    $drawWrapped = function (string $text, string $font = 'F2', float $size = 10.0, float $indent = 0.0, float $leading = 13.2) use (&$y, $marginX, $contentWidth, $ensureSpace, $drawText): void {
        foreach (pdf_wrap_lines($text, $contentWidth - $indent, $size) as $line) {
            $ensureSpace($leading);
            $drawText($marginX + $indent, $y, $font, $size, $line);
            $y -= $leading;
        }
    };

    // Header
    $drawCentered($y, 'F1', 16.5, strtoupper($cv['name']));
    $y -= 17.0;
    if ($cv['headline'] !== '') {
        foreach (pdf_wrap_lines($cv['headline'], $contentWidth, 10.0) as $line) {
            $drawCentered($y, 'F1', 10.0, $line);
            $y -= 12.5;
        }
    }
    if ($cv['contact'] !== '') {
        foreach (pdf_wrap_lines($cv['contact'], $contentWidth, 9.2) as $line) {
            $drawCentered($y, 'F2', 9.2, $line);
            $y -= 12.0;
        }
    }
    $y -= 2.0;

    if ($cv['summary'] !== '') {
        $drawSection('Summary');
        $drawWrapped($cv['summary'], 'F2', 10.0);
    }

    if ($cv['education']) {
        $drawSection('Education');
        foreach ($cv['education'] as $edu) {
            $ensureSpace(26.0);
            $inst = (string)($edu['institution'] ?: 'University');
            $yr = (string)($edu['year'] ?? '');
            $drawText($marginX, $y, 'F1', 10.2, $inst);
            if ($yr !== '') {
                $yrX = max($marginX + 260.0, $marginX + $contentWidth - strlen($yr) * 5.0);
                $drawText($yrX, $y, 'F1', 10.0, $yr);
            }
            $y -= 13.0;
            if (!empty($edu['program'])) {
                $drawWrapped((string)$edu['program'], 'F3', 9.8, 0.0, 12.5);
            }
            foreach (cv_lines($edu['details'] ?? '') as $eb) {
                $drawWrapped('- ' . $eb, 'F2', 9.6, 10.0, 12.4);
            }
            $y -= 3.0;
        }
    }

    if ($cv['skills'] || $cv['interests']) {
        $drawSection('Technical Skills & Interests');
        if ($cv['skills']) {
            $drawWrapped('Technical Skills: ' . implode(', ', $cv['skills']), 'F2', 10.0);
        }
        if ($cv['interests']) {
            $drawWrapped('Areas of Interest: ' . implode(', ', $cv['interests']), 'F2', 10.0);
        }
    }

    if ($cv['experience']) {
        $drawSection('Experience');
        foreach ($cv['experience'] as $exp) {
            $ensureSpace(28.0);
            $org = (string)($exp['organization'] ?: 'Organization');
            $role = (string)($exp['title'] ?? '');
            $drawText($marginX, $y, 'F1', 10.2, $org);
            if ($role !== '') {
                $roleX = max($marginX + 220.0, $marginX + $contentWidth - strlen($role) * 4.9);
                $drawText($roleX, $y, 'F3', 10.0, $role);
            }
            $y -= 13.0;
            foreach (cv_lines($exp['description'] ?? '') as $b) {
                $drawWrapped('- ' . $b, 'F2', 9.8, 10.0, 12.8);
            }
            $y -= 4.0;
        }
    }

    if ($cv['projects']) {
        $drawSection('Projects');
        foreach ($cv['projects'] as $proj) {
            $ensureSpace(28.0);
            $title = (string)($proj['title'] ?: 'Project');
            $url = (string)($proj['url'] ?? '');
            $drawText($marginX, $y, 'F1', 10.2, $title);
            $y -= 12.5;
            if ($url !== '') {
                $drawWrapped($url, 'F3', 9.0, 0.0, 11.5);
            }
            foreach (cv_lines($proj['description'] ?? '') as $b) {
                $drawWrapped('- ' . $b, 'F2', 9.8, 10.0, 12.8);
            }
            $y -= 4.0;
        }
    }

    if ($cv['achievements']) {
        $drawSection('Achievements & Honors');
        foreach ($cv['achievements'] as $ach) {
            $ensureSpace(22.0);
            $drawWrapped((string)($ach['title'] ?: 'Achievement'), 'F1', 10.0, 0.0, 12.5);
            $lines = cv_lines($ach['description'] ?? '');
            if ($lines) {
                $drawWrapped(implode(' ', $lines), 'F2', 9.8, 10.0, 12.5);
            }
            $y -= 2.0;
        }
    }

    // Assemble PDF objects
    $objects = [];
    $addObj = function (string $body) use (&$objects): int {
        $objects[] = $body;
        return count($objects);
    };

    $catalogId = $addObj(''); // placeholder 1
    $pagesId = $addObj('');   // placeholder 2
    $f1 = $addObj('<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>');
    $f2 = $addObj('<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>');
    $f3 = $addObj('<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic /Encoding /WinAnsiEncoding >>');

    $pageIds = [];
    foreach ($pages as $stream) {
        $contentId = $addObj("<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream");
        $pageIds[] = $addObj(sprintf(
            '<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.0F %.0F] /Resources << /Font << /F1 %d 0 R /F2 %d 0 R /F3 %d 0 R >> >> /Contents %d 0 R >>',
            $pagesId,
            $pageWidth,
            $pageHeight,
            $f1,
            $f2,
            $f3,
            $contentId
        ));
    }

    $objects[$catalogId - 1] = sprintf('<< /Type /Catalog /Pages %d 0 R >>', $pagesId);
    $kids = implode(' ', array_map(fn(int $id): string => $id . ' 0 R', $pageIds));
    $objects[$pagesId - 1] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', $kids, count($pageIds));

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $idx => $body) {
        $offsets[] = strlen($pdf);
        $pdf .= ($idx + 1) . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root {$catalogId} 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

    return $pdf;
}

/** Generate a Harvard CV PDF file into private upload storage and attach it to student_profiles.cv_path when applicable. */
function generate_and_store_harvard_cv(array $user, array $overrides = []): array {
    global $config;
    $data = load_portfolio_data((int)$user['id']);
    if (!$data) {
        throw new RuntimeException('Unable to load your profile data.');
    }
    $pdfBytes = build_harvard_cv_pdf($data, $overrides);
    $savedToProfile = false;
    $filename = 'harvard-cv-' . preg_replace('/[^a-z0-9]+/i', '-', strtolower((string)$user['name'])) . '.pdf';

    if ($user['role'] === 'student') {
        $q = db()->prepare('SELECT cv_path FROM student_profiles WHERE user_id = ?');
        $q->execute([$user['id']]);
        $previous = $q->fetchColumn();

        if (!is_dir($config['upload_dir']) && !mkdir($config['upload_dir'], 0700, true)) {
            throw new RuntimeException('Private upload storage is unavailable.');
        }
        $storedName = bin2hex(random_bytes(24)) . '.pdf';
        $dest = $config['upload_dir'] . DIRECTORY_SEPARATOR . $storedName;
        if (file_put_contents($dest, $pdfBytes) === false) {
            throw new RuntimeException('Could not write the generated CV file.');
        }
        try {
            db()->prepare('UPDATE student_profiles SET cv_path = ? WHERE user_id = ?')->execute([$storedName, $user['id']]);
        } catch (Throwable $e) {
            @unlink($dest);
            throw $e;
        }
        if ($previous) {
            $base = realpath($config['upload_dir']);
            $old = $base ? realpath($base . DIRECTORY_SEPARATOR . basename((string)$previous)) : false;
            if ($old && $base && str_starts_with($old, $base . DIRECTORY_SEPARATOR)) {
                @unlink($old);
            }
        }
        $savedToProfile = true;
    }

    return ['bytes' => $pdfBytes, 'filename' => $filename, 'saved_to_profile' => $savedToProfile];
}
