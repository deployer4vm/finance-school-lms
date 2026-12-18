function mountAssessments() {
    document.querySelectorAll('[data-assessment-form]').forEach((form) => {
        if (form.dataset.mounted) return;
        form.dataset.mounted = 'true';
        const deadline = Number(form.dataset.deadline);
        const serverTime = Number(form.dataset.serverTime);
        if (!deadline) return;
        const started = performance.now();
        const clock = form.querySelector('[data-assessment-clock]');
        let submitted = false;
        form.addEventListener('submit', () => { submitted = true; });
        const tick = () => {
            if (!form.isConnected || submitted) return;
            const remaining = Math.max(0, Math.ceil(deadline - serverTime - (performance.now() - started) / 1000));
            if (clock) clock.textContent = `Sisa waktu ${Math.floor(remaining / 60)}:${String(remaining % 60).padStart(2, '0')}.`;
            if (remaining === 0) {
                submitted = true;
                form.submit();
                return;
            }
            setTimeout(tick, 1000);
        };
        tick();
    });
    document.querySelectorAll('[data-print-certificate]').forEach((button) => {
        if (button.dataset.mounted) return;
        button.dataset.mounted = 'true';
        button.addEventListener('click', () => window.print());
    });
}

document.addEventListener('DOMContentLoaded', mountAssessments);
document.addEventListener('livewire:navigated', mountAssessments);
if (document.readyState !== 'loading') mountAssessments();
