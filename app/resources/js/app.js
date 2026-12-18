import '../../synapps/resources/js/synapps-app.js';
import '../../synapps/resources/js/synapse-rte.js';
import '../../vendor/vm-engine/synmod-cms/resources/js/cms.js';
import './academy-rich-text.js';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('financeSidebarGroup', () => ({
        openGroup(event) {
            if (window.matchMedia('(min-width: 1024px)').matches && this.sidebarToggle) {
                event.preventDefault();
                event.currentTarget.parentElement.open = true;
                this.sidebarToggle = false;
            }
        },
        closeDrawer() {
            if (window.matchMedia('(max-width: 1023px)').matches) {
                this.sidebarToggle = false;
            }
        },
    }));
});
