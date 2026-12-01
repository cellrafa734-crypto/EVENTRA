const $ = (selector, context = document) => context.querySelector(selector);
const $$ = (selector, context = document) => [...context.querySelectorAll(selector)];
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const filterForm = $('[data-pg-adm-filter-form]');
const searchInput = $('[data-pg-adm-search]');
const statusInput = $('[data-pg-adm-status-value]');
const campusInput = $('[data-pg-adm-campus]');
const submitFilters = () => {
  if (!filterForm) return;
  if (typeof filterForm.requestSubmit === 'function') filterForm.requestSubmit();
  else filterForm.submit();
};

let searchTimer;
searchInput?.addEventListener('input', () => {
  window.clearTimeout(searchTimer);
  searchTimer = window.setTimeout(submitFilters, 300);
});
campusInput?.addEventListener('change', submitFilters);
$$('[data-pg-adm-status]').forEach((button) => {
  button.addEventListener('click', () => {
    if (!statusInput || !filterForm) return;
    statusInput.value = button.dataset.pgAdmStatus || '';
    submitFilters();
  });
});
$$('[data-pg-adm-remove]').forEach((button) => {
  button.addEventListener('click', () => {
    const field = $('[name="' + button.dataset.pgAdmRemove + '"]', filterForm);
    if (field) field.value = '';
    submitFilters();
  });
});
$('[data-pg-adm-clear]')?.addEventListener('click', () => {
  if (!filterForm) return;
  if (searchInput) searchInput.value = '';
  if (statusInput) statusInput.value = '';
  if (campusInput) campusInput.value = '';
  submitFilters();
});

const viewButtons = $$('[data-pg-adm-view]');
const viewPanels = $$('[data-pg-adm-view-panel]');
const saveViewPreference = (view) => {
  try {
    localStorage.setItem('eventra-admin-directory-view', view);
  } catch (error) {
    console.warn('EVENTRA could not save the admin directory view.', error);
  }
};
const readViewPreference = () => {
  try {
    return localStorage.getItem('eventra-admin-directory-view');
  } catch (error) {
    console.warn('EVENTRA could not read the admin directory view.', error);
    return null;
  }
};
const setView = (view, persist = false) => {
  const selected = view === 'cards' ? 'cards' : 'table';
  viewButtons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.pgAdmView === selected)));
  viewPanels.forEach((panel) => { panel.hidden = panel.dataset.pgAdmViewPanel !== selected; });
  if (persist) saveViewPreference(selected);
};
setView(readViewPreference() || 'table');
viewButtons.forEach((button) => button.addEventListener('click', () => setView(button.dataset.pgAdmView, true)));

const hashHue = (value) => {
  let hash = 2166136261;
  for (const character of value.toLocaleLowerCase('id')) {
    hash ^= character.codePointAt(0);
    hash = Math.imul(hash, 16777619);
  }
  return (hash >>> 0) % 360;
};
$$('[data-pg-adm-avatar]').forEach((avatar) => {
  avatar.style.setProperty('--pg-adm-hue', `${hashHue(avatar.dataset.pgAdmAvatar)}deg`);
});

const numberFormatter = new Intl.NumberFormat('id-ID');
$$('[data-pg-adm-count]').forEach((element) => {
  const target = Number(element.dataset.pgAdmCount);
  if (!Number.isFinite(target) || target < 0 || reduceMotion || typeof element.animate !== 'function') {
    element.textContent = numberFormatter.format(Number.isFinite(target) ? target : 0);
    return;
  }
  const start = performance.now();
  const duration = 620;
  const frame = (now) => {
    const progress = Math.min(1, (now - start) / duration);
    const eased = 1 - (1 - progress) ** 4;
    element.textContent = numberFormatter.format(Math.round(target * eased));
    if (progress < 1) requestAnimationFrame(frame);
    else element.textContent = numberFormatter.format(target);
  };
  element.textContent = numberFormatter.format(0);
  requestAnimationFrame(frame);
});
if (!reduceMotion) {
  $$('[data-pg-adm-item]').forEach((item) => {
    if (!item.closest('[hidden]') && item.getClientRects().length && typeof item.animate === 'function') {
      item.animate(
        [{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'translateY(0)' }],
        { duration: 420, delay: Number.parseInt(item.style.getPropertyValue('--pg-adm-stagger'), 10) || 0, easing: 'cubic-bezier(.2,.75,.25,1)', fill: 'both' },
      );
    }
  });
}

