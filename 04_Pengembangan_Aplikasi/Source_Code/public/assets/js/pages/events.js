const $ = (selector, context = document) => context.querySelector(selector);
const $$ = (selector, context = document) => [...context.querySelectorAll(selector)];
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const numberFormatter = new Intl.NumberFormat('id-ID');
const validStatuses = new Set(['draft', 'published', 'ongoing', 'completed', 'cancelled']);

const readPreference = (key) => {
  try {
    return localStorage.getItem(key);
  } catch (error) {
    console.warn(`EVENTRA could not read ${key}.`, error);
    return null;
  }
};
const savePreference = (key, value) => {
  try {
    localStorage.setItem(key, value);
  } catch (error) {
    console.warn(`EVENTRA could not save ${key}.`, error);
  }
};

const filterForm = $('[data-pg-ev-filter-form]');
const searchInput = $('[data-pg-ev-search]');
const statusInput = $('[data-pg-ev-status]');
const calendarMonthInput = $('[data-pg-ev-calendar-month]');
let searchTimer;
const submitFilters = () => {
  if (!filterForm) return;
  window.clearTimeout(searchTimer);
  if (typeof filterForm.requestSubmit === 'function') filterForm.requestSubmit();
  else filterForm.submit();
};

searchInput?.addEventListener('input', () => {
  window.clearTimeout(searchTimer);
  searchTimer = window.setTimeout(submitFilters, 360);
});
searchInput?.addEventListener('keydown', (event) => {
  if (event.key !== 'Enter') return;
  event.preventDefault();
  window.clearTimeout(searchTimer);
  submitFilters();
});
const tabs = $$('[data-pg-ev-tab]');
const tabIndicator = $('.pg-ev-tab-indicator');
const updateTabIndicator = (activeTab = $('.pg-ev-tab.is-active')) => {
  if (!activeTab || !tabIndicator) return;
  tabIndicator.style.setProperty('--pg-ev-tab-x', `${activeTab.offsetLeft}px`);
  tabIndicator.style.setProperty('--pg-ev-tab-scale', `${activeTab.offsetWidth}`);
};
requestAnimationFrame(() => updateTabIndicator());
window.addEventListener('resize', () => requestAnimationFrame(() => updateTabIndicator()));
tabs.forEach((tab) => tab.addEventListener('click', (event) => {
  if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || !filterForm || !statusInput) return;
  event.preventDefault();
  statusInput.value = tab.dataset.pgEvTab || '';
  tabs.forEach((item) => {
    const active = item === tab;
    item.classList.toggle('is-active', active);
    item.setAttribute('aria-selected', String(active));
  });
  updateTabIndicator(tab);
  window.setTimeout(submitFilters, reduceMotion ? 0 : 180);
}));
tabs.forEach((tab, index) => tab.addEventListener('keydown', (event) => {
  if (event.key === ' ') {
    event.preventDefault();
    tab.click();
    return;
  }
  if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
  event.preventDefault();
  const nextIndex = event.key === 'Home' ? 0
    : event.key === 'End' ? tabs.length - 1
      : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
  tabs[nextIndex]?.focus();
}));

