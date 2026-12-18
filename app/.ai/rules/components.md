---
paths:
  - 'packages/synapse/resources/views/components/**'
---

# Components

## Synapse component Alpine code lives in synapse-components.js, not inline scripts
Livewire doesn't execute <script> tags that arrive through a morph, so an inline `Alpine.data()` registration fails whenever the component first appears via a Livewire update (and repeats once per instance). Register synapse components' Alpine.data in synapps/resources/js/synapse-components.js AND its stub packages/synapse/stubs/synapps/resources/js/synapse-components.js (keep identical; synapps:patch installs it). Pass Blade values as x-data arguments via `{{ json_encode(...) }}`; import npm deps (e.g. flatpickr) explicitly — it's an ES module, not inline script scope.
