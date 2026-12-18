---
paths:
  - 'packages/synmod-cms/resources/views/components/backend/**'
---

# Backend

## Long CMS editors use <x-cms::form-layout>
Page/article/section/category/download/album forms wrap their fields in <x-cms::form-layout :back can> (owns the <form>, cmsLocaleTabs scope, xl content+22rem sidebar grid, `sidebar`/`after` slots, error summary, sticky Back/Save bar, cmsForm Alpine helper in cms.js for focus-first-error + unsaved-changes guard). Never add wire:submit or a hand-rolled action bar to these forms. The sidebar is an @container: use `@md:grid-cols-2`/`@md:col-span-2` inside sidebar panels, not `sm:`. Rarely-used panels (SEO, Custom Rendering) are `<x-synapse-panel collapsible collapsed>`; the summary covers fields without an inline @error.
