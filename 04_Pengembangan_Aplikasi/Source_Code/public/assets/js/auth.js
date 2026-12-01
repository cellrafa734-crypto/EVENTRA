const form = document.querySelector('[data-au-login]');
const card = form?.closest('.au-login-card');

if (form) {
  const password = form.querySelector('#password');
  const passwordToggle = form.querySelector('[data-au-password-toggle]');
  const capsWarning = form.querySelector('#password-caps');
  const submitButton = form.querySelector('[data-au-submit]');
  const submitLabel = form.querySelector('[data-au-submit-label]');
  const spinner = form.querySelector('[data-au-spinner]');
  const invalidFields = [...form.querySelectorAll('.au-control[aria-invalid="true"]')];

  if (password && passwordToggle) {
    passwordToggle.addEventListener('click', () => {
      const visible = password.type === 'password';
      password.type = visible ? 'text' : 'password';
      passwordToggle.setAttribute('aria-pressed', String(visible));
      passwordToggle.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      passwordToggle.querySelector('.bi')?.classList.toggle('bi-eye', !visible);
      passwordToggle.querySelector('.bi')?.classList.toggle('bi-eye-slash', visible);
    });
  }

  if (password && capsWarning) {
    const updateCapsWarning = event => {
      capsWarning.hidden = !event.getModifierState('CapsLock');
    };
    password.addEventListener('keydown', updateCapsWarning);
    password.addEventListener('keyup', updateCapsWarning);
    password.addEventListener('blur', () => { capsWarning.hidden = true; });
  }

  if (invalidFields.length) {
    invalidFields.forEach(input => input.closest('.au-field')?.classList.add('au-shake'));
    requestAnimationFrame(() => invalidFields[0].focus({ preventScroll: true }));
  }

  form.addEventListener('submit', event => {
    if (form.dataset.auSubmitting === 'true') {
      event.preventDefault();
      return;
    }

    form.dataset.auSubmitting = 'true';
    if (submitButton) {
      submitButton.disabled = true;
      submitButton.setAttribute('aria-busy', 'true');
    }
    if (submitLabel) submitLabel.textContent = 'Memproses…';
    if (spinner) spinner.hidden = false;
  });

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (card && !reduceMotion) {
    const staggerTargets = [...card.querySelectorAll('[data-au-stagger]')];
    card.classList.add('au-intro-pending');
    staggerTargets.forEach((element, index) => {
      element.style.setProperty('--au-order', String(index));
    });
    requestAnimationFrame(() => requestAnimationFrame(() => {
      card.classList.remove('au-intro-pending');
      card.classList.add('au-intro-done');
    }));
  }
}

const registrationForms = [...document.querySelectorAll('[data-au-registration]')];

