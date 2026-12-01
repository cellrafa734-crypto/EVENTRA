const root = document.documentElement;
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
const formatter = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 });
const targets = new Map();
const counters = [...document.querySelectorAll('[data-reveal="count"]')];

const addTarget = (element, delay = 0) => {
  if (!targets.has(element)) targets.set(element, delay);
};

document.querySelectorAll('[data-reveal="stagger"]').forEach(group => {
  const offset = Number.parseFloat(group.dataset.revealOffset) || 0;
  [...group.children].forEach((element, index) => addTarget(element, offset + index * 100));
});

document.querySelectorAll('[data-reveal="up"], [data-reveal="clip"], [data-reveal="count"]').forEach(element => {
  if (element.dataset.reveal === 'count' || !targets.has(element)) addTarget(element);
});

if (reduceMotion || !('IntersectionObserver' in window)) {
  root.classList.add('js');
} else {
  const counted = new WeakSet();
  const revealObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;

      const element = entry.target;
      const delay = Number.parseFloat(element.style.getPropertyValue('--mo-delay')) || 0;
      element.classList.add('mo-animating');
      element.classList.remove('mo-pending');
      element.classList.add('mo-visible');
      revealObserver.unobserve(element);

      if (element.dataset.reveal === 'count' && !counted.has(element)) {
        counted.add(element);
        animateCount(element);
      }

      if (element.matches('.mo-dash-mock .row')) {
        const toggle = element.querySelector('.sw');
        if (toggle) setTimeout(() => toggle.classList.add('mo-on'), delay + 240);
      }

      if (element.matches('.mo-cta-band > .flex')) {
        element.querySelectorAll('.btn').forEach(button => button.classList.add('mo-animating'));
        setTimeout(() => element.querySelectorAll('.btn').forEach(button => button.classList.remove('mo-animating')), 900);
      }

      setTimeout(() => {
        element.classList.remove('mo-animating');
        element.style.removeProperty('--mo-delay');
      }, 850 + delay);
    });
  }, { threshold: 0.14, rootMargin: '0px 0px -6% 0px' });

  try {
    targets.forEach((delay, element) => {
      element.style.setProperty('--mo-delay', `${delay}ms`);
      element.classList.add('mo-pending');
      revealObserver.observe(element);
    });
    root.classList.add('js');
    if (targets.size) {
      root.classList.add('mo-enhanced');
      initCategoryMotion();
    }
  } catch (error) {
    revealObserver.disconnect();
    targets.forEach((delay, element) => {
      element.classList.remove('mo-pending', 'mo-animating');
      element.classList.add('mo-visible');
      element.style.removeProperty('--mo-delay');
    });
    root.classList.remove('mo-enhanced');
    root.classList.add('js');
    console.error('EVENTRA reveal motion could not initialize.', error);
  }
}

function animateCount(element) {
  const target = Number(element.dataset.count);
  if (!Number.isFinite(target) || target < 0) return;

  const duration = 900;
  const startedAt = performance.now();
  element.setAttribute('aria-label', formatter.format(target));

  const update = now => {
    const progress = Math.min((now - startedAt) / duration, 1);
    const eased = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
    element.textContent = formatter.format(Math.round(target * eased));
    if (progress < 1) requestAnimationFrame(update);
  };

  element.textContent = formatter.format(0);
  requestAnimationFrame(update);
}

