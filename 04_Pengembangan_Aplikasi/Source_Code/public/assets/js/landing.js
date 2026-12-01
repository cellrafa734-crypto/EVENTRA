// Landing EVENTRA: hero scroll 3D kampus + alur "Cara Kerja" sinematik + tilt kartu.
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const clamp = (v, a = 0, b = 1) => Math.max(a, Math.min(b, v));
const hasWebGL = () => {
  try { const c = document.createElement('canvas'); return !!(c.getContext('webgl2') || c.getContext('webgl')); } catch { return false; }
};

// Only one canvas is rendered at a time; hidden tabs and offscreen sections stay paused.
const renderOwners = [];
let activeRenderOwner = null;
function syncRenderOwner() {
  const next = [...renderOwners].reverse().find(owner => owner.visible && !document.hidden);
  if (next === activeRenderOwner) {
    if (next && !next.frame) next.frame = requestAnimationFrame(next.tick);
    return;
  }
  if (activeRenderOwner?.frame) cancelAnimationFrame(activeRenderOwner.frame);
  if (activeRenderOwner) activeRenderOwner.frame = 0;
  activeRenderOwner = next || null;
  if (activeRenderOwner) activeRenderOwner.frame = requestAnimationFrame(activeRenderOwner.tick);
}
function addRenderOwner(draw) {
  const owner = { visible: false, frame: 0, draw, tick: null };
  owner.tick = time => {
    owner.frame = 0;
    if (activeRenderOwner !== owner || !owner.visible || document.hidden) return;
    owner.draw(time);
    if (activeRenderOwner === owner) owner.frame = requestAnimationFrame(owner.tick);
  };
  renderOwners.push(owner);
  return owner;
}
function setRenderVisibility(owner, visible) {
  owner.visible = visible;
  syncRenderOwner();
}
document.addEventListener('visibilitychange', syncRenderOwner);

/* ---------- HERO: scrollytelling gedung kampus ---------- */
async function initStory(story) {
  const canvas = story.querySelector('canvas');
  const pin = story.querySelector('.st-pin');
  const panels = [...story.querySelectorAll('[data-panel]')];
  const bar = story.querySelector('.st-progress i');
  const word = story.querySelector('.st-word');
  const chips = [...story.querySelectorAll('.st-chip')];
  chips.forEach(chip => chip.setAttribute('aria-pressed', String(chip.classList.contains('is-on'))));

  const makeStatic = () => {
    story.classList.add('is-static');
    panels.forEach(p => { p.classList.add('is-active'); p.removeAttribute('inert'); p.removeAttribute('aria-hidden'); });
  };
  if (reduce || !hasWebGL()) return makeStatic();

  let storyVisible = false, sceneOwner = null;
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => {
      storyVisible = entry.isIntersecting;
      if (sceneOwner) setRenderVisibility(sceneOwner, storyVisible);
    }).observe(story);
    await new Promise(resolve => {
      new IntersectionObserver(([entry], observer) => {
        if (!entry.isIntersecting) return;
        observer.disconnect();
        resolve();
      }, { rootMargin: '700px 0px' }).observe(story);
    });
  } else {
    storyVisible = true;
  }

  let scene;
  try {
    const { createCampusScene } = await import('./cinema-scene.js');
    const mobile = matchMedia('(max-width: 768px)').matches;
    scene = createCampusScene(canvas, { dpr: mobile ? 1.25 : 1.5, antialias: !mobile && navigator.hardwareConcurrency > 4 });
  } catch (error) {
    console.warn('EVENTRA hero 3D tidak tersedia; memakai tampilan statis.', error);
    return makeStatic();
  }

  let progress = 0, active = -1, ticking = false;
  let storyTop = 0, storyHeight = 0, pinHeight = 0, navHeight = 0;
  const read = () => {
    ticking = false;
    progress = clamp((window.scrollY + navHeight - storyTop) / Math.max(1, storyHeight - pinHeight));
    const idx = Math.min(panels.length - 1, Math.floor(progress * panels.length));
    if (idx !== active) {
      active = idx;
      panels.forEach((p, i) => {
        const on = i === idx;
        p.classList.toggle('is-active', on);
        p.toggleAttribute('inert', !on);
        p.setAttribute('aria-hidden', on ? 'false' : 'true');
        if (on) p.setAttribute('aria-current', 'step');
        else p.removeAttribute('aria-current');
      });
    }
    if (bar) bar.style.transform = `scaleX(${progress})`;
    if (word) word.style.transform = `translate3d(${(0.5 - progress) * 14}vw,0,0)`;
    scene.setProgress(progress);
  };
  let sampleAt = 0, sampleFrames = 0;
  sceneOwner = addRenderOwner(time => {
    if (!sampleAt) sampleAt = time;
    sampleFrames++;
    if (time - sampleAt >= 1500) {
      if (sampleFrames / ((time - sampleAt) / 1000) < 40 && scene.setQuality) scene.setQuality(1);
      sampleAt = Number.POSITIVE_INFINITY;
    }
    scene.render(time / 1000);
  });
  setRenderVisibility(sceneOwner, storyVisible);
  canvas.addEventListener('webglcontextlost', event => {
    event.preventDefault();
    setRenderVisibility(sceneOwner, false);
    makeStatic();
  }, { once: true });
  const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(read); } };
  const measure = () => {
    const bounds = story.getBoundingClientRect();
    storyTop = bounds.top + window.scrollY;
    storyHeight = story.offsetHeight;
    pinHeight = pin.clientHeight;
    navHeight = parseFloat(getComputedStyle(story).getPropertyValue('--nav')) || 0;
    const canvasBounds = canvas.getBoundingClientRect();
    scene.resize(Math.max(1, canvasBounds.width), Math.max(1, canvasBounds.height));
    onScroll();
  };
  new ResizeObserver(measure).observe(story);
  new ResizeObserver(measure).observe(pin);
  new ResizeObserver(() => {
    const bounds = canvas.getBoundingClientRect();
    scene.resize(Math.max(1, bounds.width), Math.max(1, bounds.height));
  }).observe(canvas);
  measure();
  addEventListener('scroll', onScroll, { passive: true });
  addEventListener('resize', measure, { passive: true });

  chips.forEach(chip => chip.addEventListener('click', () => {
    chips.forEach(c => {
      const active = c === chip;
      c.classList.toggle('is-on', active);
      c.setAttribute('aria-pressed', String(active));
    });
    scene.setAccent(chip.dataset.accent);
  }));

  read();
  canvas.classList.add('ready');
}
const story = document.querySelector('[data-story]');
if (story) initStory(story);

