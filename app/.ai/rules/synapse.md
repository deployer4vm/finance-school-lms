---
paths:
  - 'packages/synapse/**,packages/synmod-*/**,packages/synapps-*/**'
---

# Synapse

## Never hand-edit config/*.php for synapse package/module work
Don't hand-edit config/*.php (e.g. config/livewire.php, config/app.php) when building a feature/fix for a synapse package or module. Laravel config should be overridden automatically so a developer setting up a fresh synapse project never has to touch it by hand. Use one of:

1. `synapps/config/override/{configName}.php` — deep-merged into the matching Laravel config automatically by SynapseServiceProvider::overrideConfigs(), but only applies when the target config/*.php is already published in the app.
2. A dedicated `overrideX()` private method in SynapseServiceProvider, called unconditionally from register() — the pattern used by overrideAppUrl() and overrideLivewireCsp(). Use this when the override must apply even on a project that never published the target config file.

See packages/synapse/src/SynapseServiceProvider.php for both patterns.
