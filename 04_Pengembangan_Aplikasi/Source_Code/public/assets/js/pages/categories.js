// Halaman Kategori Event (Super Admin): tampilan, saklar aktif, pemilih ikon, pratinjau langsung.
const $ = (s, c = document) => c.querySelector(s);
const $$ = (s, c = document) => [...c.querySelectorAll(s)];

/* tampilan kartu / daftar (disimpan, aman bila storage ditolak) */
const wrap = $('[data-pg-wrap]');
const viewButtons = $$('[data-pg-view]');
const KEY = 'eventra-categories-view';
const read = () => { try { return localStorage.getItem(KEY); } catch { return null; } };
const write = v => { try { localStorage.setItem(KEY, v); } catch { /* abaikan */ } };
const setView = view => {
    if (!wrap) return;
    wrap.dataset.view = view;
    viewButtons.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.pgView === view)));
};
setView(read() === 'list' ? 'list' : 'grid');
viewButtons.forEach(b => b.addEventListener('click', () => { setView(b.dataset.pgView); write(b.dataset.pgView); }));

/* saklar aktif: kirim form saat berubah */
$$('[data-pg-autosubmit]').forEach(input => input.addEventListener('change', () => {
    input.disabled = false;
    input.form?.requestSubmit();
}));

/* form tambah/edit: pratinjau, hitung karakter, cari ikon */
$$('.pg-cat-form').forEach(form => {
    const name = $('[data-pv="name"]', form);
    const desc = $('[data-pv="desc"]', form);
    const count = $('[data-pv-count]', form);
    const pvName = $('[data-pv-name]', form);
    const pvDesc = $('[data-pv-desc]', form);
    const pvIcon = $('[data-pv-icon]', form);
    const search = $('[data-pv-iconsearch]', form);

    const sync = () => {
        if (pvName) pvName.textContent = name?.value.trim() || 'Nama kategori';
        if (pvDesc) pvDesc.textContent = desc?.value.trim() || 'Deskripsi singkat kategori.';
        if (count && desc) count.textContent = String(desc.value.length);
        const checked = $('input[name="icon"]:checked', form);
        if (pvIcon && checked) pvIcon.className = `bi ${checked.value}`;
    };
    name?.addEventListener('input', sync);
    desc?.addEventListener('input', sync);
    form.addEventListener('change', e => { if (e.target.matches('input[name="icon"]')) sync(); });

    search?.addEventListener('input', () => {
        const q = search.value.trim().toLowerCase().replace(/^bi-/, '');
        $$('.pg-cat-icon', form).forEach(label => {
            label.hidden = q !== '' && !label.dataset.name.toLowerCase().includes(q);
        });
    });
    // Enter di kolom cari ikon tidak boleh mengirim form
    search?.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
});

/* fokus ke kolom nama saat modal dibuka (modal dibuka oleh app.js lewat class "open") */
$$('.modal-bg').forEach(modal => {
    const input = $('input[name="name"]', modal);
    if (!input) return;
    new MutationObserver(() => { if (modal.classList.contains('open')) setTimeout(() => input.focus(), 30); })
        .observe(modal, { attributes: true, attributeFilter: ['class'] });
    if (modal.classList.contains('open')) input.focus();
});