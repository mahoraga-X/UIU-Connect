(() => {
  const docEl = document.documentElement;
  let introFinished = false;
  let typeRafId = 0;
  let scrambleRafId = 0;

  if (window.__uiuIntroFailsafe) {
    clearTimeout(window.__uiuIntroFailsafe);
    window.__uiuIntroFailsafe = 0;
  }

  const finishImmediately = () => {
    introFinished = true;
    cancelAnimationFrame(typeRafId);
    cancelAnimationFrame(scrambleRafId);
    docEl.classList.remove('uiu-intro-active', 'uiu-intro-revealing');
    const ov = document.getElementById('uiu-intro-overlay');
    if (ov) ov.remove();
    const brand = document.querySelector('.topbar .brand.uiu-logo-lock');
    if (brand) brand.style.opacity = '';
    window.dispatchEvent(new CustomEvent('uiu:intro-done'));
  };

  if (!docEl.classList.contains('uiu-intro-active')) {
    return;
  }

  try {
    const rm = docEl.hasAttribute('data-reduce-motion')
      || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    if (rm) {
      finishImmediately();
      return;
    }
  } catch (_) {
    finishImmediately();
    return;
  }

  const brandEl = document.querySelector('.topbar .brand.uiu-logo-lock');
  if (!brandEl) {
    finishImmediately();
    return;
  }

  // Build overlay using an exact untouched DOM clone of the existing navbar logo
  const overlay = document.createElement('div');
  overlay.id = 'uiu-intro-overlay';
  overlay.className = 'uiu-intro-overlay is-typing is-badge-hidden';
  overlay.setAttribute('aria-hidden', 'true');

  const lockup = brandEl.cloneNode(true);
  lockup.removeAttribute('href');
  lockup.classList.add('uiu-intro-lockup');
  // Convert <a> clone into non-interactive container visually identical to navbar brand
  const stageLogo = document.createElement('div');
  stageLogo.className = lockup.className;
  while (lockup.firstChild) {
    stageLogo.appendChild(lockup.firstChild);
  }
  overlay.appendChild(stageLogo);
  document.body.appendChild(overlay);

  const orangeSpan = stageLogo.querySelector('.uiu-word-orange');
  const connectSpan = stageLogo.querySelector('.uiu-word-connect');
  const badgeBox = stageLogo.querySelector('.uiu-emblem-box');
  if (!orangeSpan || !connectSpan || !badgeBox) {
    finishImmediately();
    return;
  }

  const fullTop = orangeSpan.textContent || 'UIU';
  const fullSub = connectSpan.textContent || 'CONNECT';
  const totalChars = fullTop.length + fullSub.length;

  orangeSpan.textContent = '';
  connectSpan.textContent = '';
  orangeSpan.classList.add('uiu-caret-on');

  // Hide real navbar logo only during the flight settle so there is zero double logo
  brandEl.style.opacity = '0';

  const startScale = window.innerWidth <= 640 ? 1.75 : 2.35;
  stageLogo.style.transform = `translate3d(0px, 0px, 0) scale(${startScale})`;
  stageLogo.style.transformOrigin = 'center center';

  // Total 3.0s budget:
  //   0ms    - 820ms  : Typewriter "UIU CONNECT"
  //   820ms  - 1720ms : Generate shield + book + node badge
  //   1720ms - 2950ms : FLIP move to navbar left + scramble/decode landing page reveal
  //   2980ms          : Settle into exact navbar brand cleanly
  const TYPE_DURATION = 820;
  const BADGE_START = 820;
  const MOVE_START = 1720;
  const MOVE_DURATION = 1200;
  const TOTAL_END = 2980;

  // Step 1: Typewriter effect for "UIU CONNECT"
  let lastTyped = -1;
  const typeTick = (now, t0) => {
    if (introFinished) return;
    const elapsed = now - t0;
    const progress = Math.min(1, elapsed / TYPE_DURATION);
    const count = Math.min(totalChars, Math.floor(progress * totalChars + 0.0001));
    if (count !== lastTyped) {
      lastTyped = count;
      const topCount = Math.min(fullTop.length, count);
      const subCount = Math.max(0, count - fullTop.length);
      orangeSpan.textContent = fullTop.slice(0, topCount);
      connectSpan.textContent = fullSub.slice(0, subCount);
      if (count >= fullTop.length) {
        orangeSpan.classList.remove('uiu-caret-on');
        connectSpan.classList.add('uiu-caret-on');
      }
    }
    if (progress < 1) {
      typeRafId = requestAnimationFrame((n) => typeTick(n, t0));
    } else {
      orangeSpan.textContent = fullTop;
      connectSpan.textContent = fullSub;
      orangeSpan.classList.remove('uiu-caret-on');
      connectSpan.classList.remove('uiu-caret-on');
      overlay.classList.remove('is-typing');
    }
  };

  // Step 2: Generate the badge right after typing completes
  setTimeout(() => {
    overlay.classList.remove('is-badge-hidden');
    // Force reflow so SVG draw/page CSS animations start fresh from 0
    void badgeBox.offsetWidth;
    overlay.classList.add('is-badge-generating');
  }, BADGE_START);

  // Prepare scramble/decode targets without changing layout or losing inline HTML (<em>, <br>)
  const scrambleTargets = [];
  const collectTextNodes = (el) => {
    if (!el) return;
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
    let node;
    while ((node = walker.nextNode())) {
      const orig = node.nodeValue || '';
      if (orig.trim() !== '') {
        scrambleTargets.push({ node, orig });
      }
    }
  };
  document.querySelectorAll('.hero-copy .eyebrow, .hero-copy h1, .hero-copy > p, .hero-actions, .trust-line, .home-strip b, .home-strip small').forEach(collectTextNodes);

  const GLYPHS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789/+-*#%';
  const runScrambleReveal = () => {
    if (!scrambleTargets.length) return;
    const t0 = performance.now();
    const step = (now) => {
      if (introFinished) return;
      const p = Math.min(1, (now - t0) / MOVE_DURATION);
      const eased = 1 - Math.pow(1 - p, 2.2);
      for (let i = 0; i < scrambleTargets.length; i++) {
        const item = scrambleTargets[i];
        const orig = item.orig;
        const len = orig.length;
        const revealed = Math.floor(eased * len);
        if (p >= 1) {
          item.node.nodeValue = orig;
          continue;
        }
        let out = '';
        for (let k = 0; k < len; k++) {
          const ch = orig[k];
          if (ch === ' ' || ch === '\n' || ch === '\t' || ch === '\r' || k < revealed) {
            out += ch;
          } else if (k < revealed + 6) {
            out += GLYPHS[Math.floor(Math.random() * GLYPHS.length)];
          } else {
            out += GLYPHS[(i + k + Math.floor(now / 45)) % GLYPHS.length];
          }
        }
        item.node.nodeValue = out;
      }
      if (p < 1) {
        scrambleRafId = requestAnimationFrame(step);
      }
    };
    scrambleRafId = requestAnimationFrame(step);
  };

  // Step 3 & 4: Fly badge + text into navbar left & scramble-reveal landing page
  setTimeout(() => {
    // Measure final resting rect of navbar brand (accounting for mobile centered wordmark if logged-in)
    const brandEmblem = brandEl.querySelector('.uiu-emblem-box');
    const emblemHiddenInNav = brandEmblem && getComputedStyle(brandEmblem).display === 'none';
    const targetRef = emblemHiddenInNav ? (brandEl.querySelector('.uiu-wordmark') || brandEl) : brandEl;
    const targetRect = targetRef.getBoundingClientRect();

    // Temporarily measure stageLogo at scale(1) centered
    const prevTx = stageLogo.style.transform;
    stageLogo.style.transform = 'translate3d(0px, 0px, 0) scale(1)';
    const curRect = (emblemHiddenInNav ? (stageLogo.querySelector('.uiu-wordmark') || stageLogo) : stageLogo).getBoundingClientRect();
    stageLogo.style.transform = prevTx;

    const dx = (targetRect.left + targetRect.width / 2) - (curRect.left + curRect.width / 2);
    const dy = (targetRect.top + targetRect.height / 2) - (curRect.top + curRect.height / 2);
    const endScale = curRect.height > 0 ? Math.min(1.15, Math.max(0.75, targetRect.height / curRect.height)) : 1;

    docEl.classList.add('uiu-intro-revealing');
    overlay.classList.add('is-revealing');
    runScrambleReveal();

    if (emblemHiddenInNav && badgeBox) {
      badgeBox.animate(
        [{ opacity: 1, transform: 'scale(1)' }, { opacity: 0, transform: 'scale(0.5)' }],
        { duration: 360, easing: 'ease-out', fill: 'forwards' }
      );
    }

    stageLogo.animate(
      [
        { transform: `translate3d(0px, 0px, 0) scale(${startScale})` },
        { transform: `translate3d(${dx.toFixed(2)}px, ${dy.toFixed(2)}px, 0) scale(${endScale.toFixed(4)})` },
      ],
      {
        duration: MOVE_DURATION,
        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
        fill: 'forwards',
      }
    );
  }, MOVE_START);

  // Settle cleanly onto navbar logo at 2.0s with zero jump
  setTimeout(() => {
    for (let i = 0; i < scrambleTargets.length; i++) {
      scrambleTargets[i].node.nodeValue = scrambleTargets[i].orig;
    }
    finishImmediately();
  }, TOTAL_END);

  typeRafId = requestAnimationFrame((now) => typeTick(now, now));
})();
