const $ = (selector, context = document) => context.querySelector(selector);
const $$ = (selector, context = document) => [...context.querySelectorAll(selector)];
const root = document.documentElement;
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const palette = () => {
  const styles = getComputedStyle(root);
  return {
    violet: styles.getPropertyValue('--violet').trim(),
    cyan: styles.getPropertyValue('--cyan').trim(),
    amber: styles.getPropertyValue('--amber').trim(),
    success: styles.getPropertyValue('--success').trim(),
    danger: styles.getPropertyValue('--danger').trim(),
    muted: styles.getPropertyValue('--muted').trim(),
    border: styles.getPropertyValue('--border').trim(),
    text: styles.getPropertyValue('--text').trim(),
    surface: styles.getPropertyValue('--surface').trim(),
  };
};
const savePreference = (key, value) => {
  try {
    localStorage.setItem(key, value);
  } catch (error) {
    console.warn(`EVENTRA could not save ${key}.`, error);
  }
};
const readPreference = (key) => {
  try {
    return localStorage.getItem(key);
  } catch (error) {
    console.warn(`EVENTRA could not read ${key}.`, error);
    return null;
  }
};

const dock = $('[data-ds-dock]');
const pinButton = $('[data-ds-pin]');
const applyDockPin = (pinned) => {
  root.classList.toggle('ds-dock-pinned', pinned);
  if (dock) dock.classList.toggle('is-expanded', pinned);
  if (pinButton) {
    pinButton.setAttribute('aria-pressed', String(pinned));
    pinButton.setAttribute('aria-label', pinned ? 'Lepas navigasi' : 'Sematkan navigasi');
    pinButton.title = pinned ? 'Lepas navigasi' : 'Sematkan navigasi';
  }
};
applyDockPin(readPreference('eventra-dashboard-dock-pinned') === 'true');
pinButton?.addEventListener('click', () => {
  const pinned = pinButton.getAttribute('aria-pressed') !== 'true';
  applyDockPin(pinned);
  savePreference('eventra-dashboard-dock-pinned', String(pinned));
});

const moreToggle = $('[data-ds-more-toggle]');
const moreMenu = $('#ds-dock-more');
const moreBackdrop = $('[data-ds-more-backdrop]');
const setMoreMenu = (open) => {
  if (!moreToggle || !moreMenu) return;
  const wasOpen = !moreMenu.hidden;
  if (!open && !wasOpen) return;
  moreMenu.hidden = !open;
  if (moreBackdrop) moreBackdrop.hidden = !open;
  moreToggle.setAttribute('aria-expanded', String(open));
  if (open) {
    const firstItem = $('a,button', moreMenu);
    firstItem?.focus();
  } else {
    moreToggle.focus();
  }
};
moreToggle?.addEventListener('click', () => setMoreMenu(moreToggle.getAttribute('aria-expanded') !== 'true'));
moreBackdrop?.addEventListener('click', () => setMoreMenu(false));

dock?.addEventListener('keydown', (event) => {
  if (!['ArrowDown', 'ArrowUp', 'ArrowLeft', 'ArrowRight'].includes(event.key)) return;
  const links = $$('[data-ds-nav-item]', dock).filter((link) => link.getClientRects().length > 0);
  const current = links.indexOf(document.activeElement);
  if (current < 0 || !links.length) return;
  event.preventDefault();
  const backwards = ['ArrowUp', 'ArrowLeft'].includes(event.key);
  links[(current + (backwards ? links.length - 1 : 1)) % links.length].focus();
});

const moreClose = () => setMoreMenu(false);
const commandBackdrop = $('[data-ds-command-backdrop]');
const commandDialog = $('.ds-command-dialog');
const commandInput = $('[data-ds-command-input]');
const commandItems = $$('[data-ds-command-item]');
const dynamicSearchItems = $$('[data-ds-dynamic-search]');
const commandEmpty = $('[data-ds-command-empty]');
const commandTrigger = $('[data-ds-open-command]');
let previousFocus = null;
const focusableIn = (container) => $$('a[href],button:not([disabled]),input:not([disabled]),[tabindex]:not([tabindex="-1"])', container)
  .filter((element) => !element.hidden && element.getClientRects().length > 0);
