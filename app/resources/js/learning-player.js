function mountLearningPlayers() {
    document.querySelectorAll('[data-learning-player]').forEach((root) => {
        if (root.dataset.mounted) return;
        root.dataset.mounted = 'true';
        const media = root.querySelector('[data-lesson-media]');
        if (!media) return;
        const status = root.querySelector('[data-save-status]');
        const positionField = root.querySelector('[data-position-field]');
        const token = root.querySelector('input[name="_token"]')?.value;
        let lastAttempt = 0;
        let saving = false;
        const position = () => Math.max(0, Math.min(604800, Math.floor(media.currentTime || 0)));
        const save = async (leaving = false) => {
            if (saving || !token || !root.isConnected) return;
            saving = true;
            lastAttempt = Date.now();
            const seconds = position();
            if (status) status.textContent = 'Saving playback position…';
            try {
                const response = await fetch(root.dataset.progressUrl, {
                    method: 'POST', credentials: 'same-origin', keepalive: leaving,
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ position_seconds: seconds, completed: false }),
                });
                if (!response.ok) throw new Error('save failed');
                if (status) status.textContent = `Playback position saved at ${seconds} seconds.`;
            } catch {
                if (status) status.textContent = 'Playback position could not be saved. Check your connection or course access and try again.';
            } finally {
                saving = false;
            }
        };
        const restorePosition = () => {
            const resume = Number(root.dataset.resumeSeconds) || 0;
            if (Number.isFinite(media.duration) && resume > 0 && resume < media.duration) media.currentTime = resume;
        };
        if (media.readyState >= 1) restorePosition();
        else media.addEventListener('loadedmetadata', restorePosition, { once: true });
        media.addEventListener('timeupdate', () => {
            if (positionField) positionField.value = String(position());
            if (!media.paused && Date.now() - lastAttempt >= 15000) save();
        });
        media.addEventListener('pause', () => save());
        media.addEventListener('ended', () => save());
        root.querySelector('[data-save-position]')?.addEventListener('click', () => save());
        const leave = () => save(true);
        window.addEventListener('pagehide', leave, { once: true });
        document.addEventListener('livewire:navigating', leave, { once: true });
        media.addEventListener('error', () => {
            if (status) status.textContent = 'Media could not load. Reload the page or contact the course administrator.';
        });
    });
}

document.addEventListener('DOMContentLoaded', mountLearningPlayers);
document.addEventListener('livewire:navigated', mountLearningPlayers);
if (document.readyState !== 'loading') mountLearningPlayers();
