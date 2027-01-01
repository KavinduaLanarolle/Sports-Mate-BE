/* Sports Mate landing: scroll-driven scenes (transform and opacity only, one rAF per frame).
   - Hero: the shuttle drifts up and away, the heading settles back.
   - Rally: a pinned court where the shuttle flies over the net as you scroll; steps change with it.
   - Words: lines light up word by word.
   - [data-speed]/[data-spin]: equipment drifting at different speeds.
   Everything stays still for people who prefer reduced motion. */
(() => {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
  const $ = (s, r = document) => r.querySelector(s);

  // Words: wrap each word so it can light up.
  const wordsEl = $('[data-words-text]');
  let words = [];
  if (wordsEl) {
    wordsEl.innerHTML = wordsEl.textContent.trim().split(/\s+/).map(w => `<span>${w}</span>`).join(' ');
    words = [...wordsEl.children];
    if (reduce) words.forEach(w => w.classList.add('on'));
  }
  if (reduce) { document.documentElement.classList.add('still'); return; }

  const hero = $('[data-hero]'), heroShuttle = $('[data-hero-shuttle]'), heroCopy = $('[data-hero-copy]');
  const rally = $('[data-rally]'), shuttle = $('[data-rally-shuttle]');
  const steps = rally ? [...rally.querySelectorAll('.rs')] : [];
  const svg = rally ? $('.court-svg', rally) : null;
  const shadow = svg ? $('.shadow', svg) : null, ring = svg ? $('.land-ring', svg) : null;
  const drifters = [...document.querySelectorAll('[data-speed]')];

  // Quadratic flight path in court (SVG) units: serve low on the left, over the net, land right.
  const P0 = [120, 372], P1 = [330, -190], P2 = [560, 392];
  const at = t => [
    (1 - t) ** 2 * P0[0] + 2 * (1 - t) * t * P1[0] + t * t * P2[0],
    (1 - t) ** 2 * P0[1] + 2 * (1 - t) * t * P1[1] + t * t * P2[1],
  ];
  const slope = t => [
    2 * (1 - t) * (P1[0] - P0[0]) + 2 * t * (P2[0] - P1[0]),
    2 * (1 - t) * (P1[1] - P0[1]) + 2 * t * (P2[1] - P1[1]),
  ];

  let ticking = false, landed = false;
  const frame = () => {
    ticking = false;
    const vh = innerHeight;

    if (hero) {
      const p = clamp(scrollY / (hero.offsetHeight || 1));
      if (heroShuttle) heroShuttle.style.transform = `translate3d(${p * 22}vw, ${-p * 46}vh, 0) rotate(${-18 + p * 70}deg) scale(${1 + p * 0.35})`;
      if (heroCopy) { heroCopy.style.transform = `scale(${1 - p * 0.08})`; heroCopy.style.opacity = String(clamp(1 - p * 1.4)); }
    }

    if (rally && shuttle) {
      const r = rally.getBoundingClientRect();
      const p = clamp(-r.top / (r.height - vh));
      const i = p < 0.34 ? 0 : p < 0.67 ? 1 : 2;
      steps.forEach((s, k) => s.classList.toggle('on', k === i));
      // Shuttles slow down as they fly: ease the travel.
      const t = 1 - (1 - clamp((p - 0.04) / 0.86)) ** 1.5;
      const [x, y] = at(t), [dx, dy] = slope(Math.max(t, 0.001));
      const angle = Math.atan2(dy, dx) * 180 / Math.PI - 90; // cork leads
      const scale = 0.8 + 0.4 * (y / 460);
      shuttle.style.left = (x / 8) + '%';
      shuttle.style.top = (y / 4.6) + '%';
      shuttle.style.transform = `translate(-50%, -93%) rotate(${angle}deg) scale(${scale})`;
      if (shadow) {
        shadow.setAttribute('cx', x.toFixed(1));
        shadow.setAttribute('cy', (P0[1] + (P2[1] - P0[1]) * t + 6).toFixed(1));
        shadow.setAttribute('opacity', (0.15 + 0.5 * (y / 460)).toFixed(2));
      }
      const hit = t > 0.985;
      if (hit !== landed) { landed = hit; ring && ring.classList.toggle('hit', hit); }
    }

    if (words.length) {
      const r = wordsEl.getBoundingClientRect();
      const p = clamp((vh * 0.82 - r.top) / (r.height + vh * 0.35));
      const n = Math.round(p * words.length);
      words.forEach((w, k) => w.classList.toggle('on', k < n));
    }

    for (const el of drifters) {
      const r = el.getBoundingClientRect();
      const off = (r.top + r.height / 2 - vh / 2);
      const sp = parseFloat(el.dataset.speed || 0), spin = parseFloat(el.dataset.spin || 0);
      el.style.transform = `translate3d(0, ${(off * sp).toFixed(1)}px, 0) rotate(${(scrollY * spin).toFixed(1)}deg)`;
    }
  };
  const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(frame); } };
  addEventListener('scroll', onScroll, { passive: true });
  addEventListener('resize', onScroll);
  frame();
})();