const keepFocusInside = (event, container) => {
  if (event.key !== 'Tab') return false;
  const focusable = focusableIn(container);
  if (!focusable.length) {
    event.preventDefault();
    container.focus();
    return true;
  }
  const first = focusable[0];
  const last = focusable[focusable.length - 1];
  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault();
    last.focus();
    return true;
  }
  if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    first.focus();
    return true;
  }
  return false;
};
const closeCommand = () => {
  if (!commandBackdrop || commandBackdrop.hidden) return;
  commandBackdrop.hidden = true;
  commandTrigger?.setAttribute('aria-expanded', 'false');
  previousFocus?.focus();
};
const openCommand = () => {
  if (!commandBackdrop) return;
  previousFocus = document.activeElement;
  commandBackdrop.hidden = false;
  commandTrigger?.setAttribute('aria-expanded', 'true');
  commandInput?.focus();
  commandInput?.select();
  updateCommandResults();
};
commandTrigger?.addEventListener('click', openCommand);
commandBackdrop?.addEventListener('click', (event) => {
  if (event.target === commandBackdrop) closeCommand();
});

const updateCommandResults = () => {
  if (!commandInput) return;
  const query = commandInput.value.trim().toLocaleLowerCase('id');
  let visibleStatic = 0;
  commandItems.forEach((item) => {
    const visible = !query || `${item.dataset.dsKeywords || ''} ${item.textContent}`.toLocaleLowerCase('id').includes(query);
    item.hidden = !visible;
    item.classList.remove('is-selected');
    if (visible) visibleStatic += 1;
  });
  let visibleDynamic = 0;
  dynamicSearchItems.forEach((item) => {
    const label = $('[data-ds-search-label]', item);
    if (!query || !label) {
      item.hidden = true;
      return;
    }
    const url = new URL(item.dataset.dsSearchBase, window.location.origin);
    url.searchParams.set('q', commandInput.value.trim());
    item.href = url.toString();
    label.textContent = `Cari "${commandInput.value.trim()}"`;
    item.hidden = false;
    item.classList.remove('is-selected');
    visibleDynamic += 1;
  });
  const empty = visibleStatic + visibleDynamic === 0;
  if (commandEmpty) commandEmpty.hidden = !empty;
  const first = focusableIn(commandDialog).find((item) => item.matches('[data-ds-command-item]'));
  first?.classList.add('is-selected');
};
commandInput?.addEventListener('input', updateCommandResults);
commandDialog?.addEventListener('keydown', (event) => {
  if (keepFocusInside(event, commandDialog)) return;
  if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
  const items = [...focusableIn(commandDialog)].filter((item) => item.matches('[data-ds-command-item]'));
  if (!items.length) return;
  event.preventDefault();
  const current = items.indexOf(document.activeElement);
  const next = current < 0
    ? (event.key === 'ArrowDown' ? 0 : items.length - 1)
    : event.key === 'ArrowDown'
      ? (current + 1) % items.length
      : (current - 1 + items.length) % items.length;
  items.forEach((item) => item.classList.toggle('is-selected', item === items[next]));
  items[next].focus();
});
commandDialog?.addEventListener('keydown', (event) => {
  if (event.key !== 'Enter') return;
  const focused = document.activeElement;
  const selected = focused?.matches('.ds-command-item') ? focused : $('.ds-command-item.is-selected', commandDialog);
  if (!selected) return;
  event.preventDefault();
  selected.click();
});