const closeSelectMenus = (except = null) => {
  $$('[data-pg-ev-select].is-open').forEach((wrapper) => {
    if (wrapper === except) return;
    wrapper.classList.remove('is-open');
    $('[data-pg-ev-select-trigger]', wrapper)?.setAttribute('aria-expanded', 'false');
    const panel = $('[data-pg-ev-select-panel]', wrapper);
    if (panel) panel.hidden = true;
  });
};
$$('[data-pg-ev-select]').forEach((wrapper) => {
  const nativeSelect = $('[data-pg-ev-native-select]', wrapper);
  const trigger = $('[data-pg-ev-select-trigger]', wrapper);
  const selectedLabel = $('[data-pg-ev-select-value]', wrapper);
  const panel = $('[data-pg-ev-select-panel]', wrapper);
  const search = $('[data-pg-ev-select-search]', wrapper);
  const empty = $('[data-pg-ev-select-empty]', wrapper);
  if (!nativeSelect || !trigger || !selectedLabel || !panel) return;

  wrapper.classList.add('is-enhanced');
  nativeSelect.setAttribute('aria-hidden', 'true');
  nativeSelect.tabIndex = -1;
  trigger.hidden = false;
  const syncSelected = () => {
    selectedLabel.textContent = nativeSelect.selectedOptions[0]?.textContent.trim() || wrapper.dataset.selectLabel;
    $$('[data-pg-ev-select-option]', wrapper).forEach((option) => {
      option.setAttribute('aria-selected', String(option.dataset.value === nativeSelect.value));
    });
  };
  syncSelected();

  const filterOptions = () => {
    const query = search?.value.trim().toLocaleLowerCase('id') || '';
    let visible = 0;
    $$('[data-pg-ev-select-option]', wrapper).forEach((option) => {
      const matches = !query || option.textContent.trim().toLocaleLowerCase('id').includes(query);
      option.hidden = !matches;
      if (matches) visible += 1;
    });
    if (empty) empty.hidden = visible > 0;
  };
  trigger.addEventListener('click', () => {
    const open = trigger.getAttribute('aria-expanded') !== 'true';
    closeSelectMenus(wrapper);
    panel.hidden = !open;
    wrapper.classList.toggle('is-open', open);
    trigger.setAttribute('aria-expanded', String(open));
    if (open) {
      if (search) {
        search.value = '';
        filterOptions();
        search.focus();
      }
    }
  });
  search?.addEventListener('input', filterOptions);
  wrapper.addEventListener('click', (event) => {
    const option = event.target instanceof Element ? event.target.closest('[data-pg-ev-select-option]') : null;
    if (!option) return;
    nativeSelect.value = option.dataset.value || '';
    nativeSelect.dispatchEvent(new Event('change', { bubbles: true }));
    syncSelected();
    closeSelectMenus();
    trigger.focus();
    submitFilters();
  });
  wrapper.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') {
      event.preventDefault();
      closeSelectMenus();
      trigger.focus();
      return;
    }
    if (trigger.getAttribute('aria-expanded') !== 'true') return;
    if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
    const options = $$('[data-pg-ev-select-option]:not([hidden])', wrapper);
    if (!options.length) return;
    event.preventDefault();
    const current = options.indexOf(document.activeElement);
    const direction = event.key === 'ArrowDown' ? 1 : -1;
    const next = current < 0 ? (direction > 0 ? 0 : options.length - 1) : (current + direction + options.length) % options.length;
    options[next].focus();
  });
});
document.addEventListener('click', (event) => {
  const target = event.target instanceof Element ? event.target : null;
  if (target && !target.closest('[data-pg-ev-select]')) closeSelectMenus();
});

$$('[data-pg-ev-clear-filter]').forEach((button) => {
  button.addEventListener('click', () => {
    const field = filterForm?.elements.namedItem(button.dataset.pgEvClearFilter);
    if (!field) return;
    if (field instanceof RadioNodeList) [...field].forEach((item) => { item.checked = false; });
    else field.value = '';
    if (field instanceof HTMLSelectElement) field.dispatchEvent(new Event('change', { bubbles: true }));
    submitFilters();
  });
});

const selectViewButtons = $$('[data-pg-ev-view]');
const viewPanels = $$('[data-pg-ev-view-panel]');
const validViews = new Set(['table', 'calendar', 'cards']);
const animateItems = (panel) => {
  if (reduceMotion) return;
  $$('[data-pg-ev-row], [data-pg-ev-item]', panel).forEach((item, index) => {
    if (item.dataset.pgEvAnimated || typeof item.animate !== 'function') return;
    item.dataset.pgEvAnimated = 'true';
    item.animate(
      [{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'translateY(0)' }],
      { duration: 380, delay: (index % 10) * 40, easing: 'cubic-bezier(.2,.75,.25,1)', fill: 'both' },
    );
  });
};
const setView = (view, persist = false) => {
  const selected = validViews.has(view) ? view : 'table';
  $('.pg-ev-results')?.classList.toggle('is-table-view', selected === 'table');
  selectViewButtons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.pgEvView === selected)));
  viewPanels.forEach((panel) => { panel.hidden = panel.dataset.pgEvViewPanel !== selected; });
  const activePanel = $(`[data-pg-ev-view-panel="${selected}"]`);
  if (activePanel) animateItems(activePanel);
  if (persist) savePreference('eventra-super-events-view', selected);
};
const savedView = readPreference('eventra-super-events-view');
setView(validViews.has(savedView) ? savedView : 'table');
selectViewButtons.forEach((button) => button.addEventListener('click', () => setView(button.dataset.pgEvView, true)));