function initCategoryMotion() {
  const carousel = document.querySelector('.mo-category-carousel');
  if (!carousel) return;

  const cards = [...carousel.querySelectorAll('.cat-card')];
  if (matchMedia('(max-width: 700px)').matches) {
    const activeObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => entry.target.classList.toggle('mo-is-active', entry.isIntersecting));
    }, { root: carousel, threshold: 0.65 });
    cards.forEach(card => activeObserver.observe(card));
  }

  const images = cards.flatMap(card => {
    const image = card.querySelector('[data-parallax]');
    return image ? [image] : [];
  });
  const visibleImages = new Set();
  let parallaxFrame = 0;
  let parallaxIdleTimer = 0;

  const updateParallax = () => {
    parallaxFrame = 0;
    images.forEach(image => {
      const card = image.closest('.cat-card');
      if (!visibleImages.has(card)) return;
      const rect = card.getBoundingClientRect();
      const distance = rect.top + rect.height / 2 - window.innerHeight / 2;
      const offset = Math.max(-24, Math.min(24, -distance / Math.max(1, window.innerHeight / 2) * 24));
      image.style.setProperty('--mo-parallax', `${offset.toFixed(1)}px`);
      if (!image.classList.contains('mo-animating')) image.classList.add('mo-animating');
    });
    clearTimeout(parallaxIdleTimer);
    parallaxIdleTimer = setTimeout(() => images.forEach(image => image.classList.remove('mo-animating')), 220);
  };
  const scheduleParallax = () => {
    if (!parallaxFrame) parallaxFrame = requestAnimationFrame(updateParallax);
  };

  const visibilityObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) visibleImages.add(entry.target);
      else visibleImages.delete(entry.target);
    });
    scheduleParallax();
  }, { rootMargin: '80px 0px' });

  cards.forEach(card => visibilityObserver.observe(card));
  addEventListener('scroll', scheduleParallax, { passive: true });
  addEventListener('resize', scheduleParallax, { passive: true });
  scheduleParallax();

  if (!matchMedia('(hover: hover) and (pointer: fine)').matches) return;

  const engage = card => {
    carousel.classList.add('mo-engaged');
    cards.forEach(item => item.classList.toggle('mo-focus', item === card));
  };
  const clearFocus = card => {
    if (card.matches(':hover') || card.contains(document.activeElement)) return;
    card.classList.remove('mo-focus');
    if (!cards.some(item => item.classList.contains('mo-focus'))) {
      carousel.classList.remove('mo-engaged');
    }
  };

  cards.forEach(card => {
    const glow = card.querySelector('.mo-cat-glow');
    if (!glow) return;
    const pointer = { x: 0, y: 0, targetX: 0, targetY: 0, frame: 0 };

    const moveGlow = () => {
      pointer.frame = 0;
      pointer.x += (pointer.targetX - pointer.x) * 0.18;
      pointer.y += (pointer.targetY - pointer.y) * 0.18;
      glow.style.setProperty('--mo-x', `${pointer.x.toFixed(1)}px`);
      glow.style.setProperty('--mo-y', `${pointer.y.toFixed(1)}px`);
      if (Math.abs(pointer.targetX - pointer.x) > 0.4 || Math.abs(pointer.targetY - pointer.y) > 0.4) {
        pointer.frame = requestAnimationFrame(moveGlow);
      } else {
        pointer.x = pointer.targetX;
        pointer.y = pointer.targetY;
        glow.classList.remove('mo-animating');
      }
    };
    const scheduleGlow = () => {
      glow.classList.add('mo-animating');
      if (!pointer.frame) pointer.frame = requestAnimationFrame(moveGlow);
    };

    card.addEventListener('pointerenter', () => engage(card));
    card.addEventListener('pointermove', event => {
      const rect = card.getBoundingClientRect();
      pointer.targetX = Math.max(-120, Math.min(120, event.clientX - rect.left - rect.width / 2));
      pointer.targetY = Math.max(-120, Math.min(120, event.clientY - rect.top - rect.height / 2));
      scheduleGlow();
    });
    card.addEventListener('pointerleave', () => {
      pointer.targetX = 0;
      pointer.targetY = 0;
      scheduleGlow();
      setTimeout(() => clearFocus(card), 0);
    });
    card.addEventListener('focusin', () => engage(card));
    card.addEventListener('focusout', () => setTimeout(() => clearFocus(card), 0));
  });
}