const shortcutsBackdrop = $('[data-ds-shortcuts-backdrop]');
const shortcutsDialog = $('.ds-shortcuts-dialog');
const shortcutClose = $('[data-ds-close-shortcuts]');
const closeShortcuts = () => {
  if (!shortcutsBackdrop || shortcutsBackdrop.hidden) return;
  shortcutsBackdrop.hidden = true;
  previousFocus?.focus();
};
const openShortcuts = () => {
  if (!shortcutsBackdrop) return;
  previousFocus = document.activeElement;
  shortcutsBackdrop.hidden = false;
  shortcutClose?.focus();
};
shortcutClose?.addEventListener('click', closeShortcuts);
shortcutsBackdrop?.addEventListener('click', (event) => {
  if (event.target === shortcutsBackdrop) closeShortcuts();
});
shortcutsDialog?.addEventListener('keydown', (event) => keepFocusInside(event, shortcutsDialog));

const notificationTrigger = $('[data-ds-notifications]');
const notificationDrawer = $('[data-ds-notification-drawer]');
const drawerBackdrop = $('[data-ds-close-drawer]');
let drawerPreviousFocus = null;
const setNotificationDrawer = (open) => {
  if (!notificationDrawer) return;
  if (open) drawerPreviousFocus = document.activeElement;
  notificationDrawer.classList.toggle('is-open', open);
  notificationDrawer.setAttribute('aria-hidden', String(!open));
  notificationTrigger?.setAttribute('aria-expanded', String(open));
  if (drawerBackdrop) drawerBackdrop.hidden = !open;
  if (open) $('[data-ds-close-drawer]', notificationDrawer)?.focus();
  else drawerPreviousFocus?.focus();
};
notificationTrigger?.addEventListener('click', () => {
  setNotificationDrawer(notificationTrigger.getAttribute('aria-expanded') !== 'true');
});
$$('[data-ds-close-drawer]').forEach((button) => button.addEventListener('click', () => setNotificationDrawer(false)));
notificationDrawer?.addEventListener('keydown', (event) => keepFocusInside(event, notificationDrawer));

