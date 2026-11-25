/* ============================================================
   SIPERI — UI interactions (vanilla JS, no dependencies)
   ============================================================ */
(function () {
    'use strict';

    /* ---------- Toast: auto dismiss ---------- */
    function initToasts() {
        var stack = document.querySelector('.toast-stack');
        if (!stack) return;

        var toasts = Array.prototype.slice.call(stack.querySelectorAll('.toast'));

        toasts.forEach(function (toast) {
            var delay = parseInt(toast.getAttribute('data-timeout') || '4200', 10);

            var dismiss = function () {
                if (toast.classList.contains('is-leaving')) return;
                toast.classList.add('is-leaving');
                setTimeout(function () {
                    if (toast.parentNode) toast.parentNode.removeChild(toast);
                }, 260);
            };

            var timer = setTimeout(dismiss, delay);

            toast.addEventListener('mouseenter', function () { clearTimeout(timer); });
            toast.addEventListener('mouseleave', function () { timer = setTimeout(dismiss, 1600); });

            var btn = toast.querySelector('[data-dismiss-toast]');
            if (btn) btn.addEventListener('click', dismiss);
        });
    }

    /* ---------- Modal helpers ---------- */
    function openModal(el) {
        if (!el) return;
        el.classList.add('is-open');
        el.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        var focusable = el.querySelector('[data-autofocus], button, input, select, textarea, a[href]');
        if (focusable) setTimeout(function () { focusable.focus(); }, 60);
    }

    function closeModal(el) {
        if (!el) return;
        el.classList.remove('is-open');
        el.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    function initModals() {
        document.addEventListener('click', function (event) {
            var opener = event.target.closest('[data-modal-open]');
            if (opener) {
                event.preventDefault();
                openModal(document.getElementById(opener.getAttribute('data-modal-open')));
                return;
            }

            var closer = event.target.closest('[data-modal-close]');
            if (closer) {
                event.preventDefault();
                closeModal(closer.closest('.modal-backdrop'));
                return;
            }

            if (event.target.classList.contains('modal-backdrop')) {
                closeModal(event.target);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            var open = document.querySelector('.modal-backdrop.is-open');
            if (open) closeModal(open);
        });
    }

    /* ---------- Confirm delete dialog ---------- */
    function initDeleteConfirm() {
        var modal = document.getElementById('modal-confirm-delete');
        if (!modal) return;

        var form = modal.querySelector('form');
        var nameEl = modal.querySelector('[data-confirm-name]');
        var metaEl = modal.querySelector('[data-confirm-meta]');
        var titleEl = modal.querySelector('[data-confirm-title]');
        var leadEl = modal.querySelector('[data-confirm-lead]');

        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('[data-delete-form]');
            if (!trigger) return;

            event.preventDefault();

            form.setAttribute('action', trigger.getAttribute('data-delete-form'));
            if (nameEl) nameEl.textContent = trigger.getAttribute('data-delete-name') || '—';
            if (metaEl) metaEl.textContent = trigger.getAttribute('data-delete-meta') || '';
            if (titleEl) titleEl.textContent = trigger.getAttribute('data-delete-title') || 'Hapus data perizinan?';
            if (leadEl) {
                leadEl.textContent = trigger.getAttribute('data-delete-lead')
                    || 'Data dan seluruh file bukti yang terkait akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.';
            }

            openModal(modal);
        });
    }

    /* ---------- File dropzone ---------- */
    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    function initDropzones() {
        document.querySelectorAll('[data-dropzone]').forEach(function (zone) {
            var input = zone.querySelector('input[type="file"]');
            var list = zone.parentNode.querySelector('[data-file-preview]');
            var counter = zone.querySelector('[data-dz-count]');
            if (!input || !list) return;

            var maxSize = parseInt(zone.getAttribute('data-max-size') || '5242880', 10);
            var allowed = (zone.getAttribute('data-allowed') || 'jpg,jpeg,png,doc,docx,pdf').split(',');

            function render() {
                list.innerHTML = '';
                var files = input.files;

                Array.prototype.forEach.call(files, function (file, index) {
                    var ext = (file.name.split('.').pop() || '').toLowerCase();
                    var tooBig = file.size > maxSize;
                    var badType = allowed.indexOf(ext) === -1;

                    var li = document.createElement('li');
                    li.className = 'file-row is-new';

                    var ic = document.createElement('span');
                    ic.className = 'f-ic';
                    ic.textContent = ext.slice(0, 4);

                    var meta = document.createElement('span');
                    meta.className = 'f-meta';

                    var nm = document.createElement('span');
                    nm.className = 'f-name';
                    nm.textContent = file.name;

                    var sz = document.createElement('span');
                    sz.className = 'f-size';
                    sz.textContent = formatSize(file.size)
                        + (tooBig ? ' — melebihi 5 MB' : '')
                        + (badType ? ' — format tidak didukung' : '');

                    meta.appendChild(nm);
                    meta.appendChild(sz);

                    var rm = document.createElement('button');
                    rm.type = 'button';
                    rm.className = 'btn-icon is-danger';
                    rm.setAttribute('aria-label', 'Batalkan file ' + file.name);
                    rm.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';
                    rm.addEventListener('click', function () {
                        var dt = new DataTransfer();
                        Array.prototype.forEach.call(files, function (f, i) {
                            if (i !== index) dt.items.add(f);
                        });
                        input.files = dt.files;
                        render();
                    });

                    if (tooBig || badType) {
                        li.style.borderColor = '#fecdd3';
                        li.style.background = '#fff1f2';
                    }

                    li.appendChild(ic);
                    li.appendChild(meta);
                    li.appendChild(rm);
                    list.appendChild(li);
                });

                if (counter) {
                    counter.textContent = files.length > 0
                        ? files.length + ' file dipilih'
                        : '';
                }
            }

            input.addEventListener('change', render);

            ['dragenter', 'dragover'].forEach(function (evt) {
                zone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    zone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach(function (evt) {
                zone.addEventListener(evt, function () {
                    zone.classList.remove('is-dragover');
                });
            });
        });
    }

    /* ---------- Existing evidence file toggle ---------- */
    function initFileRemoveToggles() {
        document.querySelectorAll('[data-remove-file]').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                var row = checkbox.closest('.file-row');
                if (row) row.classList.toggle('is-removed', checkbox.checked);
            });
        });
    }

    /* ---------- Sidebar drawer ---------- */
    function initSidebar() {
        var sidebar = document.getElementById('sidebar');
        var toggle = document.getElementById('menuToggle');
        var backdrop = document.getElementById('mobileBackdrop');
        if (!sidebar || !toggle) return;

        function close() {
            sidebar.classList.remove('is-open');
            if (backdrop) backdrop.classList.remove('is-open');
        }

        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('is-open');
            if (backdrop) backdrop.classList.toggle('is-open', sidebar.classList.contains('is-open'));
        });

        if (backdrop) backdrop.addEventListener('click', close);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') close();
        });
    }

    /* ---------- Password visibility toggle ---------- */
    function initPasswordToggles() {
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.querySelector(btn.getAttribute('data-toggle-password'));
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.textContent = show ? 'Sembunyi' : 'Lihat';
            });
        });
    }

    /* ---------- Client-side required-file guard ---------- */
    function initSubmitGuards() {
        document.querySelectorAll('form[data-require-file]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var hasExisting = form.querySelector('[data-existing-file]:not(:checked)') !== null;
                var input = form.querySelector('input[type="file"][name="bukti[]"]');
                var hasNew = input && input.files && input.files.length > 0;

                if (!hasExisting && !hasNew) {
                    event.preventDefault();
                    alert('Minimal satu bukti dokumen harus dilampirkan.');
                }
            });
        });
    }

    /* ---------- Bukti modal viewer ---------- */
    function initBuktiModal() {
        var modal = document.getElementById('modal-bukti');
        if (!modal) return;

        var listEl = modal.querySelector('[data-bukti-list]');
        var subjectEl = modal.querySelector('[data-bukti-subject]');

        document.addEventListener('click', function (event) {
            var chip = event.target.closest('[data-modal-open="modal-bukti"]');
            if (!chip) return;

            var raw = chip.getAttribute('data-bukti');
            var title = chip.getAttribute('data-title') || 'Mahasiswa';
            if (subjectEl) subjectEl.textContent = 'Berkas izin: ' + title;

            if (!listEl) return;
            listEl.innerHTML = '';

            var items = [];
            try {
                items = JSON.parse(raw || '[]');
            } catch (e) {
                items = [];
            }

            if (items.length === 0) {
                var emptyLi = document.createElement('li');
                emptyLi.className = 'file-row';
                emptyLi.textContent = 'Tidak ada file bukti.';
                listEl.appendChild(emptyLi);
                return;
            }

            items.forEach(function (item) {
                var ext = (item.nama.split('.').pop() || '').toLowerCase();
                var canPreview = ['jpg', 'jpeg', 'png', 'pdf'].indexOf(ext) !== -1;

                var li = document.createElement('li');
                li.className = 'file-row';

                var ic = document.createElement('span');
                ic.className = 'f-ic';
                ic.textContent = ext.slice(0, 4);

                var meta = document.createElement('span');
                meta.className = 'f-meta';

                var nm = document.createElement('span');
                nm.className = 'f-name';
                nm.textContent = item.nama;

                var sz = document.createElement('span');
                sz.className = 'f-size';
                sz.textContent = item.ukuran;

                meta.appendChild(nm);
                meta.appendChild(sz);

                var actions = document.createElement('span');
                actions.className = 'actions-inline';

                if (canPreview) {
                    var prevLink = document.createElement('a');
                    prevLink.href = item.preview;
                    prevLink.target = '_blank';
                    prevLink.rel = 'noopener';
                    prevLink.className = 'btn btn-secondary btn-sm';
                    prevLink.textContent = 'Buka';
                    actions.appendChild(prevLink);
                }

                var dlLink = document.createElement('a');
                dlLink.href = item.url;
                dlLink.className = 'btn btn-secondary btn-sm';
                dlLink.textContent = 'Unduh';
                actions.appendChild(dlLink);

                li.appendChild(ic);
                li.appendChild(meta);
                li.appendChild(actions);
                listEl.appendChild(li);
            });
        });
    }

    /* ---------- Boot ---------- */
    function boot() {
        initToasts();
        initModals();
        initBuktiModal();
        initDeleteConfirm();
        initDropzones();
        initFileRemoveToggles();
        initSidebar();
        initPasswordToggles();
        initSubmitGuards();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    window.SIPERI = { openModal: openModal, closeModal: closeModal };
})();
