---
paths:
  - 'packages/**/resources/views/**'
---

# Packages Resources Views

## Alpine runs in CSP mode — no arrow functions, ?. or ?? in attributes
The app uses Alpine's CSP build (see SynapseServiceProvider::overrideLivewireCsp). Its expression parser rejects arrow functions, optional chaining and nullish coalescing inside x-*/@/: attributes ("CSP Parser Error: Unexpected token"). Keep attributes to simple assignments, ternaries, object-literal classes and method calls; put logic in an Alpine.data('name', ...). For packages/synapse components that registration goes in synapps/resources/js/synapse-components.js (mirrored in packages/synapse/stubs/synapps/resources/js/) — never an inline <script> in the component view (see the rule below). Module/page views that still need one use a <script nonce="{{ csp_nonce() }}"> with the alpine:init + window.Alpine pattern.

## Blade compiles <x-...> tags even inside <script> comments
Never write a component tag like `<x-synapse::modal>` in a JS comment (or string) inside a Blade view: Blade's component compiler runs before the browser sees it and inlines the whole component into the script, producing a SyntaxError that silently prevents Alpine.data registration. Refer to components in prose instead ("the enclosing synapse modal").

## Livewire component templates must not start with @if
Blade eats the newline after `@if (...)`, so Livewire's `<!--[if BLOCK]>` marker sits on the same line as the first tag and its root matcher skips to the next line-leading tag. wire:id then lands on an inner element, leaving wire:poll/wire:click outside the component (and a false condition throws RootTagMissingFromViewException). Always render an unconditional root `<div>` and put the @if inside it. Reference: packages/synapse/resources/views/components/notifications/bell/bell.blade.php.

## CSP Alpine: no JSON global, no @js/Js::from in attributes, one statement per handler
The CSP evaluator has no globals (`JSON`, `Math`, `window`...) and rejects `a; b` in handlers. `@js()`/`Js::from()` emit `JSON.parse(...)` for non-empty data — which only breaks once real data (e.g. a flash message) is present, so it hides in dev. Pass data into x-data as `{{ json_encode($x) }}` (see adv-select / toastr), and move multi-step or global-using logic into an Alpine.data method.

## `:attr` on plain HTML is an Alpine binding, not Blade
`:disabled="auth()->user()->can(...)"` on a plain `<input>`/`<button>` is evaluated by Alpine in the browser, so the PHP never runs (it was silently throwing before CSP mode). Use Blade directives (`@disabled(...)`, `@checked(...)`) on plain elements; `:prop="php"` only means PHP on `<x-...>` component tags.

## wire:model.blur needs .live to reach the server (Livewire 4)
In Livewire 4, `wire:model.blur` (also `.change`/`.enter`) without `.live` only syncs client-side; no request is sent, so computed totals/validation never re-render. Use `wire:model.live.blur` when the server must react on blur. Livewire::test()->set() always round-trips, so unit tests won't catch this — assert the rendered `wire:model.live.blur="..."` attribute instead.

## No JS globals in Alpine/Livewire expressions (CSP-safe evaluator)
Synapse enables Livewire's CSP-safe expression evaluator, which cannot resolve globals like `Number(...)`, `parseInt`, `JSON` inside `@click`/`x-data` expressions — the whole expression fails ("Undefined variable: Number") and e.g. a `$dispatch('confirm-dialog', {...})` payload silently falls back to defaults. Pass raw `$el.dataset.*` strings (Livewire coerces "5" to an `int` method param) or do conversion in a registered Alpine.data component.

## .syn-panel-body has no padding — wrap non-table content yourself
`.syn-panel-body` is only a top divider (border-t); x-synapse-panel's slot is intentionally unpadded. Put filters, form rows, info blocks and alerts in their own `<div class="syn-panel-body px-5 py-4 sm:px-6">`, and keep tables in a separate plain `<div class="syn-panel-body">` (datatable cells bring their own padding). Don't mix both in one body. Reference: synmod-example lists/inline-filters.

## adv-select reads its wire value only on init — re-key after server-side changes
x-synapse-adv-select (synapseAdvSelect) loads its selection from $wire once in init(); later server-side changes (form reset/load via #[On] events, removing an index-keyed repeater row) are not shown — the select stays blank or shows the old value. In such forms add `public int $formVersion = 0;`, bump it in every load/reset/remove method (use resetExcept('formVersion') instead of reset()), and put `wire:key="{form}-body-{{ $formVersion }}"` on the form body so the selects re-init. Use null (not '') for "nothing selected" unless an option has value ''. Options are matched with JS `==`, so never mix a '' option with a 0 value (`'' == 0` is true): make all option values strings ('0'). Reference: synmod-accounting ratio-form / report-line-form / account-form.

## adv-select re-sends its value on init: react in updating*, not updated*
`<x-synapse-adv-select>` with `:live="true"` re-sends its current value to Livewire when it initialises. An `updated{Prop}` hook that re-keys the form (`wire:key` with a version counter) or resets dependent fields therefore fires on every render and loops: the select is re-created, re-sends, re-renders, and no dropdown can stay open.
Use `updating{Prop}($value)` and return early when `(string) $value === (string) $this->prop`; only act on a real change. For array props use `updating{Prop}($value, $key)` and compare against the current element.