const findSuperDashboard = () => {
  const dashboardUrl = $('body').dataset.dsDashboardUrl;
  if (dashboardUrl) window.location.assign(dashboardUrl);
};
let keySequence = '';
let keySequenceTimer;
document.addEventListener('keydown', (event) => {
  const editing = event.target instanceof HTMLElement
    && (event.target.matches('input,textarea,select,[contenteditable="true"]'));
  if (event.key === 'Escape') {
    closeCommand();
    closeShortcuts();
    setNotificationDrawer(false);
    moreClose();
  }
  if (!editing && (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault();
    openCommand();
    return;
  }
  if (editing || event.ctrlKey || event.metaKey || event.altKey || event.repeat) return;
  if (event.key === '?') {
    openShortcuts();
    return;
  }
  if (event.key.toLowerCase() === 'g') {
    keySequence = 'g';
    window.clearTimeout(keySequenceTimer);
    keySequenceTimer = window.setTimeout(() => { keySequence = ''; }, 900);
    return;
  }
  if (keySequence === 'g' && event.key.toLowerCase() === 'd') {
    window.clearTimeout(keySequenceTimer);
    keySequence = '';
    findSuperDashboard();
  } else {
    keySequence = '';
  }
});

const rangeButtons = $$('[data-ds-range]');
let selectedRange = Number(readPreference('eventra-dashboard-range')) || 180;
if (!rangeButtons.some((button) => Number(button.dataset.dsRange) === selectedRange)) selectedRange = 180;
const setRange = (range) => {
  selectedRange = range;
  rangeButtons.forEach((button) => button.setAttribute('aria-pressed', String(Number(button.dataset.dsRange) === range)));
  savePreference('eventra-dashboard-range', String(range));
  updateGrowthChart();
};
rangeButtons.forEach((button) => button.addEventListener('click', () => setRange(Number(button.dataset.dsRange))));
rangeButtons.forEach((button) => button.setAttribute('aria-pressed', String(Number(button.dataset.dsRange) === selectedRange)));

let dashboardData = { daily: [] };
try {
  const dataNode = $('#ds-dashboard-data');
  if (dataNode) dashboardData = JSON.parse(dataNode.textContent);
} catch (error) {
  console.error('EVENTRA dashboard chart data could not be parsed.', error);
}
const formatDate = (date) => new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' }).format(date);
const seriesForRange = (range) => {
  const rows = Array.isArray(dashboardData.daily) ? dashboardData.daily : [];
  const end = new Date();
  end.setHours(0, 0, 0, 0);
  const start = new Date(end);
  start.setDate(start.getDate() - range + 1);
  const selected = rows.filter((row) => {
    const date = new Date(`${row.date}T00:00:00`);
    return date >= start && date <= end;
  });
  if (range > 60) {
    const months = new Map();
    selected.forEach((row) => {
      const key = row.date.slice(0, 7);
      if (!months.has(key)) months.set(key, { key, created: 0, published: 0 });
      months.get(key).created += Number(row.created) || 0;
      months.get(key).published += Number(row.published) || 0;
    });
    const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'short', year: '2-digit' });
    const groups = [...months.values()];
    return {
      labels: groups.map((group) => monthFormatter.format(new Date(`${group.key}-01T00:00:00`))),
      created: groups.map((group) => group.created),
      published: groups.map((group) => group.published),
    };
  }
  return {
    labels: selected.map((row) => formatDate(new Date(`${row.date}T00:00:00`))),
    created: selected.map((row) => Number(row.created) || 0),
    published: selected.map((row) => Number(row.published) || 0),
  };
};
let growthChart;
let statusChart;
let categoryChart;
const initializedCharts = new Set();
const chartReady = (canvas) => canvas?.closest('[data-ds-chart-shell]')?.classList.add('is-ready');
const updateGrowthChart = () => {
  if (!growthChart) return;
  const series = seriesForRange(selectedRange);
  growthChart.data.labels = series.labels;
  growthChart.data.datasets[0].data = series.created;
  growthChart.data.datasets[1].data = series.published;
  growthChart.update(reduceMotion ? 'none' : undefined);
};
const chartOptions = (extra = {}) => ({
  animation: reduceMotion ? false : { duration: 760, easing: 'easeOutQuart' },
  interaction: { intersect: false, mode: 'index' },
  plugins: { legend: { display: false } },
  ...extra,
});
const initCharts = (panel) => {
  if (!panel || initializedCharts.has(panel)) return;
  initializedCharts.add(panel);
  const colors = palette();
  if (!window.Chart || typeof window.eventraChart !== 'function') {
    $$('[data-ds-chart-fallback]').forEach((fallback) => { fallback.hidden = false; });
    $$('.ds-chart-loading').forEach((skeleton) => { skeleton.hidden = true; });
    return;
  }
  const growthCanvas = $('#ds-growth-chart', panel);
  if (growthCanvas) {
    const skeleton = $('.ds-chart-loading', panel);
    if (skeleton) skeleton.hidden = false;
    const series = seriesForRange(selectedRange);
    window.eventraChart('ds-growth-chart', 'line', series.labels, [
      { label: 'Event dibuat', data: series.created, borderColor: colors.violet, backgroundColor: `${colors.violet}22`, fill: true, tension: .36, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2 },
      { label: 'Event dipublikasikan', data: series.published, borderColor: colors.cyan, backgroundColor: `${colors.cyan}00`, fill: false, tension: .36, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2 },
    ], chartOptions({
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0, color: colors.muted }, grid: { color: colors.border } },
        x: { grid: { display: false }, ticks: { color: colors.muted, maxTicksLimit: 7 } },
      },
      plugins: { legend: { display: false }, tooltip: { intersect: false } },
    }));
    growthChart = window.eventraCharts[window.eventraCharts.length - 1];
    chartReady(growthCanvas);
    const fallback = $('[data-ds-chart-fallback]', panel);
    if (fallback) fallback.hidden = true;
  }
  const statusCanvas = $('#ds-status-chart', panel);
  const statusButtons = $$('[data-ds-status-legend]', panel);
  if (statusCanvas && statusButtons.length) {
    const statusColors = {
      published: colors.violet,
      draft: colors.muted,
      ongoing: colors.cyan,
      completed: colors.success,
      cancelled: colors.danger,
    };
    const labels = statusButtons.map((button) => button.querySelector('span:nth-child(2)').textContent.trim());
    const values = statusButtons.map((button) => Number(button.dataset.dsChartValue) || 0);
    const colorsForStatus = statusButtons.map((button) => statusColors[button.dataset.dsStatus] || colors.amber);
    window.eventraChart('ds-status-chart', 'doughnut', labels, [
      { data: values, backgroundColor: colorsForStatus, borderColor: colors.surface, borderWidth: 2, hoverOffset: 4 },
    ], chartOptions({ cutout: '72%', plugins: { legend: { display: false }, tooltip: { intersect: false } } }));
    statusChart = window.eventraCharts[window.eventraCharts.length - 1];
    statusButtons.forEach((button, index) => {
      button.setAttribute('aria-pressed', 'true');
      button.addEventListener('click', () => {
        const visible = button.getAttribute('aria-pressed') !== 'true';
        button.setAttribute('aria-pressed', String(visible));
        statusChart.toggleDataVisibility(index);
        statusChart.update(reduceMotion ? 'none' : undefined);
      });
    });
  }
  const categoryCanvas = $('#ds-category-chart', panel);
  const categoryItems = $$('[data-ds-category]', panel);
  if (categoryCanvas && categoryItems.length) {
    const categoryColors = [colors.violet, colors.cyan, colors.amber, colors.success, colors.muted, colors.danger];
    const labels = categoryItems.map((item) => item.querySelector('span:nth-child(2)').textContent.trim());
    const values = categoryItems.map((item) => Number(item.dataset.dsCategoryValue) || 0);
    window.eventraChart('ds-category-chart', 'bar', labels, [
      { label: 'Event', data: values, backgroundColor: labels.map((_, index) => categoryColors[index % categoryColors.length]), borderRadius: 5, barThickness: 8 },
    ], chartOptions({
      indexAxis: 'y',
      scales: {
        x: { beginAtZero: true, ticks: { precision: 0, color: colors.muted }, grid: { color: colors.border } },
        y: { grid: { display: false }, ticks: { color: colors.muted, font: { size: 9 } } },
      },
      plugins: { legend: { display: false }, tooltip: { intersect: false } },
    }));
    categoryChart = window.eventraCharts[window.eventraCharts.length - 1];
  }
  updateGrowthChart();
};

