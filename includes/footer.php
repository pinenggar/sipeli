<?php
/**
 * Application shell — closing content, flash toasts, delete-confirm modal, scripts.
 */

$flashSuccess = flash('success');
$flashError = flash('error');
$flashInfo = flash('info');
$flashWarn = flash('warning');
?>
        </main>
    </div>
</div>

<div class="toast-stack" aria-live="polite" aria-atomic="true">
    <?php if ($flashSuccess !== null): ?>
        <div class="toast toast-success" role="status">
            <span class="t-ic"><?= icon('check') ?></span>
            <span class="t-body">
                <span class="t-title">Berhasil</span>
                <span class="t-msg"><?= e($flashSuccess) ?></span>
            </span>
            <button type="button" data-dismiss-toast aria-label="Tutup">×</button>
        </div>
    <?php endif; ?>

    <?php if ($flashError !== null): ?>
        <div class="toast toast-danger" role="alert" data-timeout="7000">
            <span class="t-ic"><?= icon('close') ?></span>
            <span class="t-body">
                <span class="t-title">Gagal</span>
                <span class="t-msg"><?= e($flashError) ?></span>
            </span>
            <button type="button" data-dismiss-toast aria-label="Tutup">×</button>
        </div>
    <?php endif; ?>

    <?php if ($flashWarn !== null): ?>
        <div class="toast toast-warn" role="status" data-timeout="6000">
            <span class="t-ic"><?= icon('alert') ?></span>
            <span class="t-body">
                <span class="t-title">Perhatian</span>
                <span class="t-msg"><?= e($flashWarn) ?></span>
            </span>
            <button type="button" data-dismiss-toast aria-label="Tutup">×</button>
        </div>
    <?php endif; ?>

    <?php if ($flashInfo !== null): ?>
        <div class="toast toast-info" role="status">
            <span class="t-ic"><?= icon('info') ?></span>
            <span class="t-body">
                <span class="t-title">Informasi</span>
                <span class="t-msg"><?= e($flashInfo) ?></span>
            </span>
            <button type="button" data-dismiss-toast aria-label="Tutup">×</button>
        </div>
    <?php endif; ?>
</div>

<!-- Reusable delete confirmation modal -->
<div class="modal-backdrop" id="modal-confirm-delete" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="confirmDeleteTitle">
    <div class="modal">
        <div class="modal-head">
            <div class="modal-icon-wrap"><?= icon('trash') ?></div>
            <div>
                <h3 id="confirmDeleteTitle" data-confirm-title>Hapus data perizinan?</h3>
                <p data-confirm-lead>Data dan seluruh file bukti yang terkait akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup">
                <?= icon('close') ?>
            </button>
        </div>
        <div class="modal-body">
            <div class="confirm-target">
                <span class="nm" data-confirm-name>—</span>
                <span class="meta" data-confirm-meta></span>
            </div>
        </div>
        <form method="post" action="">
            <?= csrf_field() ?>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger">
                    <?= icon('trash') ?>
                    <span>Ya, hapus permanen</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
