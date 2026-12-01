(function () {
  const $ = (s, c = document) => c.querySelector(s), $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const root = document.documentElement;
  const themeToggleButtons = $$('[data-theme-toggle]');
  window.eventraCharts = window.eventraCharts || [];
  let themeTransitionTimer;
  const syncThemeToggle = theme => {
    themeToggleButtons.forEach(button => {
      const nextTheme = theme === 'dark' ? 'terang' : 'gelap';
      button.setAttribute('aria-label', `Aktifkan tema ${nextTheme}`);
      button.setAttribute('title', `Aktifkan tema ${nextTheme}`);
      button.setAttribute('aria-pressed', String(theme === 'light'));
      const icon = $('i', button);
      if (icon) icon.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
    });
  };
  const updateChartTheme = () => {
    const light = root.dataset.theme === 'light';
    const colors = {
      text: light ? '#667089' : '#A5A9C5',
      border: light ? '#DFE3EF' : '#34304F',
      tooltip: light ? '#FFFFFF' : '#15132B',
      tooltipText: light ? '#1F2438' : '#E8E5F5'
    };
    if (window.Chart) {
      Chart.defaults.color = colors.text;
      Chart.defaults.borderColor = colors.border;
      window.eventraCharts.forEach(chart => {
        const options = chart.options;
        if (options.plugins?.legend?.labels) options.plugins.legend.labels.color = colors.text;
        if (options.plugins?.tooltip) {
          options.plugins.tooltip.backgroundColor = colors.tooltip;
          options.plugins.tooltip.borderColor = colors.border;
          options.plugins.tooltip.titleColor = colors.tooltipText;
          options.plugins.tooltip.bodyColor = colors.tooltipText;
        }
        Object.values(options.scales || {}).forEach(scale => {
          if (scale.ticks) scale.ticks.color = colors.text;
          if (scale.grid) scale.grid.color = colors.border;
        });
        chart.update('none');
      });
    }
  };
  const applyTheme = (theme, persist = false) => {
    if (theme !== 'light' && theme !== 'dark') return;
    root.classList.add('theme-switching');
    root.dataset.theme = theme;
    syncThemeToggle(theme);
    updateChartTheme();
    if (persist) {
      try {
        localStorage.setItem('eventra-theme', theme);
      } catch (error) {
        console.warn('EVENTRA could not save the theme preference.', error);
      }
    }
    window.clearTimeout(themeTransitionTimer);
    themeTransitionTimer = window.setTimeout(() => root.classList.remove('theme-switching'), 320);
  };
  syncThemeToggle(root.dataset.theme === 'light' ? 'light' : 'dark');
  themeToggleButtons.forEach(button => button.addEventListener('click', () => {
    applyTheme(root.dataset.theme === 'light' ? 'dark' : 'light', true);
  }));
  window.addEventListener('storage', event => {
    if (event.key === 'eventra-theme') applyTheme(event.newValue === 'light' ? 'light' : 'dark');
  });
  $$('img[data-image-fallback]').forEach(image => {
    image.addEventListener('error', () => {
      if (image.dataset.fallbackApplied) return;
      image.dataset.fallbackApplied = 'true';
      image.src = image.dataset.imageFallback;
    }, { once: true });
  });
  // dropdown
  document.addEventListener('click', e => {
    const t = e.target.closest('[data-dropdown]');
    $$('.dropdown.open').forEach(d => { if (!t || d !== t.closest('.dropdown')) d.classList.remove('open'); });
    if (t) { e.preventDefault(); t.closest('.dropdown').classList.toggle('open'); }
    // modal
    const o = e.target.closest('[data-modal]');
    if (o) { e.preventDefault(); const m = $('#' + o.dataset.modal); if (m) { 
      $$('[data-fill]', m).forEach(el => { const v = o.dataset[el.dataset.fill]; if (v !== undefined) el.textContent = v; });
      const f = $('form', m); if (f && o.dataset.action) f.action = o.dataset.action; m.classList.add('open'); const i = $('textarea,input:not([type=hidden])', m); i && setTimeout(() => i.focus(), 50); } }
    if (e.target.matches('.modal-bg') || e.target.closest('[data-close]')) e.target.closest('.modal-bg')?.classList.remove('open');
    // sidebar
    if (e.target.closest('[data-sidebar]')) { $('.sidebar')?.classList.toggle('open'); $('.scrim')?.classList.toggle('open'); }
    if (e.target.closest('.scrim')) { $('.sidebar')?.classList.remove('open'); $('.scrim')?.classList.remove('open'); }
    if (e.target.closest('[data-navtoggle]')) $('.menu')?.classList.toggle('open');
    const c = e.target.closest('[data-confirm]'); if (c && !confirm(c.dataset.confirm)) e.preventDefault();
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') $$('.modal-bg.open').forEach(m => m.classList.remove('open')); });
  // toast auto-hide
  setTimeout(() => $$('.toast').forEach(t => t.remove()), 6000);
  // reveal page sections and dashboard panels as they enter the viewport
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const revealTargets = new Set([
    ...$$('main > section, main > .page-banner'),
    ...$$('main > .container > .page-head, main > .container > .filter-bar'),
    ...$$('.content > .page-head, .content > .grid > .card, .content > .card, .content > .alert'),
    ...$$('main.student-main > .card, main.student-main > h3, main.student-main > .grid > .card'),
    ...$$('main > .container > .grid > .card, main > .container > .grid > .event-card')
  ]);
  $$('.sec > .container > .sec-head, .sec > .container > .grid > *, .sec > .container > .dash-grid > *, .sec > .container > .cine-wrap > *, .student-main > .grid > *, .facility-grid > *, .about-bento > *, .about-role-grid > *').forEach(el => revealTargets.add(el));
  if (!reduceMotion && 'IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        revealObserver.unobserve(entry.target);
      });
    }, { threshold: .12, rootMargin: '0px 0px -24px 0px' });
    [...revealTargets].forEach((el, index) => {
      el.classList.add('reveal-item');
      el.style.setProperty('--reveal-delay', `${Math.min(index % 5, 4) * 70}ms`);
      revealObserver.observe(el);
    });
  }
  // poster preview
  $$('input[type=file][data-preview]').forEach(i => i.addEventListener('change', () => {
    const img = $(i.dataset.preview); if (!img || !i.files[0]) return; img.src = URL.createObjectURL(i.files[0]); img.style.display = 'block';
  }));
  // cegah submit ganda
  $$('form').forEach(f => f.addEventListener('submit', event => {
    setTimeout(() => {
      if (event.defaultPrevented) return;
      $$('button[type=submit]', f).forEach(b => { b.disabled = true; });
    }, 10);
  }));
  // charts
  window.eventraChart = function (id, type, labels, datasets, opts = {}) {
    const el = document.getElementById(id); if (!el || !window.Chart) return;
    const pal = ['#7957FF', '#25D9E8', '#FFB547', '#3DD9A0', '#B9A6FF', '#FF7A90'];
    const light = root.dataset.theme === 'light';
    const textColor = light ? '#667089' : '#A5A9C5';
    const borderColor = light ? '#DFE3EF' : '#34304F';
    const tooltipColor = light ? '#FFFFFF' : '#15132B';
    const tooltipTextColor = light ? '#1F2438' : '#E8E5F5';
    Chart.defaults.color = textColor; Chart.defaults.borderColor = borderColor; Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
    const chart = new Chart(el, { type, data: { labels, datasets: datasets.map((d, i) => Object.assign({ borderColor: pal[i % 6], backgroundColor: type === 'line' ? pal[i % 6] + '22' : (type === 'doughnut' ? pal : pal[i % 6]), borderRadius: 6, tension: .35, fill: type === 'line' }, d)) },
      options: Object.assign({ responsive: true, maintainAspectRatio: false, plugins: { legend: { display: datasets.length > 1 || type === 'doughnut', position: 'bottom', labels: { color: textColor } }, tooltip: { backgroundColor: tooltipColor, borderColor, borderWidth: 1, titleColor: tooltipTextColor, bodyColor: tooltipTextColor } }, scales: type === 'doughnut' ? {} : { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: borderColor } }, x: { grid: { display: false } } } }, opts) });
    window.eventraCharts.push(chart);
  };
})();