const chartTargets = $$('.ds-growth-panel, .ds-status-panel, .ds-category-panel')
  .filter((panel) => panel.querySelector('canvas'));
if ('IntersectionObserver' in window && chartTargets.length) {
  const chartObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      initCharts(entry.target);
      chartObserver.unobserve(entry.target);
    });
  }, { threshold: .12, rootMargin: '100px 0px' });
  chartTargets.forEach((target) => chartObserver.observe(target));
} else if (chartTargets.length) {
  chartTargets.forEach(initCharts);
}

const updateChartTheme = () => {
  if (!initializedCharts.size) return;
  const colors = palette();
  if (growthChart) {
    growthChart.data.datasets[0].borderColor = colors.violet;
    growthChart.data.datasets[0].backgroundColor = `${colors.violet}22`;
    growthChart.data.datasets[1].borderColor = colors.cyan;
    growthChart.data.datasets[1].backgroundColor = `${colors.cyan}00`;
  }
  if (statusChart) {
    statusChart.data.datasets[0].backgroundColor = $$('[data-ds-status-legend]').map((button) => ({
      published: colors.violet,
      draft: colors.muted,
      ongoing: colors.cyan,
      completed: colors.success,
      cancelled: colors.danger,
    }[button.dataset.dsStatus] || colors.amber));
    statusChart.data.datasets[0].borderColor = colors.surface;
  }
  if (categoryChart) {
    const categoryColors = [colors.violet, colors.cyan, colors.amber, colors.success, colors.muted, colors.danger];
    categoryChart.data.datasets[0].backgroundColor = categoryChart.data.labels.map((_, index) => categoryColors[index % categoryColors.length]);
  }
  window.eventraCharts?.forEach((chart) => chart.update('none'));
};
new MutationObserver(updateChartTheme).observe(root, { attributes: true, attributeFilter: ['data-theme'] });