const categoryHue = (value) => {
  let hash = 2166136261;
  for (const character of (value || 'other').toLocaleLowerCase('id')) {
    hash ^= character.codePointAt(0);
    hash = Math.imul(hash, 16777619);
  }
  return (hash >>> 0) % 360;
};
const applyCategoryColor = (element, value) => {
  element.style.setProperty('--pg-ev-category-hue', `${categoryHue(value)}deg`);
};
$$('[data-pg-ev-category-color]').forEach((element) => applyCategoryColor(element, element.dataset.pgEvCategoryColor));

const countElements = $$('[data-pg-ev-count]');
const renderCount = (element, value) => `${numberFormatter.format(value)}${element.dataset.pgEvSuffix || ''}`;
countElements.forEach((element) => {
  const target = Number(element.dataset.pgEvCount);
  if (!Number.isFinite(target) || reduceMotion || typeof element.animate !== 'function') {
    element.textContent = renderCount(element, Number.isFinite(target) ? target : 0);
    return;
  }
  const start = performance.now();
  const duration = 760;
  const frame = (now) => {
    const progress = Math.min(1, (now - start) / duration);
    const eased = 1 - (1 - progress) ** 4;
    element.textContent = renderCount(element, Math.round(target * eased));
    if (progress < 1) requestAnimationFrame(frame);
    else element.textContent = renderCount(element, target);
  };
  element.textContent = renderCount(element, 0);
  requestAnimationFrame(frame);
});

const seatElements = $$('[data-pg-ev-seat], [data-pg-ev-seat-fill]');
const animateSeat = (element) => {
  const fill = element.matches('[data-pg-ev-seat-fill]') ? element : $('[data-pg-ev-seat-fill]', element);
  if (!fill) return;
  const percent = Number(element.dataset.seatPercent ?? fill.dataset.seatPercent) || 0;
  fill.style.setProperty('--pg-ev-seat-scale', String(Math.max(0, Math.min(100, percent)) / 100));
};
if (reduceMotion || !('IntersectionObserver' in window)) {
  seatElements.forEach(animateSeat);
} else {
  const seatObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      animateSeat(entry.target);
      seatObserver.unobserve(entry.target);
    });
  }, { threshold: .2 });
  seatElements.forEach((element) => seatObserver.observe(element));
}

const drawerBackdrop = $('[data-pg-ev-backdrop]');
const drawer = $('[data-pg-ev-drawer]');
const drawerSkeleton = $('[data-pg-ev-drawer-skeleton]');
const drawerContent = $('[data-pg-ev-drawer-content]');
const drawerTitle = $('[data-pg-ev-drawer-title]');
const drawerPoster = $('[data-pg-ev-drawer-poster]');
const drawerMedia = $('.pg-ev-drawer-media');
const drawerStatus = $('[data-pg-ev-drawer-status]');
const drawerCategory = $('[data-pg-ev-drawer-category]');
const drawerCategoryIcon = $('[data-pg-ev-drawer-category-icon]');
const drawerDescription = $('[data-pg-ev-drawer-description]');
const drawerSchedule = $('[data-pg-ev-drawer-schedule]');
const drawerLocation = $('[data-pg-ev-drawer-location]');
const drawerCampus = $('[data-pg-ev-drawer-campus]');
const drawerQuota = $('[data-pg-ev-drawer-quota]');
const drawerFill = $('[data-pg-ev-drawer-fill]');
const drawerPublicLink = $('[data-pg-ev-public-link]');
const posterSkeleton = $('[data-pg-ev-poster-skeleton]');
let drawerReturnFocus = null;
let previousBodyOverflow = '';
let drawerCloseTimer;