const initRegistrationForm = registrationForm => {
  const panels = [...registrationForm.querySelectorAll('[data-au-step-panel]')];
  if (!panels.length) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const stepButtons = [...registrationForm.closest('.auth-box').querySelectorAll('[data-au-step-index]')];
  const announcement = registrationForm.querySelector('[data-au-step-announcement]');
  const fields = [...registrationForm.querySelectorAll('[data-au-field]')];
  const card = registrationForm.closest('.au-registration-card');
  const art = document.querySelector('.au-register-page .auth-art');
  let activeStep = 0;
  let previewUrl = null;

  const fieldInput = field => field.querySelector('input, select, textarea');
  const serverError = field => field.querySelector('[data-au-server-error]');
  const clientError = field => field.querySelector('[data-au-client-error]');

  const clearFieldError = field => {
    const input = fieldInput(field);
    const server = serverError(field);
    const client = clientError(field);
    if (server) {
      server.hidden = true;
      server.replaceChildren();
    }
    if (client) {
      client.hidden = true;
      client.replaceChildren();
    }
    if (input) {
      input.setCustomValidity('');
      input.setAttribute('aria-invalid', 'false');
    }
    field.classList.remove('au-has-error', 'au-shake');
  };

  const showClientError = (field, message) => {
    const input = fieldInput(field);
    const node = clientError(field);
    if (!input || !node) return;

    node.replaceChildren();
    if (!message) {
      node.hidden = true;
      input.setAttribute('aria-invalid', 'false');
      field.classList.remove('au-has-error');
      return;
    }

    const icon = document.createElement('i');
    icon.className = 'bi bi-exclamation-circle-fill';
    icon.setAttribute('aria-hidden', 'true');
    const text = document.createElement('span');
    text.textContent = message;
    node.append(icon, text);
    node.hidden = false;
    input.setAttribute('aria-invalid', 'true');
    if (!field.classList.contains('au-has-error')) field.classList.add('au-shake');
    field.classList.add('au-has-error');
  };

  const setStep = (index, shouldFocus = true, animate = true) => {
    activeStep = Math.max(0, Math.min(index, panels.length - 1));
    panels.forEach((panel, panelIndex) => {
      const active = panelIndex === activeStep;
      panel.classList.toggle('au-is-active', active);
      panel.setAttribute('aria-hidden', String(!active));
      panel.toggleAttribute('inert', !active);
    });

    stepButtons.forEach(button => {
      const step = Number(button.dataset.auStepIndex) - 1;
      const item = button.closest('[data-au-stepper-item]');
      const current = step === activeStep;
      const complete = step < activeStep;
      button.disabled = step > activeStep;
      if (current) button.setAttribute('aria-current', 'step');
      else button.removeAttribute('aria-current');
      item?.classList.toggle('au-is-current', current);
      item?.classList.toggle('au-is-complete', complete);
    });

    const heading = panels[activeStep].querySelector('h2');
    if (announcement && heading) {
      announcement.textContent = `Langkah ${activeStep + 1} dari ${panels.length}: ${heading.textContent.trim()}`;
    }

    if (animate && !reducedMotion) {
      const panel = panels[activeStep];
      panel.classList.remove('au-step-enter');
      void panel.offsetWidth;
      panel.classList.add('au-step-enter');
      window.setTimeout(() => panel.classList.remove('au-step-enter'), 380);
    }

    if (shouldFocus) {
      requestAnimationFrame(() => {
        const panel = panels[activeStep];
        const invalid = panel.querySelector('[aria-invalid="true"]');
        const firstControl = panel.querySelector('input:not([type="hidden"]), select, textarea');
        (invalid || firstControl)?.focus({ preventScroll: true });
      });
    }
  };

  const setUsernameStatus = field => {
    const input = fieldInput(field);
    const status = field.querySelector('[data-au-username-status]');
    if (!input || !status) return;
    const value = input.value.trim();
    const valid = /^[A-Za-z0-9-]{3,30}$/.test(value);
    status.classList.toggle('au-format-valid', value.length > 0 && valid);
    status.classList.toggle('au-format-invalid', value.length > 0 && !valid);
    status.textContent = !value
      ? 'Gunakan 3–30 karakter huruf, angka, atau strip.'
      : valid
        ? 'Format username valid.'
        : 'Gunakan 3–30 karakter huruf, angka, atau strip.';
  };

  const updatePasswordStrength = input => {
    const field = input.closest('[data-au-field]');
    const meter = field?.querySelector('[data-au-strength-meter]');
    const label = field?.querySelector('[data-au-strength-label]');
    if (!meter || !label) return;
    const value = input.value;
    const rules = {
      length: value.length >= 8,
      letter: /[A-Za-z]/.test(value),
      number: /\d/.test(value)
    };
    field.querySelectorAll('[data-au-password-rule]').forEach(rule => {
      const met = Boolean(rules[rule.dataset.auPasswordRule]);
      rule.classList.toggle('au-rule-met', met);
      const icon = rule.querySelector('.bi');
      if (icon) {
        icon.classList.toggle('bi-circle', !met);
        icon.classList.toggle('bi-check-circle-fill', met);
      }
    });

    let score = Object.values(rules).filter(Boolean).length;
    if (value.length >= 12 && /[a-z]/.test(value) && /[A-Z]/.test(value)) score = Math.min(4, score + 1);
    meter.dataset.strength = String(score);
    meter.setAttribute('aria-valuenow', String(score));
    const labels = ['Belum diisi', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'];
    const strengthLabel = value ? labels[score] : 'Belum diisi';
    meter.setAttribute('aria-valuetext', strengthLabel);
    label.textContent = strengthLabel;
  };

  const formatPhone = value => {
    const hasPlus = value.trim().startsWith('+');
    const digits = value.replace(/\D/g, '');
    if (!digits) return '';
    if (digits.startsWith('62')) return `+62${digits.slice(2)}`;
    if (hasPlus) return `+${digits}`;
    if (digits.startsWith('0')) return `0${digits.slice(1)}`;
    return `0${digits}`;
  };

  const updateSummary = () => {
    registrationForm.querySelectorAll('[data-au-summary-value]').forEach(summary => {
      const name = summary.dataset.auSummaryValue;
      const field = registrationForm.elements.namedItem(name);
      if (!field) return;

      let value = '';
      if (name === 'password' || name === 'password_confirmation') {
        value = field.value ? '********' : 'Belum diisi';
      } else if (name === 'identity_document') {
        value = field.files?.[0]?.name || 'Belum ada dokumen dipilih';
      } else if (name === 'agree') {
        value = field.checked ? 'Disetujui' : 'Belum disetujui';
      } else if (field instanceof HTMLSelectElement) {
        value = field.value ? field.selectedOptions[0]?.textContent.trim() : '';
      } else {
        value = String(field.value || '').trim();
      }
      summary.textContent = value || 'Belum diisi';
    });
  };

  const updateFilePreview = input => {
    const field = input.closest('[data-au-field]');
    const preview = field?.querySelector('[data-au-file-preview]');
    const nameNode = field?.querySelector('[data-au-file-name]');
    const sizeNode = field?.querySelector('[data-au-file-size]');
    const statusNode = field?.querySelector('[data-au-file-status]');
    const thumbnail = field?.querySelector('[data-au-file-thumbnail]');
    const icon = field?.querySelector('[data-au-file-icon]');
    const file = input.files?.[0];
    if (!preview || !nameNode || !sizeNode || !statusNode || !icon) return;

    if (previewUrl) {
      URL.revokeObjectURL(previewUrl);
      previewUrl = null;
    }
    if (!file) {
      preview.hidden = true;
      preview.classList.remove('au-file-ready');
      if (thumbnail) {
        thumbnail.hidden = true;
        thumbnail.removeAttribute('src');
      }
      updateSummary();
      return;
    }

    const extension = file.name.split('.').pop()?.toLowerCase() || '';
    const size = file.size < 1024 * 1024
      ? `${Math.max(1, Math.round(file.size / 1024))} KB`
      : `${(file.size / (1024 * 1024)).toFixed(1)} MB`;
    const validType = ['pdf', 'jpg', 'jpeg', 'png'].includes(extension);
    const validSize = file.size <= 2 * 1024 * 1024;
    nameNode.textContent = file.name;
    sizeNode.textContent = size;
    statusNode.textContent = validType && validSize ? 'Siap diunggah' : 'Periksa tipe dan ukuran dokumen';
    statusNode.classList.toggle('au-file-invalid', !validType || !validSize);
    preview.classList.toggle('au-file-ready', validType && validSize);
    preview.hidden = false;
    icon.className = `bi ${extension === 'pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark'}`;

    if (thumbnail && ['jpg', 'jpeg', 'png'].includes(extension)) {
      previewUrl = URL.createObjectURL(file);
      thumbnail.src = previewUrl;
      thumbnail.hidden = false;
      icon.hidden = true;
    } else {
      if (thumbnail) {
        thumbnail.hidden = true;
        thumbnail.removeAttribute('src');
      }
      icon.hidden = false;
    }
    updateSummary();
  };

  const validateField = field => {
    const input = fieldInput(field);
    const server = serverError(field);
    if (!input) return null;
    if (server && !server.hidden) {
      input.setAttribute('aria-invalid', 'true');
      field.classList.add('au-has-error');
      return input;
    }

    input.setCustomValidity('');
    let message = '';
    const value = String(input.value || '').trim();

    if (input.type === 'checkbox' && input.required && !input.checked) {
      message = 'Centang persetujuan untuk melanjutkan.';
    } else if (input.type === 'file') {
      const file = input.files?.[0];
      if (!file && input.required) {
        message = 'Pilih dokumen identitas kampus.';
      } else if (file) {
        const extension = file.name.split('.').pop()?.toLowerCase() || '';
        if (!['pdf', 'jpg', 'jpeg', 'png'].includes(extension)) {
          message = 'Dokumen harus berformat PDF, JPG, JPEG, atau PNG.';
        } else if (file.size > 2 * 1024 * 1024) {
          message = 'Ukuran dokumen maksimal 2 MB.';
        }
      }
    } else if (input.required && !value) {
      message = 'Kolom ini wajib diisi.';
    } else if (input.matches('[data-au-username]') && value && !/^[A-Za-z0-9-]{3,30}$/.test(value)) {
      message = 'Username harus 3–30 karakter dan hanya berisi huruf, angka, atau strip.';
    } else if (input.name === 'password' && value && (value.length < 8 || !/[A-Za-z]/.test(value) || !/\d/.test(value))) {
      message = 'Kata sandi harus memiliki minimal 8 karakter, huruf, dan angka.';
    } else if (input.name === 'password_confirmation' && value !== registrationForm.elements.namedItem('password')?.value) {
      message = 'Konfirmasi kata sandi tidak cocok.';
    } else if (input.type === 'email' && value && !input.validity.valid) {
      message = 'Masukkan alamat email yang valid.';
    } else if (!input.checkValidity()) {
      message = input.validity.tooShort
        ? `Gunakan minimal ${input.minLength} karakter.`
        : input.validity.patternMismatch
          ? 'Format yang dimasukkan belum sesuai.'
          : 'Periksa kembali isian ini.';
    }

    input.setCustomValidity(message);
    if (!message && !input.checkValidity()) {
      message = 'Periksa kembali isian ini.';
      input.setCustomValidity(message);
    }
    showClientError(field, message);
    return message ? input : null;
  };

  const validatePanel = panel => {
    const panelFields = fields.filter(field => panel.contains(field));
    const invalid = panelFields.map(validateField).find(Boolean);
    return invalid || null;
  };

  const passwordToggles = [...registrationForm.querySelectorAll('[data-au-password-toggle]')];
  passwordToggles.forEach(toggle => {
    const password = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!password) return;
    toggle.addEventListener('click', () => {
      const visible = password.type === 'password';
      password.type = visible ? 'text' : 'password';
      toggle.setAttribute('aria-pressed', String(visible));
      toggle.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      const icon = toggle.querySelector('.bi');
      icon?.classList.toggle('bi-eye', !visible);
      icon?.classList.toggle('bi-eye-slash', visible);
    });
  });

  registrationForm.querySelectorAll('[data-au-password]').forEach(password => {
    const field = password.closest('[data-au-field]');
    const warning = field?.querySelector('.au-caps-warning');
    if (warning) {
      const updateCaps = event => {
        warning.hidden = !event.getModifierState('CapsLock');
      };
      password.addEventListener('keydown', updateCaps);
      password.addEventListener('keyup', updateCaps);
      password.addEventListener('blur', () => { warning.hidden = true; });
    }
    if (password.hasAttribute('data-au-password-strength')) updatePasswordStrength(password);
  });

  fields.forEach(field => {
    const input = fieldInput(field);
    if (!input) return;
    if (input.matches('[data-au-username]')) setUsernameStatus(field);
    if (input.matches('[data-au-phone]')) {
      input.addEventListener('input', () => {
        const formatted = formatPhone(input.value);
        if (input.value !== formatted) input.value = formatted;
      });
    }
    input.addEventListener('input', () => {
      clearFieldError(field);
      if (input.matches('[data-au-username]')) setUsernameStatus(field);
      if (input.matches('[data-au-password]') && input.hasAttribute('data-au-password-strength')) updatePasswordStrength(input);
      updateSummary();
    });
    input.addEventListener('change', () => {
      clearFieldError(field);
      if (input.type === 'file') updateFilePreview(input);
      updateSummary();
    });
    if (input.type === 'file') {
      const dropzone = field.querySelector('[data-au-dropzone]');
      const removeButton = field.querySelector('[data-au-file-remove]');
      dropzone?.addEventListener('dragover', event => {
        event.preventDefault();
        dropzone.classList.add('au-is-dragging');
      });
      dropzone?.addEventListener('dragleave', event => {
        if (!dropzone.contains(event.relatedTarget)) dropzone.classList.remove('au-is-dragging');
      });
      dropzone?.addEventListener('drop', event => {
        event.preventDefault();
        dropzone.classList.remove('au-is-dragging');
        const file = event.dataTransfer?.files?.[0];
        if (!file) return;
        try {
          const transfer = new DataTransfer();
          transfer.items.add(file);
          input.files = transfer.files;
          input.dispatchEvent(new Event('change', { bubbles: true }));
        } catch (error) {
          console.warn('EVENTRA could not attach the dropped document; use the file picker instead.', error);
        }
      });
      removeButton?.addEventListener('click', () => {
        input.value = '';
        input.setCustomValidity('');
        updateFilePreview(input);
        clearFieldError(field);
        input.focus();
      });
    }
  });

  registrationForm.querySelectorAll('[data-au-next]').forEach(button => {
    button.addEventListener('click', () => {
      const panel = panels[activeStep];
      const invalid = validatePanel(panel);
      if (invalid) invalid.focus({ preventScroll: true });
      else setStep(activeStep + 1);
    });
  });

  registrationForm.querySelectorAll('[data-au-back]').forEach(button => {
    button.addEventListener('click', () => setStep(activeStep - 1));
  });

  card?.querySelectorAll('[data-au-edit-step]').forEach(button => {
    button.addEventListener('click', () => setStep(Number(button.dataset.auEditStep) - 1));
  });

  stepButtons.forEach(button => {
    button.addEventListener('click', () => {
      const target = Number(button.dataset.auStepIndex) - 1;
      if (target <= activeStep) setStep(target);
    });
  });

  registrationForm.addEventListener('input', updateSummary);
  registrationForm.addEventListener('change', updateSummary);
  updateSummary();

  const initialInvalid = registrationForm.querySelector('[aria-invalid="true"]');
  const errorPanel = initialInvalid?.closest('[data-au-step-panel]');
  const initialStep = errorPanel ? panels.indexOf(errorPanel) : 0;

  registrationForm.querySelectorAll('[data-au-next], [data-au-back], [data-au-edit-step]').forEach(button => {
    button.hidden = false;
  });
  card?.querySelectorAll('[data-au-step-index]').forEach(button => {
    button.hidden = false;
  });
  registrationForm.classList.add('au-wizard-enhanced');
  card?.classList.add('au-wizard-enhanced');
  setStep(initialStep, false, false);

  const initialErrors = fields.filter(field => fieldInput(field)?.getAttribute('aria-invalid') === 'true');
  initialErrors.forEach(field => field.classList.add('au-has-error', 'au-shake'));
  if (initialInvalid) {
    requestAnimationFrame(() => initialInvalid.focus({ preventScroll: true }));
  }

  registrationForm.addEventListener('submit', event => {
    if (registrationForm.dataset.auSubmitting === 'true') {
      event.preventDefault();
      return;
    }
    for (const panel of panels) {
      const invalid = validatePanel(panel);
      if (invalid) {
        event.preventDefault();
        const panelIndex = panels.indexOf(panel);
        setStep(panelIndex, true);
        return;
      }
    }

    registrationForm.dataset.auSubmitting = 'true';
    registrationForm.querySelectorAll('[data-au-submit]').forEach(button => {
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
    });
    registrationForm.querySelectorAll('[data-au-submit-label]').forEach(label => {
      label.textContent = 'Mengirim…';
    });
    registrationForm.querySelectorAll('[data-au-spinner]').forEach(spinner => {
      spinner.hidden = false;
    });
  });

  if (!reducedMotion && card) {
    const targets = [...card.querySelectorAll('[data-au-stagger]')];
    card.classList.add('au-intro-pending');
    targets.forEach((element, index) => element.style.setProperty('--au-order', String(index)));
    requestAnimationFrame(() => requestAnimationFrame(() => {
      card.classList.remove('au-intro-pending');
      card.classList.add('au-intro-done');
    }));
  }

  if (!reducedMotion && art) {
    art.classList.add('au-art-enter-pending');
    requestAnimationFrame(() => requestAnimationFrame(() => {
      art.classList.remove('au-art-enter-pending');
      art.classList.add('au-art-enter-done');
    }));
  }
};

