@once
<style>
    .app-confirm {
        position: fixed;
        inset: 0;
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 22px;
        background: rgba(6, 32, 22, .45);
    }
    .app-frame .app-confirm { position: absolute; }
    .app-confirm[hidden] { display: none; }
    .app-confirm-card {
        width: 100%;
        max-width: 310px;
        padding: 18px 16px 14px;
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 24px 50px -14px rgba(8, 37, 26, .45);
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        animation: appConfirmIn .16s ease both;
    }
    @keyframes appConfirmIn {
        from { opacity: 0; transform: translateY(8px) scale(.98); }
        to { opacity: 1; transform: none; }
    }
    .app-confirm-card h3 {
        margin: 0 0 6px;
        font-family: 'Poppins', 'Inter', sans-serif;
        font-size: 14px;
        font-weight: 700;
        color: #063320;
    }
    .app-confirm-card p {
        margin: 0 0 16px;
        font-size: 11.5px;
        line-height: 1.55;
        color: #4b5563;
    }
    .app-confirm-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
    }
    .app-confirm-btn {
        padding: 9px 14px;
        border: 0;
        border-radius: 10px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }
    .app-confirm-btn.cancel { background: #eef5ef; color: #1f3d2c; }
    .app-confirm-btn.cancel:hover { background: #e2ede4; }
    .app-confirm-btn.ok { background: #063320; color: #fff; }
    .app-confirm-btn.ok:hover { background: #0b4633; }
</style>

<div class="app-confirm" id="appConfirmModal" hidden aria-hidden="true">
    <div class="app-confirm-card" role="dialog" aria-modal="true"
        aria-labelledby="appConfirmTitle" aria-describedby="appConfirmMessage">
        <h3 id="appConfirmTitle">Konfirmasi</h3>
        <p id="appConfirmMessage"></p>
        <div class="app-confirm-actions">
            <button type="button" class="app-confirm-btn cancel" data-confirm-cancel>Batal</button>
            <button type="button" class="app-confirm-btn ok" id="appConfirmOk">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('appConfirmModal');
    if (!modal || typeof window.appConfirm === 'function') return;

    var titleEl = document.getElementById('appConfirmTitle');
    var msgEl = document.getElementById('appConfirmMessage');
    var okBtn = document.getElementById('appConfirmOk');
    var cancelBtn = modal.querySelector('[data-confirm-cancel]');
    var resolver = null;
    var lastFocus = null;
    var isAlert = false;

    function finish(result) {
        if (!resolver) return;
        var resolve = resolver;
        resolver = null;
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        if (lastFocus && typeof lastFocus.focus === 'function') {
            try { lastFocus.focus(); } catch (err) {}
        }
        resolve(result);
    }

    function openModal(message, options) {
        options = options || {};
        if (resolver) finish(false);

        isAlert = !!options.alert;
        lastFocus = document.activeElement;
        titleEl.textContent = options.title || (isAlert ? 'Perhatian' : 'Konfirmasi');
        msgEl.textContent = message || (isAlert ? '' : 'Lanjutkan aksi ini?');
        okBtn.textContent = options.confirmLabel || (isAlert ? 'Mengerti' : 'Ya, Lanjutkan');
        cancelBtn.textContent = options.cancelLabel || 'Batal';
        cancelBtn.hidden = isAlert;

        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        window.setTimeout(function () { okBtn.focus(); }, 20);

        return new Promise(function (resolve) { resolver = resolve; });
    }

    window.appConfirm = function (message, options) {
        return openModal(message, options || {});
    };
    window.appAlert = function (message) {
        return openModal(message, { alert: true });
    };

    okBtn.addEventListener('click', function () { finish(true); });
    cancelBtn.addEventListener('click', function () { finish(false); });
    modal.addEventListener('click', function (event) {
        if (event.target === modal) finish(isAlert);
    });
    document.addEventListener('keydown', function (event) {
        if (modal.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            finish(isAlert);
        }
    });

    function upgradeInlineConfirm(form) {
        if (!form.hasAttribute('onsubmit')) return;

        var code = form.getAttribute('onsubmit') || '';
        if (!/^\s*return\s+confirm\s*\(/.test(code)) return;

        var captured = null;
        var originalConfirm = window.confirm;
        window.confirm = function (message) {
            captured = String(message);
            return false;
        };

        try {
            if (typeof form.onsubmit === 'function') {
                form.onsubmit.call(form, { preventDefault: function () {} });
            }
        } catch (err) {
            captured = null;
        }
        window.confirm = originalConfirm;

        if (captured !== null) {
            form.removeAttribute('onsubmit');
            form.setAttribute('data-confirm', captured);
        }
    }

    function upgradeAllInlineConfirms() {
        Array.prototype.forEach.call(
            document.querySelectorAll('form[onsubmit]'),
            upgradeInlineConfirm
        );
    }

    upgradeAllInlineConfirms();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', upgradeAllInlineConfirms);
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (event.defaultPrevented) return;

        var message = form.getAttribute('data-confirm');
        if (!message) return;

        event.preventDefault();
        if (form.dataset.confirmPending === '1') return;
        form.dataset.confirmPending = '1';

        window.appConfirm(message).then(function (ok) {
            form.dataset.confirmPending = '0';
            if (ok) {
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    });
})();
</script>
@endonce