const renderDrawer = (eventData) => {
  if (!drawerContent || !drawerSkeleton || !eventData) return;
  const title = eventData.eventTitle || 'Event tanpa judul';
  drawerTitle.textContent = title;
  drawerCategory.textContent = eventData.eventCategory || 'Tanpa kategori';
  applyCategoryColor(drawerCategory, eventData.eventCategoryKey);
  const categoryIcon = /^bi-[a-z0-9-]+$/.test(eventData.eventCategoryIcon || '') ? eventData.eventCategoryIcon : 'bi-tag';
  drawerCategoryIcon.className = `bi ${categoryIcon}`;
  drawerDescription.textContent = eventData.eventDescription || 'Deskripsi event tidak tersedia.';
  drawerSchedule.textContent = `${eventData.eventDateLabel || eventData.eventDate} · ${eventData.eventStart || '--:--'}–${eventData.eventEnd || '--:--'} WIB`;
  drawerLocation.textContent = eventData.eventLocation || 'Lokasi tidak tersedia';
  drawerCampus.textContent = eventData.eventCampus || 'Kampus tidak tersedia';

  const status = validStatuses.has(eventData.eventStatus) ? eventData.eventStatus : 'draft';
  const statusBadge = document.createElement('span');
  statusBadge.className = `badge b-${status}`;
  statusBadge.textContent = eventData.eventStatusLabel || status;
  drawerStatus.replaceChildren(statusBadge);

  const participants = Number(eventData.eventParticipants) || 0;
  const quota = Math.max(0, Number(eventData.eventQuota) || 0);
  const percent = quota > 0 ? Math.min(100, Math.round(participants / quota * 100)) : 0;
  drawerQuota.textContent = `${numberFormatter.format(participants)} / ${numberFormatter.format(quota)} peserta · ${percent}%`;
  drawerFill.style.setProperty('--pg-ev-seat-scale', String(percent / 100));
  drawerFill.style.background = percent >= 100 ? 'var(--danger)' : percent >= 85 ? 'var(--amber)' : 'var(--grad)';

  drawerPublicLink.href = eventData.eventPublicUrl || '';
  drawerPublicLink.hidden = status !== 'published' || !eventData.eventPublicUrl;
  drawerMedia.classList.remove('is-loaded');
  if (posterSkeleton) posterSkeleton.hidden = false;
  drawerPoster.alt = `Poster ${title}`;
  drawerPoster.onload = () => drawerMedia.classList.add('is-loaded');
  drawerPoster.onerror = () => {
    const fallback = drawerPoster.dataset.fallback;
    if (fallback && drawerPoster.src !== fallback) drawerPoster.src = fallback;
    else if (posterSkeleton) posterSkeleton.hidden = true;
  };
  drawerPoster.src = eventData.eventPoster || drawerPoster.dataset.fallback || '';
  if (drawerPoster.complete && drawerPoster.naturalWidth > 0) drawerMedia.classList.add('is-loaded');
  drawerSkeleton.hidden = true;
  drawerContent.hidden = false;
  drawer?.setAttribute('aria-busy', 'false');
};

const openDrawer = (source, returnFocus = source) => {
  if (!drawerBackdrop || !drawer || !source) return;
  window.clearTimeout(drawerCloseTimer);
  drawerReturnFocus = returnFocus;
  previousBodyOverflow = document.body.style.overflow;
  document.body.style.overflow = 'hidden';
  drawer.setAttribute('aria-busy', 'true');
  drawerContent.hidden = true;
  drawerSkeleton.hidden = false;
  drawerBackdrop.hidden = false;
  requestAnimationFrame(() => drawerBackdrop.classList.add('is-open'));
  requestAnimationFrame(() => requestAnimationFrame(() => {
    renderDrawer(source.dataset);
    $('[data-pg-ev-close]', drawer)?.focus();
  }));
};
const closeDrawer = () => {
  if (!drawerBackdrop || drawerBackdrop.hidden) return;
  drawerBackdrop.classList.remove('is-open');
  document.body.style.overflow = previousBodyOverflow;
  const focusTarget = drawerReturnFocus;
  drawerReturnFocus = null;
  if (focusTarget?.isConnected && !focusTarget.closest('[hidden]')) focusTarget.focus();
  drawerCloseTimer = window.setTimeout(() => {
    drawerBackdrop.hidden = true;
    drawerContent.hidden = true;
    drawerSkeleton.hidden = false;
  }, reduceMotion ? 0 : 280);
};