registrationForms.forEach(registrationForm => {
  try {
    initRegistrationForm(registrationForm);
  } catch (error) {
    registrationForm.classList.remove('au-wizard-enhanced');
    const card = registrationForm.closest('.au-registration-card');
    card?.classList.remove('au-wizard-enhanced', 'au-intro-pending');
    card?.querySelectorAll('[data-au-step-index]').forEach(button => { button.hidden = true; });
    registrationForm.querySelectorAll('[data-au-next], [data-au-back], [data-au-edit-step]').forEach(button => { button.hidden = true; });
    document.querySelector('.au-register-page .auth-art')?.classList.remove('au-art-enter-pending');
    registrationForm.querySelectorAll('[data-au-step-panel]').forEach(panel => {
      panel.hidden = false;
      panel.removeAttribute('inert');
      panel.setAttribute('aria-hidden', 'false');
    });
    console.error('EVENTRA registration wizard initialization failed; all form steps remain available.', error);
  }
});

const canvas = document.querySelector('[data-au-campus-canvas]');
const stage = document.querySelector('[data-au-campus-stage]');
const art = canvas?.closest('.auth-art');

if (canvas && stage && art) {
  const desktopQuery = window.matchMedia('(min-width: 993px)');
  const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
  let campusScene = null;
  let isVisible = false;
  let isLoading = false;
  let failed = false;
  let frame = 0;
  let resizeObserver = null;

  const canAnimate = () => desktopQuery.matches
    && !motionQuery.matches
    && 'IntersectionObserver' in window
    && !document.hidden;

  const stopRendering = () => {
    if (frame) cancelAnimationFrame(frame);
    frame = 0;
  };

  const resizeScene = () => {
    if (!campusScene) return;
    const bounds = stage.getBoundingClientRect();
    if (bounds.width > 0 && bounds.height > 0) campusScene.resize(bounds.width, bounds.height);
  };

  const renderFrame = now => {
    frame = 0;
    if (!campusScene || !isVisible || !canAnimate()) return;
    campusScene.render(now / 1000);
    frame = requestAnimationFrame(renderFrame);
  };

  const startRendering = () => {
    if (!frame && campusScene && isVisible && canAnimate()) {
      frame = requestAnimationFrame(renderFrame);
    }
  };

  const useStaticFallback = () => {
    stopRendering();
    canvas.hidden = true;
    stage.classList.remove('au-scene-ready');
    art.classList.add('au-art-static');
  };

  const activateScene = async () => {
    if (!canAnimate() || !isVisible || failed || isLoading) return;
    art.classList.remove('au-art-static');
    canvas.hidden = false;

    if (!campusScene) {
      let webglContext = null;
      let webglError = null;
      try {
        webglContext = canvas.getContext('webgl2', {
          alpha: true,
          antialias: true,
          powerPreference: 'high-performance'
        });
      } catch (error) {
        webglError = error;
      }
      if (!webglContext) {
        failed = true;
        useStaticFallback();
        console.info('EVENTRA login campus scene is using the static background because WebGL is unavailable.', webglError || '');
        return;
      }

      isLoading = true;
      try {
        const { createCampusScene } = await import('./cinema-scene.js');
        if (!canAnimate() || !isVisible) return;
        campusScene = createCampusScene(canvas, { mode: 'ambient', dpr: 1.5 });
        if ('ResizeObserver' in window) {
          resizeObserver = new ResizeObserver(resizeScene);
          resizeObserver.observe(stage);
        } else {
          window.addEventListener('resize', resizeScene, { passive: true });
        }
      } catch (error) {
        failed = true;
        useStaticFallback();
        console.warn('EVENTRA login campus scene unavailable; using the static background.', error);
        return;
      } finally {
        isLoading = false;
      }
    }

    if (campusScene && canAnimate() && isVisible) {
      resizeScene();
      stage.classList.add('au-scene-ready');
      startRendering();
    }
  };

  const syncMotionMode = () => {
    if (!canAnimate()) {
      useStaticFallback();
      return;
    }
    if (!failed) {
      canvas.hidden = false;
      art.classList.remove('au-art-static');
      if (isVisible) activateScene();
    }
  };

  if ('IntersectionObserver' in window) {
    const visibilityObserver = new IntersectionObserver(entries => {
      isVisible = entries.some(entry => entry.isIntersecting);
      if (isVisible) activateScene();
      else stopRendering();
    }, { threshold: 0.05 });
    visibilityObserver.observe(stage);
    desktopQuery.addEventListener('change', syncMotionMode);
    motionQuery.addEventListener('change', syncMotionMode);
    document.addEventListener('visibilitychange', syncMotionMode);
    window.addEventListener('pagehide', stopRendering, { once: true });
    syncMotionMode();
  } else {
    useStaticFallback();
  }
}
