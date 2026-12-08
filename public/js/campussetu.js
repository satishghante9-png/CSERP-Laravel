/* CampusSetuERP UI behaviour - SAISCOM AI SaaS LAB */
(function () {
    'use strict';
    const body = document.body;

    // ---------- Sidebar collapse (remembered) ----------
    if (localStorage.getItem('cs-sidebar') === 'collapsed' && window.innerWidth >= 992) body.classList.add('sidebar-collapsed');
    document.querySelectorAll('[data-cs-toggle="sidebar"]').forEach(btn => btn.addEventListener('click', () => {
        if (window.innerWidth < 992) { body.classList.toggle('sidebar-open'); return; }
        body.classList.toggle('sidebar-collapsed');
        localStorage.setItem('cs-sidebar', body.classList.contains('sidebar-collapsed') ? 'collapsed' : 'open');
    }));
    document.querySelector('.cs-backdrop')?.addEventListener('click', () => body.classList.remove('sidebar-open'));

    // ---------- Loading indicator ----------
    const loader = document.getElementById('cs-loader');
    const showLoader = () => loader && loader.classList.add('show');
    window.addEventListener('pageshow', () => loader && loader.classList.remove('show'));

    // ---------- Confirmation dialogs ----------
    const modalEl = document.getElementById('cs-confirm');
    let pendingForm = null;
    if (modalEl) {
        const modal = new bootstrap.Modal(modalEl);
        document.addEventListener('submit', e => {
            const form = e.target;
            if (form.dataset.confirm && !form.dataset.confirmed) {
                e.preventDefault();
                pendingForm = form;
                modalEl.querySelector('.confirm-message').textContent = form.dataset.confirm;
                const ok = modalEl.querySelector('.confirm-ok');
                ok.className = 'btn confirm-ok btn-' + (form.dataset.confirmColor || 'danger');
                ok.textContent = form.dataset.confirmButton || 'Yes, continue';
                const promptBox = modalEl.querySelector('.confirm-prompt');
                if (promptBox) {
                    promptBox.classList.toggle('d-none', !form.dataset.confirmPrompt);
                    promptBox.querySelector('.confirm-prompt-label').textContent = form.dataset.confirmPrompt || '';
                    const inp = promptBox.querySelector('.confirm-prompt-input');
                    inp.value = ''; inp.classList.remove('is-invalid');
                }
                modal.show();
                return;
            }
            if (!form.hasAttribute('data-no-loader') && form.target !== '_blank') {
                form.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = true; });
                showLoader();
            }
        });
        modalEl.querySelector('.confirm-ok').addEventListener('click', () => {
            if (!pendingForm) return;
            if (pendingForm.dataset.confirmPrompt) {
                const inp = modalEl.querySelector('.confirm-prompt-input');
                if (inp.value.trim().length < 5) { inp.classList.add('is-invalid'); inp.focus(); return; }
                const target = pendingForm.querySelector('input[name="' + (pendingForm.dataset.promptField || 'reason') + '"]');
                if (target) target.value = inp.value.trim();
            }
            pendingForm.dataset.confirmed = '1';
            modal.hide();
            if (pendingForm.requestSubmit) pendingForm.requestSubmit(); else pendingForm.submit();
        });
    }

    // ---------- Toasts ----------
    document.querySelectorAll('.toast').forEach(t => new bootstrap.Toast(t, { delay: 6000 }).show());

    // ---------- Tooltips ----------
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));

    // ---------- Dependent dropdowns: <select data-depends="#course_id" data-source="/options/classes?course_id="> ----------
    document.querySelectorAll('select[data-depends]').forEach(sel => {
        const parent = document.querySelector(sel.dataset.depends);
        if (!parent) return;
        const load = (keep) => {
            const v = parent.value;
            const current = keep ? sel.dataset.selected : '';
            sel.innerHTML = '<option value="">' + (sel.dataset.placeholder || '-- Select --') + '</option>';
            if (!v) return;
            fetch(sel.dataset.source + encodeURIComponent(v), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json()).then(items => {
                    items.forEach(i => {
                        const o = new Option(i.label, i.id);
                        if (String(i.id) === String(current)) o.selected = true;
                        sel.add(o);
                    });
                    sel.dispatchEvent(new Event('change'));
                }).catch(() => {});
        };
        parent.addEventListener('change', () => load(false));
        if (parent.value) load(true);
    });

    // ---------- Attendance helpers ----------
    document.querySelectorAll('[data-mark-all]').forEach(btn => btn.addEventListener('click', () => {
        document.querySelectorAll('input[type=radio][value="' + btn.dataset.markAll + '"]').forEach(r => { r.checked = true; });
    }));

    // ---------- Image preview ----------
    document.querySelectorAll('input[type=file][data-preview]').forEach(inp => inp.addEventListener('change', () => {
        const img = document.querySelector(inp.dataset.preview);
        if (img && inp.files[0]) img.src = URL.createObjectURL(inp.files[0]);
    }));

    // ---------- Auto-submit filters ----------
    document.querySelectorAll('[data-autosubmit]').forEach(el => el.addEventListener('change', () => { showLoader(); el.form.submit(); }));
})();