const confirmOverlay = $('[data-pg-adm-confirm-overlay]');
const confirmTitle = $('#pg-adm-confirm-title');
const confirmMessage = $('#pg-adm-confirm-message');
const confirmButton = $('[data-pg-adm-confirm]');
let pendingForm = null;
let pendingOpener = null;
let dialogReturnFocus = null;
let trackedDialog = null;
const openDialog = () => $('.pg-adm-overlay.is-open') || $('.pg-adm-native-modal.open');
const dialogContent = (overlay) => overlay?.matches('.pg-adm-native-modal') ? $('.pg-adm-form-modal', overlay) : $('.pg-adm-dialog', overlay);
const focusableElements = (container) => $$('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])', container)
  .filter((element) => !element.hidden && element.getClientRects().length > 0);
const syncDialogFocus = () => {
  const active = openDialog();
  if (active === trackedDialog) return;
  if (active) {
    trackedDialog = active;
    dialogReturnFocus = pendingOpener || document.activeElement;
    pendingOpener = null;
    requestAnimationFrame(() => {
      const content = dialogContent(active);
      (focusableElements(content)[0] || content)?.focus();
    });
    return;
  }
  trackedDialog = null;
  const returnTarget = dialogReturnFocus;
  dialogReturnFocus = null;
  if (returnTarget?.isConnected) returnTarget.focus();
};
const openConfirmDialog = (form, opener) => {
  if (!confirmOverlay) {
    form.dataset.pgAdmConfirmed = 'true';
    if (typeof form.requestSubmit === 'function') form.requestSubmit();
    else form.submit();
    return;
  }
  pendingForm = form;
  if (confirmTitle) confirmTitle.textContent = form.dataset.pgAdmConfirmTitle || 'Konfirmasi tindakan';
  if (confirmMessage) confirmMessage.textContent = form.dataset.pgAdmConfirmMessage || 'Lanjutkan tindakan ini?';
  if (confirmButton) confirmButton.textContent = form.dataset.pgAdmConfirmSubmit || 'Konfirmasi';
  pendingOpener = opener || document.activeElement;
  confirmOverlay.hidden = false;
  requestAnimationFrame(() => confirmOverlay.classList.add('is-open'));
};
const closeOverlay = (overlay, clearPassword = false) => {
  if (!overlay) return;
  if (clearPassword) {
    const password = $('#pg-adm-temporary-password');
    if (password) password.value = '';
  }
  overlay.classList.remove('is-open');
  window.setTimeout(() => { overlay.hidden = true; }, 190);
};

document.addEventListener('click', (event) => {
  const target = event.target instanceof Element ? event.target : null;
  if (!target) return;
  const modalTrigger = target.closest('[data-modal]');
  if (modalTrigger?.closest('.pg-adm-page')) pendingOpener = modalTrigger;

  if (target.closest('[data-pg-adm-cancel]')) {
    pendingForm = null;
    closeOverlay(confirmOverlay);
  }
  if (target.closest('[data-pg-adm-confirm]')) {
    if (!pendingForm) return;
    const form = pendingForm;
    pendingForm = null;
    form.dataset.pgAdmConfirmed = 'true';
    dialogReturnFocus = null;
    closeOverlay(confirmOverlay);
    if (typeof form.requestSubmit === 'function') form.requestSubmit();
    else form.submit();
  }
  if (target.closest('[data-pg-adm-close-password]')) {
    closeOverlay($('[data-pg-adm-password-overlay]'), true);
  }
  const passwordOverlay = $('[data-pg-adm-password-overlay]');
  if (passwordOverlay && target === passwordOverlay) closeOverlay(passwordOverlay, true);
  if (target === confirmOverlay) {
    pendingForm = null;
    closeOverlay(confirmOverlay);
  }
}, true);