document.addEventListener('click', (event) => {
  const target = event.target instanceof Element ? event.target : null;
  if (!target) return;

  const cardTrigger = target.closest('[data-pg-ev-open-card]');
  if (cardTrigger) {
    const source = cardTrigger.closest('.pg-ev-card')?.querySelector('[data-pg-ev-open]');
    if (source) openDrawer(source, cardTrigger);
    return;
  }
  const calendarTrigger = target.closest('.pg-ev-calendar-event, .pg-ev-agenda-event');
  if (calendarTrigger) {
    openDrawer(calendarTrigger);
    return;
  }
  const row = target.closest('[data-pg-ev-row]');
  if (row) {
    const source = row;
    const focusTarget = $('[data-pg-ev-open]', row);
    if (!target.closest('a,button') || target.closest('[data-pg-ev-open]')) {
      openDrawer(source, focusTarget);
    }
  }
});
$$('[data-pg-ev-close]').forEach((button) => button.addEventListener('click', closeDrawer));
drawerBackdrop?.addEventListener('click', (event) => {
  if (event.target === drawerBackdrop) closeDrawer();
});
drawer?.addEventListener('keydown', (event) => {
  if (event.key === 'Escape') {
    event.preventDefault();
    event.stopPropagation();
    closeDrawer();
    return;
  }
  if (event.key !== 'Tab') return;
  const focusable = $$('a[href]:not([hidden]),button:not([disabled]):not([hidden])', drawer)
    .filter((element) => element.getClientRects().length > 0);
  if (!focusable.length) {
    event.preventDefault();
    drawer.focus();
    return;
  }
  const first = focusable[0];
  const last = focusable[focusable.length - 1];
  if (!drawer.contains(document.activeElement)) {
    event.preventDefault();
    first.focus();
  } else if (event.shiftKey && document.activeElement === first) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    first.focus();
  }
});