/* ---------- CARA KERJA (sinematik) — tidak diubah ---------- */
async function mountScene(host, mode, onStep) {
  if (!host) return;
  const canvas = host.querySelector('canvas');
  if (reduce) {
    host.classList.add('motion-reduced', 'nogl');
    return;
  }
  if (!hasWebGL()) {
    host.classList.add('nogl');
    return;
  }

  let mounted = false;
  const mount = async () => {
    if (mounted) return;
    mounted = true;
    try {
      const { createScene } = await import('./cinema-scene.js');
      const mobile = matchMedia('(max-width: 768px)').matches;
      const scene = createScene(canvas, {
        dpr: mobile ? 1 : 1.5,
        particleCount: mobile ? 160 : 260,
        antialias: !mobile && navigator.hardwareConcurrency > 4,
      });
      const fit = () => {
        const bounds = host.getBoundingClientRect();
        scene.resize(Math.max(1, bounds.width), Math.max(1, bounds.height));
      };
      new ResizeObserver(fit).observe(host);
      fit();

      let lastStep = -1, startedAt = 0, sampleAt = 0, sampleFrames = 0;
      const owner = addRenderOwner(time => {
        if (!startedAt) startedAt = time;
        if (!sampleAt) sampleAt = time;
        sampleFrames++;
        if (time - sampleAt >= 1500) {
          if (sampleFrames / ((time - sampleAt) / 1000) < 40 && scene.setQuality) {
            scene.setQuality(1);
            host.classList.add('low-quality');
          }
          sampleAt = Number.POSITIVE_INFINITY;
        }
        const result = scene.render((time - startedAt) / 1000);
        if (onStep && result.step !== lastStep) {
          lastStep = result.step;
          onStep(result.step);
        }
      });
      new IntersectionObserver(([entry]) => setRenderVisibility(owner, entry.isIntersecting), { threshold: 0 }).observe(host);
      canvas.addEventListener('webglcontextlost', event => {
        event.preventDefault();
        host.classList.add('nogl');
        setRenderVisibility(owner, false);
      }, { once: true });
      host.classList.add('ready');
    } catch (error) {
      host.classList.add('nogl');
      console.warn(`EVENTRA ${mode} 3D tidak tersedia; memakai tampilan statis.`, error);
    }
  };

  new IntersectionObserver(([entry], observer) => {
    if (!entry.isIntersecting) return;
    observer.disconnect();
    mount();
  }, { rootMargin: '700px 0px' }).observe(host);
}

const cineStage = document.getElementById('cineStage');
if (cineStage) {
  const stepItems = [...document.querySelectorAll('[data-flow-step]')];
  mountScene(cineStage, 'film', step => {
    const activeStep = step + 1;
    cineStage.dataset.step = String(activeStep);
    stepItems.forEach(item => {
      const isActive = Number(item.dataset.flowStep) === activeStep;
      item.classList.toggle('is-active', isActive);
      if (isActive) item.setAttribute('aria-current', 'step');
      else item.removeAttribute('aria-current');
    });
  });
}

document.querySelectorAll('.marquee').forEach(marquee => {
  if (!('IntersectionObserver' in window)) {
    marquee.classList.add('is-on-screen');
    return;
  }
  new IntersectionObserver(([entry]) => {
    marquee.classList.toggle('is-on-screen', entry.isIntersecting);
  }, { rootMargin: '100px 0px' }).observe(marquee);
});

/* ---------- tilt 3D kartu ---------- */
if (!reduce) document.querySelectorAll('[data-tilt]').forEach(el => {
  el.addEventListener('pointermove', e => {
    const r = el.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
    el.style.transform = `perspective(900px) rotateY(${x * 10}deg) rotateX(${-y * 10}deg) translateZ(0)`;
    el.style.setProperty('--mx', (x + .5) * 100 + '%');
    el.style.setProperty('--my', (y + .5) * 100 + '%');
  });
  el.addEventListener('pointerleave', () => { el.style.transform = ''; });
});
