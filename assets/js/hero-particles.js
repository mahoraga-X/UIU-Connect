import * as THREE from 'https://cdn.jsdelivr.net/npm/three@0.169.0/build/three.module.min.js';

(() => {
  const heroArt = document.querySelector('.hero-art');
  const stage = document.getElementById('hero-particle-stage');
  const coreEl = heroArt ? heroArt.querySelector('.uiu-hero-core') : null;
  const fallbackSvg = heroArt ? heroArt.querySelector('.uiu-hero-svg') : null;
  if (!heroArt || !stage || !coreEl || !fallbackSvg) return;

  const desktopMql = window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 861px)');
  const reducedMql = window.matchMedia('(prefers-reduced-motion: reduce)');
  const isAllowed = () => desktopMql.matches
    && !reducedMql.matches
    && !document.documentElement.hasAttribute('data-reduce-motion');

  const buildLogoSvgDataUrl = () => {
    const svgMarkup = [
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="200 185 400 455" width="400" height="455">',
      '  <g transform="translate(0 -12)">',
      '    <path fill="#050608" fill-opacity="1" d="M240 215 H560 V370 C560 450 490 505 400 545 C310 505 240 450 240 370 Z"/>',
      '    <path fill="none" stroke="#f7931e" stroke-width="13" stroke-linejoin="round" d="M240 215 H560 V370 C560 450 490 505 400 545 C310 505 240 450 240 370 Z"/>',
      '    <path fill="#f7931e" d="M392 342 C372 324 335 318 300 328 V410 C335 400 372 406 392 424 Z"/>',
      '    <path fill="#f6f6f6" d="M408 342 C428 324 465 318 500 328 V410 C465 400 428 406 408 424 Z"/>',
      '    <circle fill="#ffffff" cx="400" cy="296" r="10"/>',
      '  </g>',
      '  <text x="400" y="613" text-anchor="middle" font-family="Quicksand, Segoe UI, Arial, sans-serif" font-size="45" letter-spacing="9">',
      '    <tspan font-weight="800" fill="#f7931e">UIU</tspan>',
      '    <tspan font-weight="700" dx="10" fill="#8b97ac">CONNECT</tspan>',
      '  </text>',
      '</svg>',
    ].join('');
    return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svgMarkup)}`;
  };

  const sampleLogoParticles = () => new Promise((resolve, reject) => {
    const img = new Image();
    img.onload = () => {
      const w = 360;
      const h = 410;
      const off = document.createElement('canvas');
      off.width = w;
      off.height = h;
      const ctx = off.getContext('2d', { willReadFrequently: true });
      if (!ctx) {
        reject(new Error('No 2D canvas context'));
        return;
      }
      ctx.clearRect(0, 0, w, h);
      ctx.drawImage(img, 0, 0, w, h);
      const { data } = ctx.getImageData(0, 0, w, h);

      const pts = [];
      const step = 3;
      const halfW = w / 2;
      const halfH = h / 2;
      for (let y = 0; y < h; y += step) {
        for (let x = 0; x < w; x += step) {
          const idx = (y * w + x) * 4;
          const a = data[idx + 3];
          if (a < 55) continue;

          const r = data[idx] / 255;
          const g = data[idx + 1] / 255;
          const b = data[idx + 2] / 255;
          const lum = 0.2126 * r + 0.7152 * g + 0.0722 * b;
          const isDarkBody = lum < 0.14;

          const nx = (x - halfW) / h;
          const ny = (halfH - y) / h;
          const angle = Math.atan2(ny, nx) + (Math.random() - 0.5) * 1.45;
          const elev = (Math.random() - 0.5) * 1.6;
          const dirX = Math.cos(angle);
          const dirY = Math.sin(angle);
          const dirZ = elev;
          const len = Math.hypot(dirX, dirY, dirZ) || 1;

          pts.push({
            x: nx,
            y: ny,
            z: (Math.random() - 0.5) * 0.035,
            r: isDarkBody ? 0.016 : Math.min(1, r * (0.94 + Math.random() * 0.14)),
            g: isDarkBody ? 0.018 : Math.min(1, g * (0.94 + Math.random() * 0.14)),
            b: isDarkBody ? 0.024 : Math.min(1, b * (0.94 + Math.random() * 0.14)),
            dx: dirX / len,
            dy: dirY / len,
            dz: dirZ / len,
            speed: 0.65 + Math.random() * 1.25,
            spin: (Math.random() < 0.5 ? -1 : 1) * (1.2 + Math.random() * 3.4),
            phase: Math.random() * Math.PI * 2,
            size: lum > 0.35 ? (0.95 + Math.random() * 0.45) : (0.9 + Math.random() * 0.28),
          });
        }
      }
      resolve(pts);
    };
    img.onerror = () => reject(new Error('Failed to load UIU Connect logo SVG for particle sampling'));
    img.src = buildLogoSvgDataUrl();
  });

  let activeCleanup = null;
  let initializing = false;

  const mountParticleSystem = async () => {
    if (activeCleanup || initializing || !isAllowed() || !window.gsap) return;
    initializing = true;

    let renderer = null;
    try {
      const particles = await sampleLogoParticles();
      if (!isAllowed() || !particles.length) {
        initializing = false;
        return;
      }

      const count = particles.length;
      const positions = new Float32Array(count * 3);
      const colors = new Float32Array(count * 3);
      const randDirs = new Float32Array(count * 3);
      const params = new Float32Array(count * 4); // speed, spin, phase, size

      for (let i = 0; i < count; i++) {
        const p = particles[i];
        positions[i * 3] = p.x;
        positions[i * 3 + 1] = p.y;
        positions[i * 3 + 2] = p.z;

        colors[i * 3] = p.r;
        colors[i * 3 + 1] = p.g;
        colors[i * 3 + 2] = p.b;

        randDirs[i * 3] = p.dx;
        randDirs[i * 3 + 1] = p.dy;
        randDirs[i * 3 + 2] = p.dz;

        params[i * 4] = p.speed;
        params[i * 4 + 1] = p.spin;
        params[i * 4 + 2] = p.phase;
        params[i * 4 + 3] = p.size;
      }

      const geometry = new THREE.BufferGeometry();
      geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
      geometry.setAttribute('aColor', new THREE.BufferAttribute(colors, 3));
      geometry.setAttribute('aRandDir', new THREE.BufferAttribute(randDirs, 3));
      geometry.setAttribute('aParams', new THREE.BufferAttribute(params, 4));

      const uniforms = {
        uTime: { value: 0 },
        uAssemble: { value: 0 },
        uScatter: { value: 0 },
        uHoverPulse: { value: 0 },
        uMouse: { value: new THREE.Vector2(999, 999) },
        uMouseVel: { value: new THREE.Vector2(0, 0) },
        uMouseActive: { value: 0 },
        uPixelRatio: { value: Math.min(window.devicePixelRatio || 1, 2) },
        uScale: { value: 224 },
        uCameraZ: { value: 500 },
        uLightMode: { value: document.documentElement.getAttribute('data-theme') === 'light' ? 1.0 : 0.0 },
      };

      const material = new THREE.ShaderMaterial({
        uniforms,
        transparent: true,
        depthWrite: false,
        blending: THREE.NormalBlending,
        vertexShader: `
          attribute vec3 aColor;
          attribute vec3 aRandDir;
          attribute vec4 aParams;

          uniform float uTime;
          uniform float uAssemble;
          uniform float uScatter;
          uniform float uHoverPulse;
          uniform vec2 uMouse;
          uniform vec2 uMouseVel;
          uniform float uMouseActive;
          uniform float uPixelRatio;
          uniform float uScale;
          uniform float uCameraZ;

          varying vec3 vColor;
          varying float vGlow;
          varying float vAlpha;

          vec2 rotate2D(vec2 v, float a) {
            float s = sin(a);
            float c = cos(a);
            return vec2(v.x * c - v.y * s, v.x * s + v.y * c);
          }

          void main() {
            float speed = aParams.x;
            float spin = aParams.y;
            float phase = aParams.z;
            float baseSize = aParams.w;

            // Scale unit logo coords to world pixels matching .uiu-hero-core
            vec3 homePos = position * uScale;

            // Gentle ambient float when assembled
            float breathe = sin(uTime * 1.45 + phase) * 1.4;
            homePos.z += breathe;

            // Entrance assembly swirl
            float asmInv = 1.0 - uAssemble;
            vec2 asmOffset = rotate2D(aRandDir.xy * (uScale * 0.85 * speed), spin * asmInv * 1.4) * asmInv;
            vec3 pos = homePos + vec3(asmOffset, aRandDir.z * uScale * 0.65 * asmInv);

            // Global scatter dispersion (triggered on click or initial hover burst)
            float totalDisp = uScatter + uHoverPulse * 0.42;
            float dispMag = totalDisp * uScale * 0.92 * speed;
            vec2 dispXY = rotate2D(aRandDir.xy * dispMag, spin * totalDisp * 1.35);
            float dispZ = aRandDir.z * dispMag * 0.85 + sin(phase + uTime * 2.5) * 16.0 * totalDisp;
            pos += vec3(dispXY, dispZ);

            // Dynamic cursor interaction (radial scatter + vortex rotation + depth)
            float cursorEnergy = 0.0;
            if (uMouseActive > 0.001) {
              vec2 delta = pos.xy - uMouse;
              float dist = length(delta);
              float radius = uScale * 0.35;
              if (dist < radius) {
                float falloff = smoothstep(radius, 0.0, dist);
                float easeFalloff = falloff * falloff;
                vec2 safeDir = dist > 0.001 ? (delta / dist) : aRandDir.xy;
                vec2 mixedDir = normalize(mix(safeDir, aRandDir.xy, 0.45));
                vec2 tangDir = vec2(-mixedDir.y, mixedDir.x);

                float push = easeFalloff * uMouseActive * (34.0 + length(uMouseVel) * 0.35) * speed;
                vec2 rotatedPush = rotate2D(mixedDir * push + tangDir * (spin * 6.0 * easeFalloff * uMouseActive), spin * 0.42 * easeFalloff);
                pos.xy += rotatedPush + uMouseVel * easeFalloff * 0.14;
                pos.z += easeFalloff * uMouseActive * (28.0 + 22.0 * aRandDir.z) * sign(spin + 0.01);
                cursorEnergy = easeFalloff * uMouseActive;
              }
            }

            vec4 mvPosition = modelViewMatrix * vec4(pos, 1.0);
            gl_Position = projectionMatrix * mvPosition;

            float energy = clamp(totalDisp * 1.2 + cursorEnergy * 1.15 + asmInv, 0.0, 1.6);
            vColor = aColor;
            vGlow = energy;
            vAlpha = clamp(0.86 + energy * 0.14 - asmInv * 0.35, 0.2, 1.0);

            float sizeBoost = 1.0 + energy * 0.55;
            float depthScale = uCameraZ / max(140.0, -mvPosition.z);
            gl_PointSize = clamp(baseSize * 2.65 * sizeBoost * uPixelRatio * depthScale, 1.8, 18.0);
          }
        `,
        fragmentShader: `
          uniform float uLightMode;
          varying vec3 vColor;
          varying float vGlow;
          varying float vAlpha;

          void main() {
            vec2 uv = gl_PointCoord - vec2(0.5);
            float d = length(uv);
            if (d > 0.5) discard;

            float core = smoothstep(0.46, 0.08, d);
            float halo = smoothstep(0.5, 0.0, d);
            float isDark = 1.0 - smoothstep(0.06, 0.22, length(vColor));
            float alpha = mix(halo * 0.55, 1.0, core) * mix(vAlpha, max(vAlpha, 0.96), isDark);

            vec3 warmGlow = vec3(1.0, 0.64, 0.22);
            vec3 brightBoosted = mix(vColor, vColor * 1.22 + warmGlow * 0.18, clamp(vGlow * 0.65, 0.0, 0.85));
            vec3 darkRich = uLightMode > 0.5 ? vec3(0.015, 0.018, 0.024) : vec3(0.02, 0.022, 0.03);
            vec3 boosted = mix(brightBoosted, darkRich, isDark);
            gl_FragColor = vec4(boosted, alpha);
          }
        `,
      });

      const points = new THREE.Points(geometry, material);
      const scene = new THREE.Scene();
      scene.add(points);

      const camera = new THREE.PerspectiveCamera(42, 1, 10, 2000);
      camera.position.z = 360;

      renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'high-performance' });
      renderer.setClearColor(0x000000, 0);
      stage.innerHTML = '';
      stage.appendChild(renderer.domElement);

      const syncLayout = () => {
        const rect = heroArt.getBoundingClientRect();
        const coreRect = coreEl.getBoundingClientRect();
        const w = Math.max(100, Math.round(rect.width));
        const h = Math.max(100, Math.round(rect.height));
        const pr = Math.min(window.devicePixelRatio || 1, 2);
        renderer.setPixelRatio(pr);
        renderer.setSize(w, h, false);
        uniforms.uPixelRatio.value = pr;

        camera.aspect = w / h;
        const fovRad = (camera.fov * Math.PI) / 180;
        // Choose camera Z so 1 world unit == 1 CSS pixel on z = 0 plane
        const camZ = h / (2 * Math.tan(fovRad / 2));
        camera.position.z = camZ;
        uniforms.uCameraZ.value = camZ;
        camera.updateProjectionMatrix();

        const coreSize = coreRect.height > 40 ? coreRect.height : 224;
        uniforms.uScale.value = coreSize;
        // Offset points center if coreEl is offset inside heroArt
        const cx = (coreRect.left + coreRect.width / 2) - (rect.left + rect.width / 2);
        const cy = -((coreRect.top + coreRect.height / 2) - (rect.top + rect.height / 2));
        points.position.set(cx, cy, 0);
      };

      syncLayout();
      heroArt.classList.add('is-particle-ready');

      // Entrance animation via GSAP (wait for first-visit intro if currently active)
      const gsap = window.gsap;
      const runAssemble = () => {
        gsap.to(uniforms.uAssemble, {
          value: 1,
          duration: 1.15,
          ease: 'power3.out',
        });
      };
      if (document.documentElement.classList.contains('uiu-intro-active')) {
        window.addEventListener('uiu:intro-done', runAssemble, { once: true });
      } else {
        runAssemble();
      }

      const targetMouse = new THREE.Vector2(999, 999);
      const smoothMouse = new THREE.Vector2(999, 999);
      const prevMouse = new THREE.Vector2(999, 999);
      let hoverBurstTween = null;
      let clickBurstTl = null;
      let isHovering = false;

      const toWorldPoint = (clientX, clientY) => {
        const rect = heroArt.getBoundingClientRect();
        const x = (clientX - rect.left) - rect.width / 2 - points.position.x;
        const y = -((clientY - rect.top) - rect.height / 2) - points.position.y;
        return { x, y };
      };

      const onPointerEnter = (e) => {
        isHovering = true;
        const pt = toWorldPoint(e.clientX, e.clientY);
        targetMouse.set(pt.x, pt.y);
        smoothMouse.set(pt.x, pt.y);
        prevMouse.set(pt.x, pt.y);

        gsap.to(uniforms.uMouseActive, { value: 1.0, duration: 0.3, ease: 'power2.out', overwrite: true });
        if (hoverBurstTween) hoverBurstTween.kill();
        hoverBurstTween = gsap.timeline()
          .to(uniforms.uHoverPulse, { value: 0.52, duration: 0.32, ease: 'power3.out' })
          .to(uniforms.uHoverPulse, { value: 0.08, duration: 0.65, ease: 'power2.inOut' });
      };

      const onPointerMove = (e) => {
        const pt = toWorldPoint(e.clientX, e.clientY);
        targetMouse.set(pt.x, pt.y);
        if (!isHovering) {
          isHovering = true;
          smoothMouse.set(pt.x, pt.y);
          gsap.to(uniforms.uMouseActive, { value: 1.0, duration: 0.25, ease: 'power2.out', overwrite: true });
        }
      };

      const onPointerLeave = () => {
        isHovering = false;
        gsap.to(uniforms.uMouseActive, { value: 0.0, duration: 0.65, ease: 'power3.out', overwrite: true });
        gsap.to(uniforms.uHoverPulse, { value: 0.0, duration: 0.9, ease: 'elastic.out(1, 0.72)', overwrite: true });
        gsap.to(uniforms.uMouseVel.value, { x: 0, y: 0, duration: 0.45, ease: 'power2.out', overwrite: true });
      };

      const onClick = (e) => {
        // Skip burst when user clicks a floating card link if any future link exists
        if (e.target.closest('a, button')) return;
        if (clickBurstTl) clickBurstTl.kill();
        clickBurstTl = gsap.timeline()
          .to(uniforms.uScatter, { value: 1.0, duration: 0.52, ease: 'power3.out' })
          .to(uniforms.uScatter, { value: 0.0, duration: 1.38, ease: 'elastic.out(1, 0.76)' });
      };

      heroArt.addEventListener('pointerenter', onPointerEnter);
      heroArt.addEventListener('pointermove', onPointerMove);
      heroArt.addEventListener('pointerleave', onPointerLeave);
      heroArt.addEventListener('click', onClick);

      const themeObserver = new MutationObserver(() => {
        uniforms.uLightMode.value = document.documentElement.getAttribute('data-theme') === 'light' ? 1.0 : 0.0;
      });
      themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

      let resizeTimer = null;
      const resizeObserver = new ResizeObserver(() => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
          if (!isAllowed()) {
            teardown();
          } else {
            syncLayout();
          }
        }, 80);
      });
      resizeObserver.observe(heroArt);

      let inView = true;
      const intObserver = new IntersectionObserver((entries) => {
        inView = entries.some((en) => en.isIntersecting);
      }, { threshold: 0.05 });
      intObserver.observe(heroArt);

      let rafId = 0;
      const clock = new THREE.Clock();
      const renderLoop = () => {
        rafId = requestAnimationFrame(renderLoop);
        if (!inView || document.hidden) return;

        uniforms.uTime.value = clock.getElapsedTime();
        smoothMouse.lerp(targetMouse, 0.22);
        const vx = THREE.MathUtils.clamp((smoothMouse.x - prevMouse.x) * 2.2, -55, 55);
        const vy = THREE.MathUtils.clamp((smoothMouse.y - prevMouse.y) * 2.2, -55, 55);
        prevMouse.copy(smoothMouse);

        uniforms.uMouse.value.copy(smoothMouse);
        uniforms.uMouseVel.value.lerp(new THREE.Vector2(vx, vy), 0.35);

        renderer.render(scene, camera);
      };
      renderLoop();

      const teardown = () => {
        cancelAnimationFrame(rafId);
        clearTimeout(resizeTimer);
        if (hoverBurstTween) hoverBurstTween.kill();
        if (clickBurstTl) clickBurstTl.kill();
        heroArt.removeEventListener('pointerenter', onPointerEnter);
        heroArt.removeEventListener('pointermove', onPointerMove);
        heroArt.removeEventListener('pointerleave', onPointerLeave);
        heroArt.removeEventListener('click', onClick);
        themeObserver.disconnect();
        resizeObserver.disconnect();
        intObserver.disconnect();
        geometry.dispose();
        material.dispose();
        renderer.dispose();
        stage.innerHTML = '';
        heroArt.classList.remove('is-particle-ready');
        activeCleanup = null;
      };

      activeCleanup = teardown;
    } catch (_) {
      if (renderer) renderer.dispose();
      heroArt.classList.remove('is-particle-ready');
    } finally {
      initializing = false;
    }
  };

  const syncMode = () => {
    if (isAllowed()) {
      mountParticleSystem();
    } else if (activeCleanup) {
      activeCleanup();
    }
  };

  desktopMql.addEventListener('change', syncMode);
  reducedMql.addEventListener('change', syncMode);
  window.addEventListener('resize', () => {
    if (!isAllowed() && activeCleanup) activeCleanup();
    else if (isAllowed() && !activeCleanup) mountParticleSystem();
  });

  if (document.readyState === 'complete') {
    mountParticleSystem();
  } else {
    window.addEventListener('load', mountParticleSystem, { once: true });
  }
})();
