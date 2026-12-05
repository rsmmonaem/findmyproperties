<script>
(function () {
    if (window.__fmpSaveHandlerAttached) return;
    window.__fmpSaveHandlerAttached = true;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    document.addEventListener('click', async function (event) {
        const btn = event.target.closest('[data-save-property]');
        if (!btn) return;

        event.preventDefault();

        const isAuth = btn.getAttribute('data-auth') === '1';
        const loginUrl = btn.getAttribute('data-login-url') || '/login';
        const saveUrl = btn.getAttribute('data-save-url');

        if (!isAuth) {
            window.location.href = loginUrl;
            return;
        }

        if (!saveUrl || btn.dataset.loading === '1') return;
        btn.dataset.loading = '1';

        try {
            const response = await fetch(saveUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({}),
            });

            if (response.status === 401) {
                window.location.href = loginUrl;
                return;
            }

            if (!response.ok) return;

            const data = await response.json();
            const isSaved = Boolean(data.saved);
            btn.setAttribute('data-saved', isSaved ? '1' : '0');

            const icon = btn.querySelector('.material-symbols-outlined');
            if (icon) {
                icon.style.fontVariationSettings = isSaved ? "'FILL' 1" : "'FILL' 0";
            }

            if (isSaved) {
                btn.classList.add('text-highlight-red');
                btn.classList.remove('text-outline', 'text-on-surface-variant');
            } else {
                btn.classList.remove('text-highlight-red');
                btn.classList.add('text-outline');
            }

            const labelEl = btn.querySelector('[data-save-label]');
            if (labelEl) {
                labelEl.textContent = isSaved ? 'Saved' : 'Save';
            }

            if (typeof data.user_saved_count === 'number') {
                document.querySelectorAll('[data-saved-count]').forEach(function (el) {
                    el.textContent = String(data.user_saved_count);
                });
            }
        } finally {
            btn.dataset.loading = '0';
        }
    });
})();
</script>