const countUp = (element) => {
  const target = Number(element.dataset.dsCount);
  if (!Number.isFinite(target) || target < 0) return;
  if (reduceMotion) return;
  const start = performance.now();
  const duration = 900;
  const formatter = new Intl.NumberFormat('id-ID');
  const frame = (now) => {
    const progress = Math.min(1, (now - start) / duration);
    const eased = 1 - (2 ** (-10 * progress));
    element.textContent = formatter.format(Math.round(target * (progress === 1 ? 1 : eased)));
    if (progress < 1) requestAnimationFrame(frame);
    else element.textContent = formatter.format(target);
  };
  element.textContent = formatter.format(0);
  requestAnimationFrame(frame);
};
$$('[data-ds-count]').forEach((element) => {
  if (reduceMotion || !('IntersectionObserver' in window)) {
    element.textContent = new Intl.NumberFormat('id-ID').format(Number(element.dataset.dsCount) || 0);
    return;
  }
  const countObserver = new IntersectionObserver((entries) => {
    if (!entries.some((entry) => entry.isIntersecting)) return;
    countUp(element);
    countObserver.disconnect();
  }, { threshold: .4 });
  countObserver.observe(element);
});

$$('[data-ds-spark]').forEach((svg) => {
  const values = svg.dataset.dsSpark.split(',').map((value) => Number(value) || 0);
  const max = Math.max(1, ...values);
  const min = Math.min(...values);
  const range = Math.max(1, max - min);
  const points = values.map((value, index) => {
    const x = values.length < 2 ? 60 : (index / (values.length - 1)) * 118 + 1;
    const y = 27 - ((value - min) / range) * 23;
    return `${x.toFixed(1)},${y.toFixed(1)}`;
  });
  $('polyline', svg)?.setAttribute('points', points.join(' '));
});

const revealElements = $$('[data-ds-reveal]');
const reveal = (element) => {
  if (reduceMotion || typeof element.animate !== 'function') return;
  const parent = element.parentElement;
  const siblings = parent ? $$(':scope > [data-ds-reveal]', parent) : [];
  const index = Math.max(0, siblings.indexOf(element));
  element.animate(
    [{ opacity: 0, transform: 'translateY(13px)' }, { opacity: 1, transform: 'translateY(0)' }],
    { duration: 620, delay: Math.min(index, 5) * 65, easing: 'cubic-bezier(.2,.75,.25,1)' },
  );
};
if (!reduceMotion && 'IntersectionObserver' in window) {
  const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      reveal(entry.target);
      revealObserver.unobserve(entry.target);
    });
  }, { threshold: .08 });
  revealElements.forEach((element) => revealObserver.observe(element));
}

if (!reduceMotion) $$('[data-ds-spotlight]').forEach((card) => {
  let targetX = 50;
  let targetY = 50;
  let currentX = 50;
  let currentY = 50;
  let frame = 0;
  const animatePosition = () => {
    currentX += (targetX - currentX) * .18;
    currentY += (targetY - currentY) * .18;
    card.style.setProperty('--ds-mx', `${currentX}%`);
    card.style.setProperty('--ds-my', `${currentY}%`);
    if (Math.abs(targetX - currentX) > .15 || Math.abs(targetY - currentY) > .15) frame = requestAnimationFrame(animatePosition);
    else frame = 0;
  };
  card.addEventListener('pointermove', (event) => {
    if (event.pointerType === 'touch') return;
    const rect = card.getBoundingClientRect();
    targetX = ((event.clientX - rect.left) / rect.width) * 100;
    targetY = ((event.clientY - rect.top) / rect.height) * 100;
    if (!frame) frame = requestAnimationFrame(animatePosition);
  });
  card.addEventListener('pointerleave', () => {
    targetX = 50;
    targetY = 50;
    if (!frame) frame = requestAnimationFrame(animatePosition);
  });
});