const parseLocalDate = (value) => {
  const [year, month, day] = value.split('-').map(Number);
  return new Date(year, month - 1, day);
};
const formatLocalDate = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
const calendarGrid = $('[data-pg-ev-calendar-grid]');
const agenda = $('[data-pg-ev-agenda]');
const calendarTitle = $('[data-pg-ev-calendar-title]');
const calendarEmpty = $('[data-pg-ev-calendar-empty]');
const calendarSources = $$('[data-pg-ev-calendar-sources] [data-pg-ev-open]');
const cloneCalendarEvent = (source, className) => {
  const button = source.cloneNode(true);
  button.hidden = false;
  button.removeAttribute('tabindex');
  button.className = className;
  button.setAttribute('aria-label', `${source.dataset.eventTitle}, ${source.dataset.eventStart} WIB`);
  applyCategoryColor(button, source.dataset.eventCategoryKey);
  return button;
};
const renderCalendar = () => {
  if (!calendarGrid || !agenda || !calendarMonthInput) return;
  const [year, month] = (calendarMonthInput.value || '').split('-').map(Number);
  if (!year || !month) return;
  const firstOfMonth = new Date(year, month - 1, 1);
  const daysInMonth = new Date(year, month, 0).getDate();
  const offset = (firstOfMonth.getDay() + 6) % 7;
  const dayCount = Math.ceil((offset + daysInMonth) / 7) * 7;
  const today = formatLocalDate(new Date());
  const monthEvents = calendarSources
    .filter((source) => source.dataset.eventDate?.startsWith(`${year}-${String(month).padStart(2, '0')}-`))
    .sort((a, b) => a.dataset.eventDate.localeCompare(b.dataset.eventDate) || a.dataset.eventStart.localeCompare(b.dataset.eventStart));
  const eventsByDate = new Map();
  monthEvents.forEach((source) => {
    const eventDate = source.dataset.eventDate;
    if (!eventsByDate.has(eventDate)) eventsByDate.set(eventDate, []);
    eventsByDate.get(eventDate).push(source);
  });

  calendarTitle.textContent = firstOfMonth.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
  calendarGrid.replaceChildren();
  agenda.replaceChildren();
  for (let index = 0; index < dayCount; index += 1) {
    const date = new Date(year, month - 1, 1 - offset + index);
    const isoDate = formatLocalDate(date);
    const day = document.createElement('div');
    day.className = 'pg-ev-calendar-day';
    if (date.getMonth() !== month - 1) day.classList.add('is-outside');
    if (isoDate === today) day.classList.add('is-today');
    const dayNumber = document.createElement('strong');
    dayNumber.textContent = String(date.getDate());
    day.append(dayNumber);
    const eventList = document.createElement('div');
    eventList.className = 'pg-ev-calendar-events';
    const dayEvents = eventsByDate.get(isoDate) || [];
    dayEvents.slice(0, 3).forEach((source) => {
      eventList.append(cloneCalendarEvent(source, 'pg-ev-calendar-event'));
    });
    if (dayEvents.length > 3) {
      const remaining = document.createElement('span');
      remaining.className = 'pg-ev-calendar-more';
      remaining.textContent = `+${dayEvents.length - 3} lainnya`;
      eventList.append(remaining);
    }
    day.append(eventList);
    calendarGrid.append(day);
  }

  const weekdayFormatter = new Intl.DateTimeFormat('id-ID', { weekday: 'short' });
  const agendaGroups = [...eventsByDate.entries()];
  agendaGroups.forEach(([isoDate, dayEvents]) => {
    const date = parseLocalDate(isoDate);
    const item = document.createElement('section');
    item.className = 'pg-ev-agenda-day';
    const dateLabel = document.createElement('span');
    dateLabel.className = 'pg-ev-agenda-date';
    const dateNumber = document.createElement('strong');
    dateNumber.textContent = String(date.getDate());
    const weekday = document.createElement('small');
    weekday.textContent = weekdayFormatter.format(date);
    dateLabel.append(dateNumber, weekday);
    const eventList = document.createElement('span');
    eventList.className = 'pg-ev-agenda-events';
    dayEvents.forEach((source) => {
      const eventButton = cloneCalendarEvent(source, 'pg-ev-agenda-event');
      const time = document.createElement('span');
      time.textContent = source.dataset.eventStart || '--:--';
      const title = document.createElement('strong');
      title.textContent = source.dataset.eventTitle || 'Event tanpa judul';
      eventButton.replaceChildren(time, title);
      eventList.append(eventButton);
    });
    item.append(dateLabel, eventList);
    agenda.append(item);
  });
  calendarEmpty.hidden = monthEvents.length > 0;
};
renderCalendar();
$$('.pg-ev-calendar-nav a').forEach((link) => link.addEventListener('click', (event) => {
  if (!calendarMonthInput || !filterForm || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  const nextMonth = new URL(link.href, window.location.origin).searchParams.get('calendar_month');
  if (!nextMonth) return;
  event.preventDefault();
  calendarMonthInput.value = nextMonth;
  submitFilters();
}));

const tableBody = $('[data-pg-ev-table-body]');
const sortButtons = $$('[data-pg-ev-sort]');
let sortKey = 'date';
let sortDirection = 'descending';
const syncSortIndicators = () => {
  sortButtons.forEach((button) => {
    const active = button.dataset.pgEvSort === sortKey;
    button.setAttribute('aria-sort', active ? sortDirection : 'none');
    const icon = $('.bi', button);
    if (icon) icon.className = `bi ${active ? (sortDirection === 'ascending' ? 'bi-arrow-up' : 'bi-arrow-down') : 'bi-arrow-down-up'}`;
  });
};
syncSortIndicators();
sortButtons.forEach((button) => button.addEventListener('click', () => {
  const nextKey = button.dataset.pgEvSort;
  if (sortKey === nextKey) sortDirection = sortDirection === 'ascending' ? 'descending' : 'ascending';
  else {
    sortKey = nextKey;
    sortDirection = 'descending';
  }
  syncSortIndicators();
  if (!tableBody) return;
  const rows = $$('[data-pg-ev-row]', tableBody);
  rows.sort((a, b) => {
    const first = a.dataset[sortKey === 'date' ? 'sortDate' : 'sortQuota'] || '';
    const second = b.dataset[sortKey === 'date' ? 'sortDate' : 'sortQuota'] || '';
    const comparison = sortKey === 'date' ? first.localeCompare(second) : Number(first) - Number(second);
    return sortDirection === 'ascending' ? comparison : -comparison;
  });
  rows.forEach((row) => tableBody.append(row));
}));

animateItems($('[data-pg-ev-view-panel="table"]') || document);
