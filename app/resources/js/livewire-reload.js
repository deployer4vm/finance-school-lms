let reloadDialog;

function showReloadDialog(sessionExpired) {
    if (!reloadDialog?.isConnected) {
        reloadDialog = document.createElement('dialog');
        reloadDialog.className = 'fs-recovery-panel';
        reloadDialog.setAttribute('aria-labelledby', 'livewire-reload-title');
        reloadDialog.setAttribute('aria-describedby', 'livewire-reload-message');
        reloadDialog.innerHTML = `
            <h2 id="livewire-reload-title" lang="en"></h2>
            <p id="livewire-reload-message" lang="id"></p>
            <div class="fs-recovery-actions">
                <button type="button" class="fs-recovery-primary" lang="en">Reload page</button>
                <form method="dialog"><button type="submit" lang="en" autofocus>Close</button></form>
            </div>
        `;
        reloadDialog.querySelector('.fs-recovery-primary').addEventListener('click', () => window.location.reload());
        document.body.append(reloadDialog);
    }

    reloadDialog.querySelector('h2').textContent = sessionExpired ? 'Session expired' : 'Reload required';
    reloadDialog.querySelector('p').textContent = sessionExpired
        ? 'Sesi ini sudah berakhir. Muat ulang halaman untuk melanjutkan.'
        : 'Halaman ini masih memakai versi lama. Muat ulang untuk melanjutkan.';

    if (!reloadDialog.open) reloadDialog.showModal();
}

function registerReloadHandling() {
    window.Livewire.interceptRequest(({ onError }) => {
        onError(({ response, preventDefault }) => {
            const sessionExpired = response.status === 419;
            if (!sessionExpired && response.headers?.get('X-Finance-School-Recovery') !== 'reload') return;

            preventDefault();
            showReloadDialog(sessionExpired);
        });
    });
}

if (window.Livewire) registerReloadHandling();
else document.addEventListener('livewire:init', registerReloadHandling, { once: true });
