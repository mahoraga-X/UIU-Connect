(() => {
  const root = document.querySelector('.landing-page');
  if (!root) return;

  const reduceMotion = document.documentElement.hasAttribute('data-reduce-motion')
    || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  // Scroll-triggered reveals (safe: sections stay visible unless .landing-anim-ready is applied)
  const revealEls = Array.from(root.querySelectorAll('.landing-reveal'));
  if (!reduceMotion && 'IntersectionObserver' in window && revealEls.length) {
    document.documentElement.classList.add('landing-anim-ready');
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (en.isIntersecting) {
          en.target.classList.add('is-inview');
          io.unobserve(en.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });

    revealEls.forEach((el) => io.observe(el));

    // Safety fallback so nothing ever stays hidden
    setTimeout(() => {
      revealEls.forEach((el) => el.classList.add('is-inview'));
    }, 3200);
  } else {
    revealEls.forEach((el) => el.classList.add('is-inview'));
  }

  // Metric count-up on scroll
  const countEls = Array.from(root.querySelectorAll('[data-countup]'));
  if (!reduceMotion && 'IntersectionObserver' in window && countEls.length) {
    const animateCount = (el) => {
      const target = Math.max(0, Number(el.dataset.countup) || 0);
      if (target <= 0 || el.dataset.counted === '1') return;
      el.dataset.counted = '1';
      const dur = 700;
      const t0 = performance.now();
      const step = (now) => {
        const p = Math.min(1, (now - t0) / dur);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = String(Math.round(target * eased));
        if (p < 1) requestAnimationFrame(step);
        else el.textContent = String(target);
      };
      requestAnimationFrame(step);
    };
    const countIo = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (en.isIntersecting) {
          animateCount(en.target);
          countIo.unobserve(en.target);
        }
      });
    }, { threshold: 0.35 });
    countEls.forEach((el) => countIo.observe(el));
  }

  // Interactive Role Switcher tabs
  const tabWrap = root.querySelector('.landing-role-tabs');
  const tabs = Array.from(root.querySelectorAll('.landing-role-tab'));
  const panel = document.getElementById('landing-role-panel');
  const eyebrowEl = document.getElementById('landing-role-eyebrow');
  const titleEl = document.getElementById('landing-role-title');
  const descEl = document.getElementById('landing-role-desc');
  const bulletsEl = document.getElementById('landing-role-bullets');
  const cardLblEl = document.getElementById('landing-role-card-label');
  const metricsEl = document.getElementById('landing-role-metric-rows');

  if (tabWrap && tabs.length && panel && eyebrowEl && titleEl && descEl && bulletsEl && cardLblEl && metricsEl) {
    const stats = {
      students: Number(tabWrap.dataset.statStudents) || 0,
      alumni: Number(tabWrap.dataset.statAlumni) || 0,
      faculty: Number(tabWrap.dataset.statFaculty) || 0,
      clubs: Number(tabWrap.dataset.statClubs) || 0,
      jobs: Number(tabWrap.dataset.statJobs) || 0,
      collabs: Number(tabWrap.dataset.statCollabs) || 0,
      events: Number(tabWrap.dataset.statEvents) || 0,
    };

    const roleContent = {
      students: {
        eyebrow: 'FOR UNDERGRADUATE & GRADUATE STUDENTS',
        title: 'Turn coursework and club builds into a career-ready portfolio.',
        desc: 'Document your education and project timelines, team up on research or capstone builds, and apply to alumni-shared roles with a one-click Harvard CV.',
        bullets: [
          'Build a verified developer & academic portfolio',
          'Generate and attach a Harvard-style PDF CV in one click',
          'Post project/research requests and join official UIU clubs',
        ],
        cardLabel: 'Student Quick Highlights',
        metrics: [
          ['Verified Student Profiles', String(stats.students), true],
          ['Open Career Circulars', `${stats.jobs} Open`, false],
          ['Research & Project Calls', `${stats.collabs} Active`, false],
        ],
      },
      alumni: {
        eyebrow: 'FOR UIU ALUMNI & INDUSTRY MENTORS',
        title: 'Hire trusted UIU talent and mentor the next batch.',
        desc: 'Share internship and graduate opportunities exclusively with verified students, collaborate on applied topics, and review standardized Harvard CVs.',
        bullets: [
          'Publish job & internship circulars to UIU departments',
          'Launch industry-campus research or open-source projects',
          'Connect and message students directly on campus',
        ],
        cardLabel: 'Alumni Quick Highlights',
        metrics: [
          ['Verified Alumni Profiles', String(stats.alumni), true],
          ['Open Job Circulars', `${stats.jobs} Active`, false],
          ['Direct Mentorship Chat', 'Enabled', false],
        ],
      },
      faculty: {
        eyebrow: 'FOR UIU FACULTY & RESEARCH LABS',
        title: 'Recruit dedicated research students and guide labs effortlessly.',
        desc: 'Publish thesis and lab calls, specify supervision availability and office hours, and evaluate applicants through verified portfolios and CVs.',
        bullets: [
          'List undergraduate research & thesis supervision openings',
          'Publish career/assistantships and track applicants cleanly',
          'Share academic updates and lab milestones across UIU',
        ],
        cardLabel: 'Faculty Quick Highlights',
        metrics: [
          ['Verified Faculty Members', String(stats.faculty), true],
          ['Research & Project Hub', `${stats.collabs} Open Calls`, false],
          ['Harvard CV & Portfolio Review', '1-Click View', false],
        ],
      },
      clubs: {
        eyebrow: 'FOR OFFICIAL UIU CLUBS & FORUMS',
        title: 'Grow campus membership and coordinate club events.',
        desc: 'Maintain an official club presence, post domain updates, accept member join requests, publish upcoming events, and reply to student inquiries.',
        bullets: [
          'Dedicated club profile with posts and membership rosters',
          'Direct club inquiry inbox in real-time Messages',
          'Publish workshops, hackathons, and campus event RSVPs',
        ],
        cardLabel: 'Clubs Quick Highlights',
        metrics: [
          ['Official Clubs & Forums', String(stats.clubs), true],
          ['Upcoming Campus Events', `${stats.events} Scheduled`, false],
          ['Club Inquiry Messaging', 'Live', false],
        ],
      },
    };

    const activateRole = (key) => {
      const data = roleContent[key];
      if (!data) return;

      tabs.forEach((t) => {
        const active = t.dataset.role === key;
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-selected', active ? 'true' : 'false');
      });

      panel.classList.add('is-swapping');
      setTimeout(() => {
        eyebrowEl.textContent = data.eyebrow;
        titleEl.textContent = data.title;
        descEl.textContent = data.desc;
        cardLblEl.textContent = data.cardLabel;

        bulletsEl.innerHTML = '';
        data.bullets.forEach((text) => {
          const li = document.createElement('li');
          const ico = document.createElement('span');
          ico.className = 'trust-icon';
          ico.textContent = '✓';
          const sp = document.createElement('span');
          sp.textContent = text;
          li.append(ico, sp);
          bulletsEl.appendChild(li);
        });

        metricsEl.innerHTML = '';
        data.metrics.forEach(([label, val, isAcc]) => {
          const row = document.createElement('div');
          row.className = 'landing-metric-row';
          const s = document.createElement('span');
          s.textContent = label;
          const b = document.createElement('b');
          if (isAcc) b.className = 'accent-val';
          b.textContent = val;
          row.append(s, b);
          metricsEl.appendChild(row);
        });
        panel.classList.remove('is-swapping');
      }, reduceMotion ? 0 : 90);
    };

    tabs.forEach((tab, idx) => {
      tab.addEventListener('click', () => activateRole(tab.dataset.role));
      tab.addEventListener('keydown', (e) => {
        if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
        e.preventDefault();
        const nextIdx = e.key === 'ArrowRight' ? (idx + 1) % tabs.length : (idx - 1 + tabs.length) % tabs.length;
        tabs[nextIdx].focus();
        activateRole(tabs[nextIdx].dataset.role);
      });
    });
  }
})();