document.addEventListener('submit', (event) => {
  const form = event.target instanceof HTMLFormElement ? event.target : null;
  if (!form?.matches('[data-pg-adm-confirm-form]')) return;
  if (form.dataset.pgAdmConfirmed === 'true') {
    delete form.dataset.pgAdmConfirmed;
    return;
  }
  event.preventDefault();
  openConfirmDialog(form, event.submitter || document.activeElement);
}, true);

const dialogObserver = new MutationObserver(syncDialogFocus);
if (document.body) dialogObserver.observe(document.body, { subtree: true, attributes: true, attributeFilter: ['class', 'hidden'] });
syncDialogFocus();

document.addEventListener('keydown', (event) => {
  const overlay = openDialog();
  if (!overlay) return;
  if (event.key === 'Escape') {
    event.preventDefault();
    event.stopImmediatePropagation();
    if (overlay.matches('.pg-adm-native-modal')) overlay.classList.remove('open');
    else closeOverlay(overlay, overlay.hasAttribute('data-pg-adm-password-overlay'));
    if (overlay === confirmOverlay) pendingForm = null;
    syncDialogFocus();
    return;
  }
  if (event.key !== 'Tab') return;
  const content = dialogContent(overlay);
  const focusable = focusableElements(content);
  if (!focusable.length) {
    event.preventDefault();
    content?.focus();
    return;
  }
  const first = focusable[0];
  const last = focusable[focusable.length - 1];
  if (!content?.contains(document.activeElement)) {
    event.preventDefault();
    first.focus();
  } else if (event.shiftKey && document.activeElement === first) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    first.focus();
  }
}, true);

const copyText = async (value) => {
  if (navigator.clipboard?.writeText) {
    await navigator.clipboard.writeText(value);
    return true;
  }
  const helper = document.createElement('textarea');
  helper.value = value;
  helper.setAttribute('readonly', '');
  helper.style.position = 'fixed';
  helper.style.opacity = '0';
  document.body.append(helper);
  helper.select();
  const copied = document.execCommand('copy');
  helper.remove();
  if (!copied) throw new Error('Clipboard copy was not permitted.');
  return true;
};
$$('[data-pg-adm-copy]').forEach((button) => {
  button.addEventListener('click', async () => {
    const label = button.getAttribute('aria-label');
    try {
      await copyText(button.dataset.pgAdmCopy || '');
      button.title = 'Username disalin';
      button.setAttribute('aria-label', 'Username disalin');
      window.setTimeout(() => {
        button.title = 'Salin username';
        if (label) button.setAttribute('aria-label', label);
      }, 1600);
    } catch (error) {
      button.title = 'Salin username secara manual';
      button.setAttribute('aria-label', `Gagal menyalin. Username: ${button.dataset.pgAdmCopy || ''}`);
      console.warn('EVENTRA could not copy the admin username.', error);
    }
  });
});

const passwordCopyButton = $('[data-pg-adm-copy-password]');
passwordCopyButton?.addEventListener('click', async () => {
  const password = $('#pg-adm-temporary-password');
  const feedback = $('[data-pg-adm-copy-feedback]');
  if (!password) return;
  try {
    await copyText(password.value);
    if (feedback) feedback.textContent = 'Kata sandi disalin.';
  } catch (error) {
    password.focus();
    password.select();
    if (feedback) feedback.textContent = 'Penyalinan otomatis gagal. Kata sandi dipilih; salin secara manual.';
    console.warn('EVENTRA could not copy the temporary password.', error);
  }
});
