import '../../synapps/resources/js/synapps-base.js';
import './livewire-reload.js';

// Synapse global helpers
window.withBack = (url) => {
    const separator = url.includes('?') ? '&' : '?';
    return url + separator + 'back=' + encodeURIComponent(window.location.href);
};

// Expose withBack as an Alpine magic ($withBack) so CSP-safe Alpine
// expressions can call it — Alpine's CSP evaluator only resolves its own
// reactive scope + registered magics, not arbitrary window globals.
// Registered right away when Alpine is already running, otherwise on alpine:init,
// so it works regardless of script load order.
const registerWithBack = () => Alpine.magic('withBack', () => window.withBack);
window.Alpine ? registerWithBack() : document.addEventListener('alpine:init', registerWithBack);

// Re-compute the back URL at click time.
// Livewire updates the browser URL AFTER DOM morph, so Alpine's :href
// bindings capture a stale URL (e.g. missing ?page=11 after pagination).
// This handler fires before wire:navigate reads the href, ensuring the
// back parameter always reflects the current page state.
document.addEventListener('mousedown', (e) => {
    const link = e.target.closest('a[href*="back="]');
    if (!link) return;
    try {
        const url = new URL(link.href);
        if (url.searchParams.has('back')) {
            url.searchParams.set('back', window.location.href);
            link.href = url.toString();
        }
    } catch { /* ignore invalid URLs */ }
});