{{-- CMS: language alternates (renders nothing without a locale prefix / single language) --}}
<x-cms::hreflang />
{{-- CMS: Search Console verification + GA4 (renders nothing until configured in CMS settings) --}}
<x-cms::analytics-head />
{{-- CMS: RSS feed autodiscovery --}}
<x-cms::feed-links />