const eventTable = $('.ds-event-table');
if (eventTable) {
  const rows = $$('[data-ds-event-row]', eventTable);
  const filterEmpty = $('[data-ds-filter-empty]', eventTable);
  const serverEmpty = $('[data-ds-server-empty]', eventTable);
  const searchInput = $('[data-ds-event-search]');
  let activeStatus = 'all';
  const filterRows = () => {
    const query = searchInput?.value.trim().toLocaleLowerCase('id') || '';
    let visible = 0;
    rows.forEach((row) => {
      const matchesStatus = activeStatus === 'all' || row.dataset.status === activeStatus;
      const matchesText = !query || row.dataset.title.includes(query);
      row.hidden = !(matchesStatus && matchesText);
      if (!row.hidden) visible += 1;
    });
    if (serverEmpty) serverEmpty.hidden = rows.length > 0 || query.length > 0 || activeStatus !== 'all';
    if (filterEmpty) filterEmpty.hidden = visible > 0 || (!rows.length && !query && activeStatus === 'all');
  };
  $$('[data-ds-event-filter]').forEach((button) => button.addEventListener('click', () => {
    activeStatus = button.dataset.dsEventFilter;
    $$('[data-ds-event-filter]').forEach((tab) => {
      tab.setAttribute('aria-selected', String(tab === button));
      tab.tabIndex = tab === button ? 0 : -1;
    });
    filterRows();
  }));
  $('.ds-table-tabs')?.addEventListener('keydown', (event) => {
    if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
    const tabs = $$('[data-ds-event-filter]');
    const current = tabs.indexOf(document.activeElement);
    if (current < 0 || !tabs.length) return;
    event.preventDefault();
    const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1
      : (current + (event.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length;
    tabs[next].focus();
    tabs[next].click();
  });
  searchInput?.addEventListener('input', filterRows);
  let sortDirection = 1;
  $$('[data-ds-sort]').forEach((button) => button.addEventListener('click', () => {
    const key = button.dataset.dsSort;
    const header = button.closest('th');
    const currentDirection = header?.getAttribute('aria-sort');
    sortDirection = currentDirection === 'ascending' ? -1 : 1;
    $$('[data-ds-sort]').forEach((sortButton) => sortButton.closest('th')?.setAttribute('aria-sort', 'none'));
    header?.setAttribute('aria-sort', sortDirection === 1 ? 'ascending' : 'descending');
    const tbody = eventTable.tBodies[0];
    [...rows].sort((a, b) => {
      const aValue = key === 'date' ? a.dataset.date : Number(a.dataset.seats);
      const bValue = key === 'date' ? b.dataset.date : Number(b.dataset.seats);
      return (key === 'date' ? String(aValue).localeCompare(String(bValue)) : aValue - bValue) * sortDirection;
    }).forEach((row) => tbody.append(row));
  }));
}

const moreCategoryModal = () => {
  if (window.location.hash !== '#m-add') return;
  const modal = $('#m-add');
  if (modal) window.setTimeout(() => modal.classList.add('open'), 0);
};
moreCategoryModal();

document.addEventListener('click', (event) => {
  const rejectButton = event.target.closest('[data-modal="ds-reject-modal"]');
  if (!rejectButton) return;
  const campusField = $('#ds-reject-campus-id');
  if (campusField) campusField.value = rejectButton.dataset.campusId || campusField.value;
});
const rejectionModal = $('#ds-reject-modal');
if (rejectionModal?.classList.contains('open')) $('#ds-rejection-reason')?.focus();

if (!reduceMotion) {
  let navigationPending = false;
  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link || navigationPending || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (link.target || link.hasAttribute('download')) return;
    const destination = new URL(link.href, window.location.href);
    if (destination.origin !== window.location.origin || destination.href === window.location.href) return;
    if (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash) return;
    event.preventDefault();
    navigationPending = true;
    document.body.classList.add('ds-page-exit');
    window.setTimeout(() => window.location.assign(destination.href), 150);
  });
}
