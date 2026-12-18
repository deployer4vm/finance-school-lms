---
paths:
  - 'packages/**,synapps/**'
---

# Packages

## Allowlist every external browser-loaded host in CSP
Any resource the browser loads from an external URL (script, style, font, image, iframe, XHR/fetch, audio/video — including ones only active behind a feature flag) must have its host added to the matching directive in the `csp` block of `synapps/config/apps.json` (script_src, style_src, font_src, img_src, connect_src, frame_src, media_src), then run `php artisan synapps:config`. A package that introduces the host must also register it from its own install/config command (see synapps-auth `RegistersCspDomains`), so new installs get it. Exception: a component that loads the host only on some pages may allowlist it at runtime by merging into `config('synapps.apps.csp')` while it renders (SecureHeaders builds the header after the view) — see synmod-cms `AnalyticsHead` for GA4; don't also add those hosts to apps.json, that widens them to every page. Server-side HTTP calls and URLs in Blade comments don't need CSP entries.
